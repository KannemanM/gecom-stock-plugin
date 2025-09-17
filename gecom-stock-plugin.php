<?php
/**
 * Plugin Name: GECOM Stock Plugin
 * Description: Consulta stock desde GECOM y permite gestionar credenciales de API.
 * Version: 1.3
 * Author: Martin Kanneman
 */

// Evitar acceso directo
if (!defined('ABSPATH')) exit;

// Cargar archivo de credenciales
require_once plugin_dir_path(__FILE__) . 'gecom-credentials.php';

// Cargar archivo de funciones de stock
require_once plugin_dir_path(__FILE__) . 'gecom-stock.php';
