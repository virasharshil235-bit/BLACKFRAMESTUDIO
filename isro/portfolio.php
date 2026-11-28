<?php
// =========================================================================
// 1. STRICT ADMIN LOGIN CHECK & INITIALIZATION
// =========================================================================
require_once __DIR__ . '/../config/db.php';
bf_require_admin_login();

$admin_name = $_SESSION['user_name'] ?? 'Harshil Krishu';

// AUTO-CREATION: Portfolio table initialization
$table_schema = "CREATE TABLE IF NOT EXISTS `portfolio` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `project_title` VARCHAR(255) NOT NULL,
    `client_name` VARCHAR(255) NOT NULL,
    `category` VARCHAR(100) NOT NULL,
    `editing_type` VARCHAR(100) DEFAULT NULL,
    `description` TEXT DEFAULT NULL,
    `software_used` VARCHAR(255) NOT NULL,
    `thumbnail` VARCHAR(255) DEFAULT NULL,
    `video_file` VARCHAR(255) DEFAULT NULL,
    `demo_video` VARCHAR(255) DEFAULT NULL,
    `status` VARCHAR(50) DEFAULT 'Completed',
    `featured` VARCHAR(20) DEFAULT 'Not Featured',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
mysqli_query($conn, $table_schema);

// AUTO-CREATION: Notifications table initialization
$notifications_schema = "CREATE TABLE IF NOT EXISTS `notifications` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(255) NOT NULL,
    `message` TEXT NOT NULL,
    `is_read` TINYINT(1) DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
mysqli_query($conn, $notifications_schema);

// Seed sample notifications if table is empty
$check_notifs = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM `notifications`");
if ($check_notifs) {
    $row_cnt = mysqli_fetch_assoc($check_notifs)['cnt'];
    if ($row_cnt == 0) {
        mysqli_query($conn, "INSERT INTO `notifications` (`title`, `message`, `is_read`) VALUES 
            ('New Portfolio Project Added', 'Nike Commercial VFX Rendered', 0),
            ('Cinematic Package Booked', 'Client Rahul Patel paid deposit', 0),
            ('Senior Colorist Onboarded', 'Added to Editing Team Pipeline', 0)");
    }
}

// Verification and Schema Hotpatching
$hotpatch_columns = [
    'project_title' => "VARCHAR(255) NOT NULL AFTER `id`",
    'client_name'   => "VARCHAR(255) NOT NULL AFTER `project_title`",
    'category'      => "VARCHAR(100) NOT NULL AFTER `client_name`",
    'editing_type'  => "VARCHAR(100) DEFAULT NULL AFTER `category`",
    'description'   => "TEXT DEFAULT NULL AFTER `editing_type`",
    'software_used' => "VARCHAR(255) NOT NULL AFTER `description`",
    'thumbnail'     => "VARCHAR(255) DEFAULT NULL AFTER `software_used`",
    'video_file'    => "VARCHAR(255) DEFAULT NULL AFTER `thumbnail`",
    'demo_video'    => "VARCHAR(255) DEFAULT NULL AFTER `video_file`",
    'status'        => "VARCHAR(50) DEFAULT 'Completed' AFTER `demo_video`",
    'featured'      => "VARCHAR(20) DEFAULT 'Not Featured' AFTER `status`"
];
foreach ($hotpatch_columns as $col => $definition) {
    $check = mysqli_query($conn, "SHOW COLUMNS FROM `portfolio` LIKE '$col'");
    if (mysqli_num_rows($check) == 0) {
        mysqli_query($conn, "ALTER TABLE `portfolio` ADD `$col` $definition");
    }
}

$categories_pool = ["Instagram Reel", "YouTube Video", "YouTube Shorts", "Commercial Advertisement", "Wedding Film", "Travel Vlog", "Motion Graphics", "Color Grading"];
$upload_dir = 'uploads/portfolio/';
if (!is_dir($upload_dir)) { mkdir($upload_dir, 0777, true); }

function set_system_flash($msg, $type = 'success') {
    $_SESSION['flash_msg'] = $msg;
    $_SESSION['flash_type'] = $type;
}

$action = isset($_GET['action']) ? $_GET['action'] : 'list';
function clean_output($str) { return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8'); }

// HANDLE NOTIFICATION ACTIONS
if (isset($_GET['mark_read'])) {
    $notif_id = (int)$_GET['mark_read'];
    mysqli_query($conn, "UPDATE `notifications` SET `is_read` = 1 WHERE `id` = $notif_id");
    header("Location: portfolio.php");
    exit;
}

if (isset($_GET['mark_all_read'])) {
    mysqli_query($conn, "UPDATE `notifications` SET `is_read` = 1");
    header("Location: portfolio.php");
    exit;
}

// CONTROLLER MUTATIONS (SAVE & DELETE)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_project'])) {
    if (!bf_verify_csrf($_POST['csrf_token'] ?? '')) {
        set_system_flash("Security token mismatch. Please refresh.", "danger");
        header("Location: portfolio.php");
        exit;
    }
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $project_title = trim($_POST['project_title']);
    $client_name = trim($_POST['client_name']);
    $category = $_POST['category'];
    $editing_type = trim($_POST['editing_type'] ?? '');
    $description = trim($_POST['description']);
    $software_used = isset($_POST['software_used']) ? (is_array($_POST['software_used']) ? implode(', ', $_POST['software_used']) : trim($_POST['software_used'])) : '';
    $demo_video = trim($_POST['demo_video'] ?? '');
    $status = $_POST['status'];
    $featured = $_POST['featured'];
    
    $thumbnail_path = $_POST['existing_thumbnail'] ?? '';
    $video_path = $_POST['existing_video_file'] ?? '';

    if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] === UPLOAD_ERR_OK) {
        $thumb_ext = strtolower(pathinfo($_FILES['thumbnail']['name'], PATHINFO_EXTENSION));
        if (in_array($thumb_ext, ['jpg', 'jpeg', 'png', 'webp'])) {
            $new_thumb_name = 'thumb_' . uniqid() . '.' . $thumb_ext;
            if (move_uploaded_file($_FILES['thumbnail']['tmp_name'], $upload_dir . $new_thumb_name)) {
                if (!empty($thumbnail_path) && file_exists($upload_dir . $thumbnail_path)) { @unlink($upload_dir . $thumbnail_path); }
                $thumbnail_path = $new_thumb_name;
            }
        }
    }

    if (isset($_FILES['video_file']) && $_FILES['video_file']['error'] === UPLOAD_ERR_OK) {
        $vid_ext = strtolower(pathinfo($_FILES['video_file']['name'], PATHINFO_EXTENSION));
        if (in_array($vid_ext, ['mp4', 'webm', 'mov', 'ogg'])) {
            $new_vid_name = 'vid_' . uniqid() . '.' . $vid_ext;
            if (move_uploaded_file($_FILES['video_file']['tmp_name'], $upload_dir . $new_vid_name)) {
                if (!empty($video_path) && file_exists($upload_dir . $video_path)) { @unlink($upload_dir . $video_path); }
                $video_path = $new_vid_name;
            }
        }
    }

    if ($id === 0) {
        $stmt = mysqli_prepare($conn, "INSERT INTO `portfolio` (`project_title`, `client_name`, `category`, `editing_type`, `description`, `software_used`, `thumbnail`, `video_file`, `demo_video`, `status`, `featured`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "sssssssssss", $project_title, $client_name, $category, $editing_type, $description, $software_used, $thumbnail_path, $video_path, $demo_video, $status, $featured);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        set_system_flash("New portfolio project added successfully.");
    } else {
        $stmt = mysqli_prepare($conn, "UPDATE `portfolio` SET `project_title` = ?, `client_name` = ?, `category` = ?, `editing_type` = ?, `description` = ?, `software_used` = ?, `thumbnail` = ?, `video_file` = ?, `demo_video` = ?, `status` = ?, `featured` = ? WHERE `id` = ?");
        mysqli_stmt_bind_param($stmt, "sssssssssssi", $project_title, $client_name, $category, $editing_type, $description, $software_used, $thumbnail_path, $video_path, $demo_video, $status, $featured, $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        set_system_flash("Portfolio project updated successfully.");
    }
    header("Location: portfolio.php");
    exit;
}

if ($action === 'delete' && isset($_GET['id'])) {
    if (bf_verify_csrf($_GET['csrf'] ?? '')) {
        $id = (int)$_GET['id'];
        $stmt = mysqli_prepare($conn, "DELETE FROM `portfolio` WHERE `id` = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        set_system_flash("Portfolio item deleted successfully.");
    }
    header("Location: portfolio.php");
    exit;
}

// METRICS CALCULATION
$total_projects = 0;
$completed_projects = 0;
$featured_projects = 0;

$res_total = mysqli_query($conn, "SELECT COUNT(*) AS total FROM portfolio");
if ($res_total) { $total_projects = mysqli_fetch_assoc($res_total)['total']; }

$res_comp = mysqli_query($conn, "SELECT COUNT(*) AS total FROM portfolio WHERE status = 'Completed'");
if ($res_comp) { $completed_projects = mysqli_fetch_assoc($res_comp)['total']; }

$res_feat = mysqli_query($conn, "SELECT COUNT(*) AS total FROM portfolio WHERE featured = 'Featured'");
if ($res_feat) { $featured_projects = mysqli_fetch_assoc($res_feat)['total']; }

// FETCH NOTIFICATIONS
$notifications_res = mysqli_query($conn, "SELECT * FROM `notifications` ORDER BY `id` DESC LIMIT 5");
$unread_count_res = mysqli_query($conn, "SELECT COUNT(*) as unread FROM `notifications` WHERE `is_read` = 0");
$unread_count = 0;
if ($unread_count_res) {
    $unread_count = mysqli_fetch_assoc($unread_count_res)['unread'];
}

// FILTER & SEARCH PROCESSING PIPELINE
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_category = isset($_GET['category']) ? trim($_GET['category']) : '';
$filter_status = isset($_GET['status']) ? trim($_GET['status']) : '';

$sql = "SELECT * FROM portfolio WHERE 1=1";
$params = [];
$types = "";

if ($search_query !== '') {
    $sql .= " AND (project_title LIKE ? OR client_name LIKE ? OR description LIKE ?)";
    $wildcard = "%" . $search_query . "%";
    $params[] = $wildcard; $params[] = $wildcard; $params[] = $wildcard;
    $types .= "sss";
}

if ($filter_category !== '') {
    $sql .= " AND category = ?";
    $params[] = $filter_category;
    $types .= "s";
}

if ($filter_status !== '') {
    $sql .= " AND status = ?";
    $params[] = $filter_status;
    $types .= "s";
}

$sql .= " ORDER BY id DESC";

$stmt = mysqli_prepare($conn, $sql);
if ($stmt) {
    if (!empty($params)) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $portfolio_dataset = mysqli_stmt_get_result($stmt);
} else {
    $portfolio_dataset = mysqli_query($conn, "SELECT * FROM portfolio ORDER BY id DESC");
}

$categories_list = $categories_pool;
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="BlackFrame Studio Professional Portfolio Management">
  <title>Portfolio | BlackFrame Studio</title>

  <!-- ⚡ INSTANT THEME INITIALIZER (PREVENTS FLICKERING ACROSS PAGES) -->
  <script>
    (function () {
      const savedTheme = localStorage.getItem('theme') || 'dark';
      document.documentElement.setAttribute('data-bs-theme', savedTheme);
    })();
  </script>

  <!-- Google Fonts: Inter & Plus Jakarta Sans -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

  <!-- Bootstrap 5 & Icons -->
  <link rel="stylesheet" href="assets/css/bootstrap.min.css">
  <link rel="stylesheet" href="assets/vendors/bootstrap-icons/bootstrap-icons.css">

  <style>
    /* ==========================================================================
       THEME VARIABLES (DARK & LIGHT DUAL SUPPORT - EXACT INDEX.PHP SYSTEM)
       ========================================================================== */
    [data-bs-theme="dark"] {
      --bg-dark: #07090e;
      --bg-card: rgba(18, 22, 33, 0.75);
      --bg-card-hover: rgba(26, 32, 48, 0.85);
      --border-glass: rgba(255, 255, 255, 0.07);
      --border-glow: rgba(99, 102, 241, 0.3);
      --sidebar-bg: rgba(11, 14, 22, 0.85);
      
      --accent-violet: #6366f1;
      --accent-cyan: #06b6d4;
      --accent-emerald: #10b981;
      --accent-amber: #f59e0b;
      --accent-rose: #f43f5e;

      --text-heading: #f8fafc;
      --text-body: #94a3b8;
      --text-muted: #64748b;
    }

    [data-bs-theme="light"] {
      --bg-dark: #f1f5f9;
      --bg-card: rgba(255, 255, 255, 0.85);
      --bg-card-hover: rgba(255, 255, 255, 0.95);
      --border-glass: rgba(0, 0, 0, 0.08);
      --border-glow: rgba(99, 102, 241, 0.2);
      --sidebar-bg: rgba(255, 255, 255, 0.85);
      
      --accent-violet: #4f46e5;
      --accent-cyan: #0284c7;
      --accent-emerald: #059669;
      --accent-amber: #d97706;
      --accent-rose: #e11d48;

      --text-heading: #0f172a;
      --text-body: #475569;
      --text-muted: #64748b;
    }

    :root {
      --radius-xl: 20px;
      --radius-lg: 14px;
      --radius-md: 10px;
    }

    body {
      background-color: var(--bg-dark) !important;
      color: var(--text-body);
      font-family: 'Plus Jakarta Sans', sans-serif;
      overflow-x: hidden;
      transition: background-color 0.3s ease, color 0.3s ease;
    }

    /* Fix Notification & Dropdown Layering */
    .admin-navbar {
      position: relative;
      z-index: 1050;
    }

    .dropdown-menu {
      z-index: 9999 !important;
    }

    /* Ambient Glow Background Effect */
    body::before {
      content: '';
      position: fixed;
      top: -15%;
      left: 20%;
      width: 600px;
      height: 600px;
      background: radial-gradient(circle, rgba(99, 102, 241, 0.12) 0%, rgba(0,0,0,0) 70%);
      pointer-events: none;
      z-index: 0;
    }

    .admin-shell {
      display: flex;
      min-height: 100vh;
      position: relative;
      z-index: 1;
    }

    /* Ultra Modern Sidebar */
    .admin-sidebar {
      width: 280px;
      background: var(--sidebar-bg);
      backdrop-filter: blur(20px);
      border-right: 1px solid var(--border-glass);
      display: flex;
      flex-direction: column;
      padding: 1.5rem 1rem;
      z-index: 100;
      transition: background 0.3s ease;
    }

    .brand-mark {
      display: flex;
      align-items: center;
      gap: 12px;
      text-decoration: none;
      padding: 0.5rem;
      margin-bottom: 2rem;
    }

    .brand-icon {
      width: 44px;
      height: 44px;
      background: linear-gradient(135deg, var(--accent-violet), var(--accent-cyan));
      border-radius: var(--radius-md);
      display: flex;
      align-items: center;
      justify-content: center;
      color: #fff;
      font-size: 1.35rem;
      box-shadow: 0 0 20px rgba(99, 102, 241, 0.4);
    }

    .brand-title {
      font-weight: 800;
      font-size: 1.2rem;
      color: var(--text-heading);
      letter-spacing: -0.5px;
      line-height: 1.1;
    }

    .brand-subtitle {
      font-size: 0.7rem;
      color: var(--accent-violet);
      text-transform: uppercase;
      letter-spacing: 2px;
      font-weight: 700;
    }

    .nav-label {
      font-size: 0.68rem;
      text-transform: uppercase;
      letter-spacing: 1.5px;
      color: var(--text-muted);
      font-weight: 700;
      padding: 0 1rem;
      margin-bottom: 0.5rem;
    }

    .sidebar-nav {
      display: flex;
      flex-direction: column;
      gap: 4px;
    }

    .sidebar-nav .nav-link {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 12px 16px;
      color: var(--text-body);
      border-radius: var(--radius-md);
      font-weight: 600;
      font-size: 0.9rem;
      transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
      text-decoration: none;
      border: 1px solid transparent;
    }

    .sidebar-nav .nav-link:hover {
      color: var(--text-heading);
      background: rgba(125, 125, 125, 0.08);
      border-color: var(--border-glass);
    }

    .sidebar-nav .nav-link.active {
      color: var(--text-heading);
      background: linear-gradient(90deg, rgba(99, 102, 241, 0.18), rgba(99, 102, 241, 0.02));
      border: 1px solid var(--border-glow);
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
    }

    .sidebar-nav .nav-link.active .nav-icon {
      color: var(--accent-violet);
      filter: drop-shadow(0 0 8px var(--accent-violet));
    }

    /* Main Area */
    .admin-main {
      flex: 1;
      display: flex;
      flex-direction: column;
      min-width: 0;
    }

    /* Header Navbar */
    .admin-navbar {
      background: var(--bg-dark) !important;
      backdrop-filter: blur(15px);
      border-bottom: 1px solid var(--border-glass);
      padding: 1rem 0;
      transition: background 0.3s ease;
    }

    .glass-input-group {
      background: rgba(125, 125, 125, 0.05);
      border: 1px solid var(--border-glass);
      border-radius: 30px;
      padding: 4px 16px;
      display: flex;
      align-items: center;
      width: 320px;
      transition: all 0.3s;
    }

    .glass-input-group:focus-within {
      border-color: var(--accent-violet);
      box-shadow: 0 0 15px rgba(99, 102, 241, 0.2);
    }

    .glass-input-group input {
      background: transparent;
      border: none;
      color: var(--text-heading);
      font-size: 0.85rem;
      outline: none;
      width: 100%;
      padding-left: 8px;
    }

    .icon-btn {
      width: 42px;
      height: 42px;
      border-radius: 50%;
      background: rgba(125, 125, 125, 0.05);
      border: 1px solid var(--border-glass);
      color: var(--text-heading);
      display: flex;
      align-items: center;
      justify-content: center;
      transition: all 0.25s;
      position: relative;
    }

    .icon-btn:hover {
      background: rgba(125, 125, 125, 0.12);
      border-color: var(--border-glow);
    }

    .pulse-dot {
      width: 8px;
      height: 8px;
      background: var(--accent-rose);
      border-radius: 50%;
      position: absolute;
      top: 10px;
      right: 10px;
      box-shadow: 0 0 10px var(--accent-rose);
    }

    /* Glassmorphism Cards */
    .glass-card {
      background: var(--bg-card);
      backdrop-filter: blur(16px);
      border: 1px solid var(--border-glass);
      border-radius: var(--radius-xl);
      padding: 1.5rem;
      transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
      position: relative;
      overflow: hidden;
    }

    .glass-card:hover {
      background: var(--bg-card-hover);
      border-color: var(--border-glow);
      transform: translateY(-3px);
      box-shadow: 0 12px 30px rgba(0, 0, 0, 0.08);
    }

    /* Stat Cards Glows */
    .stat-card::after {
      content: '';
      position: absolute;
      top: 0;
      right: 0;
      width: 120px;
      height: 120px;
      border-radius: 50%;
      filter: blur(50px);
      opacity: 0.15;
      pointer-events: none;
    }

    .glow-violet::after { background: var(--accent-violet); }
    .glow-cyan::after   { background: var(--accent-cyan); }
    .glow-emerald::after{ background: var(--accent-emerald); }
    .glow-amber::after  { background: var(--accent-amber); }

    .stat-icon {
      width: 48px;
      height: 48px;
      border-radius: var(--radius-lg);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.35rem;
      margin-bottom: 1.25rem;
    }

    .icon-violet { background: rgba(99, 102, 241, 0.15); color: var(--accent-violet); }
    .icon-cyan   { background: rgba(6, 182, 212, 0.15);  color: var(--accent-cyan); }
    .icon-emerald{ background: rgba(16, 185, 129, 0.15); color: var(--accent-emerald); }
    .icon-amber  { background: rgba(245, 158, 11, 0.15); color: var(--accent-amber); }

    .stat-value {
      font-size: 2.25rem;
      font-weight: 800;
      color: var(--text-heading);
      letter-spacing: -1px;
      line-height: 1;
    }

    .trend-badge {
      font-size: 0.75rem;
      padding: 4px 8px;
      border-radius: 20px;
      font-weight: 700;
      display: inline-flex;
      align-items: center;
      gap: 4px;
    }

    .trend-up { background: rgba(16, 185, 129, 0.15); color: var(--accent-emerald); }

    /* Tables UI */
    .table-responsive {
      border-radius: var(--radius-lg);
    }

    .custom-table {
      width: 100%;
      border-collapse: separate;
      border-spacing: 0 8px;
    }

    .custom-table th {
      padding: 12px 16px;
      color: var(--text-muted);
      font-size: 0.75rem;
      text-transform: uppercase;
      letter-spacing: 1px;
      font-weight: 700;
      border: none;
    }

    .custom-table tbody tr {
      background: rgba(125, 125, 125, 0.03);
      transition: all 0.2s;
    }

    .custom-table tbody tr:hover {
      background: rgba(125, 125, 125, 0.08);
      transform: scale(1.002);
    }

    .custom-table td {
      padding: 16px;
      color: var(--text-heading);
      border-top: 1px solid var(--border-glass);
      border-bottom: 1px solid var(--border-glass);
      font-size: 0.9rem;
      vertical-align: middle;
    }

    .custom-table td:first-child {
      border-left: 1px solid var(--border-glass);
      border-top-left-radius: var(--radius-md);
      border-bottom-left-radius: var(--radius-md);
    }

    .custom-table td:last-child {
      border-right: 1px solid var(--border-glass);
      border-top-right-radius: var(--radius-md);
      border-bottom-right-radius: var(--radius-md);
    }

    /* Custom Badges */
    .status-pill {
      padding: 5px 12px;
      border-radius: 30px;
      font-size: 0.75rem;
      font-weight: 700;
      letter-spacing: 0.3px;
      display: inline-block;
    }

    .pill-completed { background: rgba(16, 185, 129, 0.15); color: var(--accent-emerald); border: 1px solid rgba(16, 185, 129, 0.3); }
    .pill-editing   { background: rgba(245, 158, 11, 0.15); color: var(--accent-amber); border: 1px solid rgba(245, 158, 11, 0.3); }
    .pill-featured  { background: rgba(99, 102, 241, 0.15); color: var(--accent-violet); border: 1px solid rgba(99, 102, 241, 0.3); }

    /* Ultra Buttons & Inputs */
    .btn-glow {
      background: linear-gradient(135deg, var(--accent-violet), #4f46e5);
      color: #fff !important;
      border: none;
      border-radius: var(--radius-md);
      padding: 8px 18px;
      font-weight: 600;
      font-size: 0.85rem;
      box-shadow: 0 0 20px rgba(99, 102, 241, 0.35);
      transition: all 0.3s;
      display: inline-flex;
      align-items: center;
      text-decoration: none;
    }

    .btn-glow:hover {
      box-shadow: 0 0 30px rgba(99, 102, 241, 0.6);
      transform: translateY(-1px);
    }

    .btn-glass {
      background: rgba(125, 125, 125, 0.05);
      border: 1px solid var(--border-glass);
      color: var(--text-heading);
      border-radius: var(--radius-md);
      padding: 8px 18px;
      font-weight: 600;
      font-size: 0.85rem;
      transition: all 0.25s;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
    }

    .btn-glass:hover {
      background: rgba(125, 125, 125, 0.12);
      border-color: var(--border-glow);
      color: var(--text-heading);
    }

    .glass-input, .glass-select {
      background: rgba(125, 125, 125, 0.05) !important;
      border: 1px solid var(--border-glass) !important;
      color: var(--text-heading) !important;
      border-radius: var(--radius-md);
      padding: 8px 14px;
      font-size: 0.85rem;
      outline: none;
      transition: all 0.25s;
    }

    .glass-input:focus, .glass-select:focus {
      border-color: var(--accent-violet) !important;
      box-shadow: 0 0 15px rgba(99, 102, 241, 0.2) !important;
    }

    .glass-select option {
      background-color: var(--bg-dark);
      color: var(--text-heading);
    }
  </style>
</head>

<body>
  <div class="admin-shell">
    <!-- Sidebar Navigation (EXACT INDEX.PHP SIDEBAR) -->
    <aside class="admin-sidebar" id="adminSidebar">
      <a class="brand-mark" href="index.php">
        <span class="brand-icon"><i class="bi bi-camera-reels-fill"></i></span>
        <div>
          <span class="brand-title">BlackFrame</span>
          <span class="brand-subtitle">Studio</span>
        </div>
      </a>

      <p class="nav-label">Main Menu</p>
      <nav class="sidebar-nav">
        <a class="nav-link" href="index.php">
          <span class="nav-icon"><i class="bi bi-grid-1x2-fill"></i></span>
          <span>Dashboard</span>
        </a>
        <a class="nav-link" href="projects.php">
          <span class="nav-icon"><i class="bi bi-camera-video"></i></span>
          <span>Client Orders</span>
        </a>
        <a class="nav-link" href="services.php">
          <span class="nav-icon"><i class="bi bi-sliders"></i></span>
          <span>Services</span>
        </a>
        <a class="nav-link active" href="portfolio.php">
          <span class="nav-icon"><i class="bi bi-collection-play"></i></span>
          <span>Portfolio</span>
        </a>
        <a class="nav-link" href="team.php">
          <span class="nav-icon"><i class="bi bi-people"></i></span>
          <span>Team</span>
        </a>
        <a class="nav-link" href="clients.php">
          <span class="nav-icon"><i class="bi bi-person-check"></i></span>
          <span>Clients</span>
        </a>
        <a class="nav-link" href="pricing.php">
          <span class="nav-icon"><i class="bi bi-cash-stack"></i></span>
          <span>Pricing</span>
        </a>
      </nav>
    </aside>

    <!-- Main Content Panel -->
    <div class="admin-main">
      <!-- Navbar (EXACT INDEX.PHP NAVBAR) -->
      <nav class="navbar admin-navbar">
        <div class="container-fluid px-4">
          <form method="GET" action="portfolio.php" class="glass-input-group d-none d-md-flex">
            <i class="bi bi-search text-muted"></i>
            <input type="text" name="search" value="<?php echo htmlspecialchars($search_query, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Search commands, projects, clients...">
          </form>

          <div class="d-flex align-items-center gap-3 ms-auto">
            <!-- Functional Theme Switcher Button -->
            <button class="icon-btn" id="themeToggleBtn" title="Toggle Theme">
              <i class="bi bi-moon-stars" id="themeIcon"></i>
            </button>
            
            <!-- Functional Notification Dropdown -->
            <div class="dropdown">
              <button class="icon-btn position-relative border-0" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Notifications">
                <?php if ($unread_count > 0): ?>
                  <span class="pulse-dot"></span>
                <?php endif; ?>
                <i class="bi bi-bell"></i>
              </button>
              <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 p-3 mt-2" style="width: 320px; border-radius: var(--radius-lg); background: var(--bg-card); backdrop-filter: blur(16px);">
                <li class="d-flex align-items-center justify-content-between mb-2 pb-2 border-bottom border-secondary border-opacity-10">
                  <span class="fw-bold fs-7" style="color: var(--text-heading)">Notifications</span>
                  <span class="badge bg-primary-subtle text-primary fs-8"><?php echo (int)$unread_count; ?> New</span>
                </li>
                
                <?php if ($notifications_res && mysqli_num_rows($notifications_res) > 0): ?>
                  <?php while ($notif = mysqli_fetch_assoc($notifications_res)): ?>
                    <li>
                      <a class="dropdown-item rounded p-2 mb-1 text-wrap d-flex align-items-start justify-content-between gap-2 <?php echo $notif['is_read'] ? 'opacity-50' : ''; ?>" href="portfolio.php?mark_read=<?php echo $notif['id']; ?>">
                        <div class="d-flex align-items-start gap-2">
                          <i class="bi bi-info-circle text-primary fs-6 mt-1"></i>
                          <div>
                            <h6 class="fs-8 mb-0 fw-semibold" style="color: var(--text-heading)"><?php echo clean_output($notif['title']); ?></h6>
                            <small class="text-muted fs-8"><?php echo clean_output($notif['message']); ?></small>
                          </div>
                        </div>
                      </a>
                    </li>
                  <?php endwhile; ?>
                <?php else: ?>
                  <li class="text-center p-2 text-muted fs-8">No notifications available.</li>
                <?php endif; ?>

                <?php if ($unread_count > 0): ?>
                  <li><hr class="dropdown-divider opacity-25 my-2"></li>
                  <li>
                    <a class="dropdown-item text-center text-primary fs-8 fw-semibold py-1" href="portfolio.php?mark_all_read=1">
                      Mark all as read
                    </a>
                  </li>
                <?php endif; ?>
              </ul>
            </div>

            <div class="vr mx-1 text-secondary opacity-25"></div>

            <div class="dropdown">
              <button class="btn p-0 border-0 d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown">
                <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold shadow-sm" style="width: 38px; height: 38px; background: linear-gradient(135deg, #ff5500, #ff7733); color: #000; font-weight: 800; font-size: 0.85rem; letter-spacing: 0.05em; border: 2px solid rgba(255,85,0,0.4);">HK</div>
                <span class="fw-semibold d-none d-sm-inline fs-7" style="color: var(--text-heading)"><?php echo htmlspecialchars($admin_name, ENT_QUOTES, 'UTF-8'); ?></span>
                <i class="bi bi-chevron-down text-muted fs-8"></i>
              </button>
              <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 mt-2">
                <li><a class="dropdown-item" href="profile.php">Profile Settings</a></li>
                <li><a class="dropdown-item" href="settings.php">Studio Configuration</a></li>
                <li><hr class="dropdown-divider opacity-25"></li>
                <li><a class="dropdown-item text-danger" href="logout.php">Sign Out</a></li>
              </ul>
            </div>
          </div>
        </div>
      </nav>

      <!-- Main Body Container -->
      <main class="p-4">

        <?php if (isset($_SESSION['flash_msg'])): ?>
            <div class="alert alert-info bg-dark text-white border-secondary alert-dismissible fade show p-3 mb-4 shadow-sm" role="alert">
                <i class="bi bi-info-circle me-2"></i><?php echo $_SESSION['flash_msg']; ?>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['flash_msg']); ?>
        <?php endif; ?>

        <?php if ($action === 'list'): ?>
            <!-- Page Title Header -->
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
              <div>
                <h2 class="fw-bold mb-1 tracking-tight" style="color: var(--text-heading)">Portfolio Showcase Assets</h2>
                <p class="text-muted mb-0 fs-7">Manage video projects, showreel edits, and media pipelines.</p>
              </div>
              <div class="d-flex gap-2">
                <a href="portfolio.php?action=add" class="btn btn-glow"><i class="bi bi-plus-lg me-1"></i> Add Portfolio Asset</a>
              </div>
            </div>

            <!-- Metric Stat Cards (Styled exactly like index.php) -->
            <div class="row g-3 mb-4">
              <div class="col-12 col-md-4">
                <div class="glass-card stat-card glow-violet">
                  <div class="stat-icon icon-violet"><i class="bi bi-collection-play-fill"></i></div>
                  <p class="text-muted fs-7 font-uppercase fw-semibold mb-1">Total Submissions</p>
                  <div class="d-flex align-items-baseline justify-content-between">
                    <span class="stat-value"><?php echo (int)$total_projects; ?></span>
                    <span class="trend-badge trend-up"><i class="bi bi-arrow-up-right"></i> Active</span>
                  </div>
                </div>
              </div>

              <div class="col-12 col-md-4">
                <div class="glass-card stat-card glow-emerald">
                  <div class="stat-icon icon-emerald"><i class="bi bi-check-circle-fill"></i></div>
                  <p class="text-muted fs-7 font-uppercase fw-semibold mb-1">Completed Items</p>
                  <div class="d-flex align-items-baseline justify-content-between">
                    <span class="stat-value"><?php echo (int)$completed_projects; ?></span>
                    <span class="trend-badge trend-up"><i class="bi bi-check-lg"></i> Ready</span>
                  </div>
                </div>
              </div>

              <div class="col-12 col-md-4">
                <div class="glass-card stat-card glow-amber">
                  <div class="stat-icon icon-amber"><i class="bi bi-star-fill"></i></div>
                  <p class="text-muted fs-7 font-uppercase fw-semibold mb-1">Spotlight Featured</p>
                  <div class="d-flex align-items-baseline justify-content-between">
                    <span class="stat-value"><?php echo (int)$featured_projects; ?></span>
                    <span class="text-muted fs-8">Top Pick</span>
                  </div>
                </div>
              </div>
            </div>

            <!-- Search & Filter Controls -->
            <div class="glass-card mb-4 p-3">
                <form method="GET" action="portfolio.php" class="row g-2 align-items-center">
                    <div class="col-12 col-md-5">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-transparent border-end-0 border-secondary text-muted"><i class="bi bi-search"></i></span>
                            <input type="text" name="search" class="form-control form-control-sm border-start-0 glass-input" value="<?php echo htmlspecialchars($search_query, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Search projects or clients...">
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <select name="category" class="form-select form-select-sm glass-select" onchange="this.form.submit()">
                            <option value="">All Categories</option>
                            <?php foreach ($categories_list as $cat): ?>
                                <option value="<?php echo htmlspecialchars($cat, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $filter_category === $cat ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat, ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <select name="status" class="form-select form-select-sm glass-select" onchange="this.form.submit()">
                            <option value="">All Statuses</option>
                            <option value="Completed" <?php echo $filter_status === 'Completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="In Progress" <?php echo $filter_status === 'In Progress' ? 'selected' : ''; ?>>In Progress</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-2">
                        <a href="portfolio.php" class="btn btn-glass btn-sm w-100 text-center justify-content-center">Reset Matrix</a>
                    </div>
                </form>
            </div>

            <!-- Table Container (Index.php Custom Table UI) -->
            <div class="glass-card">
              <div class="table-responsive">
                <table class="custom-table">
                  <thead>
                    <tr>
                      <th style="width: 80px;">Thumbnail</th>
                      <th>Project Detail</th>
                      <th>Category</th>
                      <th>Software Stack</th>
                      <th>Status & Spot</th>
                      <th class="text-end">Actions</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php if ($portfolio_dataset && mysqli_num_rows($portfolio_dataset) > 0): ?>
                      <?php while ($row = mysqli_fetch_assoc($portfolio_dataset)): 
                          $is_comp = (strtolower($row['status'] ?? '') === 'completed');
                          $status_class = $is_comp ? 'pill-completed' : 'pill-editing';
                          
                          $is_feat = (isset($row['featured']) && strtolower($row['featured']) === 'featured');
                          $feat_class = $is_feat ? 'pill-featured' : '';
                          $feat_label = $is_feat ? 'Spotlight' : '';

                          $img_src = bf_media_url($row['thumbnail'] ?? '');
                      ?>
                        <tr>
                          <td>
                            <img src="<?php echo $img_src; ?>" class="rounded border border-secondary" style="width: 44px; height: 44px; object-fit: cover;" alt="Thumb">
                          </td>
                          <td>
                            <div class="fw-bold" style="color: var(--text-heading)"><?php echo htmlspecialchars($row['project_title'] ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?></div>
                            <small class="text-muted d-block text-truncate" style="max-width: 260px;">Client: <?php echo htmlspecialchars($row['client_name'] ?? 'Generic', ENT_QUOTES, 'UTF-8'); ?> | <?php echo htmlspecialchars($row['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?></small>
                          </td>
                          <td><span class="text-muted small fw-semibold"><?php echo htmlspecialchars($row['category'] ?? 'General', ENT_QUOTES, 'UTF-8'); ?></span></td>
                          <td><span class="small text-muted"><i class="bi bi-gear me-1"></i><?php echo htmlspecialchars($row['software_used'] ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?></span></td>
                          <td>
                            <div class="d-flex align-items-center gap-1">
                              <span class="status-pill <?php echo $status_class; ?>"><?php echo htmlspecialchars($row['status'] ?? 'Completed', ENT_QUOTES, 'UTF-8'); ?></span>
                              <?php if ($is_feat): ?>
                                <span class="status-pill <?php echo $feat_class; ?>"><?php echo $feat_label; ?></span>
                              <?php endif; ?>
                            </div>
                          </td>
                          <td class="text-end">
                            <div class="d-inline-flex gap-2">
                              <a href="portfolio.php?action=edit&id=<?php echo (int)$row['id']; ?>" class="btn btn-glass btn-sm" title="Edit"><i class="bi bi-pencil"></i></a>
                              <a href="portfolio.php?action=delete&id=<?php echo (int)$row['id']; ?>&csrf=<?php echo urlencode($_SESSION['csrf_token']); ?>" class="btn btn-glass btn-sm text-danger" onclick="return confirm('Purge portfolio record?')" title="Delete"><i class="bi bi-trash"></i></a>
                            </div>
                          </td>
                        </tr>
                      <?php endwhile; ?>
                    <?php else: ?>
                      <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                          <i class="bi bi-collection-play display-6 d-block mb-2 opacity-25"></i>
                          No projects found in portfolio repository matching criteria.
                        </td>
                      </tr>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>

        <?php elseif ($action === 'add' || $action === 'edit'): 
            $edit_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
            $project = ['id' => 0, 'project_title' => '', 'client_name' => '', 'category' => '', 'editing_type' => '', 'description' => '', 'software_used' => '', 'thumbnail' => '', 'video_file' => '', 'demo_video' => '', 'status' => 'Completed', 'featured' => 'Not Featured'];
            if ($action === 'edit' && $edit_id > 0) {
                $stmt = mysqli_prepare($conn, "SELECT * FROM `portfolio` WHERE `id` = ?");
                mysqli_stmt_bind_param($stmt, "i", $edit_id);
                mysqli_stmt_execute($stmt);
                $project = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?? $project;
                mysqli_stmt_close($stmt);
            }
        ?>

            <!-- Form Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
              <div>
                <h2 class="fw-bold mb-1" style="color: var(--text-heading)"><?php echo $project['id'] > 0 ? 'Edit Portfolio Asset' : 'Add New Portfolio Asset'; ?></h2>
                <p class="text-muted mb-0 fs-7">Configure video asset properties, upload media and modify spotlight preferences.</p>
              </div>
              <div>
                <a href="portfolio.php" class="btn btn-glass"><i class="bi bi-arrow-left me-1"></i> Back to Portfolio</a>
              </div>
            </div>

            <!-- Form Glass Card -->
            <div class="glass-card p-4">
              <form method="POST" action="portfolio.php" enctype="multipart/form-data" class="row g-3">
                <?php echo bf_csrf_input(); ?>
                <input type="hidden" name="id" value="<?php echo $project['id']; ?>">
                <input type="hidden" name="existing_thumbnail" value="<?php echo $project['thumbnail']; ?>">
                <input type="hidden" name="existing_video_file" value="<?php echo $project['video_file']; ?>">

                <div class="col-md-6">
                  <label class="form-label text-muted fs-7 fw-semibold">Project Title</label>
                  <input type="text" name="project_title" class="form-control glass-input" value="<?php echo clean_output($project['project_title']); ?>" placeholder="e.g. Cinematic Commercial Reel" required>
                </div>

                <div class="col-md-6">
                  <label class="form-label text-muted fs-7 fw-semibold">Client Name</label>
                  <input type="text" name="client_name" class="form-control glass-input" value="<?php echo clean_output($project['client_name']); ?>" placeholder="e.g. Nike Studios" required>
                </div>

                <div class="col-md-4">
                  <label class="form-label text-muted fs-7 fw-semibold">Showcase Category</label>
                  <select name="category" class="form-select glass-select">
                    <?php foreach ($categories_pool as $cat): ?>
                      <option value="<?php echo $cat; ?>" <?php echo $project['category'] === $cat ? 'selected' : ''; ?>><?php echo $cat; ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="col-md-4">
                  <label class="form-label text-muted fs-7 fw-semibold">Editing Scope</label>
                  <input type="text" name="editing_type" class="form-control glass-input" value="<?php echo clean_output($project['editing_type']); ?>" placeholder="e.g. Color Grading / VFX">
                </div>

                <div class="col-md-4">
                  <label class="form-label text-muted fs-7 fw-semibold">Software Used</label>
                  <input type="text" name="software_used" class="form-control glass-input" value="<?php echo clean_output($project['software_used']); ?>" placeholder="e.g. Premiere Pro, DaVinci Resolve" required>
                </div>

                <div class="col-md-4">
                  <label class="form-label text-muted fs-7 fw-semibold">Execution Phase</label>
                  <select name="status" class="form-select glass-select">
                    <option value="Completed" <?php echo $project['status'] === 'Completed' ? 'selected' : ''; ?>>Completed</option>
                    <option value="In Progress" <?php echo $project['status'] === 'In Progress' ? 'selected' : ''; ?>>In Progress</option>
                  </select>
                </div>

                <div class="col-md-4">
                  <label class="form-label text-muted fs-7 fw-semibold">Spotlight Status</label>
                  <select name="featured" class="form-select glass-select">
                    <option value="Not Featured" <?php echo $project['featured'] === 'Not Featured' ? 'selected' : ''; ?>>Standard Entry</option>
                    <option value="Featured" <?php echo $project['featured'] === 'Featured' ? 'selected' : ''; ?>>Spotlight Featured</option>
                  </select>
                </div>

                <div class="col-md-4">
                  <label class="form-label text-muted fs-7 fw-semibold">Demo Video Stream URL</label>
                  <input type="url" name="demo_video" class="form-control glass-input" value="<?php echo clean_output($project['demo_video']); ?>" placeholder="https://youtube.com/watch?v=...">
                </div>

                <div class="col-md-6">
                  <label class="form-label text-muted fs-7 fw-semibold">Thumbnail File</label>
                  <input type="file" name="thumbnail" class="form-control glass-input" accept="image/*">
                  <?php if (!empty($project['thumbnail'])): ?>
                    <div class="mt-2 d-flex align-items-center gap-2">
                      <img src="<?php echo bf_media_url($project['thumbnail']); ?>" class="rounded border border-secondary" style="height: 40px; width: 40px; object-fit: cover;" alt="Thumb">
                      <span class="small text-muted">Current File: <?php echo clean_output($project['thumbnail']); ?></span>
                    </div>
                  <?php endif; ?>
                </div>
                <div class="col-md-6">
                  <label class="form-label text-muted fs-7 fw-semibold">Upload Video File (MP4/WebM/MOV)</label>
                  <input type="file" name="video_file" class="form-control glass-input" accept="video/mp4,video/webm,video/quicktime">
                  <?php if (!empty($project['video_file'])): ?>
                    <div class="mt-2 small text-muted">Current Video: <?php echo clean_output($project['video_file']); ?></div>
                  <?php endif; ?>
                </div>

                <div class="col-md-12">
                  <label class="form-label text-muted fs-7 fw-semibold">Production Description</label>
                  <textarea name="description" class="form-control glass-input" rows="4" placeholder="Brief project summary, details and specifications..."><?php echo clean_output($project['description']); ?></textarea>
                </div>

                <div class="col-12 pt-2 d-flex gap-2">
                  <button type="submit" name="save_project" class="btn btn-glow px-4">
                    <i class="bi bi-check-lg me-1"></i> <?php echo $project['id'] > 0 ? 'Update Asset' : 'Save Asset'; ?>
                  </button>
                  <a href="portfolio.php" class="btn btn-glass">Cancel</a>
                </div>
              </form>
            </div>

        <?php endif; ?>

      </main>
    </div>
  </div>

  <!-- Bootstrap JS -->
  <script src="assets/js/bootstrap.bundle.min.js"></script>

  <!-- Global Dark / Light Mode Toggle Logic (Exact index.php script) -->
  <script>
    document.addEventListener("DOMContentLoaded", function () {
      const themeToggleBtn = document.getElementById('themeToggleBtn');
      const themeIcon = document.getElementById('themeIcon');
      const htmlTag = document.documentElement;

      // Sync Icon with saved theme
      const currentTheme = htmlTag.getAttribute('data-bs-theme') || 'dark';
      updateIcon(currentTheme);

      // Toggle Listener
      if (themeToggleBtn) {
        themeToggleBtn.addEventListener('click', function () {
          const activeTheme = htmlTag.getAttribute('data-bs-theme');
          const newTheme = activeTheme === 'dark' ? 'light' : 'dark';
          
          htmlTag.setAttribute('data-bs-theme', newTheme);
          localStorage.setItem('theme', newTheme);
          updateIcon(newTheme);
        });
      }

      function updateIcon(theme) {
        if (themeIcon) {
          if (theme === 'light') {
            themeIcon.className = 'bi bi-sun-fill';
          } else {
            themeIcon.className = 'bi bi-moon-stars';
          }
        }
      }
    });
  </script>
</body>
</html>