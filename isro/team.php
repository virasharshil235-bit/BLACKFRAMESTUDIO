<?php
// =========================================================================
// 1. STRICT ADMIN LOGIN CHECK & INITIALIZATION
// =========================================================================
require_once __DIR__ . '/../config/db.php';
bf_require_admin_login();

$admin_name = $_SESSION['user_name'] ?? 'Harshil Krishu';

// AUTO-CREATION: Ensure team table exists
$create_team_table = "CREATE TABLE IF NOT EXISTS `team` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(255) NOT NULL DEFAULT '',
  `bio` TEXT,
  `role` VARCHAR(100),
  `email` VARCHAR(150),
  `phone` VARCHAR(50),
  `image` VARCHAR(255),
  `status` VARCHAR(50) DEFAULT 'Active',
  `is_core` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
mysqli_query($conn, $create_team_table);

// AUTO-FIX: Ensure ALL required columns exist
$required_columns = [
    'name'    => "VARCHAR(255) NOT NULL DEFAULT ''",
    'bio'     => "TEXT",
    'role'    => "VARCHAR(100)",
    'email'   => "VARCHAR(150)",
    'phone'   => "VARCHAR(50)",
    'image'   => "VARCHAR(255)",
    'status'  => "VARCHAR(50) DEFAULT 'Active'",
    'is_core' => "TINYINT(1) DEFAULT 0"
];

foreach ($required_columns as $col => $definition) {
    $check_col = mysqli_query($conn, "SHOW COLUMNS FROM `team` LIKE '$col'");
    if ($check_col && mysqli_num_rows($check_col) == 0) {
        mysqli_query($conn, "ALTER TABLE `team` ADD COLUMN `$col` $definition");
    }
}

// =========================================================================
// 2. ACTION HANDLER (ADD, EDIT, DELETE PROCESSOR)
// =========================================================================

// DELETE ACTION
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    if (bf_verify_csrf($_GET['csrf'] ?? '')) {
        $delete_id = (int)$_GET['id'];
        $stmt_del = mysqli_prepare($conn, "DELETE FROM team WHERE id = ?");
        if ($stmt_del) {
            mysqli_stmt_bind_param($stmt_del, "i", $delete_id);
            mysqli_stmt_execute($stmt_del);
            mysqli_stmt_close($stmt_del);
        }
    }
    header("Location: team.php");
    exit;
}

// POST SAVE ACTION (ADD & EDIT)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_member'])) {
    if (!bf_verify_csrf($_POST['csrf_token'] ?? '')) {
        header("Location: team.php");
        exit;
    }
    $member_id = isset($_POST['member_id']) ? (int)$_POST['member_id'] : 0;
    $name     = trim($_POST['name'] ?? '');
    $role     = trim($_POST['role'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $bio      = trim($_POST['bio'] ?? '');
    $status   = trim($_POST['status'] ?? 'Active');
    $is_core  = isset($_POST['is_core']) ? 1 : 0;
    $image    = trim($_POST['existing_image'] ?? 'assets/images/avatar/avatar.jpg');

    // Secure Image File Upload Logic
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'assets/images/team/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

        if (in_array($file_ext, $allowed_extensions)) {
            $new_filename = 'team_' . time() . '_' . rand(1000, 9999) . '.' . $file_ext;
            $target_path = $upload_dir . $new_filename;

            if (move_uploaded_file($_FILES['image']['tmp_name'], $target_path)) {
                $image = $target_path;
            }
        }
    }

    if ($member_id > 0) {
        // UPDATE existing record
        $sql_update = "UPDATE team SET name=?, role=?, email=?, phone=?, bio=?, status=?, is_core=?, image=? WHERE id=?";
        $stmt_up = mysqli_prepare($conn, $sql_update);
        if ($stmt_up) {
            mysqli_stmt_bind_param($stmt_up, "ssssssisi", $name, $role, $email, $phone, $bio, $status, $is_core, $image, $member_id);
            mysqli_stmt_execute($stmt_up);
            mysqli_stmt_close($stmt_up);
        }
    } else {
        // INSERT new record
        $sql_insert = "INSERT INTO team (name, role, email, phone, bio, status, is_core, image) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt_in = mysqli_prepare($conn, $sql_insert);
        if ($stmt_in) {
            mysqli_stmt_bind_param($stmt_in, "ssssssis", $name, $role, $email, $phone, $bio, $status, $is_core, $image);
            mysqli_stmt_execute($stmt_in);
            mysqli_stmt_close($stmt_in);
        }
    }

    header("Location: team.php");
    exit;
}

// PRE-POPULATE DATA FOR EDIT MODAL
$edit_member = null;
$show_modal = false;

if (isset($_GET['action'])) {
    if ($_GET['action'] === 'add') {
        $show_modal = true;
    } elseif ($_GET['action'] === 'edit' && isset($_GET['id'])) {
        $edit_id = (int)$_GET['id'];
        $stmt_edit = mysqli_prepare($conn, "SELECT * FROM team WHERE id = ?");
        if ($stmt_edit) {
            mysqli_stmt_bind_param($stmt_edit, "i", $edit_id);
            mysqli_stmt_execute($stmt_edit);
            $res = mysqli_stmt_get_result($stmt_edit);
            if ($res && $row = mysqli_fetch_assoc($res)) {
                $edit_member = $row;
                $show_modal = true;
            }
            mysqli_stmt_close($stmt_edit);
        }
    }
}

// =========================================================================
// 3. METRICS AGGREGATION ENGINE
// =========================================================================
$total_members = 0;
$active_members = 0;
$core_members = 0;
$total_roles = 0;

$res_total = mysqli_query($conn, "SELECT COUNT(*) AS total FROM team");
if ($res_total) { $total_members = mysqli_fetch_assoc($res_total)['total']; }

$res_active = mysqli_query($conn, "SELECT COUNT(*) AS total FROM team WHERE status = 'Active'");
if ($res_active) { $active_members = mysqli_fetch_assoc($res_active)['total']; }

$res_core = mysqli_query($conn, "SELECT COUNT(*) AS total FROM team WHERE is_core = 1");
if ($res_core) { $core_members = mysqli_fetch_assoc($res_core)['total']; }

$res_roles = mysqli_query($conn, "SELECT COUNT(DISTINCT role) AS total FROM team WHERE role IS NOT NULL AND role != ''");
if ($res_roles) { $total_roles = mysqli_fetch_assoc($res_roles)['total']; }

// =========================================================================
// 4. FILTER & SEARCH PROCESSING PIPELINE
// =========================================================================
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_role = isset($_GET['role']) ? trim($_GET['role']) : '';
$filter_status = isset($_GET['status']) ? trim($_GET['status']) : '';

$sql = "SELECT * FROM team WHERE 1=1";
$params = [];
$types = "";

if ($search_query !== '') {
    $sql .= " AND (name LIKE ? OR bio LIKE ? OR email LIKE ?)";
    $wildcard = "%" . $search_query . "%";
    $params[] = $wildcard;
    $params[] = $wildcard;
    $params[] = $wildcard;
    $types .= "sss";
}

if ($filter_role !== '') {
    $sql .= " AND role = ?";
    $params[] = $filter_role;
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
    $team_result = mysqli_stmt_get_result($stmt);
} else {
    $team_result = mysqli_query($conn, "SELECT * FROM team ORDER BY id DESC");
}

$roles_list = [];
$res_roles_list = mysqli_query($conn, "SELECT DISTINCT role FROM team WHERE role IS NOT NULL AND role != ''");
if ($res_roles_list) {
    while ($r_row = mysqli_fetch_assoc($res_roles_list)) {
        $roles_list[] = $r_row['role'];
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="BlackFrame Studio Professional Team Management Grid">
  <title>Team Management | BlackFrame Studio</title>

  <!-- ⚡ INSTANT THEME INITIALIZER (PREVENTS FLICKERING ACROSS PAGES) -->
  <script>
    (function () {
      const savedTheme = localStorage.getItem('theme') || 'dark';
      document.documentElement.setAttribute('data-bs-theme', savedTheme);
    })();
  </script>

  <!-- Google Fonts: Plus Jakarta Sans -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

  <!-- Bootstrap 5 & Icons -->
  <link rel="stylesheet" href="assets/css/bootstrap.min.css">
  <link rel="stylesheet" href="assets/vendors/bootstrap-icons/bootstrap-icons.css">

  <style>
    /* ==========================================================================
       THEME VARIABLES (EXACT MATCH WITH INDEX.PHP)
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
      cursor: pointer;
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

    /* Stat Cards Specific Glows */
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
    }

    .pill-active   { background: rgba(16, 185, 129, 0.15); color: var(--accent-emerald); border: 1px solid rgba(16, 185, 129, 0.3); }
    .pill-inactive { background: rgba(148, 163, 184, 0.15); color: var(--text-muted); border: 1px solid rgba(148, 163, 184, 0.3); }

    /* Ultra Buttons */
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
    }

    .btn-glass:hover {
      background: rgba(125, 125, 125, 0.12);
      border-color: var(--border-glow);
      color: var(--text-heading);
    }

    /* Modal Form Controls (Glass Synced) */
    .modal-content {
      background: var(--bg-card);
      border: 1px solid var(--border-glass);
      backdrop-filter: blur(20px);
      border-radius: var(--radius-xl);
      color: var(--text-heading);
    }

    .form-control, .form-select {
      background: rgba(125, 125, 125, 0.05);
      border: 1px solid var(--border-glass);
      color: var(--text-heading);
      border-radius: var(--radius-md);
    }

    .form-control:focus, .form-select:focus {
      background: rgba(125, 125, 125, 0.1);
      border-color: var(--accent-violet);
      color: var(--text-heading);
      box-shadow: 0 0 15px rgba(99, 102, 241, 0.2);
    }
  </style>
</head>

<body>
  <div class="admin-shell">
    <!-- Sidebar Navigation (Synced Exactly) -->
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
        <a class="nav-link" href="portfolio.php">
          <span class="nav-icon"><i class="bi bi-collection-play"></i></span>
          <span>Portfolio</span>
        </a>
        <a class="nav-link active" href="team.php">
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
      <!-- Navbar (Synced Exactly) -->
      <nav class="navbar admin-navbar">
        <div class="container-fluid px-4">
          <div class="glass-input-group d-none d-md-flex">
            <i class="bi bi-search text-muted"></i>
            <input type="text" placeholder="Search commands, projects, clients...">
          </div>

          <div class="d-flex align-items-center gap-3 ms-auto">
            <!-- Functional Theme Switcher Button -->
            <button class="icon-btn" id="themeToggleBtn" title="Toggle Theme">
              <i class="bi bi-moon-stars" id="themeIcon"></i>
            </button>
            
            <!-- Functional Notification Dropdown -->
            <div class="dropdown">
              <button class="icon-btn position-relative border-0" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Notifications">
                <span class="pulse-dot"></span>
                <i class="bi bi-bell"></i>
              </button>
              <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 p-3 mt-2" style="width: 320px; border-radius: var(--radius-lg); background: var(--bg-card); backdrop-filter: blur(16px);">
                <li class="d-flex align-items-center justify-content-between mb-2 pb-2 border-bottom border-secondary border-opacity-10">
                  <span class="fw-bold fs-7" style="color: var(--text-heading)">Notifications</span>
                  <span class="badge bg-primary-subtle text-primary fs-8">3 New</span>
                </li>
                
                <li>
                  <a class="dropdown-item rounded p-2 mb-1 text-wrap d-flex align-items-start gap-2" href="portfolio.php">
                    <i class="bi bi-upload text-primary fs-6 mt-1"></i>
                    <div>
                      <h6 class="fs-8 mb-0 fw-semibold" style="color: var(--text-heading)">New Portfolio Project Added</h6>
                      <small class="text-muted fs-8">Nike Commercial VFX Rendered • 12m ago</small>
                    </div>
                  </a>
                </li>

                <li>
                  <a class="dropdown-item rounded p-2 mb-1 text-wrap d-flex align-items-start gap-2" href="clients.php">
                    <i class="bi bi-check-circle text-success fs-6 mt-1"></i>
                    <div>
                      <h6 class="fs-8 mb-0 fw-semibold" style="color: var(--text-heading)">Cinematic Package Booked</h6>
                      <small class="text-muted fs-8">Client Rahul Patel paid deposit • 1h ago</small>
                    </div>
                  </a>
                </li>

                <li>
                  <a class="dropdown-item rounded p-2 text-wrap d-flex align-items-start gap-2" href="team.php">
                    <i class="bi bi-person-plus text-info fs-6 mt-1"></i>
                    <div>
                      <h6 class="fs-8 mb-0 fw-semibold" style="color: var(--text-heading)">Senior Colorist Onboarded</h6>
                      <small class="text-muted fs-8">Added to Editing Team Pipeline • 3h ago</small>
                    </div>
                  </a>
                </li>

                <li><hr class="dropdown-divider opacity-25 my-2"></li>
                <li>
                  <a class="dropdown-item text-center text-primary fs-8 fw-semibold py-1" href="#">
                    Mark all as read
                  </a>
                </li>
              </ul>
            </div>

            <div class="vr mx-1 text-secondary opacity-25"></div>

            <!-- Admin User Dropdown -->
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

      <!-- Main Body Area -->
      <main class="p-4">
        <!-- Title Header -->
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
          <div>
            <h2 class="fw-bold mb-1 tracking-tight" style="color: var(--text-heading)">BlackFrame Studio Team</h2>
            <p class="text-muted mb-0 fs-7">Manage crew members, roles, contact details, and professional profiles.</p>
          </div>
          <div>
            <a href="team.php?action=add" class="btn btn-glow"><i class="bi bi-plus-lg me-1"></i> Add Team Member</a>
          </div>
        </div>

        <!-- Metric Stat Cards (Matching Glass Glow Cards) -->
        <div class="row g-3 mb-4">
          <div class="col-12 col-sm-6 col-xl-3">
            <div class="glass-card stat-card glow-violet">
              <div class="stat-icon icon-violet"><i class="bi bi-people-fill"></i></div>
              <p class="text-muted fs-7 font-uppercase fw-semibold mb-1">Total Members</p>
              <div class="d-flex align-items-baseline justify-content-between">
                <span class="stat-value"><?php echo (int)$total_members; ?></span>
              </div>
            </div>
          </div>

          <div class="col-12 col-sm-6 col-xl-3">
            <div class="glass-card stat-card glow-emerald">
              <div class="stat-icon icon-emerald"><i class="bi bi-person-check-fill"></i></div>
              <p class="text-muted fs-7 font-uppercase fw-semibold mb-1">Active Crew</p>
              <div class="d-flex align-items-baseline justify-content-between">
                <span class="stat-value"><?php echo (int)$active_members; ?></span>
              </div>
            </div>
          </div>

          <div class="col-12 col-sm-6 col-xl-3">
            <div class="glass-card stat-card glow-amber">
              <div class="stat-icon icon-amber"><i class="bi bi-star-fill"></i></div>
              <p class="text-muted fs-7 font-uppercase fw-semibold mb-1">Core Team</p>
              <div class="d-flex align-items-baseline justify-content-between">
                <span class="stat-value"><?php echo (int)$core_members; ?></span>
              </div>
            </div>
          </div>

          <div class="col-12 col-sm-6 col-xl-3">
            <div class="glass-card stat-card glow-cyan">
              <div class="stat-icon icon-cyan"><i class="bi bi-briefcase-fill"></i></div>
              <p class="text-muted fs-7 font-uppercase fw-semibold mb-1">Roles / Depts</p>
              <div class="d-flex align-items-baseline justify-content-between">
                <span class="stat-value"><?php echo (int)$total_roles; ?></span>
              </div>
            </div>
          </div>
        </div>

        <!-- Filters Form Container -->
        <div class="glass-card mb-4">
          <form method="GET" action="team.php" class="row g-2 align-items-center">
            <div class="col-12 col-md-4">
              <div class="glass-input-group w-100">
                <i class="bi bi-search text-muted"></i>
                <input type="text" name="search" value="<?php echo htmlspecialchars($search_query, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Search by name or email...">
              </div>
            </div>
            <div class="col-6 col-md-3">
              <select name="role" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Role / Dept ▼</option>
                <?php foreach ($roles_list as $role): ?>
                    <option value="<?php echo htmlspecialchars($role, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $filter_role === $role ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($role, ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-6 col-md-3">
              <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Status ▼</option>
                <option value="Active" <?php echo $filter_status === 'Active' ? 'selected' : ''; ?>>Active</option>
                <option value="Inactive" <?php echo $filter_status === 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
              </select>
            </div>
            <div class="col-12 col-md-2">
              <a href="team.php" class="btn btn-glass btn-sm w-100">Clear Filters</a>
            </div>
          </form>
        </div>

        <!-- Team Datagrid Table (Exact Index UI Table) -->
        <div class="glass-card">
          <div class="table-responsive">
            <table class="custom-table">
              <thead>
                <tr>
                  <th scope="col" style="width: 80px;">Profile</th>
                  <th scope="col">Member Name</th>
                  <th scope="col">Role</th>
                  <th scope="col">Contact</th>
                  <th scope="col">Status</th>
                  <th scope="col" class="text-end">Action</th>
                </tr>
              </thead>
              <tbody>
                <?php if ($team_result && mysqli_num_rows($team_result) > 0): ?>
                    <?php while ($member = mysqli_fetch_assoc($team_result)): 
                        $is_act = (strtolower($member['status'] ?? '') === 'active');
                        $status_badge = $is_act ? 'pill-active' : 'pill-inactive';
                        $img_src = !empty($member['image']) ? bf_media_url($member['image']) : 'assets/images/avatar/avatar.jpg';
                    ?>
                        <tr>
                          <td>
                            <img src="<?php echo $img_src; ?>" class="rounded-circle border border-secondary object-fit-cover" style="width: 44px; height: 44px;" alt="Profile">
                          </td>
                          <td>
                            <div class="fw-bold" style="color: var(--text-heading);"><?php echo htmlspecialchars($member['name'] ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?></div>
                            <small class="text-muted d-block text-truncate" style="max-width: 250px;"><?php echo htmlspecialchars($member['bio'] ?? '', ENT_QUOTES, 'UTF-8'); ?></small>
                          </td>
                          <td><span class="text-info small fw-semibold"><?php echo htmlspecialchars($member['role'] ?? 'General', ENT_QUOTES, 'UTF-8'); ?></span></td>
                          <td>
                              <span class="small d-block" style="color: var(--text-heading);"><i class="bi bi-envelope me-1 text-muted"></i><?php echo htmlspecialchars($member['email'] ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?></span>
                              <?php if (!empty($member['phone'])): ?>
                                <span class="small text-muted d-block"><i class="bi bi-telephone me-1"></i><?php echo htmlspecialchars($member['phone'], ENT_QUOTES, 'UTF-8'); ?></span>
                              <?php endif; ?>
                          </td>
                          <td>
                            <span class="status-pill <?php echo $status_badge; ?>"><?php echo htmlspecialchars($member['status'] ?? 'Active', ENT_QUOTES, 'UTF-8'); ?></span>
                          </td>
                          <td class="text-end">
                            <a href="team.php?action=edit&id=<?php echo $member['id']; ?>" class="btn btn-sm btn-glass me-1"><i class="bi bi-pencil"></i></a>
                            <a href="team.php?action=delete&id=<?php echo $member['id']; ?>&csrf=<?php echo urlencode($_SESSION['csrf_token']); ?>" class="btn btn-sm btn-glass text-danger" onclick="return confirm('Are you sure you want to delete this team member?');"><i class="bi bi-trash"></i></a>
                          </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                      <td colspan="6" class="text-center text-muted py-4">No team members found.</td>
                    </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </main>
    </div>
  </div>

  <!-- Add/Edit Modal (Synced Design) -->
  <?php if ($show_modal): ?>
  <div class="modal fade show" tabindex="-1" style="display: block; background: rgba(0,0,0,0.6);" aria-modal="true" role="dialog">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content p-3 shadow-lg">
        <div class="modal-header border-0">
          <h5 class="modal-title fw-bold" style="color: var(--text-heading)"><?php echo $edit_member ? 'Edit Team Member' : 'Add New Team Member'; ?></h5>
          <a href="team.php" class="btn-close btn-close-white"></a>
        </div>
        <form method="POST" action="team.php" enctype="multipart/form-data">
          <?php echo bf_csrf_input(); ?>
          <div class="modal-body">
            <input type="hidden" name="member_id" value="<?php echo $edit_member['id'] ?? 0; ?>">
            <input type="hidden" name="existing_image" value="<?php echo htmlspecialchars($edit_member['image'] ?? 'assets/images/avatar/avatar.jpg', ENT_QUOTES, 'UTF-8'); ?>">
            
            <div class="mb-3">
              <label class="form-label fs-7">Full Name</label>
              <input type="text" name="name" class="form-control" required value="<?php echo htmlspecialchars($edit_member['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
            </div>
            <div class="mb-3">
              <label class="form-label fs-7">Role / Department</label>
              <input type="text" name="role" class="form-control" value="<?php echo htmlspecialchars($edit_member['role'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
            </div>
            <div class="row">
              <div class="col-md-6 mb-3">
                <label class="form-label fs-7">Email</label>
                <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($edit_member['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label fs-7">Phone</label>
                <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($edit_member['phone'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label fs-7">Bio / Description</label>
              <textarea name="bio" class="form-control" rows="3"><?php echo htmlspecialchars($edit_member['bio'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
            </div>
            <div class="row">
              <div class="col-md-6 mb-3">
                <label class="form-label fs-7">Status</label>
                <select name="status" class="form-select">
                  <option value="Active" <?php echo (isset($edit_member['status']) && $edit_member['status'] === 'Active') ? 'selected' : ''; ?>>Active</option>
                  <option value="Inactive" <?php echo (isset($edit_member['status']) && $edit_member['status'] === 'Inactive') ? 'selected' : ''; ?>>Inactive</option>
                </select>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label fs-7">Profile Photo</label>
                <input type="file" name="image" class="form-control">
              </div>
            </div>
            <div class="form-check mb-3">
              <input class="form-check-input" type="checkbox" name="is_core" value="1" id="isCoreCheck" <?php echo (isset($edit_member['is_core']) && $edit_member['is_core'] == 1) ? 'checked' : ''; ?>>
              <label class="form-check-label fs-7" for="isCoreCheck">Mark as Core Team Member</label>
            </div>
          </div>
          <div class="modal-footer border-0">
            <a href="team.php" class="btn btn-glass">Cancel</a>
            <button type="submit" name="save_member" class="btn btn-glow">Save Changes</button>
          </div>
        </form>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <!-- JS Scripts -->
  <script src="assets/js/bootstrap.bundle.min.js"></script>
  <script>
    document.addEventListener("DOMContentLoaded", function () {
      const themeToggleBtn = document.getElementById('themeToggleBtn');
      const themeIcon = document.getElementById('themeIcon');
      const htmlTag = document.documentElement;

      const currentTheme = htmlTag.getAttribute('data-bs-theme') || 'dark';
      updateIcon(currentTheme);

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