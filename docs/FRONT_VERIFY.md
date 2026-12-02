# Verificación: Anticopia en el front público

Usar esta lista cuando **Activar protección** está en OFF pero el sitio se comporta como protegido.

## 1. Confirmar la opción en base de datos

La opción es `kripanov_anticopia_settings`, clave `enabled` (1 = activo, 0 = inactivo).

Si el panel muestra OFF pero `enabled` sigue en `1`, la protección **sigue activa** para visitantes hasta guardar bien o corregir la opción.

## 2. Probar como visitante (obligatorio)

- Ventana privada / otro navegador **sin** sesión de administrador.
- Purgar caché del sitio antes de probar.

## 3. Comprobar en la página del post

| Comprobar | Con `enabled = 0` |
|-----------|-------------------|
| Red / código fuente: `anticopia.css`, `anticopia.js` | No deben cargarse |
| `<body class="...">` | Sin `anticopia-no-select`, `anticopia-protect-images`, etc. |
| Consola: `window.KripanovAnticopia` | `undefined` |
| `<head>` | Sin `<script id="kripanov-anticopia-early">` |

Si **siguen** apareciendo recursos Anticopia con `enabled = 0` y sin caché, revisar que el plugin esté en versión **1.4.15+** y que no haya un segundo copy del plugin activo.

## 4. Si no hay recursos Anticopia y YouTube sigue sin clic

La capa que bloquea no es Anticopia. Revisar tema (Newspaper/tagDiv), consentimiento de cookies, u otros plugins encima del iframe.

## 5. Purgar caché (tgcity / Newspaper)

1. **tagDiv**: panel del tema → estado del sistema → limpiar caché remota / consultas si aplica.
2. Cualquier plugin de caché activo.
3. CDN / hosting si aplica.

Tras cambiar el interruptor maestro, el aviso en **Ajustes > Anticopia** recuerda purgar la caché.