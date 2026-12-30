#!/bin/zsh
# Abre la tienda en este computador: http://localhost:8000 (panel en /admin)
cd "$(dirname "$0")" || exit 1
export PATH=/opt/homebrew/opt/php@8.5/bin:$PATH
php artisan migrate --force || exit 1
if [ "$(php artisan tinker --execute 'echo App\Models\User::count();' | tail -1)" = "0" ]; then
  echo "\nCrea tu cuenta de administrador:"
  php artisan make:filament-user || exit 1
fi
echo "\nTienda: http://localhost:8000   Panel: http://localhost:8000/admin   (Ctrl+C para cerrar)"
# Límites de subida ampliados: los de PHP (2 MB) no alcanzan para fotos ni videos.
cd public && exec php -d upload_max_filesize=100M -d post_max_size=150M -S localhost:8000 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
