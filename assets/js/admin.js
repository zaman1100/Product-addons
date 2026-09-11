jQuery(function($) {
    // Add new product row
    $('#add-new-addon-product').on('click', function(e) {
        e.preventDefault();
        var $tbody = $('#addon-products-table tbody');
        var index = $tbody.find('tr').length;
        var rowHtml = $('#tmpl-addon-product-row').html().replace(/\{\{data\.index\}\}/g, index);
        $tbody.append(rowHtml);
        initProductSelect($tbody.find('tr:last-child .addon-product-select'));
    });

    // Remove product row
    $(document).on('click', '.remove-addon-product', function() {
        if (confirm(addonProductsAdmin.confirmRemove)) {
            $(this).closest('tr').remove();
        }
    });

    // Initialize product selects
    function initProductSelect($select) {
        $select.on('change', function() {
            var $row = $(this).closest('tr');
            $row.find('.price-column').html('<span class="spinner is-active"></span>');
            
            $.post(addonProductsAdmin.ajaxurl, {
                action: 'get_addon_product_price',
                product_id: $(this).val(),
                security: addonProductsAdmin.nonce
            }, function(response) {
                $row.find('.price-column').html(
                    response.success ? response.data.price : addonProductsAdmin.i18n.errorLoadingPrice
                );
            }).fail(function() {
                $row.find('.price-column').html(addonProductsAdmin.i18n.errorLoadingPrice);
            });
        }).trigger('change');
    }

    // Initialize existing selects
    $('.addon-product-select').each(function() {
        initProductSelect($(this));
    });
});