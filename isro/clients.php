<?php
// ==========================================
// 1. STRICT ADMIN LOGIN CHECK (FORCE LOGIN)
// ==========================================
require_once __DIR__ . '/../config/db.php';
bf_require_admin_login();

// Get admin name from session
$admin_name = $_SESSION['user_name'] ?? 'Admin';

// =========================================================================
// 2. DATABASE CONNECTION & SETUP (SHARED CONFIG)
// =========================================================================
require_once __DIR__ . '/sync_clients_helper.php';
try {
    if ($conn) {
        // Setup dedicated 'admin_client_records' table if it doesn't exist
        $setup_query = "CREATE TABLE IF NOT EXISTS `admin_client_records` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `client_name` varchar(255) NOT NULL,
            `company_name` varchar(255) DEFAULT NULL,
            `email` varchar(255) DEFAULT NULL,
            `phone` varchar(50) DEFAULT NULL,
            `project_name` varchar(255) DEFAULT NULL,
          `service` varchar(100) DEFAULT NULL,
          `budget` decimal(10,2) DEFAULT 0.00,
          `status` varchar(50) DEFAULT 'Active',
          `payment_status` varchar(50) DEFAULT 'Pending',
          `client_photo` varchar(255) DEFAULT 'assets/images/avatar/avatar.jpg',
          `notes` text DEFAULT NULL,
          `created_at` timestamp DEFAULT current_timestamp(),
          PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        mysqli_query($conn, $setup_query);
    }
} catch (Exception $e) {
    // DB is offline, $conn remains false. Prevents fatal crash.
    $conn = false;
}

// ==========================================
// 3. HANDLE FORM SUBMISSION (ADD CLIENT)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $conn) {
    if (bf_verify_csrf($_POST['csrf_token'] ?? '')) {
        $client_name = trim($_POST['client_name'] ?? '');
        $company_name = trim($_POST['company_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $project_name = trim($_POST['project_name'] ?? '');
        $service = trim($_POST['service'] ?? '');
        $budget = (float)($_POST['budget'] ?? 0);
        $payment_status = trim($_POST['payment_status'] ?? 'Pending');
        $status = trim($_POST['status'] ?? 'Active');
        $notes = trim($_POST['notes'] ?? '');

        if (!empty($client_name)) {
            $stmt = mysqli_prepare($conn, "INSERT INTO admin_client_records (client_name, company_name, email, phone, project_name, service, budget, payment_status, status, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "ssssssdsss", $client_name, $company_name, $email, $phone, $project_name, $service, $budget, $payment_status, $status, $notes);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
        }
    }
    header("Location: clients.php");
    exit;
}

// HANDLE DELETE
if (isset($_GET['delete_id']) && $conn) {
    if (bf_verify_csrf($_GET['csrf'] ?? '')) {
        $del_id = (int)$_GET['delete_id'];
        $stmt_del = mysqli_prepare($conn, "DELETE FROM admin_client_records WHERE id = ?");
        if ($stmt_del) {
            mysqli_stmt_bind_param($stmt_del, "i", $del_id);
            mysqli_stmt_execute($stmt_del);
            mysqli_stmt_close($stmt_del);
        }
    }
    header("Location: clients.php");
    exit;
}

// ==========================================
// 4. FETCH METRICS
// ==========================================
$total_clients = 0; $active_clients = 0; $completed_projects = 0; $pending_payments = 0;

if ($conn) {
    $r1 = mysqli_query($conn, "SELECT COUNT(*) as c FROM admin_client_records");
    if($r1 && $row = mysqli_fetch_assoc($r1)) $total_clients = $row['c'];

    $r2 = mysqli_query($conn, "SELECT COUNT(*) as c FROM admin_client_records WHERE status='Active'");
    if($r2 && $row = mysqli_fetch_assoc($r2)) $active_clients = $row['c'];

    $r3 = mysqli_query($conn, "SELECT COUNT(*) as c FROM admin_client_records WHERE status='Completed'");
    if($r3 && $row = mysqli_fetch_assoc($r3)) $completed_projects = $row['c'];

    $r4 = mysqli_query($conn, "SELECT COUNT(*) as c FROM admin_client_records WHERE payment_status='Pending'");
    if($r4 && $row = mysqli_fetch_assoc($r4)) $pending_payments = $row['c'];
}

// ==========================================
// 5. SEARCH & FILTER DATA
// ==========================================
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_status = isset($_GET['status']) ? trim($_GET['status']) : '';
$result = false;

if ($conn) {
    $sql = "SELECT * FROM admin_client_records WHERE 1=1";
    $params = [];
    $types = "";

    if ($search_query !== '') {
        $sql .= " AND (client_name LIKE ? OR company_name LIKE ? OR project_name LIKE ?)";
        $like_search = "%" . $search_query . "%";
        $params[] = $like_search; $params[] = $like_search; $params[] = $like_search;
        $types .= "sss";
    }

    if ($filter_status !== '') {
        $sql .= " AND status = ?";
        $params[] = $filter_status;
        $types .= "s";
    }

    $sql .= " ORDER BY id DESC";

    $stmt_fetch = mysqli_prepare($conn, $sql);
    if ($stmt_fetch && !empty($params)) {
        mysqli_stmt_bind_param($stmt_fetch, $types, ...$params);
        mysqli_stmt_execute($stmt_fetch);
        $result = mysqli_stmt_get_result($stmt_fetch);
    } else {
        $result = mysqli_query($conn, "SELECT * FROM admin_client_records ORDER BY id DESC");
    }

    // Pre-fill some dummy data to DB if empty to make UI look good immediately
    if ($total_clients == 0) {
        mysqli_query($conn, "INSERT INTO admin_client_records (client_name, company_name, email, phone, project_name, service, budget, status, payment_status) VALUES 
        ('Alex Morgan', 'Apex Media Group', 'alex@apex.com', '+1 555-0192', 'Cinematic Commercial Reel', 'Video Editing', 2500, 'Active', 'Paid'),
        ('Sophia Chen', 'Vanguard Studios', 'sophia@vanguard.io', '+44 20 7946 0912', 'YouTube Tech Documentary', 'Color Grading', 1800, 'Active', 'Pending'),
        ('Marcus Vance', 'Vortex Gaming', 'marcus@vortex.gg', '+1 555-8391', 'Esports Tournament Trailer', 'VFX & Animation', 4200, 'Completed', 'Paid')");
        header("Location: clients.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="BlackFrame Studio Professional Clients Management Grid">
  <title>Clients Management | BlackFrame Studio</title>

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
       THEME VARIABLES (DARK & LIGHT DUAL SUPPORT - MATCHED WITH INDEX.PHP)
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
    .icon-cyan   { background: rgba(6, 182, 212, 0.15);  color: var(--accent-cyan); }
    .icon-emerald{ background: rgba(16, 185, 129, 0.15); color: var(--accent-emerald); }
    .icon-rose   { background: rgba(244, 63, 94, 0.15);  color: var(--accent-rose); }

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
      display: inline-flex;
      align-items: center;
    }

    .pill-completed { background: rgba(16, 185, 129, 0.15); color: var(--accent-emerald); border: 1px solid rgba(16, 185, 129, 0.3); }
    .pill-active    { background: rgba(6, 182, 212, 0.15);  color: var(--accent-cyan); border: 1px solid rgba(6, 182, 212, 0.3); }
    .pill-inactive  { background: rgba(148, 163, 184, 0.15); color: var(--text-muted); border: 1px solid rgba(148, 163, 184, 0.3); }
    
    .pill-paid      { background: rgba(16, 185, 129, 0.15); color: var(--accent-emerald); border: 1px solid rgba(16, 185, 129, 0.3); }
    .pill-pending   { background: rgba(244, 63, 94, 0.15);  color: var(--accent-rose); border: 1px solid rgba(244, 63, 94, 0.3); }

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
    
    /* Modal Form Controls */
    .glass-form-control, .glass-form-select {
      background: rgba(125, 125, 125, 0.05);
      border: 1px solid var(--border-glass);
      color: var(--text-heading) !important;
      border-radius: var(--radius-md);
      padding: 10px 14px;
      font-size: 0.9rem;
      transition: all 0.3s;
    }

    .glass-form-control:focus, .glass-form-select:focus {
      background: rgba(125, 125, 125, 0.08);
      border-color: var(--accent-violet);
      box-shadow: 0 0 15px rgba(99, 102, 241, 0.2);
    }

    .glass-form-select option {
      background-color: var(--bg-dark);
      color: var(--text-heading);
    }
  </style>
</head>

<body>
  <div class="admin-shell">
    <!-- Sidebar Navigation -->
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
        <a class="nav-link active" href="clients.php">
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
      <!-- Navbar -->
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

            <div class="dropdown">
              <button class="btn p-0 border-0 d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown">
                <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold shadow-sm" style="width: 38px; height: 38px; background: linear-gradient(135deg, #ff5500, #ff7733); color: #000; font-weight: 800; font-size: 0.85rem; letter-spacing: 0.05em; border: 2px solid rgba(255,85,0,0.4);">HK</div>
                <span class="fw-semibold d-none d-sm-inline fs-7" style="color: var(--text-heading)"><?php echo htmlspecialchars($admin_name, ENT_QUOTES, 'UTF-8'); ?></span>
                <i class="bi bi-chevron-down text-muted fs-8"></i>
              </button>
              <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 mt-2" style="background: var(--bg-card); backdrop-filter: blur(16px);">
                <li><a class="dropdown-item" href="profile.php" style="color: var(--text-heading);">Profile Settings</a></li>
                <li><a class="dropdown-item" href="settings.php" style="color: var(--text-heading);">Studio Configuration</a></li>
                <li><hr class="dropdown-divider opacity-25 border-secondary"></li>
                <li><a class="dropdown-item text-danger" href="logout.php">Sign Out</a></li>
              </ul>
            </div>
          </div>
        </div>
      </nav>

      <!-- Page Body Content -->
      <main class="p-4">
        <!-- Header Title Block -->
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
          <div>
            <h2 class="fw-bold mb-1 tracking-tight" style="color: var(--text-heading)">Clients Management</h2>
            <p class="text-muted mb-0 fs-7">Manage client accounts, project requirements, and active workflows dynamically.</p>
          </div>
          <div class="d-flex gap-2">
            <button type="button" class="btn btn-glow" data-bs-toggle="modal" data-bs-target="#clientModal">
              <i class="bi bi-plus-lg me-1"></i> Add New Client
            </button>
          </div>
        </div>

        <!-- Metric Stat Cards -->
        <div class="row g-3 mb-4">
          <div class="col-12 col-sm-6 col-xl-3">
            <div class="glass-card stat-card glow-violet">
              <div class="stat-icon icon-violet"><i class="bi bi-people-fill"></i></div>
              <p class="text-muted fs-7 font-uppercase fw-semibold mb-1">Total Clients</p>
              <div class="d-flex align-items-baseline justify-content-between">
                <span class="stat-value"><?php echo (int)$total_clients; ?></span>
              </div>
            </div>
          </div>

          <div class="col-12 col-sm-6 col-xl-3">
            <div class="glass-card stat-card glow-cyan">
              <div class="stat-icon icon-cyan"><i class="bi bi-person-check-fill"></i></div>
              <p class="text-muted fs-7 font-uppercase fw-semibold mb-1">Active Clients</p>
              <div class="d-flex align-items-baseline justify-content-between">
                <span class="stat-value"><?php echo (int)$active_clients; ?></span>
              </div>
            </div>
          </div>

          <div class="col-12 col-sm-6 col-xl-3">
            <div class="glass-card stat-card glow-emerald">
              <div class="stat-icon icon-emerald"><i class="bi bi-check-circle-fill"></i></div>
              <p class="text-muted fs-7 font-uppercase fw-semibold mb-1">Completed Projects</p>
              <div class="d-flex align-items-baseline justify-content-between">
                <span class="stat-value"><?php echo (int)$completed_projects; ?></span>
              </div>
            </div>
          </div>

          <div class="col-12 col-sm-6 col-xl-3">
            <div class="glass-card stat-card glow-rose">
              <div class="stat-icon icon-rose"><i class="bi bi-exclamation-triangle-fill"></i></div>
              <p class="text-muted fs-7 font-uppercase fw-semibold mb-1">Pending Payments</p>
              <div class="d-flex align-items-baseline justify-content-between">
                <span class="stat-value"><?php echo (int)$pending_payments; ?></span>
              </div>
            </div>
          </div>
        </div>

        <!-- Filter Control Block -->
        <div class="glass-card mb-4 p-3">
          <form method="GET" action="clients.php" class="row g-2 align-items-center">
            <div class="col-12 col-md-7">
              <div class="glass-input-group w-100">
                <i class="bi bi-search text-muted"></i>
                <input type="text" name="search" value="<?php echo htmlspecialchars($search_query, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Search client name, company, or project...">
              </div>
            </div>
            <div class="col-6 col-md-3">
              <select name="status" class="form-select glass-form-select py-2" onchange="this.form.submit()">
                <option value="">All Statuses</option>
                <option value="Active" <?php echo $filter_status === 'Active' ? 'selected' : ''; ?>>Active</option>
                <option value="Completed" <?php echo $filter_status === 'Completed' ? 'selected' : ''; ?>>Completed</option>
                <option value="Inactive" <?php echo $filter_status === 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
              </select>
            </div>
            <div class="col-6 col-md-2">
              <a href="clients.php" class="btn btn-glass w-100 py-2 text-center text-decoration-none d-block">Clear Filter</a>
            </div>
          </form>
        </div>

        <!-- Clients Table Grid -->
        <div class="glass-card">
          <div class="table-responsive">
            <table class="custom-table">
              <thead>
                <tr>
                  <th style="width: 70px;">Profile</th>
                  <th>Client Details</th>
                  <th>Assigned Project</th>
                  <th>Budget</th>
                  <th>Payment</th>
                  <th>Status</th>
                  <th class="text-end">Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php if ($result && mysqli_num_rows($result) > 0): ?>
                  <?php while ($client = mysqli_fetch_assoc($result)): 
                      $is_act = (strtolower($client['status'] ?? '') === 'active');
                      $is_comp = (strtolower($client['status'] ?? '') === 'completed');
                      $status_badge = $is_act ? 'pill-active' : ($is_comp ? 'pill-completed' : 'pill-inactive');
                      
                      $is_paid = (strtolower($client['payment_status'] ?? '') === 'paid');
                      $pay_badge = $is_paid ? 'pill-paid' : 'pill-pending';

                      $img_src = !empty($client['client_photo']) ? htmlspecialchars($client['client_photo'], ENT_QUOTES, 'UTF-8') : 'assets/images/avatar/avatar.jpg';
                  ?>
                    <tr>
                      <td>
                        <img src="<?php echo $img_src; ?>" class="rounded-circle border border-secondary" style="width: 44px; height: 44px; object-fit: cover;" alt="<?php echo htmlspecialchars($client['client_name'] ?? 'Client', ENT_QUOTES, 'UTF-8'); ?>" onerror="this.src='assets/images/avatar/avatar.jpg'">
                      </td>
                      <td>
                        <div class="fw-bold" style="color: var(--text-heading)"><?php echo htmlspecialchars($client['client_name'] ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?></div>
                        <small class="text-muted d-block text-truncate" style="max-width: 180px;"><?php echo htmlspecialchars($client['company_name'] ?? 'Independent', ENT_QUOTES, 'UTF-8'); ?></small>
                      </td>
                      <td>
                        <span class="fw-medium d-block text-truncate fs-8" style="color: var(--text-heading); max-width: 220px;"><?php echo htmlspecialchars($client['project_name'] ?? 'General Project', ENT_QUOTES, 'UTF-8'); ?></span>
                        <small class="badge bg-secondary bg-opacity-25 text-body fw-normal border border-secondary border-opacity-25"><?php echo htmlspecialchars($client['service'] ?? 'General', ENT_QUOTES, 'UTF-8'); ?></small>
                      </td>
                      <td class="fw-bold" style="color: var(--text-heading)">₹<?php echo number_format($client['budget'] ?? 0, 0); ?></td>
                      <td>
                        <span class="status-pill <?php echo $pay_badge; ?>">
                          <i class="bi <?php echo $is_paid ? 'bi-check-circle-fill' : 'bi-exclamation-circle-fill'; ?> me-1"></i><?php echo htmlspecialchars($client['payment_status'] ?? 'Pending', ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                      </td>
                      <td>
                        <span class="status-pill <?php echo $status_badge; ?>"><?php echo htmlspecialchars($client['status'] ?? 'Active', ENT_QUOTES, 'UTF-8'); ?></span>
                      </td>
                      <td class="text-end">
                        <div class="btn-group">
                          <button type="button" class="btn btn-glass btn-sm me-1" title="View details" onclick='viewClientDetails(<?php echo json_encode([
                            "name" => $client["client_name"] ?? "",
                            "company" => $client["company_name"] ?? "",
                            "email" => $client["email"] ?? "",
                            "phone" => $client["phone"] ?? "",
                            "project" => $client["project_name"] ?? "",
                            "service" => $client["service"] ?? "",
                            "budget" => $client["budget"] ?? 0,
                            "payment" => $client["payment_status"] ?? "Pending",
                            "status" => $client["status"] ?? "Active",
                            "notes" => $client["notes"] ?? ""
                          ], JSON_HEX_APOS | JSON_HEX_QUOT); ?>)'><i class="bi bi-eye"></i></button>
                          <a href="clients.php?delete_id=<?php echo (int)$client['id']; ?>&csrf=<?php echo urlencode($_SESSION['csrf_token']); ?>" class="btn btn-glass btn-sm text-danger" onclick="return confirm('Are you sure you want to delete this client record?')" title="Delete entry"><i class="bi bi-trash"></i></a>
                        </div>
                      </td>
                    </tr>
                  <?php endwhile; ?>
                <?php else: ?>
                  <tr>
                    <td colspan="7" class="text-center py-5 text-muted">
                      <i class="bi bi-person-x display-6 d-block mb-2 text-muted opacity-50"></i>
                      No client records match the current filter parameters.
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

  <!-- ADD CLIENT MODAL -->
  <div class="modal fade" id="clientModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
      <div class="modal-content glass-card p-0 overflow-hidden" style="border: 1px solid var(--border-glass); background: var(--bg-dark);">
        <form action="clients.php" method="POST">
          <?php echo bf_csrf_input(); ?>
          <div class="modal-header border-bottom border-secondary border-opacity-25 px-4 py-3">
            <h5 class="modal-title fw-bold" style="color: var(--text-heading)"><i class="bi bi-person-plus me-2 text-primary"></i>Add New Client Record</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body p-4">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label fs-8 fw-semibold text-muted">Client Name *</label>
                <input type="text" name="client_name" class="form-control glass-form-control p-2" required placeholder="e.g., Alex Morgan">
              </div>
              <div class="col-md-6">
                <label class="form-label fs-8 fw-semibold text-muted">Company Name</label>
                <input type="text" name="company_name" class="form-control glass-form-control p-2" placeholder="e.g., Apex Media Group">
              </div>
              <div class="col-md-6">
                <label class="form-label fs-8 fw-semibold text-muted">Email Address</label>
                <input type="email" name="email" class="form-control glass-form-control p-2" placeholder="e.g., alex@apex.com">
              </div>
              <div class="col-md-6">
                <label class="form-label fs-8 fw-semibold text-muted">Phone Number</label>
                <input type="text" name="phone" class="form-control glass-form-control p-2" placeholder="e.g., +1 555-0192">
              </div>
              <div class="col-md-6">
                <label class="form-label fs-8 fw-semibold text-muted">Project Title</label>
                <input type="text" name="project_name" class="form-control glass-form-control p-2" placeholder="e.g., Cinematic Commercial Reel">
              </div>
              <div class="col-md-6">
                <label class="form-label fs-8 fw-semibold text-muted">Service Segment</label>
                <select name="service" class="form-select glass-form-select p-2">
                  <option value="Video Editing">Video Editing</option>
                  <option value="Color Grading">Color Grading</option>
                  <option value="VFX & Animation">VFX & Animation</option>
                  <option value="Documentary">Documentary Edit</option>
                  <option value="Social Media Reel">Social Media Reel</option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label fs-8 fw-semibold text-muted">Budget (₹)</label>
                <input type="number" name="budget" class="form-control glass-form-control p-2" placeholder="e.g., 25000">
              </div>
              <div class="col-md-4">
                <label class="form-label fs-8 fw-semibold text-muted">Payment Status</label>
                <select name="payment_status" class="form-select glass-form-select p-2">
                  <option value="Paid">Paid</option>
                  <option value="Pending" selected>Pending</option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label fs-8 fw-semibold text-muted">Status</label>
                <select name="status" class="form-select glass-form-select p-2">
                  <option value="Active" selected>Active</option>
                  <option value="Completed">Completed</option>
                  <option value="Inactive">Inactive</option>
                </select>
              </div>
              <div class="col-12">
                <label class="form-label fs-8 fw-semibold text-muted">Project Notes</label>
                <textarea name="notes" class="form-control glass-form-control p-2" rows="2" placeholder="Add specific requirements or project guidelines..."></textarea>
              </div>
            </div>
          </div>
          <div class="modal-footer border-top border-secondary border-opacity-25 px-4 py-3">
            <button type="button" class="btn btn-glass" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-glow">Save Client</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- VIEW CLIENT DETAILS MODAL -->
  <div class="modal fade" id="viewClientModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content glass-card p-0 overflow-hidden" style="border: 1px solid var(--border-glass); background: var(--bg-dark);">
        <div class="modal-header border-bottom border-secondary border-opacity-25 px-4 py-3">
          <h5 class="modal-title fw-bold" style="color: var(--text-heading)" id="vcName">Client Details</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body p-4 small">
          <p class="mb-2"><strong>Company:</strong> <span id="vcCompany"></span></p>
          <p class="mb-2"><strong>Email:</strong> <span id="vcEmail"></span></p>
          <p class="mb-2"><strong>Phone:</strong> <span id="vcPhone"></span></p>
          <p class="mb-2"><strong>Project:</strong> <span id="vcProject"></span></p>
          <p class="mb-2"><strong>Service:</strong> <span id="vcService"></span></p>
          <p class="mb-2"><strong>Budget:</strong> ₹<span id="vcBudget"></span> (<span id="vcPayment"></span>)</p>
          <p class="mb-0"><strong>Notes:</strong> <span id="vcNotes"></span></p>
        </div>
      </div>
    </div>
  </div>

  <script src="assets/js/bootstrap.bundle.min.js"></script>
  <script>
    function viewClientDetails(d) {
      document.getElementById('vcName').textContent = d.name || 'Client';
      document.getElementById('vcCompany').textContent = d.company || '-';
      document.getElementById('vcEmail').textContent = d.email || '-';
      document.getElementById('vcPhone').textContent = d.phone || '-';
      document.getElementById('vcProject').textContent = d.project || '-';
      document.getElementById('vcService').textContent = d.service || '-';
      document.getElementById('vcBudget').textContent = Number(d.budget || 0).toLocaleString();
      document.getElementById('vcPayment').textContent = d.payment || 'Pending';
      document.getElementById('vcNotes').textContent = d.notes || 'No notes';
      new bootstrap.Modal(document.getElementById('viewClientModal')).show();
    }
  </script>

  <!-- Global Dark / Light Mode Toggle Logic -->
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
            themeIcon.className = 'bi bi-sun-fill text-warning';
          } else {
            themeIcon.className = 'bi bi-moon-stars';
          }
        }
      }
    });
  </script>
</body>
</html>