@echo off
chcp 65001 >nul
cd /d "%~dp0"

set "PHP_BIN="
where php >nul 2>nul && set "PHP_BIN=php"
if "%PHP_BIN%"=="" (
    if exist "..\_tools\php\php.exe" (
        set "PHP_BIN=..\_tools\php\php.exe"
    ) else (
        echo [ОШИБКА] PHP не найден. Установите PHP 8.1+ или проверьте ..\_tools\php\php.exe
        pause
        exit /b 1
    )
)

echo ИС и REST API «КомфортОтдых»
echo Адрес: http://127.0.0.1:8083
echo API:   http://127.0.0.1:8083/api/health
echo Для остановки нажмите Ctrl+C
echo.

if /I not "%~1"=="--no-browser" start "" http://127.0.0.1:8083
"%PHP_BIN%" -S 127.0.0.1:8083 -t public public/index.php
