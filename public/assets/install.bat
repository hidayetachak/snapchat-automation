@echo off
setlocal enabledelayedexpansion
title SnapBot Installer
echo ======================================
echo      SnapBot Automatic Installer
echo ======================================
echo.

REM
REM 
REM 
where node >nul 2>&1
if %errorlevel% neq 0 (
    echo Node.js not found.
    echo Downloading Node.js LTS...
    powershell -Command "Invoke-WebRequest -Uri 'https://nodejs.org/dist/v22.16.0/node-v22.16.0-x64.msi' -OutFile '%TEMP%\nodejs.msi'"
    echo Installing Node.js...
    msiexec /i "%TEMP%\nodejs.msi" /quiet /norestart
    echo Waiting for installation...
    timeout /t 15 >nul
    set "PATH=%PATH%;C:\Program Files\nodejs"
) else (
    echo Node.js already installed.
)

echo.
echo Node.js Version:
node -v
echo.
echo NPM Version:
npm -v
echo.

REM 
REM 
REM 
if not exist package.json (
    echo Creating package.json...
    call npm init -y
) else (
    echo package.json already exists, skipping init.
)

echo.
echo Installing dependencies...
call npm install playwright dotenv node-fetch bytenode

echo.
echo Installing Playwright browsers...
call npx playwright install chromium
call npx playwright install chrome

REM
REM 
REM 
echo.
if not exist .env (
    echo Creating .env file...
    (
        echo SNAPBOT_API_KEY=
        echo SNAPBOT_API_URL=https://snapbot.bixmax.com/
    ) > .env
    echo .env file created.
) else (
    echo .env file already exists, skipping creation.
)

echo.
echo ======================================
echo Installation Complete
echo ======================================
echo.
echo IMPORTANT: Open the .env file in this folder
echo and paste your API key after the = sign:
echo   SNAPBOT_API_KEY=sb_your_key_here
echo.
echo Then double-click start.bat to run the bot.
echo.
pause