@echo off
title PeriodTracker
echo ============================================
echo   Starting PeriodTracker...
echo ============================================

REM --- Start MySQL only if it isn't already running ---
netstat -ano | findstr /C:":3306" | findstr /C:"LISTENING" >nul
if errorlevel 1 (
  echo Starting MySQL database...
  start "PeriodTracker MySQL" /min "E:\xampp\mysql\bin\mysqld.exe" --defaults-file="E:\xampp\mysql\bin\my.ini"
  timeout /t 6 /nobreak >nul
) else (
  echo MySQL is already running.
)

REM --- Start the PHP web server (DB over TCP) ---
set DB_HOST=127.0.0.1
echo Starting web server on http://localhost:8000 ...
start "PeriodTracker Web" "E:\xampp\php\php.exe" -S 127.0.0.1:8000 -t "E:\xampp\htdocs\CSE370Project"
timeout /t 2 /nobreak >nul

start "" http://localhost:8000/index.php
echo.
echo PeriodTracker is running at  http://localhost:8000
echo Demo login:  sunayna@demo.test  /  Password1
echo.
echo Leave the two small popup windows open. Run stop.bat (or close them) to stop.
pause
