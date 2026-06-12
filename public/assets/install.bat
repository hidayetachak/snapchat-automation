@echo off
cd /d "%~dp0"

if not exist package.json (
    echo Creating package.json...
    call npm init -y
)

echo Installing dependencies...
call npm install playwright dotenv node-fetch bytenode

echo Installing Playwright browsers...
call npx playwright install chromium
call npx playwright install chrome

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
echo Done. Open .env and add your SNAPBOT_API_KEY.
pause