@echo off
title Pink Moon - stop
echo Stopping Pink Moon...
taskkill /IM php.exe /F >nul 2>&1
taskkill /IM mysqld.exe /F >nul 2>&1
echo Stopped. You can close this window.
timeout /t 2 /nobreak >nul
