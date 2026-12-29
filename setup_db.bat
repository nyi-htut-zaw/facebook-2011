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

"%PHP_DIR%\php.exe" -c "%PHP_DIR%\php.ini" scripts\setup_db.php %*
