@echo off
echo ========================================================
echo  BlackFrame Studio - Unused Template Cleanup Script
echo ========================================================
echo Place this script inside C:\xampp\htdocs\blackframe_studio\
echo and run it AFTER extracting both isro and userpanel.blackframe.
echo.
pause

echo Removing unused adminHMD template pages from isro\...
for %%F in (
  "isro\blank.php"
  "isro\charts.php"
  "isro\alerts.php"
  "isro\modals.php"
  "isro\forms.php"
  "isro\components.php"
  "isro\user-details.php"
  "isro\add-user.php"
  "isro\users.php"
  "isro\create-agent.php"
  "isro\schema.sql"
) do (
  if exist %%F (
    del /f /q %%F
    echo   Deleted %%F
  )
)

echo Removing unused FoodMart grocery images from userpanel.blackframe\userpanel\images\...
for %%P in (
  "userpanel.blackframe\userpanel\images\product-thumb-*.png"
  "userpanel.blackframe\userpanel\images\product-thumbnail-*.jpg"
  "userpanel.blackframe\userpanel\images\product-large-*.jpg"
  "userpanel.blackframe\userpanel\images\category-thumb-*.jpg"
  "userpanel.blackframe\userpanel\images\banner-ad-*.jpg"
  "userpanel.blackframe\userpanel\images\banner-onlineapp.png"
  "userpanel.blackframe\userpanel\images\logo.png"
  "userpanel.blackframe\userpanel\images\logo.svg"
  "userpanel.blackframe\userpanel\readme.txt"
) do (
  if exist %%P (
    del /f /q %%P
    echo   Deleted %%P
  )
)

echo.
echo Cleanup complete!
pause
