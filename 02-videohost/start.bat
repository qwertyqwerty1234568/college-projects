@echo off
chcp 65001 >nul
setlocal

cd /d "%~dp0"

set "PHP_BIN=php"
where php >nul 2>nul
if errorlevel 1 (
    if exist "..\_tools\php\php.exe" (
        set "PHP_BIN=..\_tools\php\php.exe"
    ) else (
        echo [ОШИБКА] PHP не найден ни в PATH, ни в ..\_tools\php\php.exe
        pause
        exit /b 1
    )
)

echo ПЛЁНКА - локальный видеохостинг
echo Адрес: http://127.0.0.1:8082
echo Демо-аккаунты:
echo   Администратор : admin / admin123
echo   Ольга         : olga  / user123
echo   Денис         : denis / user123
echo Для остановки нажмите Ctrl+C
echo.

"%PHP_BIN%" -d upload_max_filesize=60M -d post_max_size=65M -S 127.0.0.1:8082 -t public public\router.php
pause
