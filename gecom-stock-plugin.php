<?php
/**
 * Plugin Name: GECOM Stock Plugin
 * Description: Consulta stock desde GECOM y permite gestionar credenciales de API.
 * Version: 1.7.1
 * Author: Martin Kanneman
 */

// Evitar acceso directo
if (!defined('ABSPATH')) exit;

// Cargar archivo de credenciales
require_once plugin_dir_path(__FILE__) . 'gecom-credentials.php';

// Cargar archivo de funciones de stock
require_once plugin_dir_path(__FILE__) . 'gecom-stock.php';

// Cargar archivo de verificación de stock
require_once plugin_dir_path(__FILE__) . 'gecom-stock-verify.php';

function gecom_check_woocommerce() {
    if (!class_exists('WooCommerce')) {
        echo '<div class="notice notice-warning"><p>GECOM Stock Plugin requiere WooCommerce activo.</p></div>';
    }
}
add_action('admin_notices', 'gecom_check_woocommerce');
