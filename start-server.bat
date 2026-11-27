@echo off
title ERP Apotek Multi-Tenant - Server Launcher
echo ===================================================
echo     ERP APOTEK MULTI-TENANT - LARAVEL + MYSQL
echo ===================================================
echo.

set "PHP_DIR=D:\laragon\bin\php\php-8.3.26-Win32-vs16-x64"
set "MYSQL_BIN=D:\laragon\bin\mysql\mysql-8.4.3-winx64\bin"
set "MYSQL_DATA=D:\laragon\data\mysql-8.4"
set "PATH=%PHP_DIR%;%MYSQL_BIN%;%PATH%"

:: 1. Check if MySQL is running, if not start it
tasklist /FI "IMAGENAME eq mysqld.exe" 2>NUL | find /I /N "mysqld.exe">NUL
if "%ERRORLEVEL%"=="0" (
    echo [OK] MySQL database server is already running.
) else (
    echo [*] Starting MySQL 8.4 database server...
    start /B "MySQL" "%MYSQL_BIN%\mysqld.exe" --datadir="%MYSQL_DATA%" --port=3306
    timeout /t 3 /nobreak >nul
    echo [OK] MySQL started on port 3306.
)

:: 2. Open browser
start http://localhost:8000

:: 3. Start Laravel development server
echo [*] Starting Laravel web server at http://localhost:8000 ...
echo [i] Tekan CTRL+C untuk menghentikan server.
echo.
cd /d "%~dp0"
"%PHP_DIR%\php.exe" artisan serve --port=8000
pause
