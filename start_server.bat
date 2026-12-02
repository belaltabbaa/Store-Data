@echo off
setlocal
cd /d "%~dp0"
set "APP_PHP="

rem An explicit PHP path wins over automatic discovery.
if defined AIDIYAT_PHP (
    call :try_php "%AIDIYAT_PHP%"
    if not defined APP_PHP (
        echo The AIDIYAT_PHP path does not point to a working PHP 8.2+ executable.
        goto failure
    )
)

rem Prefer Laragon PHP when available. No Laragon services are started.
for %%R in ("C:\laragon" "D:\laragon") do (
    for /f "delims=" %%D in ('dir /b /ad /o-n "%%~R\bin\php\php-*" 2^>nul') do (
        call :try_php "%%~R\bin\php\%%D\php.exe"
    )
)
call :try_php "C:\xampp\php\php.exe"
call :try_php "D:\xampp\php\php.exe"
if not defined APP_PHP (
    for /f "delims=" %%P in ('where php 2^>nul') do call :try_php "%%P"
)
if not defined APP_PHP (
    echo PHP 8.2+ was not found. Set AIDIYAT_PHP to your Laragon or XAMPP php.exe path.
    goto failure
)

"%APP_PHP%" "%~dp0scripts\serve.php" %*
set "APP_EXIT=%ERRORLEVEL%"
if not "%APP_EXIT%"=="0" goto failure
exit /b 0

:try_php
if defined APP_PHP exit /b 0
if not exist "%~1" exit /b 0
"%~1" -r "exit(PHP_VERSION_ID >= 80200 ? 0 : 1);" >nul 2>&1
if not errorlevel 1 set "APP_PHP=%~1"
exit /b 0

:failure
echo.
echo Startup failed. See the error above.
pause
exit /b 1
