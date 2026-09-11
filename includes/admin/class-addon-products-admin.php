<?php
if (!defined('ABSPATH')) {
    exit;
}




class Addon_Products_Admin {
      

      public static function init() {
        add_action('admin_menu', [__CLASS__, 'add_admin_menu']);
        add_action('admin_init', [__CLASS__, 'register_settings']);
        add_action('admin_enqueue_scripts', [__CLASS__, 'enqueue_admin_scripts']);
    }

    public static function enqueue_admin_scripts($hook) {
        if ($hook !== 'woocommerce_page_addon-products') return;
        
        wp_enqueue_style(
            'addon-products-admin',
            ADDON_PRODUCTS_PLUGIN_URL . 'assets/css/admin.css',
            [],
            ADDON_PRODUCTS_VERSION
        );

        wp_enqueue_script(
            'addon-products-admin',
            ADDON_PRODUCTS_PLUGIN_URL . 'assets/js/admin.js',
            ['jquery'],
            ADDON_PRODUCTS_VERSION,
            true
        );

        wp_localize_script(
            'addon-products-admin',
            'addonProductsAdmin',
            [
                'ajaxurl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('addon-products-admin-nonce'),
                'confirmRemove' => __('Are you sure you want to remove this addon product?', 'addon-products'),
                'i18n' => [
                    'errorLoadingPrice' => __('Error loading price', 'addon-products')
                ]
            ]
        );
    }

    public static function add_admin_menu() {
        add_submenu_page(
            'woocommerce',
            __('Addon Products', 'addon-products'),
            __('Addon Products', 'addon-products'),
            'manage_options',
            'addon-products',
            array(__CLASS__, 'admin_page_content')
        );
    }

    public static function register_settings() {
        register_setting('addon_products_settings', 'addon_products_options');

        add_settings_section(
            'addon_products_main',
            __('Addon Products Settings', 'addon-products'),
            array(__CLASS__, 'section_callback'),
            'addon-products'
        );

        add_settings_field(
            'addon_products_list',
            __('Addon Products', 'addon-products'),
            array(__CLASS__, 'products_list_callback'),
            'addon-products',
            'addon_products_main'
        );
    }

    public static function section_callback() {
        echo '<p>' . __('Add products that will appear as optional addons during checkout.', 'addon-products') . '</p>';
    }

    public static function products_list_callback() {
        $options = get_option('addon_products_options', array());
        $products = isset($options['products']) ? $options['products'] : array();
        
        // Get all WooCommerce products
        $all_products = wc_get_products(array('status' => 'publish', 'limit' => -1));
        ?>
        <div class="addon-products-container">
            <table class="widefat" id="addon-products-table">
                <thead>
                    <tr>
                        <th><?php _e('Product', 'addon-products'); ?></th>
                        <th><?php _e('Price', 'addon-products'); ?></th>
                        <th><?php _e('Description', 'addon-products'); ?></th>
                        <th><?php _e('Active', 'addon-products'); ?></th>
                        <th><?php _e('Actions', 'addon-products'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($products)) : ?>
                        <?php foreach ($products as $index => $product) : ?>
                            <?php $wc_product = wc_get_product($product['product_id']); ?>
                            <?php if ($wc_product) : ?>
                                <tr>
                                    <td>
                                        <select name="addon_products_options[products][<?php echo $index; ?>][product_id]" class="addon-product-select">
                                            <?php foreach ($all_products as $p) : ?>
                                                <option value="<?php echo $p->get_id(); ?>" <?php selected($p->get_id(), $product['product_id']); ?>>
                                                    <?php echo $p->get_name(); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td><?php echo wc_price($wc_product->get_price()); ?></td>
                                    <td>
                                        <input type="text" name="addon_products_options[products][<?php echo $index; ?>][description]" 
                                               value="<?php echo esc_attr($product['description']); ?>" 
                                               placeholder="<?php esc_attr_e('Short description', 'addon-products'); ?>" class="regular-text">
                                    </td>
                                    <td>
                                        <input type="checkbox" name="addon_products_options[products][<?php echo $index; ?>][active]" 
                                               value="1" <?php checked(isset($product['active']) ? $product['active'] : 1, 1); ?>>
                                    </td>
                                    <td>
                                        <button type="button" class="button remove-addon-product"><?php _e('Remove', 'addon-products'); ?></button>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="5">
                            <button type="button" id="add-new-addon-product" class="button"><?php _e('Add New Addon Product', 'addon-products'); ?></button>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <script type="text/html" id="tmpl-addon-product-row">
            <tr>
                <td>
                    <select name="addon_products_options[products][{{data.index}}][product_id]" class="addon-product-select">
                        <?php foreach ($all_products as $p) : ?>
                            <option value="<?php echo $p->get_id(); ?>"><?php echo $p->get_name(); ?></option>
                        <?php endforeach; ?>
                    </select>
                </td>
                <td class="price-column"></td>
                <td>
                    <input type="text" name="addon_products_options[products][{{data.index}}][description]" 
                           value="" placeholder="<?php esc_attr_e('Short description', 'addon-products'); ?>" class="regular-text">
                </td>
                <td>
                    <input type="checkbox" name="addon_products_options[products][{{data.index}}][active]" value="1" checked>
                </td>
                <td>
                    <button type="button" class="button remove-addon-product"><?php _e('Remove', 'addon-products'); ?></button>
                </td>
            </tr>
        </script>
        <?php
    }

    public static function admin_page_content() {
        ?>
        <div class="wrap">
            <h1><?php _e('Addon Products Settings', 'addon-products'); ?></h1>
            <form method="post" action="options.php">
                <?php
                settings_fields('addon_products_settings');
                do_settings_sections('addon-products');
                submit_button();
                ?>
            </form>
        </div>
        <?php
    }
}