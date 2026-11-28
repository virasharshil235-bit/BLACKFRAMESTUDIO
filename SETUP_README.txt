BLACKFRAME STUDIO - INTEGRATION KIT SETUP GUIDE
================================================

1. FOLDER STRUCTURE
   Extract your friend's two ZIPs AND this kit into:
   C:\xampp\htdocs\blackframe_studio\

   Final layout:
   C:\xampp\htdocs\blackframe_studio\
   ├── config\
   │   └── db.php                      <-- From this kit
   ├── database\
   │   └── blackframe_studio.sql       <-- From this kit
   ├── isro\                           <-- Admin Panel ZIP
   ├── userpanel.blackframe\           <-- User Panel ZIP
   └── cleanup_unused_files.bat        <-- From this kit

2. IMPORT THE DATABASE
   - Start Apache & MySQL in XAMPP Control Panel.
   - Open http://localhost/phpmyadmin
   - Click "Import", select database\blackframe_studio.sql, and click "Go".

3. CONNECT BOTH PANELS TO config\db.php
   - In your Admin Panel PHP files (inside isro\), replace the existing
     mysqli_connect / new mysqli(...) block with:
       require_once __DIR__ . '/../config/db.php';
   - In your User Panel PHP files (inside userpanel.blackframe\userpanel\),
     replace the existing new PDO(...) block with:
       require_once __DIR__ . '/../../config/db.php';
   - In userpanel.blackframe\login.php, use:
       require_once __DIR__ . '/../config/db.php';

4. FIX SHARED UPLOAD IMAGE/VIDEO PATHS
   - In User Panel pages (work.php, services.php, team.php), point image/video
     src paths to:
       ../../isro/uploads/<?php echo htmlspecialchars($row['image']); ?>
     and for portfolio thumbnails:
       ../../isro/uploads/portfolio/<?php echo htmlspecialchars($row['thumbnail']); ?>

5. REMOVE LEFTOVER TEMPLATE FILES
   - Double-click cleanup_unused_files.bat to remove unused adminHMD pages
     and leftover FoodMart grocery template assets.
