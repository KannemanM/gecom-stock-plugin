<?php
if (!defined('ABSPATH')) exit;

function gecom_get_stock_data($product_name, $deposito = 4, $force = false) {
    $result = array(
        'sku' => $product_name,
        'stock' => null,
        'http_code' => null,
        'status' => 'error',
        'message' => '',
    );

    if (empty($product_name)) {
        $result['status'] = 'no_sku';
        $result['message'] = 'Producto sin SKU';
        return $result;
    }

    if (!$force) {
        $cache_key = 'gecom_stock_' . md5($product_name);
        $cached = get_transient($cache_key);
        if ($cached !== false && is_array($cached) && isset($cached['stock'])) {
            $result['stock'] = intval($cached['stock']);
            $result['http_code'] = 200;
            $result['status'] = 'ok';
            $result['time'] = $cached['time'];
            return $result;
        }
    }

    $user = get_option('gecom_api_user', '');
    $pass = gecom_get_api_pass();

    if (empty($user) || empty($pass)) {
        $result['status'] = 'api_not_configured';
        $result['message'] = 'API no configurada';
        return $result;
    }

    $url = "https://api.pclabsa.ar/gecom/gestion/existencias/" . urlencode($product_name) . "?deposito=" . intval($deposito);

    $response = wp_remote_get($url, array(
        'headers' => array(
            'Authorization' => 'Basic ' . base64_encode($user . ':' . $pass)
        ),
        'timeout' => 15
    ));

    if (is_wp_error($response)) {
        $result['status'] = 'connection_error';
        $result['message'] = 'Error de conexión';
        $result['http_code'] = 0;
        return $result;
    }

    $status = wp_remote_retrieve_response_code($response);
    $body = wp_remote_retrieve_body($response);
    $data = json_decode($body, true);
    $result['http_code'] = $status;

    if ($status === 401 || $status === 403) {
        $result['status'] = 'auth_error';
        $result['message'] = 'Error de autenticación';
        return $result;
    }

    if ($status === 404) {
        $result['status'] = 'not_found';
        $result['message'] = 'Producto no encontrado';
        return $result;
    }

    if ($status >= 500) {
        $result['status'] = 'server_error';
        $result['message'] = 'Servicio no disponible temporalmente';
        return $result;
    }

    if (isset($data['cantidad'])) {
        $stock = intval($data['cantidad']);
        $result['stock'] = $stock;
        $result['status'] = $stock > 0 ? 'ok' : 'zero_stock';

        if (!$force) {
            $cache_key = 'gecom_stock_' . md5($product_name);
            set_transient($cache_key, array('stock' => $stock, 'time' => time()), 5 * MINUTE_IN_SECONDS);
        }

        return $result;
    }

    if (isset($data['error'])) {
        $result['status'] = 'api_error';
        $result['message'] = isset($data['message']) ? $data['message'] : 'Producto no existe';
        return $result;
    }

    $result['status'] = 'unavailable';
    $result['message'] = 'Stock no disponible';
    return $result;
}

function gecom_get_stock($product_name) {
    $data = gecom_get_stock_data($product_name);

    switch ($data['status']) {
        case 'no_sku':
            return '(Producto sin SKU)';
        case 'api_not_configured':
            return '(API no configurada)';
        case 'connection_error':
            return '(Error de conexión)';
        case 'auth_error':
            return '<span id="gecom-stock-error">(Error de autenticación)</span>';
        case 'not_found':
            return '<span id="gecom-stock-error">(Producto no encontrado)</span>';
        case 'server_error':
            return '<span id="gecom-stock-error">(Servicio no disponible temporalmente)</span>';
        case 'api_error':
            return '<span id="gecom-stock-error">' . esc_html($data['message']) . '</span>';
        case 'ok':
        case 'zero_stock':
            $stock_text = intval($data['stock']);
            $timestamp = isset($data['time']) ? $data['time'] : time();
            $time_diff = human_time_diff($timestamp);
            return '<span id="gecom-stock-text">Cantidad en stock:</span> <span id="gecom-stock-number">' . $stock_text . '</span> <span class="gecom-stock-updated">(actualizado hace ' . $time_diff . ')</span>';
        default:
            return '<span id="gecom-stock-unavailable">(Stock no disponible)</span>';
    }
}

function gecom_user_can_see_stock() {
    $allowed_roles = get_option('gecom_stock_visible_roles', array());
    if (empty($allowed_roles) || !is_array($allowed_roles)) {
        return true;
    }
    $user = wp_get_current_user();
    if (!is_user_logged_in()) return false;
    foreach ((array) $user->roles as $role) {
        if (in_array($role, $allowed_roles)) {
            return true;
        }
    }
    return false;
}

function gecom_stock_shortcode($atts) {
    if (!gecom_user_can_see_stock()) return '';

    $atts = shortcode_atts(array('producto' => ''), $atts, 'gecom_stock');

    if (!empty($atts['producto'])) {
        $product_name = $atts['producto'];
    } else {
        global $product;
        if (!$product) return '';
        $product_name = $product->get_sku();
    }

    $stock = gecom_get_stock($product_name);

    return wp_kses_post('<span class="gecom-stock">' . $stock . '</span>');
}
add_shortcode('gecom_stock', 'gecom_stock_shortcode');

function gecom_display_stock_on_product_page() {
    if (!gecom_user_can_see_stock()) return;

    global $product;

    if (!$product) return;

    $product_name = $product->get_sku();
    $stock = gecom_get_stock($product_name);

    echo wp_kses_post('<p><strong>Stock disponible:</strong> <span class="gecom-stock">' . $stock . '</span></p>');
}
