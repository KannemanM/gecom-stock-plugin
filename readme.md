# GECOM Stock Plugin — Documentación

Documentación completa de uso, instalación, dependencias y mantenimiento del plugin **GECOM Stock**.

## 1. Descripción general

El plugin **GECOM Stock** integra la tienda WooCommerce con el sistema de gestión **GECOM** para mostrar el **stock de cada producto en tiempo real**, consultando directamente la API de existencias de GECOM.

Con esta integración, el stock mostrado en el sitio ya no es un número cargado a mano: es la existencia real del depósito en el momento de la consulta.

### Funcionalidades principales

- Consulta de stock **on demand** al ingresar a un producto.
- Stock por **variación** en productos variables (talle, color, modelo) vía AJAX.
- Shortcode `[gecom_stock]` para insertar la cantidad en cualquier parte del sitio.
- Panel de configuración de credenciales de la API dentro de WordPress.
- Control de **visibilidad del stock por roles** de usuario.
- Opción para **ocultar el botón "Añadir al carrito"** en productos con variaciones.
- Herramienta de **verificación masiva de stock** contra toda la API, con exportación a CSV.
- Caché de resultados para no saturar el servidor de GECOM.
- Cifrado de la clave de acceso a la API.

## 2. Dependencias y requisitos

Para que el plugin funcione correctamente, el sitio debe cumplir con los siguientes requisitos:

| Requisito | Detalle | Notas |
|---|---|---|
| **WordPress** | 5.x o superior | Usa Transients, opciones, roles, AJAX y shortcodes de WP. |
| **WooCommerce** | Activo (versión reciente) | El plugin usa `wc_get_product()`, `wc_get_products()` y los tipos de producto de WC. Sin WooCommerce activo el plugin muestra un aviso en el panel. |
| **PHP** | 7.2 o superior | — |
| **Extensión PHP OpenSSL** | Habilitada | Requerida para cifrar/descifrar la clave de la API (AES-256-CBC). |
| **Extensión PHP cURL / HTTP** | Disponible (recomendado) | Se usa la API HTTP de WordPress (`wp_remote_get`), que internamente puede usar cURL. |
| **Salida HTTPS** | Conexión saliente a `https://api.pclabsa.ar/gecom/...` | El servidor debe poder conectarse saliente al dominio de la API (no bloqueado por firewall). |
| **Credenciales API GECOM** | Usuario y clave válidos | Se configuran en el panel del plugin. |

> **Importante:** la clave API se guarda encriptada y **nunca queda en texto plano** en la base de datos ni se muestra en pantalla una vez guardada.

## 3. Instalación

### 3.1 Subir y activar el plugin

1. En el panel de WordPress, ir a **Plugins → Añadir nuevo → Subir plugin**.
2. Seleccionar el archivo `gecom-stock-X.Y.Z.zip`.
3. El zip debe contener una carpeta `gecom-stock/` en su raíz (no los archivos sueltos).
4. Clic en **Instalar ahora** y luego en **Activar**.
5. Si se actualiza una versión existente, WordPress detectará la carpeta `gecom-stock/` y pedirá **reemplazar** el plugin (no se duplica). Aceptar y activar la nueva versión.

> **Nota:** si quedó una versión instalada en una carpeta vieja (ej.: `gecom-stock-1.6.7/`), eliminarla primero (Plugins → eliminar GECOM Stock) para que WordPress pida reemplazar correctamente.

### 3.2 Verificación post-instalación

- Si WooCommerce no está activo, aparece un aviso en el panel: *"GECOM Stock Plugin requiere WooCommerce activo"*.
- Una vez activos, aparece el menú **GECOM Stock** en el panel de administración.

## 4. Configuración

Desde el menú **GECOM Stock → Credenciales API** (requires capability `manage_options`) se gestionan tres secciones:

### 4.1 Credenciales API

| Campo | Descripción |
|---|---|
| **Usuario API** | Usuario de acceso al sistema GECOM. |
| **Clave API** | Contraseña de acceso. Se guarda **encriptada**. Al dejar el campo vacío se conserva la clave existente (se muestra el placeholder `••••••••`). |

Al guardar las credenciales, la **caché de stock se limpia automáticamente**, para que las próximas consultas usen las credenciales nuevas.

### 4.2 Carrito

- **Ocultar añadir al carrito**: si se activa, oculta el botón "Añadir al carrito" y el campo de cantidad en los **productos con variaciones**. Útil cuando la venta no se hace online y el stock es solo informativo.

### 4.3 Visibilidad del stock

- **Roles permitidos**: checkboxes para elegir qué roles de WordPress pueden ver el stock.
- Si **no se selecciona ningún rol**, el stock es **visible para todos** (comportamiento por defecto, mantiene compatibilidad con versiones anteriores).
- Si se seleccionan roles, solo los usuarios logueados con esos roles ven el stock. Los visitantes anónimos y los roles no incluidos no ven la información.

## 5. Uso en el sitio

### 5.1 Shortcode `[gecom_stock]`

Inserta el stock disponible de un producto en cualquier parte del sitio (descripción de producto, página, entrada, etc.).

**Uso básico** (dentro de la página de un producto):

```
[gecom_stock]
```

Toma el SKU del producto actual automáticamente.

**Uso por producto específico** (en cualquier página):

```
[gecom_stock producto="NOMBRE_DEL_SKU"]
```

Consulta el stock del producto cuyo SKU es `NOMBRE_DEL_SKU`.

**Resultado visible:**

- Con stock: `Stock: 12` seguido de la fecha de actualización (`actualizado el 18/08/2026 15:30hs`).
- Sin stock: `Sin stock`.
- Casos particulares: `(Producto sin SKU)`, `(Producto no encontrado)`, `(API no configurada)`, `(Error de conexión)`, etc.

### 5.2 Productos variables

En productos con variaciones (talle, color, modelo), el shortcode muestra el placeholder:

> *Selecciona una variación para ver el stock*

Al elegir una variación, el sitio consulta el stock de esa combinación puntual vía **AJAX** (`gecom_variation_stock`, con nonce y control de roles) y muestra el resultado sin recargar la página.

La caché de 5 minutos se reutiliza en estas consultas.

## 6. Verificación masiva de stock

Desde **GECOM Stock → Verificar Stock** se puede auditar todo el catálogo contra la API de GECOM:

1. **Depósito**: número de depósito a consultar (por defecto `4`, rango 1–99).
2. **Forzar consulta**: si se activa, ignora la caché y consulta todo directo a la API.
3. Clic en **Iniciar verificación**. Se procesan los productos por lotes de 20 con una barra de progreso.
4. Al terminar, se muestra un **resumen** con:
   - **OK**: stock disponible.
   - **Stock 0**: productos sin stock en GECOM.
   - **Sin SKU**: productos publicados sin código de SKU.
   - **No encontrado**: SKU inexistente en el sistema GECOM.
   - **Error**: fallos de conexión, autenticación o servidor.
5. **Exportar CSV**: descarga un informe (`gecom-stock-verificacion-AAAA-MM-DD.csv`) con columnas: SKU, Nombre WooCommerce, Stock WooCommerce, Stock GECOM, Código HTTP, Diferencia, Estado y Mensaje. Abrible en Excel/Sheets para analizar las diferencias entre lo cargado y lo real.

## 7. Seguridad

- **Clave API encriptada**: se cifra con **AES-256-CBC** usando una clave derivada de las claves secretas del sitio (`SECURE_AUTH_KEY`). Nunca se almacena en texto plano.
- **Nonces en AJAX**: todas las llamadas AJAX verifican un nonce para evitar peticiones forzadas (CSRF).
- **Control de roles**: tanto el shortcode como el endpoint AJAX verifican que el usuario tenga permiso para ver el stock.
- **Sanitización y escapado**: las entradas se sanitizan (`sanitize_text_field`) y las salidas se escapan (`esc_html`, `esc_attr`, `wp_kses_post`).
- **Menu y endpoints admin**: solo usuarios con `manage_options` gestionan credenciales y la verificación.
- **Manejo de errores HTTP**: la API distingue 401/403 (autenticación), 404 (producto no encontrado) y 5xx (servicio no disponible), mostrando mensajes acordes.
- **Conexión por HTTPS**: las consultas van cifradas a `https://api.pclabsa.ar/...` con autenticación Basic (usuario/clave en el header de la petición).

## 8. Rendimiento

- **Caché de 5 minutos por producto** (Transients de WordPress): mientras la caché está vigente, no se vuelve a consultar la API para el mismo SKU.
- Esto evita saturar el sistema GECOM cuando hay múltiples visitas o consultas repetidas sobre el mismo producto.
- La caché se borra automáticamente al cambiar las credenciales API.

## 9. Estructura de archivos

| Archivo | Rol |
|---|---|
| `gecom-stock-plugin.php` | Punto de entrada: define el plugin, carga los demás archivos y avisa si WooCommerce no está activo. |
| `gecom-stock.php` | Lógica principal: consulta a la API, caché, shortcode y AJAX de variación. |
| `gecom-credentials.php` | Credenciales: cifrado/descifrado (AES-256-CBC), panel de configuración y opciones. |
| `gecom-stock-verify.php` | Verificación masiva de stock, ejecución por lotes y exportación a CSV. |
| `gecom-stock-frontend.js` | JavaScript del frontend para la consulta AJAX de stock por variación. |

## 10. Versionado y actualizaciones

Historial de versiones:

| Versión | Cambios |
|---|---|
| **1.6.5** | Consulta por SKU, verificación masiva y exportación CSV. |
| **1.6.6** | Rediseño del display: etiqueta "Stock:", caso "Sin stock" para 0 y timestamp con fecha/hora en pantalla; corrección del estado `zero_stock`. |
| **1.6.7** | Fix de encoding: `rawurlencode` al construir la URL de la API (GECOM interpreta `%20` como espacio, no `+`). |
| **1.6.8** | Stock por variación en productos variables: placeholder "Selecciona una variación..." y consulta AJAX con nonce + control de roles. |
| **1.6.9** | Fix enqueue del JS (`get_queried_object_id()` + `wc_get_product()`); los handlers buscan el contenedor por `data-product_id`. |
| **1.7.0** | Opción para ocultar botón "Añadir al carrito" y campo de cantidad en productos variables. |
| **1.7.1** | Fix del selector CSS anterior (scoped a `form.variations_form` + fallback `.product-type-variable`). |

### Actualizar el plugin

1. Generar el zip con los archivos dentro de la carpeta `gecom-stock/`:
   ```
   zip -r gecom-stock-X.Y.Z.zip gecom-stock/
   ```
   (nunca los archivos sueltos en la raíz del zip).
2. En WordPress, **Plugins → Añadir nuevo → Subir plugin**, seleccionar el zip y elegir **Reemplazar el actual**.
3. Si quedó una versión vieja en carpeta aparte, eliminarla antes de subir la nueva.