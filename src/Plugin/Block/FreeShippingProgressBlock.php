<?php

declare(strict_types=1);

namespace Drupal\commerce_free_shipping_progress\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\commerce_free_shipping_progress\Service\ProgressCalculator;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides a "Free shipping progress" block.
 *
 * @Block(
 *   id = "commerce_free_shipping_progress_block",
 *   admin_label = @Translation("Free shipping progress"),
 *   category = @Translation("Commerce")
 * )
 */
class FreeShippingProgressBlock extends BlockBase implements ContainerFactoryPluginInterface {

  /**
   * @inheritDoc
   */
  public function __construct(array $configuration, $plugin_id, $plugin_definition, protected ProgressCalculator $calculator) {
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
  public function build(): array {
    $progress = $this->calculator->getProgress();
    if (!$progress) {
      return [
        '#cache' => ['max-age' => 0],
      ];
    }

    return [
      '#theme' => 'commerce_free_shipping_progress_block',
      '#reached' => $progress['reached'],
      '#percent' => $progress['percent'],
      '#message' => $progress['message'],
      '#formatted' => $progress['formatted'],
      '#attached' => [
        'library' => [
          'commerce_free_shipping_progress/progress',
        ],
      ],
      '#cache' => [
        'max-age' => 0,
      ],
    ];
  }

}
