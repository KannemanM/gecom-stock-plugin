<?php
// Evitar acceso directo
if (!defined('ABSPATH')) exit;

/**
 * Crear menú principal en WordPress
 */
function gecom_add_admin_menu() {
    add_menu_page(
        'GECOM CREDENCIALES',      // Título de la página
        'GECOM CREDENCIALES',      // Texto del menú
        'manage_options',          // Capacidad requerida
        'gecom-credentials',       // Slug
        'gecom_credentials_page',  // Función que renderiza la página
        'dashicons-admin-network', // Icono
        60                         // Posición
    );
}
add_action('admin_menu', 'gecom_add_admin_menu');

/**
 * Registrar ajustes de API
 */
function gecom_register_settings() {
    register_setting('gecom_credentials_group', 'gecom_api_user');
    register_setting('gecom_credentials_group', 'gecom_api_pass');
}
add_action('admin_init', 'gecom_register_settings');

/**
 * Función que muestra la página de configuración de credenciales
 */
function gecom_credentials_page() {
    ?>
    <div class="wrap">
        <h1>GECOM Credenciales API</h1>
        <form method="post" action="options.php">
            <?php
            settings_fields('gecom_credentials_group');
            do_settings_sections('gecom_credentials_group');
            ?>
            <table class="form-table">
                <tr valign="top">
                    <th scope="row">Usuario API</th>
                    <td><input type="text" name="gecom_api_user" value="<?php echo esc_attr(get_option('gecom_api_user')); ?>" size="50" /></td>
                </tr>
                <tr valign="top">
                    <th scope="row">Clave API</th>
                    <td><input type="password" name="gecom_api_pass" value="<?php echo esc_attr(get_option('gecom_api_pass')); ?>" size="50" /></td>
                </tr>
            </table>
            <?php submit_button('Guardar credenciales'); ?>
        </form>
    </div>
    <?php
}
