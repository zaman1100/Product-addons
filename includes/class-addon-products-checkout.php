<?php
if (!defined('ABSPATH')) {
    exit;
}

class Addon_Products_Checkout {

      public static function init() {
        add_action('woocommerce_before_order_notes', [__CLASS__, 'add_addon_products_section']);
        add_action('woocommerce_checkout_update_order_review', [__CLASS__, 'update_addon_products_session']);
        add_filter('woocommerce_cart_calculate_fees', [__CLASS__, 'add_addon_fees']);
        add_action('wp_enqueue_scripts', [__CLASS__, 'enqueue_scripts']);
        add_action('woocommerce_review_order_before_order_total', [__CLASS__, 'display_addons_in_order_review']);
    }

    public static function add_addon_fees($cart) {
            if (is_admin() && !defined('DOING_AJAX')) {
                return;
            }

            // First remove ALL existing addon fees
            $fees = $cart->get_fees();
            $new_fees = [];
            
            foreach ($fees as $fee) {
                // Keep only non-addon fees (assuming addons start with specific prefix)
                if (strpos($fee->name, 'Gift Wrap') === false) {
                    $new_fees[] = $fee;
                }
            }
            
            $cart->fees_api()->set_fees($new_fees);

            // Now add current addons
            $selected_addons = WC()->session->get('selected_addon_products', []);
            $added_products = []; // Track already added products
            
            foreach ($selected_addons as $product_id) {
                if (in_array($product_id, $added_products)) {
                    continue; // Skip duplicates
                }
                
                $product = wc_get_product($product_id);
                if ($product) {
                    $cart->add_fee(
                        $product->get_name(),
                        $product->get_price(),
                        false, // Not taxable
                        '' // No tax class
                    );
                    $added_products[] = $product_id;
                }
            }
    }

    public static function display_addons_in_order_review() {
        $selected_addons = WC()->session->get('selected_addon_products', array());
        
        if (empty($selected_addons)) {
            return;
        }

        $options = get_option('addon_products_options', array());
        $products = isset($options['products']) ? $options['products'] : array();
        
        foreach ($selected_addons as $product_id) {
            $wc_product = wc_get_product($product_id);
            if ($wc_product) {
                echo '<tr class="addon-product">';
                echo '<th>' . esc_html($wc_product->get_name()) . '</th>';
                echo '<td>' . wc_price($wc_product->get_price()) . '</td>';
                echo '</tr>';
            }
        }
    }

    public static function enqueue_scripts() {
        if (is_checkout()) {
            wp_enqueue_style('addon-products', ADDON_PRODUCTS_PLUGIN_URL . 'assets/css/addon-products.css');
            wp_enqueue_script('addon-products', ADDON_PRODUCTS_PLUGIN_URL . 'assets/js/addon-products.js', array('jquery'), '1.0', true);
            
            wp_localize_script('addon-products', 'addonProductsData', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('addon-products-nonce')
            ));
        }
    }

    public static function get_active_addon_products() {
        $options = get_option('addon_products_options', array());
        $products = isset($options['products']) ? $options['products'] : array();
        
        $active_products = array();
        
        foreach ($products as $product) {
            if (isset($product['active']) && $product['active']) {
                $wc_product = wc_get_product($product['product_id']);
                if ($wc_product && $wc_product->is_purchasable()) {
                    $active_products[] = array(
                        'product_id' => $product['product_id'],
                        'name' => $wc_product->get_name(),
                        'price' => $wc_product->get_price(),
                        'description' => isset($product['description']) ? $product['description'] : '',
                        'product_object' => $wc_product
                    );
                }
            }
        }
        
        return $active_products;
    }

    public static function add_addon_products_section($checkout) {
        $active_products = self::get_active_addon_products();
        
        if (empty($active_products)) {
            return;
        }
        
        $selected_addons = WC()->session->get('selected_addon_products', array());
        ?>
        <div id="addon-products-section">
            <h3><?php _e('Optional Addons', 'addon-products'); ?></h3>
            <p><?php _e('Enhance your order with these optional addons:', 'addon-products'); ?></p>
            
            <div class="addon-products-list">
                <?php foreach ($active_products as $product) : ?>
                    <div class="addon-product-item">
                        <label class="addon-product-toggle">
                            <input type="checkbox" 
                                   name="addon_products[]" 
                                   value="<?php echo esc_attr($product['product_id']); ?>" 
                                   <?php checked(in_array($product['product_id'], $selected_addons)); ?>
                                   data-price="<?php echo esc_attr($product['price']); ?>">
                            <span class="toggle-switch"></span>
                            <span class="toggle-label">
                                <strong><?php echo esc_html($product['name']); ?></strong> - <?php echo wc_price($product['price']); ?>
                                <?php if (!empty($product['description'])) : ?>
                                    <span class="addon-product-desc"><?php echo esc_html($product['description']); ?></span>
                                <?php endif; ?>
                            </span>
                        </label>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
    }

public static function update_addon_products_session($post_data) {
    parse_str($post_data, $data);
    $selected_addons = isset($data['addon_products']) ? $data['addon_products'] : [];
    
    // Ensure unique product IDs and convert to integers
    $selected_addons = array_unique(array_map('intval', $selected_addons));
    WC()->session->set('selected_addon_products', $selected_addons);
}


public static function add_addon_products_to_order($item, $cart_item_key, $values, $order) {
        $selected_addons = WC()->session->get('selected_addon_products', array());
        
        if (!empty($selected_addons)) {
            $options = get_option('addon_products_options', array());
            $products = isset($options['products']) ? $options['products'] : array();
            
            foreach ($selected_addons as $product_id) {
                $wc_product = wc_get_product($product_id);
                if ($wc_product) {
                    $item = new WC_Order_Item_Product();
                    $item->set_props(array(
                        'product' => $wc_product,
                        'quantity' => 1,
                        'subtotal' => $wc_product->get_price(),
                        'total' => $wc_product->get_price(),
                    ));
                    $item->set_name($wc_product->get_name());
                    
                    // Add as a fee instead of a product if you prefer
                    // $order->add_fee(__('Addon: ', 'addon-products') . $wc_product->get_name(), $wc_product->get_price());
                    
                    $order->add_item($item);
                }
            }
        }
    }
}