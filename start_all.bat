@echo off
chcp 65001 >nul
set "ROOT=%~dp0"

echo Запуск всех проектов...
start "ПЛЁНКА — :8082" /D "%ROOT%02-videohost" cmd /k start.bat
start "КомфортОтдых — :8083" /D "%ROOT%03-komfort-otdyh-api" cmd /k "start.bat --no-browser"
timeout /t 2 /nobreak >nul
start "" "%ROOT%01-studiokiss-wp\preview\index.html"
start "" "%ROOT%04-platformer-game\index.html"
start "" "http://127.0.0.1:8082"
start "" "http://127.0.0.1:8083"

echo.
echo Запущено:
echo   1) StudioKiss (превью):   01-studiokiss-wp\preview\index.html (тема: StudioKiss.zip)
echo   2) ПЛЁНКА (видео):        http://127.0.0.1:8082  (admin/admin123, olga/user123, denis/user123)
echo   3) КомфортОтдых (API):    http://127.0.0.1:8083
echo   4) СТАЛЬ И ИСКРА (игра):  04-platformer-game\index.html
echo.
pause
