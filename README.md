# Commerce Free Shipping Progress
A lightweight Drupal 11 module for Drupal Commerce that provides a block showing customers their progress toward a store-defined free shipping threshold. The actual free-shipping eligibility is enforced via a Commerce Promotion automatically created by the module.

## Key features
- Free Shipping Progress block that displays:
  - Remaining amount to reach free shipping
  - A success message when the threshold is reached
  - Live updates as the cart changes
- Threshold configured via an admin settings form; stored and displayed in the store’s default currency
- Automatic Commerce Promotion:
  - Created on module install and removed on uninstall
  - Drives actual free-shipping application; the block is purely informational
- Calculation options:
  - Rounds remaining amount up
  - Optional inclusion of taxes (product-level) and additional fees/adjustments in the progress calculation
- Customizable messaging:
  - “Get free shipping” text showing the missing amount
  - “Free shipping unlocked” text when the threshold is met



