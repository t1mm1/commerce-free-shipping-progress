<?php

declare(strict_types=1);

namespace Drupal\commerce_free_shipping_progress\Form;

use CommerceGuys\Intl\Currency\CurrencyRepositoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Settings form.
 */
class SettingsForm extends ConfigFormBase {

  /**
   * Currency repository interface.
   */
  protected CurrencyRepositoryInterface $currencyRepository;

  /**
   * Entity Type Manager interface.
   */
  protected EntityTypeManagerInterface $entityTypeManager;

  /**
   * @inheritDoc
   */
  public static function create(ContainerInterface $container): static {
    $instance = parent::create($container);
    $instance->currencyRepository = $container->get('commerce_price.currency_repository');
    $instance->entityTypeManager = $container->get('entity_type.manager');
    return $instance;
  }

  /**
   * @inheritDoc
   */
  public function getFormId(): string {
    return 'commerce_free_shipping_progress_settings_form';
  }

  /**
   * @inheritDoc
   */
  protected function getEditableConfigNames(): array {
    return ['commerce_free_shipping_progress.settings'];
  }

  /**
   * @inheritDoc
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $config = $this->config('commerce_free_shipping_progress.settings');

    $entities = $this->currencyRepository->getAll();
    $options = [];
    foreach ($entities as $code => $entity) {
      $options[$code] = $entity->getName() . ' (' . $code . ')';
    }

    $form['currency_code'] = [
      '#type' => 'select',
      '#title' => $this->t('Currency'),
      '#options' => $options,
      '#default_value' => $config->get('currency_code') ?: 'USD',
      '#required' => TRUE,
      '#disabled' => TRUE,
      '#description' => $this->t('Currency used for the free shipping threshold. Getting from Store settings.'),
    ];

    $form['threshold_amount'] = [
      '#type' => 'number',
      '#title' => $this->t('Threshold amount'),
      '#default_value' => $config->get('threshold_amount') ?: '100.00',
      '#step' => 0.01,
      '#min' => 0,
      '#required' => TRUE,
      '#description' => $this->t('Order amount needed to get free shipping.'),
    ];

    $form['include_order_level_adjustments'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Include order-level adjustments (taxes, shipping, discounts)'),
      '#default_value' => (bool) $config->get('include_order_level_adjustments'),
      '#description' => $this->t('If checked, the total is based on the order total. If unchecked, only items total is used.'),
    ];

    $form['round_up_remaining'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Round up remaining amount'),
      '#default_value' => (bool) $config->get('round_up_remaining'),
      '#description' => $this->t('If enabled, the remaining amount will be rounded up to the minimal currency unit (e.g., cents).'),
    ];

    $form['message_below'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Message below threshold'),
      '#default_value' => $config->get('message_below') ?: $this->t('Spend @remaining more to get free shipping.'),
      '#description' => $this->t('Use token @remaining for the remaining amount.'),
    ];

    $form['message_reached'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Message when threshold reached'),
      '#default_value' => $config->get('message_reached') ?: $this->t('Now you a happy for free shipping!'),
    ];

    $options = ['' => $this->t('- None -')];
    $created_id = (int) $config->get('created_promotion_id') ?? 0;
    $selected_id = (int) $config->get('promotion_id') ?? 0;

    $entities = $this->entityTypeManager->getStorage('commerce_promotion')->loadMultiple();
    foreach ($entities as $id => $entity) {
      $label = $entity->label() ?: $id;
      $offer_item = $entity->get('offer')->first()?->getValue() ?? [];
      $offer_id = $offer_item['target_plugin_id'] ?? 'unknown';
      $suffix = $offer_id === 'shipment_percentage_off' ? ' (shipment % off)' : '';
      if ($created_id === $id) {
        $suffix .= ' ' . $this->t('[created by module]');
      }
      $options[$id] = $label . ' [' . $id . ']' . $suffix;
    }

    $form['promotion'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Promotion'),
    ];

    $form['promotion']['promotion_update'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('I want to update the promotion selection'),
      '#description' => $this->t('FOR INFO ONLY. Check to enable the promotion selector below. On uninstall, only the promotion created by this module will be removed.'),
      '#default_value' => 0,
    ];

    $form['promotion']['promotion_id'] = [
      '#type' => 'select',
      '#title' => $this->t('Linked promotion'),
      '#options' => $options,
      '#states' => [
        'disabled' => [
          ':input[name="promotion_update"]' => ['checked' => FALSE],
        ],
      ],
      '#default_value' => $selected_id,
      '#empty_option' => $this->t('- None -'),
      '#description' => $this->t('FOR INFO ONLY. Promotion used for free shipping (created on install: @id). On uninstall, only the promotion created by this module will be removed.', [
        '@id' => $created_id ?: $this->t('none'),
      ]),
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * @inheritDoc
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    $amount = (string) $form_state->getValue('threshold_amount');
    if (!is_numeric($amount) || ((float) $amount) < 0) {
      $form_state->setErrorByName('threshold_amount', $this->t('Threshold amount must be a positive number.'));
    }
  }

  /**
   * @inheritDoc
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $config = $this->configFactory->getEditable('commerce_free_shipping_progress.settings');
    $config
      ->set('currency_code', $form_state->getValue('currency_code'))
      ->set('threshold_amount', number_format((float) $form_state->getValue('threshold_amount'), 2, '.', ''))
      ->set('include_order_level_adjustments', (bool) $form_state->getValue('include_order_level_adjustments'))
      ->set('round_up_remaining', (bool) $form_state->getValue('round_up_remaining'))
      ->set('message_below', $form_state->getValue('message_below'))
      ->set('message_reached', $form_state->getValue('message_reached'));

    if ($form_state->getValue('promotion_update')) {
      $config->set('promotion_id', (string) $form_state->getValue('promotion_id'));
    }

    $config->save();

    parent::submitForm($form, $form_state);
  }

}
