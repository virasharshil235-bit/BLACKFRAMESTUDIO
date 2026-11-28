<?php
// =========================================================================
// 1. STRICT ADMIN LOGIN CHECK & INITIALIZATION
// =========================================================================
require_once __DIR__ . '/../config/db.php';
bf_require_admin_login();

$admin_name = $_SESSION['user_name'] ?? 'Harshil Krishu';

// =========================================================================
// 2. DATABASE CONNECTION & SETUP (AUTO-SCHEMA SYNC)
// =========================================================================

// Auto-align structural architecture for the pricing engine
$create_pricing_table = "CREATE TABLE IF NOT EXISTS `pricing` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `package_name` VARCHAR(255) NOT NULL,
  `category` VARCHAR(100) DEFAULT 'SOCIAL',
  `description` TEXT NULL,
  `price` DECIMAL(10,2) DEFAULT 0.00,
  `price_unit` VARCHAR(50) DEFAULT '/ REEL',
  `features` TEXT NULL,
  `demo_video` VARCHAR(255) NULL,
  `status` VARCHAR(50) DEFAULT 'Active',
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";
mysqli_query($conn, $create_pricing_table);

// Check and add missing structural columns individually
$required_columns = [
    'category'    => "ALTER TABLE `pricing` ADD `category` VARCHAR(100) DEFAULT 'SOCIAL' AFTER `package_name`",
    'description' => "ALTER TABLE `pricing` ADD `description` TEXT NULL AFTER `category`",
    'price_unit'  => "ALTER TABLE `pricing` ADD `price_unit` VARCHAR(50) DEFAULT '/ REEL' AFTER `price`",
    'features'    => "ALTER TABLE `pricing` ADD `features` TEXT NULL AFTER `price_unit`",
    'demo_video'  => "ALTER TABLE `pricing` ADD `demo_video` VARCHAR(255) NULL AFTER `features`",
    'status'      => "ALTER TABLE `pricing` ADD `status` VARCHAR(50) DEFAULT 'Active' AFTER `demo_video`"
];

foreach ($required_columns as $col => $alter_query) {
    $col_check = mysqli_query($conn, "SHOW COLUMNS FROM `pricing` LIKE '$col'");
    if ($col_check && mysqli_num_rows($col_check) == 0) {
        mysqli_query($conn, $alter_query);
    }
}

$alert_message = '';
$alert_type = '';

// =========================================================================
// 3. TRANSACTIONS CONTROLLER (CRUD CONTROLLER PIPELINE)
// =========================================================================

// Handle Deletion Transaction
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    if (!bf_verify_csrf($_GET['csrf'] ?? '')) {
        $alert_message = "Security token mismatch.";
        $alert_type = "danger";
    } else {
        $delete_id = (int)$_GET['id'];
        $stmt = mysqli_prepare($conn, "DELETE FROM pricing WHERE id = ?");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "i", $delete_id);
            if (mysqli_stmt_execute($stmt)) {
                $alert_message = "Pricing configuration record removed successfully.";
                $alert_type = "success";
            } else {
                $alert_message = "Error removing pricing configurations.";
                $alert_type = "danger";
            }
            mysqli_stmt_close($stmt);
        }
    }
}

// Handle Form Submission Transactions (Insert & Update)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_package'])) {
    if (!bf_verify_csrf($_POST['csrf_token'] ?? '')) {
        $alert_message = "Security token mismatch. Please refresh and try again.";
        $alert_type = "danger";
    } else {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $package_name = trim($_POST['package_name'] ?? '');
        $category = strtoupper(trim($_POST['category'] ?? 'SOCIAL'));
        $description = trim($_POST['description'] ?? '');
        $price = floatval($_POST['price'] ?? 0);
        $price_unit = trim($_POST['price_unit'] ?? '/ REEL');
        $features = trim($_POST['features'] ?? '');
        $demo_video = trim($_POST['demo_video'] ?? '');
        $status = trim($_POST['status'] ?? 'Active');

        if (empty($package_name)) {
            $alert_message = "Package Name field is mandatory.";
            $alert_type = "danger";
        } else {
            if ($id > 0) {
                $stmt = mysqli_prepare($conn, "UPDATE pricing SET package_name = ?, category = ?, description = ?, price = ?, price_unit = ?, features = ?, demo_video = ?, status = ? WHERE id = ?");
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, "sssdssssi", $package_name, $category, $description, $price, $price_unit, $features, $demo_video, $status, $id);
                    $action_text = "updated";
                }
            } else {
                $stmt = mysqli_prepare($conn, "INSERT INTO pricing (package_name, category, description, price, price_unit, features, demo_video, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, "sssdssss", $package_name, $category, $description, $price, $price_unit, $features, $demo_video, $status);
                    $action_text = "created";
                }
            }

            if (isset($stmt) && mysqli_stmt_execute($stmt)) {
                $alert_message = "Package model parameters {$action_text} successfully.";
                $alert_type = "success";
            } else {
                $alert_message = "Execution runtime structural mapping error.";
                $alert_type = "danger";
            }
            if (isset($stmt)) {
                mysqli_stmt_close($stmt);
            }
        }
    }
}

// Fetch Active Model parameters for Edit Form state mapping
$edit_data = null;
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $edit_id = (int)$_GET['id'];
    $stmt = mysqli_prepare($conn, "SELECT * FROM pricing WHERE id = ?");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $edit_id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        if ($res && mysqli_num_rows($res) > 0) {
            $edit_data = mysqli_fetch_assoc($res);
        }
        mysqli_stmt_close($stmt);
    }
}

// =========================================================================
// 4. METRICS AGGREGATION ENGINE
// =========================================================================
$total_packages = 0;
$active_packages = 0;
$max_tier_value = 0.00;
$avg_tier_value = 0.00;

$res_tot = mysqli_query($conn, "SELECT COUNT(*) AS total FROM pricing");
if ($res_tot) { $total_packages = mysqli_fetch_assoc($res_tot)['total']; }

$res_act = mysqli_query($conn, "SELECT COUNT(*) AS total FROM pricing WHERE status = 'Active'");
if ($res_act) { $active_packages = mysqli_fetch_assoc($res_act)['total']; }

$res_max = mysqli_query($conn, "SELECT MAX(price) AS max_p FROM pricing");
if ($res_max) { $max_tier_value = mysqli_fetch_assoc($res_max)['max_p'] ?? 0; }

$res_avg = mysqli_query($conn, "SELECT AVG(price) AS avg_p FROM pricing");
if ($res_avg) { $avg_tier_value = mysqli_fetch_assoc($res_avg)['avg_p'] ?? 0; }

// Fetch All Current Packages
$pricing_result = mysqli_query($conn, "SELECT * FROM pricing ORDER BY price ASC");
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="BlackFrame Studio Pricing Strategy and Tier Matrix Configurations Grid">
  <title>Pricing Management | BlackFrame Studio</title>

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
       THEME VARIABLES (DARK & LIGHT DUAL SUPPORT - SYNCED WITH INDEX)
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

    /* Helper for specific pricing titles */
    .text-heading {
      color: var(--text-heading) !important;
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

    /* Ultra Modern Sidebar (Index style) */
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

    /* Header Navbar (Index style) */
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

    .glass-input-group input::placeholder {
      color: var(--text-muted);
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
    .glow-emerald::after{ background: var(--accent-emerald); }
    .glow-amber::after  { background: var(--accent-amber); }
    .glow-rose::after   { background: var(--accent-rose); }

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
    .icon-emerald{ background: rgba(16, 185, 129, 0.15); color: var(--accent-emerald); }
    .icon-amber  { background: rgba(245, 158, 11, 0.15); color: var(--accent-amber); }
    .icon-rose   { background: rgba(244, 63, 94, 0.15);  color: var(--accent-rose); }

    .stat-value {
      font-size: 2rem;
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

    .pill-active   { background: rgba(16, 185, 129, 0.15); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.3); }
    .pill-inactive { background: rgba(148, 163, 184, 0.15); color: #cbd5e1; border: 1px solid rgba(148, 163, 184, 0.3); }

    /* Ultra Buttons (Index style) */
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
      text-decoration: none;
      display: inline-flex;
      align-items: center;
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
      padding: 6px 14px;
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

    /* Adaptive Form Controls */
    .glass-form-control, .glass-form-select {
      background: rgba(125, 125, 125, 0.05) !important;
      border: 1px solid var(--border-glass) !important;
      color: var(--text-heading) !important;
      border-radius: var(--radius-md) !important;
    }

    .glass-form-control:focus, .glass-form-select:focus {
      border-color: var(--accent-violet) !important;
      box-shadow: 0 0 15px rgba(99, 102, 241, 0.2) !important;
    }

    .glass-form-select option {
      background-color: var(--bg-dark);
      color: var(--text-heading);
    }
  </style>
</head>

<body>
  <div class="admin-shell">
    <!-- Sidebar Navigation (Matching Index exactly) -->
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
        <a class="nav-link" href="team.php">
          <span class="nav-icon"><i class="bi bi-people"></i></span>
          <span>Team</span>
        </a>
        <a class="nav-link" href="clients.php">
          <span class="nav-icon"><i class="bi bi-person-check"></i></span>
          <span>Clients</span>
        </a>
        <a class="nav-link active" href="pricing.php">
          <span class="nav-icon"><i class="bi bi-cash-stack"></i></span>
          <span>Pricing</span>
        </a>
      </nav>
    </aside>

    <!-- Main Content Panel -->
    <div class="admin-main">
      <!-- Navbar (Matching Index exactly + PHP Name) -->
      <nav class="navbar admin-navbar">
        <div class="container-fluid px-4">
          <div class="glass-input-group d-none d-md-flex">
            <i class="bi bi-search text-muted"></i>
            <input type="text" placeholder="Search pricing tiers, features...">
          </div>

          <div class="d-flex align-items-center gap-3 ms-auto">
            <!-- Functional Theme Switcher Button -->
            <button class="icon-btn" id="themeToggleBtn" title="Toggle Theme">
              <i class="bi bi-moon-stars" id="themeIcon"></i>
            </button>
            
            <!-- Functional Notification Dropdown (Copied from Index) -->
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

            <div class="dropdown">
              <button class="btn p-0 border-0 d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown">
                <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold shadow-sm" style="width: 38px; height: 38px; background: linear-gradient(135deg, #ff5500, #ff7733); color: #000; font-weight: 800; font-size: 0.85rem; letter-spacing: 0.05em; border: 2px solid rgba(255,85,0,0.4);">HK</div>
                <span class="fw-semibold d-none d-sm-inline fs-7" style="color: var(--text-heading)"><?php echo htmlspecialchars($admin_name, ENT_QUOTES, 'UTF-8'); ?></span>
                <i class="bi bi-chevron-down text-muted fs-8"></i>
              </button>
              <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 mt-2">
                <li><a class="dropdown-item" href="profile.php">Profile Settings</a></li>
                <li><a class="dropdown-item" href="settings.php">Studio Configuration</a></li>
                <li><hr class="dropdown-divider border-secondary opacity-25"></li>
                <li><a class="dropdown-item text-danger" href="logout.php">Sign Out</a></li>
              </ul>
            </div>
          </div>
        </div>
      </nav>

      <!-- Pricing Management Body -->
      <main class="p-4">
        <!-- Page Title Header -->
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
          <div>
            <h2 class="text-heading fw-bold mb-1 tracking-tight">Pricing Tiers & Packages</h2>
            <p class="text-muted mb-0 fs-7">Manage premium rate modules, subscriptions, and production packages.</p>
          </div>
          <?php if (!isset($_GET['action']) || ($_GET['action'] !== 'add' && !$edit_data)): ?>
            <div>
              <a href="pricing.php?action=add" class="btn btn-glow"><i class="bi bi-plus-lg me-1"></i> Create New Tier</a>
            </div>
          <?php endif; ?>
        </div>

        <!-- Processing System Notifications UI Blocks -->
        <?php if (!empty($alert_message)): ?>
          <div class="alert alert-<?php echo $alert_type === 'success' ? 'success' : 'danger'; ?> bg-opacity-10 text-heading border-0 mb-4 fade show d-flex align-items-center justify-content-between" role="alert" style="background-color: rgba(125, 125, 125, 0.05); border-left: 4px solid var(--accent-<?php echo $alert_type === 'success' ? 'emerald' : 'rose'; ?>) !important;">
            <div>
              <i class="bi <?php echo $alert_type === 'success' ? 'bi-check-circle-fill text-emerald' : 'bi-exclamation-triangle-fill text-rose'; ?> me-2"></i>
              <?php echo $alert_message; ?>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
          </div>
        <?php endif; ?>

        <!-- Metric Stat Cards -->
        <div class="row g-3 mb-4">
          <div class="col-12 col-sm-6 col-xl-3">
            <div class="glass-card stat-card glow-violet">
              <div class="stat-icon icon-violet"><i class="bi bi-cash-stack"></i></div>
              <p class="text-muted fs-7 font-uppercase fw-semibold mb-1">Total Tiers</p>
              <div class="stat-value"><?php echo (int)$total_packages; ?></div>
            </div>
          </div>

          <div class="col-12 col-sm-6 col-xl-3">
            <div class="glass-card stat-card glow-emerald">
              <div class="stat-icon icon-emerald"><i class="bi bi-check-circle-fill"></i></div>
              <p class="text-muted fs-7 font-uppercase fw-semibold mb-1">Active Deployments</p>
              <div class="stat-value"><?php echo (int)$active_packages; ?></div>
            </div>
          </div>

          <div class="col-12 col-sm-6 col-xl-3">
            <div class="glass-card stat-card glow-amber">
              <div class="stat-icon icon-amber"><i class="bi bi-graph-up-arrow"></i></div>
              <p class="text-muted fs-7 font-uppercase fw-semibold mb-1">Highest Value Tier</p>
              <div class="stat-value">₹<?php echo number_format($max_tier_value, 0); ?></div>
            </div>
          </div>

          <div class="col-12 col-sm-6 col-xl-3">
            <div class="glass-card stat-card glow-rose">
              <div class="stat-icon icon-rose"><i class="bi bi-calculator"></i></div>
              <p class="text-muted fs-7 font-uppercase fw-semibold mb-1">Average Base Rate</p>
              <div class="stat-value">₹<?php echo number_format($avg_tier_value, 0); ?></div>
            </div>
          </div>
        </div>

        <!-- Add / Edit Form Panel -->
        <?php if (isset($_GET['action']) && ($_GET['action'] === 'add' || $_GET['action'] === 'edit')): ?>
          <div class="glass-card mb-4">
            <div class="d-flex align-items-center justify-content-between pb-3 mb-3 border-bottom border-secondary border-opacity-10">
              <h5 class="text-heading fw-bold mb-0">
                <i class="bi <?php echo $edit_data ? 'bi-pencil-square' : 'bi-plus-circle'; ?> me-2 text-violet"></i>
                <?php echo $edit_data ? 'Configure & Edit Tier Package' : 'Provision Brand New Plan Dynamic Matrix'; ?>
              </h5>
              <a href="pricing.php" class="btn btn-glass btn-sm">Abort Workspace Action</a>
            </div>

            <form method="POST" action="pricing.php">
              <?php echo bf_csrf_input(); ?>
              <input type="hidden" name="id" value="<?php echo $edit_data ? (int)$edit_data['id'] : 0; ?>">
              
              <div class="row g-3">
                <div class="col-12 col-md-4">
                  <label class="form-label fs-7 fw-semibold text-muted">Package Name / Tier Label *</label>
                  <input type="text" name="package_name" class="form-control glass-form-control" required placeholder="e.g., Cinematic Edit" value="<?php echo $edit_data ? htmlspecialchars($edit_data['package_name'], ENT_QUOTES, 'UTF-8') : ''; ?>">
                </div>
                <div class="col-12 col-md-3">
                  <label class="form-label fs-7 fw-semibold text-muted">Category</label>
                  <select name="category" class="form-select glass-form-select">
                    <?php foreach (['SOCIAL', 'CINEMATIC', 'STORYTELLING', 'COMMERCIAL', 'CONTENT', 'MOTION', 'PREMIUM', 'THUMBNAIL'] as $pcat): ?>
                      <option value="<?php echo $pcat; ?>" <?php echo ($edit_data && strtoupper($edit_data['category'] ?? '') === $pcat) ? 'selected' : ''; ?>><?php echo $pcat; ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-12 col-md-3">
                  <label class="form-label fs-7 fw-semibold text-muted">Base Rate Investment (₹) *</label>
                  <input type="number" step="0.01" name="price" class="form-control glass-form-control" required placeholder="e.g., 25000" value="<?php echo $edit_data ? htmlspecialchars($edit_data['price'], ENT_QUOTES, 'UTF-8') : '0.00'; ?>">
                </div>
                <div class="col-12 col-md-2">
                  <label class="form-label fs-7 fw-semibold text-muted">Price Unit</label>
                  <input type="text" name="price_unit" class="form-control glass-form-control" placeholder="/ REEL" value="<?php echo $edit_data ? htmlspecialchars($edit_data['price_unit'] ?? '/ REEL', ENT_QUOTES, 'UTF-8') : '/ REEL'; ?>">
                </div>
                <div class="col-12 col-md-7">
                  <label class="form-label fs-7 fw-semibold text-muted">Target Description / Pitch Overview</label>
                  <input type="text" name="description" class="form-control glass-form-control" placeholder="Short description explaining who this package is for..." value="<?php echo $edit_data ? htmlspecialchars($edit_data['description'] ?? '', ENT_QUOTES, 'UTF-8') : ''; ?>">
                </div>
                <div class="col-12 col-md-5">
                  <label class="form-label fs-7 fw-semibold text-muted">Demo Video URL (YouTube / MP4)</label>
                  <input type="url" name="demo_video" class="form-control glass-form-control" placeholder="https://youtube.com/watch?v=..." value="<?php echo $edit_data ? htmlspecialchars($edit_data['demo_video'] ?? '', ENT_QUOTES, 'UTF-8') : ''; ?>">
                </div>
                <div class="col-12 col-md-8">
                  <label class="form-label fs-7 fw-semibold text-muted">Package Inclusions & Features Matrix (One feature per line)</label>
                  <textarea name="features" rows="4" class="form-control glass-form-control" placeholder="4K Video Master Output&#10;Multicam Production Layout&#10;Color Grading Master Execution&#10;Commercial Sound Architecture Rights Matched Extraction"><?php echo $edit_data ? htmlspecialchars($edit_data['features'] ?? '', ENT_QUOTES, 'UTF-8') : ''; ?></textarea>
                </div>
                <div class="col-12 col-md-4">
                  <label class="form-label fs-7 fw-semibold text-muted">Deployment Status</label>
                  <select name="status" class="form-select glass-form-select">
                    <option value="Active" <?php echo ($edit_data && isset($edit_data['status']) && $edit_data['status'] === 'Active') ? 'selected' : ''; ?>>Active / Visible</option>
                    <option value="Inactive" <?php echo ($edit_data && isset($edit_data['status']) && $edit_data['status'] === 'Inactive') ? 'selected' : ''; ?>>Inactive / Locked Stack</option>
                  </select>
                </div>
              </div>

              <div class="mt-4 pt-3 border-top border-secondary border-opacity-10 d-flex gap-2 justify-content-end">
                <a href="pricing.php" class="btn btn-glass">Cancel</a>
                <button type="submit" name="save_package" class="btn btn-glow px-4"><i class="bi bi-save me-1"></i> Save Configuration</button>
              </div>
            </form>
          </div>
        <?php endif; ?>

        <!-- Pricing Tiers Data Table Panel -->
        <div class="glass-card">
          <div class="d-flex align-items-center justify-content-between mb-3">
            <div>
              <h5 class="text-heading fw-bold mb-0">Active Pricing Models</h5>
              <small class="text-muted">Master table containing active agency video packages</small>
            </div>
          </div>

          <div class="table-responsive">
            <table class="custom-table">
              <thead>
                <tr>
                  <th style="width: 220px;">Package Profile</th>
                  <th>Rate Level</th>
                  <th>Inclusions & Features Summary Matrix</th>
                  <th style="width: 140px;">Status</th>
                  <th style="width: 150px;" class="text-end">Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php if ($pricing_result && mysqli_num_rows($pricing_result) > 0): ?>
                  <?php while ($pack = mysqli_fetch_assoc($pricing_result)): 
                    $is_active_element = (strtolower($pack['status'] ?? 'active') === 'active');
                    $status_pill_class = $is_active_element ? 'pill-active' : 'pill-inactive';
                    
                    $features_list = !empty($pack['features']) ? explode("\n", str_replace("\r", "", $pack['features'])) : [];
                  ?>
                    <tr>
                      <td>
                        <div class="fw-bold text-heading text-truncate" style="max-width: 200px;">
                          <?php echo htmlspecialchars($pack['package_name'], ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                        <?php if(!empty($pack['description'])): ?>
                          <small class="d-block text-muted text-truncate" style="max-width: 200px;" title="<?php echo htmlspecialchars($pack['description'], ENT_QUOTES, 'UTF-8'); ?>">
                            <?php echo htmlspecialchars($pack['description'], ENT_QUOTES, 'UTF-8'); ?>
                          </small>
                        <?php endif; ?>
                      </td>
                      <td>
                        <span class="fs-6 fw-bold text-violet" style="color: var(--accent-violet);">₹<?php echo number_format($pack['price'], 2); ?></span>
                      </td>
                      <td>
                        <?php if (!empty($features_list)): ?>
                          <ul class="list-unstyled mb-0 fs-8 ps-0 text-muted">
                            <?php foreach (array_slice($features_list, 0, 3) as $feat): if(trim($feat) == '') continue; ?>
                              <li class="text-truncate" style="max-width: 380px;">
                                <i class="bi bi-check2-circle text-emerald me-1"></i> <?php echo htmlspecialchars(trim($feat), ENT_QUOTES, 'UTF-8'); ?>
                              </li>
                            <?php endforeach; ?>
                            <?php if (count($features_list) > 3): ?>
                              <li class="fw-bold mt-1 text-secondary">+ <?php echo (count($features_list) - 3); ?> more capabilities matching plan</li>
                            <?php endif; ?>
                          </ul>
                        <?php else: ?>
                          <span class="fs-8 italic text-muted">No explicit features populated inside array stack.</span>
                        <?php endif; ?>
                      </td>
                      <td>
                        <span class="status-pill <?php echo $status_pill_class; ?>"><?php echo htmlspecialchars($pack['status'] ?? 'Active', ENT_QUOTES, 'UTF-8'); ?></span>
                      </td>
                      <td class="text-end">
                        <div class="btn-group btn-group-sm">
                          <a href="pricing.php?action=edit&id=<?php echo (int)$pack['id']; ?>" class="btn btn-glass" title="Modify tier setup properties"><i class="bi bi-pencil me-1"></i> Edit</a>
                          <a href="pricing.php?action=delete&id=<?php echo (int)$pack['id']; ?>&csrf=<?php echo urlencode($_SESSION['csrf_token']); ?>" class="btn btn-glass text-danger ms-1" onclick="return confirm('Are you certain you intend to permanently wipe out this commercial tier schema configuration record?')" title="Drop tier model structure record"><i class="bi bi-trash"></i> Delete</a>
                        </div>
                      </td>
                    </tr>
                  <?php endwhile; ?>
                <?php else: ?>
                  <tr>
                    <td colspan="5" class="text-center py-5 text-muted">
                      <i class="bi bi-cash-stack display-6 d-block mb-2 text-secondary opacity-50"></i>
                      0 configuration structures found inside system memory models.
                    </td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </main>
    </div>
  </div>

  <script src="assets/js/bootstrap.bundle.min.js"></script>

  <!-- Global Dark / Light Mode Toggle Logic (Copied from Index exactly) -->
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
<?php 
mysqli_close($conn); 
?>