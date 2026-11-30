# Addon Products at Checkout

A WordPress plugin that integrates optional WooCommerce products into the checkout experience. Store administrators can choose published products as addons, add descriptions, enable or disable them, and display selected addons in the checkout review, order details, and customer/admin emails.

## What This Plugin Does

- Adds a **WooCommerce > Addon Products** settings page.
- Loads all published WooCommerce products into the admin configuration table.
- Lets administrators add, remove, describe, and activate addon products.
- Displays active addons as toggle controls in the WooCommerce checkout.
- Stores customer selections in the WooCommerce session.
- Adds each selected addon to the checkout as a non-taxable cart fee.
- Displays selected addons in the order review and order details.
- Includes addon names and totals in plain-text and HTML WooCommerce emails.

## Requirements

- WordPress 5.6 or newer
- PHP 7.0 or newer
- WooCommerce 4.0 or newer

## Installation

1. Download or clone this repository.
2. Place the plugin folder in `wp-content/plugins/`.
3. Make sure `addon-products.php` is at the root of the plugin folder.
4. Activate **Addon Products at Checkout** from **WordPress Admin > Plugins**.
5. Open **WooCommerce > Addon Products** to configure the plugin.

The plugin checks whether WooCommerce is active before loading its components. In the WordPress admin, it can deactivate itself and show a notice when WooCommerce is missing.

## Configuration

1. Open **WooCommerce > Addon Products**.
2. Click **Add New Addon Product**.
3. Select a published WooCommerce product.
4. Enter an optional short description.
5. Keep **Active** checked to make the addon available during checkout.
6. Click **Save Changes**.

The admin table loads published WooCommerce products and uses AJAX to display the currently selected product price. Existing rows can be removed directly from the table.

## Checkout Behavior

1. Active, purchasable WooCommerce products appear below the checkout order notes.
2. The customer enables addons using a checkbox-style toggle.
3. JavaScript sends the selected product IDs to a WordPress AJAX endpoint.
4. The endpoint validates the nonce and stores the IDs in `selected_addon_products` in the WooCommerce session.
5. WooCommerce reloads the checkout so the cart calculation adds the selected addons as fees.

Deselecting all addons clears the stored selection. Removing the selection also updates the checkout and prevents stale addon fees from remaining in the cart calculation.

## Order and Email Behavior

Selected addons are used in three places:

- **Checkout review:** addon names and prices are inserted before the order total.
- **Order details:** addon names and totals are listed on the customer order-details page.
- **WooCommerce emails:** addon names and totals are added to both plain-text and HTML email output.

The plugin identifies addon order items by the `_addon_product` item meta key.

## Plugin Structure

```text
addon-products.php
includes/
├── class-addon-products-admin.php
├── class-addon-products-ajax.php
├── class-addon-products-checkout.php
└── class-addon-products-emails.php
assets/
├── css/
│   ├── addon-products.css
│   └── admin.css
└── js/
    ├── addon-products.js
    └── admin.js
```

## Code Overview

### `addon-products.php`

This is the plugin bootstrap file.

- Defines plugin metadata and the `Addon Products at Checkout` plugin name.
- Blocks direct file access with `ABSPATH`.
- Defines `ADDON_PRODUCTS_VERSION`, `ADDON_PRODUCTS_PLUGIN_DIR`, and `ADDON_PRODUCTS_PLUGIN_URL`.
- Checks whether WooCommerce is installed and active.
- Loads all class files on `plugins_loaded` when WooCommerce is available.
- Initializes the AJAX, admin, checkout, and email components.
- Loads the `addon-products` text domain for translations.

### `includes/class-addon-products-admin.php`

Handles the WordPress admin interface and settings.

- Adds **Addon Products** beneath the WooCommerce menu.
- Registers the `addon_products_options` option.
- Creates a settings section and table for addon products.
- Loads published WooCommerce products into dropdowns.
- Supports product descriptions and active/inactive status.
- Enqueues `assets/css/admin.css` and `assets/js/admin.js` only on the plugin settings page.
- Generates a WordPress nonce and confirmation/error text for JavaScript.

The settings are stored in this structure:

```php
addon_products_options = [
    'products' => [
        [
            'product_id' => 123,
            'description' => 'Optional description',
            'active' => 1,
        ],
    ],
];
```

### `includes/class-addon-products-checkout.php`

Handles addon display and checkout calculations.

- Registers the checkout addon section on `woocommerce_before_order_notes`.
- Updates the session from checkout review requests.
- Recalculates cart fees through `woocommerce_cart_calculate_fees`.
- Returns only purchasable products that are marked active.
- Uses `WC()->session->get('selected_addon_products', [])` to retain selections.
- Adds selected products as non-taxable fees with `WC_Cart::add_fee()`.
- Prevents duplicate product IDs from being added.
- Enqueues the checkout CSS and JavaScript.
- Generates the checkout nonce.
- Displays addon rows in the order review before the order total.

Cart fee behavior is separate from ordinary WooCommerce cart line items. The addon product itself is not added to the cart as a purchasable product in the normal checkout flow.

### `includes/class-addon-products-ajax.php`

Provides the plugin's AJAX handlers.

- `get_addon_product_price` loads a selected product price for the admin table.
- Verifies `addon-products-admin-nonce`.
- Requires the `manage_woocommerce` capability.
- Sanitizes and validates submitted product IDs.
- `update_addon_products_session` receives customer selections from checkout.
- Verifies `addon-products-nonce`.
- Converts IDs to positive integers, removes duplicates and empty values.
- Stores the final list in the WooCommerce session.
- Provides separate logged-in and logged-out AJAX registration where required.

### `includes/class-addon-products-emails.php`

Reads `_addon_product` order-item metadata and renders addon totals.

- `woocommerce_email_after_order_table` inserts addon content into WooCommerce emails.
- `woocommerce_order_details_after_order_table` inserts addon content into order details.
- Uses plain-text output when the WooCommerce email is plain text.
- Escapes addon names in HTML output.
- Uses `wc_price()` to format addon totals.

## Frontend Assets

### JavaScript

`assets/js/addon-products.js`:

- Finds checkbox changes inside `#addon-products-section`.
- Collects all checked addon product IDs.
- Blocks the checkout form briefly while updating.
- Posts the selection to `admin-ajax.php`.
- Triggers WooCommerce's `update_checkout` event after success.
- Logs AJAX errors in the browser console.

`assets/js/admin.js`:

- Adds a new addon row dynamically.
- Removes addon rows after confirmation.
- Requests current product prices when the dropdown changes.
- Initializes existing rows when the settings page loads.

### CSS

`assets/css/addon-products.css` styles the checkout addon section, toggle switches, addon descriptions, and order-review rows.

`assets/css/admin.css` styles the WordPress settings table and addon management controls.

## WordPress Hooks and Filters

### Actions

- `admin_init`
- `plugins_loaded`
- `admin_menu`
- `admin_enqueue_scripts`
- `wp_enqueue_scripts`
- `woocommerce_before_order_notes`
- `woocommerce_checkout_update_order_review`
- `woocommerce_review_order_before_order_total`
- `woocommerce_email_after_order_table`
- `woocommerce_order_details_after_order_table`
- `wp_ajax_get_addon_product_price`
- `wp_ajax_update_addon_products_session`
- `wp_ajax_nopriv_update_addon_products_session`

### Filters

- `woocommerce_cart_calculate_fees`
- WordPress settings API registration and sections

## Stored Data

| Data | Location | Purpose |
|---|---|---|
| `addon_products_options` | WordPress option | Stores configured addon products, descriptions, and active status |
| `selected_addon_products` | WooCommerce session | Stores the IDs selected during checkout |
| `_addon_product` | WooCommerce order item meta | Identifies addon order items |

## Development Notes

- Keep addon logic guarded by an active WooCommerce installation.
- Do not expose addon selection to unauthorised admin-only actions.
- Validate every product ID again before adding it to fees or order output.
- Continue to verify that configured products remain published and purchasable.
- Clear stale selections when checkout becomes empty or the customer deselects every addon.
- Prefer unique fee names or dedicated addon metadata if separate addon identification is needed.
- Test variable, grouped, out-of-stock, and free products before production use.
- Test logged-in and guest checkout paths.
- Test with a block or classic checkout theme because WooCommerce rendering can vary.

## Troubleshooting

### Addons do not appear

- Confirm WooCommerce is installed and active.
- Open **WooCommerce > Addon Products** and check that the row is active.
- Confirm the selected product is published and purchasable.
- Confirm the checkout template uses `woocommerce_before_order_notes`.

### Checkout total does not update

- Check browser console errors.
- Confirm `addon-products.js` loaded on the checkout page.
- Confirm the AJAX nonce is valid.
- Confirm a WooCommerce session is created for the visitor.
- Confirm `woocommerce_cart_calculate_fees` is recalculating fees.

### Addon is missing from emails or order details

- Confirm `_addon_product` exists on the order item.
- Confirm the order-item metadata is saved before email hooks run.
- Confirm the WooCommerce email template runs `woocommerce_email_after_order_table`.

## License

No license is currently specified in this repository. A license should be added before public redistribution or commercial use.
