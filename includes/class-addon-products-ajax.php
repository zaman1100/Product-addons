<?php
if (!defined('ABSPATH')) exit;

class Addon_Products_Ajax {
   public static function init() {
    add_action('wp_ajax_get_addon_product_price', [__CLASS__, 'get_product_price']);
    add_action('wp_ajax_update_addon_products_session', [__CLASS__, 'update_session']); // Add this line
    add_action('wp_ajax_nopriv_update_addon_products_session', [__CLASS__, 'update_session']); // For logged-out users
}

    public static function get_product_price() {
        check_ajax_referer('addon-products-admin-nonce', 'security');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error(__('Permission denied', 'addon-products'));
        }
        
        $product_id = isset($_POST['product_id']) ? absint($_POST['product_id']) : 0;
        
        if ($product_id) {
            $product = wc_get_product($product_id);
            if ($product) {
                wp_send_json_success([
                    'price' => wc_price($product->get_price())
                ]);
                return;
            }
        }
        
        wp_send_json_error(__('Invalid product', 'addon-products'));
    }
    
public static function update_session() {
    check_ajax_referer('addon-products-nonce', 'nonce');

    if (!isset($_POST['addon_products'])) {
        wp_send_json_error('No addon products received');
    }

    $selected_addons = array_unique(array_map('intval', (array)$_POST['addon_products']));
    WC()->session->set('selected_addon_products', $selected_addons);
    
    wp_send_json_success('Session updated');
}
    
}

