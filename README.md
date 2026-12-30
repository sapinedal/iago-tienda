# Tienda de iago

Catálogo con pedidos por WhatsApp y panel de administración. Laravel 13, Filament 5, PostgreSQL y PHP 8.4 o superior.

## En este computador

    ./iniciar.sh

Tienda: http://localhost:8000 · Panel: http://localhost:8000/admin. La primera vez pide crear la cuenta de administrador.

El `php` por defecto de este equipo es 8.2; para otros comandos usa `/opt/homebrew/opt/php@8.5/bin/php artisan ...`.

## Cómo funciona

- **Precios:** `app/Services/Cotizador.php` es el único lugar que calcula precios, cupones y envío. Lo que manda el navegador nunca se usa para calcular.
- **Pedidos:** se guardan como *iniciado* antes de abrir WhatsApp. Al confirmarlos se restan existencias y se cuenta el uso del cupón; al cancelarlos, se devuelven (`Pedido::cambiarEstado`).
- **Ajustes:** los valores iniciales están en `config/tienda.php`; lo que se guarda en el panel los reemplaza.
- **Estadísticas:** la tabla `eventos` guarda visitas, clics y piezas agregadas con una huella anónima que cambia cada día. No cuenta robots ni a quien tenga la sesión del panel abierta.
- **Diseño:** `resources/views/tienda`, `public/tienda/estilos.css` y `public/tienda/tienda.js`. No hay que compilar nada.

## Cargar productos desde una hoja

`php artisan tienda:importar` lee `database/catalogo/productos.csv` (una fila por material y opción) y las imágenes de `database/catalogo/fotos`. Se puede repetir: actualiza sin duplicar, las celdas vacías no cambian nada y los productos nuevos entran ocultos.

## Fotos y videos

Se guardan en `storage/app/public`. Para usar S3: `composer require league/flysystem-aws-s3-v3`, llenar las variables `AWS_*`, copiar ese contenido al bucket y poner `MEDIA_DISK=s3`.

## Pruebas

Usan la base `iago_pruebas`, que se borra en cada corrida:

    /opt/homebrew/opt/php@8.5/bin/php artisan test

## Publicar

1. Servidor con PHP 8.4+ (`intl`, `gd`, `pdo_pgsql`, `zip`), PostgreSQL y HTTPS. La raíz web es `public/`. En PHP, `upload_max_filesize=100M` y `post_max_size=150M` para las fotos y los videos; en Nginx, `client_max_body_size 150M`.
2. `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` con el dominio y los datos de la base. Detrás de un proxy, `TRUSTED_PROXIES`.
3. `composer install --no-dev -o`, `php artisan key:generate`, `php artisan migrate --force`, `php artisan storage:link`, `php artisan make:filament-user`, `php artisan optimize`.
4. Copias de seguridad de la base y de `storage/app/public`.

No ejecutes `db:seed` en producción: carga las piezas de ejemplo.

### Recordatorios de pago

Los avisos salen por el correo configurado en las variables `MAIL_*` del `.env` y llegan a la dirección puesta en Ajustes → Recordatorios. Necesitan esta línea en el cron del servidor (`/etc/cron.d/tienda-iago`), con la ruta real del proyecto:

    * * * * * www-data cd /ruta/del/proyecto && php8.5 artisan schedule:run >> /dev/null 2>&1
