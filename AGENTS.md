# GECOM Stock - Plugin de WordPress

## Descripción
Plugin personalizado de WordPress para gestión de stock de GECOM.

## Archivos principales
- `gecom-stock.php` - Punto de entrada del plugin
- `gecom-stock-plugin.php` - Lógica principal del plugin
- `gecom-credentials.php` - Credenciales y configuración
- `gecom-stock-verify.php` - Verificación masiva de stock (admin)
- `gecom-stock-frontend.js` - JS del shortcode en productos variables (consulta AJAX por variación)

## Convenciones
- PHP con WordPress Coding Standards
- Archivos en la raíz del proyecto
- Sin prefix en nombres de funciones (a definir)
- Al generar el zip de distribución, los archivos deben ir dentro de una carpeta `gecom-stock/` (nunca sueltos en la raíz), para que WordPress detecte la carpeta existente y pida reemplazar el plugin al subir una nueva versión. Ejemplo: `zip -r gecom-stock-1.6.9.zip gecom-stock/`
- Al subir una nueva versión: eliminar antes el plugin instalado en su carpeta vieja (ej: `gecom-stock-1.6.7/`) si quedó de versiones empaquetadas sin carpeta, para que WordPress pida reemplazar.

## Mejoras implementadas (02/06/2026)
1. Shortcode `[gecom_stock]` acepta atributo opcional `producto="Nombre"` para consultar stock de cualquier producto
2. Resultado incluye timestamp: "actualizado hace X minutos"
3. Al guardar credenciales API se limpia caché de stock automáticamente
4. Aviso en admin si WooCommerce no está activo
5. Control de visibilidad por roles de WordPress (checkboxes en la página de credenciales). Si no se selecciona ninguno, visible para todos (backward compat).

## Mejoras implementadas (11/08/2026) - Versión actual 1.7.1
1. **1.6.7** - Fix encoding: `urlencode` → `rawurlencode` al construir la URL de la API (`gecom-stock.php`). GECOM no interpreta `+` como espacio en la ruta; los espacios deben ir como `%20`.
2. **1.6.8** - Stock por variación en productos variables: el shortcode muestra placeholder "Selecciona una variación..." y al elegir una variación consulta el SKU vía AJAX (`gecom_variation_stock`, con nonce + control de roles). Nuevo archivo `gecom-stock-frontend.js`. La caché de 5 min se reutiliza.
3. **1.6.9** - Fix enqueue del JS: usar `get_queried_object_id()` + `wc_get_product()` en `wp_enqueue_scripts` (el `global $product` es nulo en ese hook). Los handlers JS buscan el contenedor por `data-product_id` del form (`form.variations_form`), no por estructura del DOM.
4. **1.7.0** - Opción `gecom_hide_cart_button` (checkbox en el panel, sección "Carrito"): oculta botón "Añadir al carrito" y campo de cantidad en productos variables (CSS inline en `wp_footer`, solo en `is_product()` + producto variable).
5. **1.7.1** - Fix selector CSS de la opción anterior (scoped a `form.variations_form` + fallback `.product-type-variable`, antes usaba `body.product-type-variable` que no existe). Botón del panel ahora dice "Guardar cambios".

## Notas de integración
- El display de stock en la página de producto es vía shortcode `[gecom_stock]` en la descripción. `gecom_display_stock_on_product_page()` está definida pero **no** enganchada (código muerto).
- Para productos variables, la clase `product-type-variable` va en el wrapper `.product` (post_class), NO en el `<body>`.
- Los zips de distribución se generan con la carpeta `gecom-stock/` en la raíz (ver Convenciones).
