jQuery(document).ready(function($) {
    var processingAddonUpdate = false;

        $('#addon-products-section').on('change', 'input[name="addon_products[]"]', function() {
            if (processingAddonUpdate) return;
            processingAddonUpdate = true;
            
            var $form = $('form.woocommerce-checkout');
            var selectedAddons = [];
            
            $('#addon-products-section input[name="addon_products[]"]:checked').each(function() {
                var productId = $(this).val();
                if (selectedAddons.indexOf(productId) === -1) {
                    selectedAddons.push(productId);
                }
            });

            $form.block({message: null, overlayCSS: {background: '#fff', opacity: 0.6}});

            $.ajax({
                type: 'POST',
                url: addonProductsData.ajax_url,
                data: {
                    action: 'update_addon_products_session',
                    addon_products: selectedAddons,
                    nonce: addonProductsData.nonce
                },
                success: function() {
                    $('body').trigger('update_checkout');
                },
                complete: function() {
                    $form.unblock();
                    processingAddonUpdate = false;
                },
                error: function(xhr, status, error) {
                    console.error('Error:', error);
                    processingAddonUpdate = false;
                }
            });
        });
});