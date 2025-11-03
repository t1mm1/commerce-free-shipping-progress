<?php

declare(strict_types=1);

namespace Drupal\commerce_free_shipping_progress\Service;

use Drupal\commerce_order\Entity\OrderInterface;
use Drupal\commerce_price\Price;
use CommerceGuys\Intl\Formatter\CurrencyFormatterInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\commerce_store\CurrentStoreInterface;

class ProgressCalculator {

  public function __construct(
    protected EntityTypeManagerInterface $entityTypeManager,
    protected AccountProxyInterface $currentUser,
    protected CurrentStoreInterface $currentStore,
    protected CurrencyFormatterInterface $currencyFormatter,
  ) {}

  public function getCurrentCart(): ?OrderInterface {
    $uid = (int) $this->currentUser->id();
    if ($uid === 0) {
      return NULL;
    }
    $store = $this->currentStore->getStore();
    if (!$store) {
      return NULL;
    }
    $storage = $this->entityTypeManager->getStorage('commerce_order');
    $carts = $storage->loadByProperties([
      'cart' => TRUE,
      'uid' => $uid,
      'store_id' => $store->id(),
    ]);
    if (!$carts) {
      return NULL;
    }
    usort($carts, static function (OrderInterface $a, OrderInterface $b) {
      return $b->getChangedTime() <=> $a->getChangedTime();
    });
    return $carts[0] ?? NULL;
  }

  /**
   * Прогресс по текущей корзине (используется в блоке).
   */
  public function getProgress(): ?array {
    $order = $this->getCurrentCart();
    if (!$order) {
      return NULL;
    }
    return $this->calculateForOrder($order);
  }

  /**
   * Прогресс по конкретному заказу (используется при расчёте доставки).
   */
  public function calculateForOrder(OrderInterface $order): ?array {
    $config = \Drupal::config('commerce_free_shipping_progress.settings');
    $thresholdAmount = (string) $config->get('threshold_amount');
    $thresholdCurrency = (string) $config->get('currency_code');
    $includeAdjustments = (bool) $config->get('include_order_level_adjustments');
    $roundUp = (bool) $config->get('round_up_remaining');
    $messageBelow = (string) $config->get('message_below');
    $messageReached = (string) $config->get('message_reached');

    if ($thresholdAmount === '' || $thresholdCurrency === '') {
      return NULL;
    }

    // Проверяем валюту заказа.
    $orderCurrency = $order->getTotalPrice()?->getCurrencyCode();
    if (!$orderCurrency) {
      $firstItem = $order->getItems()[0] ?? NULL;
      $orderCurrency = $firstItem?->getUnitPrice()?->getCurrencyCode();
    }
    if ($orderCurrency !== $thresholdCurrency) {
      return NULL;
    }

    $threshold = new Price($this->normalizeAmount($thresholdAmount), $thresholdCurrency);
    $current = $includeAdjustments
      ? ($order->getTotalPrice() ?? new Price('0.00', $thresholdCurrency))
      : $this->getItemsTotal($order, $thresholdCurrency);

    if ($current->getCurrencyCode() !== $thresholdCurrency) {
      return NULL;
    }

    $remaining = $threshold->subtract($current);
    if ($remaining->isNegative()) {
      $remaining = new Price('0.00', $thresholdCurrency);
    }

    if ($roundUp && !$remaining->isZero()) {
      $remaining = new Price($this->roundUpStringNumber($remaining->getNumber(), 2), $thresholdCurrency);
    }

    $reached = $remaining->isZero();

    $percent = 0.0;
    $thresholdFloat = (float) $threshold->getNumber();
    if ($thresholdFloat > 0.0) {
      $percent = min(100.0, max(0.0, ((float) $current->getNumber() / $thresholdFloat) * 100.0));
    }

    $formatted = [
      'threshold' => $this->formatPrice($threshold),
      'current' => $this->formatPrice($current),
      'remaining' => $this->formatPrice($remaining),
    ];

    $replacements = [
      '@remaining' => $formatted['remaining'],
      '@threshold' => $formatted['threshold'],
      '@current' => $formatted['current'],
      '@percent' => (string) round($percent),
    ];

    $message = $reached
      ? $messageReached
      : strtr($messageBelow, $replacements);

    return [
      'threshold' => $threshold,
      'current' => $current,
      'remaining' => $remaining,
      'reached' => $reached,
      'percent' => $percent,
      'message' => $message,
      'formatted' => $formatted,
    ];
  }

  protected function getItemsTotal(OrderInterface $order, string $currency): Price {
    $sum = new Price('0.00', $currency);
    foreach ($order->getItems() as $item) {
      $price = $item->getTotalPrice();
      if (!$price) {
        $unit = $item->getUnitPrice();
        if ($unit) {
          $qty = (string) $item->getQuantity();
          $price = $unit->multiply($qty);
        }
      }
      if ($price && $price->getCurrencyCode() === $currency) {
        $sum = $sum->add($price);
      }
    }
    return $sum;
  }

  protected function formatPrice(Price $price): string {
    return $this->currencyFormatter->format($price->getNumber(), $price->getCurrencyCode(), [
      'minimum_fraction_digits' => 2,
      'maximum_fraction_digits' => 2,
    ]);
  }

  protected function normalizeAmount(string $amount): string {
    return number_format((float) $amount, 2, '.', '');
  }

  protected function roundUpStringNumber(string $number, int $scale = 2): string {
    $factor = pow(10, $scale);
    $ceil = ceil(((float) $number) * $factor) / $factor;
    return number_format($ceil, $scale, '.', '');
  }

}
