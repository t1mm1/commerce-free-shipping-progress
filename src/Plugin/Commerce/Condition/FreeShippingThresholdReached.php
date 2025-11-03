<?php

declare(strict_types=1);

namespace Drupal\commerce_free_shipping_progress\Plugin\Commerce\Condition;

use Drupal\commerce\Plugin\Commerce\Condition\ConditionBase;
use Drupal\commerce_order\Entity\OrderInterface;
use Drupal\commerce_free_shipping_progress\Service\ProgressCalculator;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Checks whether the free shipping threshold is reached for the order.
 *
 * @CommerceCondition(
 *   id = "free_shipping_progress_threshold_reached",
 *   label = @Translation("Free shipping threshold reached"),
 *   category = @Translation("Commerce Free Shipping Progress"),
 *   entity_type = "commerce_order"
 * )
 */
class FreeShippingThresholdReached extends ConditionBase implements ContainerFactoryPluginInterface {

  /**
   * @inheritDoc
   */
  public function __construct(
    array $configuration,
          $plugin_id,
          $plugin_definition,
    protected ProgressCalculator $calculator,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * @inheritDoc
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('commerce_free_shipping_progress.progress_calculator')
    );
  }

  /**
   * @inheritDoc
   */
  public function evaluate($entity): bool {
    if (!$entity instanceof OrderInterface) {
      return FALSE;
    }

    $progress = $this->calculator->calculateForOrder($entity);
    return ($progress && !empty($progress['reached']));
  }

  /**
   * @inheritDoc
   */
  public function summary(): TranslatableMarkup {
    return $this->t('Free shipping when the configured threshold is reached.');
  }

}
