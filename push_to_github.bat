@echo off
title Push BlackFrame Studio to GitHub
cd /d "C:\xampp\htdocs\blackframe_studio"
echo ========================================================
echo   Pushing BlackFrame Studio to GitHub (main branch)...
echo ========================================================
echo.
git push -u origin main
echo.
echo ========================================================
if %errorlevel% equ 0 (
    echo SUCCESS! Code successfully pushed to GitHub.
) else (
    echo Failed with error code %errorlevel%.
)
echo ========================================================
pause
