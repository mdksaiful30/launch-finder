@echo off
chcp 65001 >nul
cd /d "%~dp0"
echo [1/3] Installing PHP packages (composer install)...
call composer install --no-interaction
if errorlevel 1 goto :err
echo [2/3] Creating tables and loading data into the launch-info database...
php artisan migrate --seed --force
if errorlevel 1 goto :err
echo [3/3] Starting the app at http://127.0.0.1:8000  (Ctrl+C to stop)
php artisan serve
goto :eof
:err
echo.
echo Something failed. Check the message above (PHP 8.3+, MySQL running, database "launch-info" exists).
pause
