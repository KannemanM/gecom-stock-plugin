<?php
if (!defined('ABSPATH')) exit;

define('GECOM_VERIFY_BATCH_SIZE', 20);

add_action('admin_menu', 'gecom_add_verify_submenu');

function gecom_add_verify_submenu() {
    add_submenu_page(
        'gecom-credentials',
        'Verificar Stock GECOM',
        'Verificar Stock',
        'manage_options',
        'gecom-verify-stock',
        'gecom_verify_stock_page'
    );
}

add_action('wp_ajax_gecom_verify_start', 'gecom_ajax_verify_start');
add_action('wp_ajax_gecom_verify_batch', 'gecom_ajax_verify_batch');
add_action('wp_ajax_gecom_verify_export', 'gecom_ajax_verify_export');

function gecom_verify_get_keys() {
    $uid = get_current_user_id();
    return array(
        'progress' => 'gecom_verify_progress_' . $uid,
        'results'  => 'gecom_verify_results_' . $uid,
    );
}

function gecom_verify_stock_page() {
    if (!current_user_can('manage_options')) return;

    $keys = gecom_verify_get_keys();
    $progress = get_option($keys['progress'], array());
    $has_results = !empty($progress) && isset($progress['total']) && $progress['total'] > 0;
    ?>
    <div class="wrap">
        <h1>Verificar Stock GECOM</h1>
        <p>Consulta el stock de todos los productos de WooCommerce contra la API de GECOM y exporta las diferencias a CSV.</p>

        <div id="gecom-verify-form">
            <table class="form-table">
                <tr>
                    <th scope="row">Depósito</th>
                    <td>
                        <input type="number" id="gecom-deposito" value="4" min="1" max="99" style="width:80px;" />
                    </td>
                </tr>
                <tr>
                    <th scope="row">Forzar consulta</th>
                    <td>
                        <label>
                            <input type="checkbox" id="gecom-force" />
                            Ignorar caché (consultar todos directo a la API)
                        </label>
                    </td>
                </tr>
            </table>

            <p>
                <button id="gecom-start-verify" class="button button-primary">
                    Iniciar verificación
                </button>
            </p>
        </div>

        <div id="gecom-verify-progress" style="display:none;">
            <h3>Verificando productos...</h3>
            <div style="background:#e0e0e0;border-radius:4px;height:24px;width:100%;max-width:600px;margin:10px 0;">
                <div id="gecom-progress-bar" style="background:#2271b1;border-radius:4px;height:24px;width:0%;transition:width 0.3s;"></div>
            </div>
            <p id="gecom-progress-text">0 / 0 productos verificados</p>
        </div>

        <div id="gecom-verify-results" style="display:none;">
            <h3>Resultados de verificación</h3>

            <div id="gecom-results-summary" style="display:flex;gap:16px;margin:16px 0;flex-wrap:wrap;"></div>

            <p>
                <button id="gecom-export-csv" class="button button-secondary">
                    Exportar CSV
                </button>
                <button id="gecom-new-verify" class="button">
                    Nueva verificación
                </button>
            </p>

            <div style="max-height:600px;overflow:auto;border:1px solid #ccc;margin-top:12px;">
                <table class="wp-list-table widefat fixed striped" style="min-width:1000px;">
                    <thead>
                        <tr>
                            <th style="width:140px;">SKU</th>
                            <th>Nombre</th>
                            <th style="width:100px;">Stock WC</th>
                            <th style="width:100px;">Stock GECOM</th>
                            <th style="width:80px;">HTTP</th>
                            <th style="width:80px;">Diferencia</th>
                            <th style="width:200px;">Estado</th>
                        </tr>
                    </thead>
                    <tbody id="gecom-results-tbody"></tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
    jQuery(function($) {
        let totalProducts = 0;
        let processed = 0;
        let allResults = [];

        function updateProgressBar() {
            let pct = totalProducts > 0 ? Math.round((processed / totalProducts) * 100) : 0;
            $('#gecom-progress-bar').css('width', pct + '%');
            $('#gecom-progress-text').text(processed + ' / ' + totalProducts + ' productos verificados');
        }

        function addResultsToTable(results) {
            results.forEach(function(r) {
                let diff = '';
                let statusHtml = '';
                let badgeColor = '';

                if (r.status === 'no_sku') {
                    badgeColor = '#f0ad4e';
                    statusHtml = '<span style="background:' + badgeColor + ';color:#fff;padding:2px 8px;border-radius:3px;font-size:11px;">Sin SKU</span>';
                } else if (r.gecom_stock === null || r.gecom_stock === '') {
                    if (r.http_code === 404) {
                        badgeColor = '#d9534f';
                        statusHtml = '<span style="background:' + badgeColor + ';color:#fff;padding:2px 8px;border-radius:3px;font-size:11px;">No encontrado</span>';
                    } else if (r.http_code === 401 || r.http_code === 403) {
                        badgeColor = '#d9534f';
                        statusHtml = '<span style="background:' + badgeColor + ';color:#fff;padding:2px 8px;border-radius:3px;font-size:11px;">Error auth</span>';
                    } else if (r.http_code === 0) {
                        badgeColor = '#d9534f';
                        statusHtml = '<span style="background:' + badgeColor + ';color:#fff;padding:2px 8px;border-radius:3px;font-size:11px;">Error conexión</span>';
                    } else {
                        badgeColor = '#d9534f';
                        statusHtml = '<span style="background:' + badgeColor + ';color:#fff;padding:2px 8px;border-radius:3px;font-size:11px;">' + (r.message || 'Error') + '</span>';
                    }
                } else {
                    let wc = r.wc_stock !== null && r.wc_stock !== '' ? parseInt(r.wc_stock) : null;
                    let gc = parseInt(r.gecom_stock);
                    if (gc === 0) {
                        badgeColor = '#f0ad4e';
                        statusHtml = '<span style="background:' + badgeColor + ';color:#fff;padding:2px 8px;border-radius:3px;font-size:11px;">Stock 0</span>';
                    } else {
                        badgeColor = '#5cb85c';
                        statusHtml = '<span style="background:' + badgeColor + ';color:#fff;padding:2px 8px;border-radius:3px;font-size:11px;">OK</span>';
                    }
                    if (wc !== null) {
                        let d = gc - wc;
                        diff = d > 0 ? '+' + d : (d < 0 ? d : '0');
                        diff = '<strong style="color:' + (d > 0 ? '#5cb85c' : (d < 0 ? '#d9534f' : '#999')) + ';">' + diff + '</strong>';
                    } else {
                        diff = '-';
                    }
                }

                let wcStock = (r.wc_stock !== null && r.wc_stock !== '') ? r.wc_stock : '-';
                let gcStock = (r.gecom_stock !== null && r.gecom_stock !== '') ? r.gecom_stock : '-';
                let sku = r.sku || '-';
                let name = r.name || '';
                let httpCode = r.http_code || '-';

                let row = '<tr>' +
                    '<td><code>' + $('<span>').text(sku).html() + '</code></td>' +
                    '<td>' + $('<span>').text(name).html() + '</td>' +
                    '<td>' + wcStock + '</td>' +
                    '<td>' + gcStock + '</td>' +
                    '<td>' + httpCode + '</td>' +
                    '<td>' + diff + '</td>' +
                    '<td>' + statusHtml + '</td>' +
                    '</tr>';
                $('#gecom-results-tbody').append(row);
            });
        }

        function updateSummary(results) {
            let ok = 0, notFound = 0, noSku = 0, zeroStock = 0, error = 0;
            results.forEach(function(r) {
                if (r.status === 'ok') ok++;
                else if (r.status === 'not_found') notFound++;
                else if (r.status === 'no_sku') noSku++;
                else if (r.status === 'zero_stock') zeroStock++;
                else error++;
            });

            let html = '';
            html += '<div style="background:#5cb85c;color:#fff;padding:10px 16px;border-radius:4px;">✅ OK: ' + ok + '</div>';
            html += '<div style="background:#f0ad4e;color:#fff;padding:10px 16px;border-radius:4px;">🟡 Stock 0: ' + zeroStock + '</div>';
            html += '<div style="background:#d9534f;color:#fff;padding:10px 16px;border-radius:4px;">❌ No encontrado: ' + notFound + '</div>';
            html += '<div style="background:#f0ad4e;color:#fff;padding:10px 16px;border-radius:4px;">⚠️ Sin SKU: ' + noSku + '</div>';
            if (error > 0) {
                html += '<div style="background:#d9534f;color:#fff;padding:10px 16px;border-radius:4px;">🔴 Error: ' + error + '</div>';
            }
            html += '<div style="background:#777;color:#fff;padding:10px 16px;border-radius:4px;">📦 Total: ' + results.length + '</div>';
            $('#gecom-results-summary').html(html);
        }

        function showError(msg) {
            $('#gecom-progress-text').text('Error: ' + msg);
            $('#gecom-progress-bar').css('background', '#d9534f');
        }

        $('#gecom-start-verify').on('click', function() {
            var btn = $(this);
            btn.prop('disabled', true).text('Iniciando...');
            $('#gecom-verify-form').hide();
            $('#gecom-verify-progress').show();
            $('#gecom-verify-results').hide();
            $('#gecom-results-tbody').empty();
            $('#gecom-results-summary').empty();
            allResults = [];
            processed = 0;

            $.post(ajaxurl, {
                action: 'gecom_verify_start',
                deposito: $('#gecom-deposito').val(),
                force: $('#gecom-force').is(':checked') ? 1 : 0
            }, function(resp) {
                if (!resp.success) {
                    showError(resp.data || 'Error al iniciar');
                    return;
                }
                totalProducts = resp.data.total;
                if (totalProducts === 0) {
                    $('#gecom-progress-text').text('No hay productos publicados en WooCommerce.');
                    return;
                }
                updateProgressBar();
                processBatch(0);
            }).fail(function() {
                showError('Error de conexión AJAX');
            });
        });

        function processBatch(offset) {
            $.post(ajaxurl, {
                action: 'gecom_verify_batch',
                offset: offset,
                deposito: $('#gecom-deposito').val(),
                force: $('#gecom-force').is(':checked') ? 1 : 0
            }, function(resp) {
                if (!resp.success) {
                    showError(resp.data || 'Error en lote');
                    return;
                }
                var d = resp.data;
                processed = d.processed;
                allResults = allResults.concat(d.results);
                addResultsToTable(d.results);
                updateProgressBar();

                if (d.done) {
                    $('#gecom-verify-progress').hide();
                    $('#gecom-verify-results').show();
                    updateSummary(allResults);
                } else {
                    processBatch(processed);
                }
            }).fail(function() {
                showError('Error de conexión AJAX en lote');
            });
        }

        $('#gecom-export-csv').on('click', function() {
            var btn = $(this);
            btn.prop('disabled', true).text('Generando...');
            $.post(ajaxurl, {
                action: 'gecom_verify_export'
            }, function(resp) {
                if (!resp.success) {
                    alert(resp.data || 'Error al generar CSV');
                    return;
                }
                var blob = new Blob([resp.data.csv], { type: 'text/csv;charset=utf-8;' });
                var link = document.createElement('a');
                link.href = URL.createObjectURL(blob);
                link.download = resp.data.filename;
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
                URL.revokeObjectURL(link.href);
            }).always(function() {
                btn.prop('disabled', false).text('Exportar CSV');
            });
        });

        $('#gecom-new-verify').on('click', function() {
            $('#gecom-verify-results').hide();
            $('#gecom-verify-form').show();
            $('#gecom-start-verify').prop('disabled', false).text('Iniciar verificación');
            $('#gecom-progress-bar').css('width', '0%').css('background', '#2271b1');
            $('#gecom-results-tbody').empty();
            $('#gecom-results-summary').empty();
        });
    });
    </script>
    <?php
}

function gecom_ajax_verify_start() {
    if (!current_user_can('manage_options')) {
        wp_send_json_error('Permiso denegado');
    }

    $keys = gecom_verify_get_keys();

    delete_option($keys['progress']);
    delete_option($keys['results']);

    $products = wc_get_products(array(
        'limit' => -1,
        'status' => 'publish',
        'return' => 'ids',
    ));

    $total = count($products);

    update_option($keys['progress'], array(
        'total' => $total,
        'processed' => 0,
        'status' => 'running',
        'deposito' => isset($_POST['deposito']) ? intval($_POST['deposito']) : 4,
        'force' => !empty($_POST['force']),
    ));

    update_option($keys['results'], array());

    wp_send_json_success(array('total' => $total));
}

function gecom_ajax_verify_batch() {
    if (!current_user_can('manage_options')) {
        wp_send_json_error('Permiso denegado');
    }

    $keys = gecom_verify_get_keys();
    $progress = get_option($keys['progress'], array());
    if (empty($progress) || !isset($progress['total'])) {
        wp_send_json_error('Progreso no encontrado');
    }

    $offset = isset($_POST['offset']) ? intval($_POST['offset']) : 0;
    $deposito = isset($progress['deposito']) ? $progress['deposito'] : 4;
    $force = !empty($progress['force']);
    $batch_size = GECOM_VERIFY_BATCH_SIZE;

    $products = wc_get_products(array(
        'limit' => $batch_size,
        'offset' => $offset,
        'status' => 'publish',
        'return' => 'objects',
    ));

    $results = array();
    foreach ($products as $product) {
        $sku = $product->get_sku();
        $name = $product->get_name();
        $wc_stock = $product->get_stock_quantity();

        if (empty($sku)) {
            $results[] = array(
                'sku' => '',
                'name' => $name,
                'wc_stock' => $wc_stock,
                'gecom_stock' => null,
                'http_code' => null,
                'status' => 'no_sku',
                'message' => 'Producto sin SKU',
            );
            continue;
        }

        $api_data = gecom_get_stock_data($sku, $deposito, $force);

        $results[] = array(
            'sku' => $sku,
            'name' => $name,
            'wc_stock' => $wc_stock,
            'gecom_stock' => $api_data['stock'],
            'http_code' => $api_data['http_code'],
            'status' => $api_data['status'],
            'message' => $api_data['message'],
        );
    }

    $processed = $offset + count($products);
    $progress['processed'] = $processed;
    update_option($keys['progress'], $progress);

    $all_results = get_option($keys['results'], array());
    $all_results = array_merge($all_results, $results);
    update_option($keys['results'], $all_results);

    $done = $processed >= $progress['total'];
    if ($done) {
        $progress['status'] = 'done';
        update_option($keys['progress'], $progress);
    }

    wp_send_json_success(array(
        'processed' => $processed,
        'results' => $results,
        'done' => $done,
    ));
}

function gecom_ajax_verify_export() {
    if (!current_user_can('manage_options')) {
        wp_send_json_error('Permiso denegado');
    }

    $keys = gecom_verify_get_keys();
    $results = get_option($keys['results'], array());

    if (empty($results)) {
        wp_send_json_error('No hay resultados para exportar. Ejecutá una verificación primero.');
    }

    $csv = "SKU,Nombre WooCommerce,Stock WooCommerce,Stock GECOM,Código HTTP,Diferencia,Estado,Mensaje\n";

    foreach ($results as $r) {
        $sku = isset($r['sku']) ? $r['sku'] : '';
        $name = isset($r['name']) ? $r['name'] : '';
        $wc_stock = (isset($r['wc_stock']) && $r['wc_stock'] !== null && $r['wc_stock'] !== '') ? $r['wc_stock'] : '';
        $gc_stock = (isset($r['gecom_stock']) && $r['gecom_stock'] !== null) ? $r['gecom_stock'] : '';
        $http = isset($r['http_code']) ? $r['http_code'] : '';

        if ($wc_stock !== '' && $gc_stock !== '') {
            $diff = intval($gc_stock) - intval($wc_stock);
            $diff = ($diff > 0 ? '+' : '') . $diff;
        } else {
            $diff = '';
        }

        $status = '';
        switch ($r['status']) {
            case 'ok': $status = 'OK'; break;
            case 'zero_stock': $status = 'Stock 0'; break;
            case 'not_found': $status = 'No encontrado'; break;
            case 'no_sku': $status = 'Sin SKU'; break;
            case 'auth_error': $status = 'Error autenticación'; break;
            case 'connection_error': $status = 'Error conexión'; break;
            case 'server_error': $status = 'Error servidor'; break;
            case 'api_error': $status = 'Error API'; break;
            default: $status = $r['status'];
        }

        $message = isset($r['message']) ? $r['message'] : '';

        $row = array($sku, $name, $wc_stock, $gc_stock, $http, $diff, $status, $message);
        $escaped = array_map(function($v) {
            $v = str_replace('"', '""', $v);
            if (strpos($v, ',') !== false || strpos($v, '"') !== false || strpos($v, "\n") !== false) {
                $v = '"' . $v . '"';
            }
            return $v;
        }, $row);
        $csv .= implode(',', $escaped) . "\n";
    }

    $filename = 'gecom-stock-verificacion-' . date('Y-m-d') . '.csv';

    wp_send_json_success(array(
        'csv' => $csv,
        'filename' => $filename,
    ));
}
