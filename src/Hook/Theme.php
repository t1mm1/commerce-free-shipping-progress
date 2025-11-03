<?php

namespace Drupal\commerce_free_shipping_progress\Hook;

use Drupal\Core\Hook\Attribute\Hook;

/**
 * Hook implementations.
 */
class Theme {

  /**
   * Implements hook_theme().
   */
  #[Hook('theme')]
  public function theme($existing, $type, $theme, $path): array {
    return [
      'commerce_free_shipping_progress_block' => [
        'variables' => [
          'reached' => FALSE,
          'percent' => 0,
          'message' => '',
          'formatted' => [
            'threshold' => '',
            'current' => '',
            'remaining' => '',
          ],
        ],
        'template' => 'commerce-free-shipping-progress-block',
        'attached' => [
          'library' => [
            'commerce-free-shipping-progress/progress-line',
          ]
        ]
      ],
    ];
  }

}
