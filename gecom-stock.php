<?php
// Evitar acceso directo
if (!defined('ABSPATH')) exit;

/**
 * Función que consulta el stock de un producto desde GECOM
 */
function gecom_get_stock($product_name) {
    $user = get_option('gecom_api_user', '');
    $pass = get_option('gecom_api_pass', '');

    if (empty($user) || empty($pass)) {
        return "(API no configurada)";
    }

    $url = "https://api.pclab.ar/gecom/comercial/existencias/" . urlencode($product_name);

    $response = wp_remote_get($url, array(
        'headers' => array(
            'Authorization' => 'Basic ' . base64_encode($user . ':' . $pass)
        ),
        'timeout' => 15
    ));

    if (is_wp_error($response)) {
        return "(Error de conexión)";
    }

    $body = wp_remote_retrieve_body($response);
    $data = json_decode($body, true);

    if (isset($data['cantidad'])) {
        return '<span id="gecom-stock-text">Cantidad en stock:</span> <span id="gecom-stock-number">' . intval($data['cantidad']) . '</span>';
    } elseif (isset($data['error'])) {
        return '<span id="gecom-stock-error">(Producto no existe)</span>';
    } else {
        return '<span id="gecom-stock-unavailable">(Stock no disponible)</span>';
    }
}

/**
 * Shortcode [gecom_stock]
 * Muestra el stock del producto actual en WooCommerce
 */
function gecom_stock_shortcode($atts) {
    global $product;

    if (!$product) return '';

    $product_name = $product->get_name();
    $stock = gecom_get_stock($product_name);

    // Renderiza HTML seguro en lugar de escapar
    return wp_kses_post('<span class="gecom-stock">' . $stock . '</span>');
}
add_shortcode('gecom_stock', 'gecom_stock_shortcode');

/**
 * Función para mostrar stock directamente en la página de producto
 * Opcional: se puede enganchar a cualquier hook de WooCommerce
 */
function gecom_display_stock_on_product_page() {
    global $product;

    if (!$product) return;

    $product_name = $product->get_name();
    $stock = gecom_get_stock($product_name);

    // Renderiza HTML seguro en lugar de escapar
    echo wp_kses_post('<p><strong>Stock disponible:</strong> <span class="gecom-stock">' . $stock . '</span></p>');
}
// Ejemplo de hook en WooCommerce: mostrar después del precio
// add_action('woocommerce_single_product_summary', 'gecom_display_stock_on_product_page', 25);
