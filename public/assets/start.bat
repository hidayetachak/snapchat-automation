@echo off
title SnapBot
cd /d "%~dp0"

echo ======================================
echo            Starting SnapBot
echo ======================================
echo.

REM 
REM 
REM 
where node >nul 2>&1
if %errorlevel% neq 0 (
    echo.
    echo ERROR: Node.js is not installed or not in PATH.
    echo Please run install.bat first.
    echo.
    pause
    exit /b 1
)

REM 
REM 
REM 
if not exist .env (
    echo.
    echo ERROR: .env file not found.
    echo Please run install.bat first.
    echo.
    pause
    exit /b 1
)

findstr /r /c:"^SNAPBOT_API_KEY=.\+" .env >nul 2>&1
if %errorlevel% neq 0 (
    echo.
    echo ERROR: SNAPBOT_API_KEY is not set in your .env file.
    echo.
    echo   1. Open the .env file in this folder with Notepad
    echo   2. Add your key like this:
    echo      SNAPBOT_API_KEY=sb_your_key_here
    echo   3. Save the file and run start.bat again
    echo.
    pause
    exit /b 1
)

REM 
REM 
REM 
if not exist node_modules\bytenode (
    echo.
    echo ERROR: Required modules not found.
    echo Please run install.bat first.
    echo.
    pause
    exit /b 1
)

REM 
REM 
REM 
if not exist bot.jsc (
    echo.
    echo ERROR: bot.jsc not found in this folder.
    echo Make sure bot.jsc is in the same folder as start.bat.
    echo.
    pause
    exit /b 1
)

REM --------------------------------------------------
REM Run the bot
REM --------------------------------------------------
node -r bytenode bot.jsc

echo.
echo ======================================
echo   SnapBot has stopped.
echo ======================================
echo.
pause