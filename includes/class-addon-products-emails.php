<?php
if (!defined('ABSPATH')) {
    exit;
}

class Addon_Products_Emails {

     public static function init() {
        add_action('woocommerce_email_after_order_table', array(__CLASS__, 'add_addon_products_to_emails'), 10, 4);
        add_action('woocommerce_order_details_after_order_table', array(__CLASS__, 'add_addon_products_to_order_details'), 10, 1);
    }

    public static function get_addon_products_from_order($order) {
        $addon_products = array();
        
        foreach ($order->get_items() as $item_id => $item) {
            if ($item->get_meta('_addon_product')) {
                $addon_products[] = array(
                    'name' => $item->get_name(),
                    'price' => $item->get_total(),
                    'quantity' => $item->get_quantity()
                );
            }
        }
        
        return $addon_products;
    }

    public static function add_addon_products_to_emails($order, $sent_to_admin, $plain_text, $email) {
        $addon_products = self::get_addon_products_from_order($order);
        
        if (empty($addon_products)) {
            return;
        }
        
        if ($plain_text) {
            echo "\n\n" . __('Optional Addons:', 'addon-products') . "\n";
            foreach ($addon_products as $product) {
                echo '- ' . $product['name'] . ' (' . wc_price($product['price']) . ')' . "\n";
            }
        } else {
            ?>
            <h2><?php _e('Optional Addons', 'addon-products'); ?></h2>
            <table class="td" cellspacing="0" cellpadding="6" style="width: 100%;" border="1">
                <thead>
                    <tr>
                        <th class="td" scope="col" style="text-align:left;"><?php _e('Product', 'addon-products'); ?></th>
                        <th class="td" scope="col" style="text-align:left;"><?php _e('Price', 'addon-products'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($addon_products as $product) : ?>
                        <tr class="addon-product">
                            <td class="td" style="text-align:left;"><?php echo esc_html($product['name']); ?></td>
                            <td class="td" style="text-align:left;"><?php echo wc_price($product['price']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php
        }
    }

    public static function add_addon_products_to_order_details($order) {
        $addon_products = self::get_addon_products_from_order($order);
        
        if (empty($addon_products)) {
            return;
        }
        
        ?>
        <h2><?php _e('Optional Addons', 'addon-products'); ?></h2>
        <table class="woocommerce-table woocommerce-table--order-details shop_table order_details">
            <thead>
                <tr>
                    <th class="woocommerce-table__product-name product-name"><?php _e('Product', 'addon-products'); ?></th>
                    <th class="woocommerce-table__product-table product-total"><?php _e('Total', 'addon-products'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($addon_products as $product) : ?>
                    <tr>
                        <td><?php echo esc_html($product['name']); ?></td>
                        <td><?php echo wc_price($product['price']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php
    }
}