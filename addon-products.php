<?php
/**
 * Plugin Name: Addon Products at Checkout
 * Description: Add optional addon products to the checkout page
 * Version: 1.0
 * Author: Zaman
 * Requires at least: 5.6
 * Requires PHP: 7.0
 * WC requires at least: 4.0
 * WC tested up to: 7.0
 */

defined('ABSPATH') || exit;

// Define plugin constants
define('ADDON_PRODUCTS_VERSION', '1.0');
define('ADDON_PRODUCTS_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('ADDON_PRODUCTS_PLUGIN_URL', plugin_dir_url(__FILE__));

// Check WooCommerce is active
add_action('admin_init', function() {
    if (is_admin() && current_user_can('activate_plugins') && !is_plugin_active('woocommerce/woocommerce.php')) {
        add_action('admin_notices', function() {
            echo '<div class="error"><p>';
            echo __('Addon Products requires WooCommerce to be installed and active!', 'addon-products');
            echo '</p></div>';
        });
        deactivate_plugins(plugin_basename(__FILE__)); 
        if (isset($_GET['activate'])) unset($_GET['activate']);
    }
});

// Load plugin classes
add_action('plugins_loaded', function() {
    if (!class_exists('WooCommerce')) return;
    
    $files = [
        'includes/class-addon-products-ajax.php',
        'includes/class-addon-products-checkout.php',
        'includes/admin/class-addon-products-admin.php',
        'includes/class-addon-products-emails.php'
    ];
    
    foreach ($files as $file) {
        if (file_exists(ADDON_PRODUCTS_PLUGIN_DIR . $file)) {
            require_once ADDON_PRODUCTS_PLUGIN_DIR . $file;
        }
    }
    
    // Initialize components
    Addon_Products_Ajax::init();
    Addon_Products_Admin::init();
    Addon_Products_Checkout::init();
    Addon_Products_Emails::init();
    
    // Load text domain
    load_plugin_textdomain('addon-products', false, dirname(plugin_basename(__FILE__)) . '/languages/');
});