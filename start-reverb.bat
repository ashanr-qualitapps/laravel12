@echo off
echo Starting Laravel Reverb WebSocket Server...
echo.
cd "c:\Users\Acer\Documents\apps\laravel12"
php artisan config:clear
php artisan reverb:start
