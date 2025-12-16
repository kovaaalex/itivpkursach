@echo off
echo ========================================
echo Запуск микросервисов FC Barcelona
echo ========================================
echo.

echo Запуск Auth Service на порту 8000...
start "Auth Service" cmd /k "cd authService && php -S localhost:8000 -t public"

timeout /t 2 /nobreak >nul

echo Запуск Player Service на порту 8001...
start "Player Service" cmd /k "cd playerService && php -S localhost:8001 -t public"

timeout /t 2 /nobreak >nul

echo.
echo ========================================
echo Серверы запущены!
echo ========================================
echo Auth Service: http://localhost:8000
echo Player Service: http://localhost:8001
echo.
echo Для остановки закройте окна серверов
echo ========================================
pause

