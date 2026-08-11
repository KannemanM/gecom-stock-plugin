<?php
if (!defined('ABSPATH')) exit;

define('GECOM_ENCRYPT_METHOD', 'AES-256-CBC');

function gecom_encrypt($plaintext) {
    if (empty($plaintext)) return '';
    $key = defined('SECURE_AUTH_KEY') ? SECURE_AUTH_KEY : wp_salt('secure_auth');
    $key = substr(hash('sha256', $key, true), 0, 32);
    $iv_length = openssl_cipher_iv_length(GECOM_ENCRYPT_METHOD);
    $iv = openssl_random_pseudo_bytes($iv_length);
    $ciphertext = openssl_encrypt($plaintext, GECOM_ENCRYPT_METHOD, $key, OPENSSL_RAW_DATA, $iv);
    return base64_encode($iv . $ciphertext);
}

function gecom_decrypt($ciphertext_b64) {
    if (empty($ciphertext_b64)) return '';
    $key = defined('SECURE_AUTH_KEY') ? SECURE_AUTH_KEY : wp_salt('secure_auth');
    $key = substr(hash('sha256', $key, true), 0, 32);
    $data = base64_decode($ciphertext_b64, true);
    if ($data === false) return '';
    $iv_length = openssl_cipher_iv_length(GECOM_ENCRYPT_METHOD);
    $iv = substr($data, 0, $iv_length);
    $ciphertext = substr($data, $iv_length);
    return openssl_decrypt($ciphertext, GECOM_ENCRYPT_METHOD, $key, OPENSSL_RAW_DATA, $iv);
}

function gecom_get_api_pass() {
    $stored = get_option('gecom_api_pass', '');
    if (empty($stored)) return '';
    $decrypted = gecom_decrypt($stored);
    if (!empty($decrypted)) return $decrypted;
    return $stored;
}

function gecom_add_admin_menu() {
    add_menu_page(
        'GECOM Stock',
        'GECOM Stock',
        'manage_options',
        'gecom-credentials',
        'gecom_credentials_page',
        'dashicons-admin-network',
        60
    );
}
add_action('admin_menu', 'gecom_add_admin_menu');

function gecom_register_settings() {
    register_setting('gecom_credentials_group', 'gecom_api_user');
    register_setting('gecom_credentials_group', 'gecom_api_pass');
    register_setting('gecom_credentials_group', 'gecom_stock_visible_roles', array(
        'sanitize_callback' => 'gecom_sanitize_visible_roles',
        'default' => array()
    ));
    register_setting('gecom_credentials_group', 'gecom_hide_cart_button', array(
        'sanitize_callback' => 'absint',
        'default' => 0
    ));
}
add_action('admin_init', 'gecom_register_settings');

function gecom_sanitize_visible_roles($input) {
    if (!is_array($input)) return array();
    $valid_roles = array_keys(wp_roles()->get_names());
    return array_intersect($input, $valid_roles);
}

function gecom_encrypt_pass_on_save($value, $old_value) {
    if (empty($value)) {
        return $old_value;
    }
    return gecom_encrypt($value);
}
add_filter('pre_update_option_gecom_api_pass', 'gecom_encrypt_pass_on_save', 10, 2);

function gecom_clear_stock_cache() {
    global $wpdb;
    $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_gecom_stock_%' OR option_name LIKE '_transient_timeout_gecom_stock_%'");
}
add_action('update_option_gecom_api_user', 'gecom_clear_stock_cache');
add_action('update_option_gecom_api_pass', 'gecom_clear_stock_cache');

function gecom_credentials_page() {
    $has_password = !empty(get_option('gecom_api_pass', ''));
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
                    <td>
                        <input type="password" name="gecom_api_pass" value="" placeholder="<?php echo $has_password ? '•••••••• (dejar vacío para mantener)' : ''; ?>" size="50" />
                        <?php if ($has_password): ?>
                            <p class="description">Ya hay una clave guardada. Deja el campo vacío para mantenerla sin cambios.</p>
                        <?php endif; ?>
                    </td>
                </tr>
            </table>

            <hr>
            <h2>Carrito</h2>
            <table class="form-table">
                <tr valign="top">
                    <th scope="row">Ocultar añadir al carrito</th>
                    <td>
                        <label>
                            <input type="checkbox" name="gecom_hide_cart_button" value="1" <?php checked(get_option('gecom_hide_cart_button', 0)); ?> />
                            Ocultar botón "Añadir al carrito" y campo de cantidad en productos con variaciones
                        </label>
                    </td>
                </tr>
            </table>

            <hr>
            <h2>Visibilidad del stock</h2>
            <p>Seleccioná qué roles pueden ver la información de stock en el sitio.</p>
            <table class="form-table">
                <tr valign="top">
                    <th scope="row">Roles permitidos</th>
                    <td>
                        <?php
                        $selected_roles = get_option('gecom_stock_visible_roles', array());
                        if (!is_array($selected_roles)) $selected_roles = array();
                        $all_roles = wp_roles()->get_names();
                        foreach ($all_roles as $role_slug => $role_name) {
                            $checked = in_array($role_slug, $selected_roles) ? 'checked' : '';
                            echo '<label style="display:block;margin-bottom:6px;">';
                            echo '<input type="checkbox" name="gecom_stock_visible_roles[]" value="' . esc_attr($role_slug) . '" ' . $checked . '> ';
                            echo esc_html($role_name);
                            echo '</label>';
                        }
                        ?>
                        <p class="description">Si no se selecciona ningún rol, el stock es visible para todos.</p>
                    </td>
                </tr>
            </table>

            <?php submit_button('Guardar cambios'); ?>
        </form>
    </div>
    <?php
}
