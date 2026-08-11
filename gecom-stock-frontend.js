jQuery(function($) {
    var placeholder = 'Selecciona una variación para ver el stock';

    function getStockContainer(productId) {
        return $('.gecom-variable-stock[data-product-id="' + productId + '"]');
    }

    function loadVariationStock(productId, sku) {
        var $container = getStockContainer(productId);
        if (!$container.length) return;

        $container.html('Consultando stock...');

        $.post(gecomStockAjax.url, {
            action: 'gecom_variation_stock',
            nonce: gecomStockAjax.nonce,
            sku: sku
        }, function(resp) {
            if (!$container.length) return;
            if (resp.success) {
                $container.html(resp.data);
            } else {
                $container.html(resp.data || '(Stock no disponible)');
            }
        }).fail(function() {
            if ($container.length) {
                $container.html('(Error de conexión)');
            }
        });
    }

    $('form.variations_form').on('found_variation', function(event, variation) {
        var $form = $(this);
        var productId = $form.data('product_id');
        if (!productId) return;

        var $container = getStockContainer(productId);
        if (!$container.length) return;

        var sku = variation.sku || '';
        if (!sku) {
            $container.html('(Producto sin SKU)');
            return;
        }
        loadVariationStock(productId, sku);
    });

    $('form.variations_form').on('reset_data', function(event) {
        var productId = $(this).data('product_id');
        if (!productId) return;
        getStockContainer(productId).html(placeholder);
    });
});
