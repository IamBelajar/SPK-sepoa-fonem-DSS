@echo off
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0apply-skills.ps1" %*
exit /b %ERRORLEVEL%
