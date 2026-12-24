@echo off
setlocal
chcp 65001 >nul
cd /d "%~dp0"

set "BRANCH="
for /f "delims=" %%b in ('git branch --show-current') do set "BRANCH=%%b"
if not "%BRANCH%"=="main" (
    echo You are on branch "%BRANCH%". Switch to main before publishing.
    goto :err
)

echo [1/3] Exporting content and images from the local database...
call php artisan data:export
if errorlevel 1 goto :err

echo.
echo [2/3] Files that will be published:
git add -A
if errorlevel 1 goto :err
git status --short
echo.
echo The live site content will be REPLACED with your local content.
set "OK="
set /p "OK=Publish now? (y/n): "
if /i not "%OK%"=="y" (
    git reset -q
    echo Cancelled. Nothing was published.
    pause
    exit /b 0
)

git diff --cached --quiet
if errorlevel 1 (
    git commit -q -m "Publish site update"
    if errorlevel 1 goto :err
) else (
    echo No new changes to commit.
)

echo.
echo [3/3] Pushing to GitHub...
git push origin main
if errorlevel 1 goto :err

echo.
echo Done. If auto deploy is on, Coolify will now update the live site.
pause
exit /b 0

:err
echo.
echo Publishing stopped. Check the message above.
pause
exit /b 1
