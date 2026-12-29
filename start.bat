@echo off
setlocal
cd /d "%~dp0"

set "PHP_DIR=%~dp0.php-runtime"
set "PATH=%PHP_DIR%;%PATH%"

if not exist "%PHP_DIR%\php.exe" (
    echo [Error] Portable PHP runtime not found at "%PHP_DIR%\php.exe"
    pause
    exit /b 1
)

echo ============================================================================
echo   Facebook Classic (2010-2011 3-Column Edition - Pure PHP 8.3 + PostgreSQL)
echo ============================================================================
echo   URL: http://localhost:8080
echo   Press Ctrl+C to stop the server.
echo ============================================================================
echo.

"%PHP_DIR%\php.exe" -c "%PHP_DIR%\php.ini" -S localhost:8080 router.php
