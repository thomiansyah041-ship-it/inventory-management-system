@echo off
echo ========================================
echo  INVENTORY LITE - DEVELOPMENT SERVER
echo ========================================
echo.
echo Starting Laravel server on all interfaces...
echo Access from laptop: http://localhost:8000
echo Access from phone:  http://192.168.254.140:8000
echo.
echo Press Ctrl+C to stop the server
echo ========================================
echo.

REM Clear cache first
php artisan config:clear
php artisan cache:clear

REM Start Laravel server on all interfaces
php artisan serve --host=0.0.0.0 --port=8000
