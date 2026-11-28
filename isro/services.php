<?php
// =========================================================================
// 1. STRICT ADMIN LOGIN CHECK & INITIALIZATION
// =========================================================================
require_once __DIR__ . '/../config/db.php';
bf_require_admin_login();

$admin_name = $_SESSION['user_name'] ?? 'Harshil Krishu';
// =========================================================================
// 2. ACTION HANDLERS (ADD & DELETE)
// =========================================================================

// ADD NEW SERVICE HANDLER
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_add_service'])) {
    if (bf_verify_csrf($_POST['csrf_token'] ?? '')) {
        $title       = trim($_POST['title']);
        $category    = trim($_POST['category']);
        $price       = (float)$_POST['price'];
        $price_unit  = trim($_POST['price_unit']);
        $status      = trim($_POST['status']);
        $featured    = isset($_POST['featured']) ? 'Yes' : 'No';
        $description = trim($_POST['description']);
        $image_path  = trim($_POST['image'] ?? '');

        // Image Upload Handling (supports file upload OR direct URL/path)
        if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['image_file']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'])) {
                $img_name = time() . '_' . preg_replace('/[^a-zA-Z0-9_\.-]/', '_', basename($_FILES['image_file']['name']));
                $target_dir = "uploads/services/";
                if (!is_dir($target_dir)) {
                    mkdir($target_dir, 0777, true);
                }
                $target_file = $target_dir . $img_name;
                if (move_uploaded_file($_FILES['image_file']['tmp_name'], $target_file)) {
                    $image_path = $target_file;
                }
            }
        }

        $stmt_add = mysqli_prepare($conn, "INSERT INTO services (title, category, price, price_unit, status, featured, description, image) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        if ($stmt_add) {
            mysqli_stmt_bind_param($stmt_add, "ssdsssss", $title, $category, $price, $price_unit, $status, $featured, $description, $image_path);
            mysqli_stmt_execute($stmt_add);
            mysqli_stmt_close($stmt_add);
        }
    }

    header("Location: services.php");
    exit();
}

// DELETE SERVICE HANDLER
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    if (bf_verify_csrf($_GET['csrf'] ?? '')) {
        $delete_id = (int)$_GET['id'];
        $stmt_del = mysqli_prepare($conn, "DELETE FROM services WHERE id = ?");
        if ($stmt_del) {
            mysqli_stmt_bind_param($stmt_del, "i", $delete_id);
            mysqli_stmt_execute($stmt_del);
            mysqli_stmt_close($stmt_del);
        }
    }
    header("Location: services.php");
    exit();
}

// =========================================================================
// 3. METRICS AGGREGATION ENGINE
// =========================================================================
$total_services = 0;
$active_services = 0;
$featured_services = 0;
$total_packages = 0;

$res_total = mysqli_query($conn, "SELECT COUNT(*) AS total FROM services");
if ($res_total) { $total_services = mysqli_fetch_assoc($res_total)['total']; }

$res_active = mysqli_query($conn, "SELECT COUNT(*) AS total FROM services WHERE LOWER(status) = 'active'");
if ($res_active) { $active_services = mysqli_fetch_assoc($res_active)['total']; }

$res_featured = mysqli_query($conn, "SELECT COUNT(*) AS total FROM services WHERE featured = '1' OR LOWER(featured) IN ('yes', 'featured')");
if ($res_featured) { $featured_services = mysqli_fetch_assoc($res_featured)['total']; }

$res_packs = mysqli_query($conn, "SELECT COUNT(*) AS total FROM pricing");
if ($res_packs) { $total_packages = mysqli_fetch_assoc($res_packs)['total']; }

// =========================================================================
// 4. FILTER & SEARCH PROCESSING PIPELINE
// =========================================================================
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_category = isset($_GET['category']) ? trim($_GET['category']) : '';
$filter_status = isset($_GET['status']) ? trim($_GET['status']) : '';

$sql = "SELECT * FROM services WHERE 1=1";
$params = [];
$types = "";

if ($search_query !== '') {
    $sql .= " AND (title LIKE ? OR description LIKE ?)";
    $wildcard = "%" . $search_query . "%";
    $params[] = $wildcard;
    $params[] = $wildcard;
    $types .= "ss";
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
    $services_result = mysqli_stmt_get_result($stmt);
} else {
    $services_result = mysqli_query($conn, "SELECT * FROM services ORDER BY id DESC");
}

// Fetch dynamic categories
$categories_list = [];
$res_cats = mysqli_query($conn, "SELECT DISTINCT category FROM services WHERE category IS NOT NULL AND category != ''");
if ($res_cats) {
    while ($c_row = mysqli_fetch_assoc($res_cats)) {
        $categories_list[] = $c_row['category'];
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="BlackFrame Studio Services Management Dashboard">
  <title>Services Management | BlackFrame Studio</title>

  <!-- Script to apply theme immediately before page renders -->
  <script>
    (function() {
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
       ULTRA-PREMIUM STUDIO DESIGN SYSTEM (DARK & LIGHT MODE)
       ========================================================================== */
    :root, [data-bs-theme="dark"] {
      --bg-dark: #07090e;
      --bg-card: rgba(18, 22, 33, 0.75);
      --bg-card-hover: rgba(26, 32, 48, 0.85);
      --bg-sidebar: rgba(11, 14, 22, 0.85);
      --bg-navbar: rgba(7, 9, 14, 0.7);
      --border-glass: rgba(255, 255, 255, 0.07);
      --border-glow: rgba(99, 102, 241, 0.3);
      
      --accent-violet: #6366f1;
      --accent-cyan: #06b6d4;
      --accent-emerald: #10b981;
      --accent-amber: #f59e0b;
      --accent-rose: #f43f5e;

      --text-heading: #f8fafc;
      --text-body: #94a3b8;
      --text-muted: #64748b;

      --radius-xl: 20px;
      --radius-lg: 14px;
      --radius-md: 10px;
    }

    /* Light Mode Variables Override */
    [data-bs-theme="light"] {
      --bg-dark: #f1f5f9;
      --bg-card: rgba(255, 255, 255, 0.85);
      --bg-card-hover: rgba(255, 255, 255, 0.95);
      --bg-sidebar: rgba(255, 255, 255, 0.9);
      --bg-navbar: rgba(255, 255, 255, 0.8);
      --border-glass: rgba(0, 0, 0, 0.08);
      
      --text-heading: #0f172a;
      --text-body: #334155;
      --text-muted: #64748b;
    }

    body {
      background-color: var(--bg-dark) !important;
      color: var(--text-body);
      font-family: 'Plus Jakarta Sans', sans-serif;
      overflow-x: hidden;
      transition: background-color 0.3s ease, color 0.3s ease;
    }

    /* Text Helper Classes */
    .text-white { color: var(--text-heading) !important; }
    .text-muted { color: var(--text-muted) !important; }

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
      background: var(--bg-sidebar);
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
      background: rgba(99, 102, 241, 0.05);
      border-color: rgba(99, 102, 241, 0.1);
    }

    .sidebar-nav .nav-link.active {
      color: var(--accent-violet);
      background: linear-gradient(90deg, rgba(99, 102, 241, 0.18), rgba(99, 102, 241, 0.02));
      border: 1px solid rgba(99, 102, 241, 0.3);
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
      background: var(--bg-navbar) !important;
      backdrop-filter: blur(15px);
      border-bottom: 1px solid var(--border-glass);
      padding: 1rem 0;
      transition: background 0.3s ease;
      position: relative;
      z-index: 1050;
    }

    .dropdown-menu {
      z-index: 9999 !important;
    }

    .glass-input-group {
      background: rgba(0, 0, 0, 0.03);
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
      background: rgba(0, 0, 0, 0.03);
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
      background: rgba(99, 102, 241, 0.1);
      border-color: rgba(99, 102, 241, 0.3);
      color: var(--accent-violet);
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
      border-color: rgba(99, 102, 241, 0.2);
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
      background: rgba(0, 0, 0, 0.02);
      transition: all 0.2s;
    }

    [data-bs-theme="dark"] .custom-table tbody tr {
      background: rgba(255, 255, 255, 0.02);
    }

    .custom-table tbody tr:hover {
      background: rgba(99, 102, 241, 0.05);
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
      display: inline-block;
    }

    .pill-active { background: rgba(16, 185, 129, 0.15); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.3); }
    .pill-inactive { background: rgba(244, 63, 94, 0.15); color: #f43f5e; border: 1px solid rgba(244, 63, 94, 0.3); }
    .pill-featured { background: rgba(99, 102, 241, 0.15); color: #6366f1; border: 1px solid rgba(99, 102, 241, 0.3); }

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
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      cursor: pointer;
    }

    .btn-glow:hover {
      box-shadow: 0 0 30px rgba(99, 102, 241, 0.6);
      transform: translateY(-1px);
    }

    .btn-glass {
      background: rgba(0, 0, 0, 0.03);
      border: 1px solid var(--border-glass);
      color: var(--text-heading);
      border-radius: var(--radius-md);
      padding: 8px 14px;
      font-weight: 600;
      font-size: 0.85rem;
      transition: all 0.25s;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      cursor: pointer;
    }

    .btn-glass:hover {
      background: rgba(99, 102, 241, 0.1);
      border-color: rgba(99, 102, 241, 0.2);
      color: var(--accent-violet);
    }

    /* Custom Form Control Glass */
    .glass-select, .glass-form-input {
      background: rgba(0, 0, 0, 0.03) !important;
      border: 1px solid var(--border-glass) !important;
      color: var(--text-heading) !important;
      border-radius: var(--radius-md) !important;
      font-size: 0.85rem !important;
    }

    .glass-select:focus, .glass-form-input:focus {
      border-color: var(--accent-violet) !important;
      box-shadow: 0 0 15px rgba(99, 102, 241, 0.2) !important;
    }

    .glass-select option {
      background-color: var(--bg-dark);
      color: var(--text-heading);
    }

    /* Glass Modal Dark Customization */
    .modal-glass .modal-content {
      background: var(--bg-dark);
      backdrop-filter: blur(25px);
      border: 1px solid var(--border-glass);
      border-radius: var(--radius-xl);
      box-shadow: 0 20px 50px rgba(0, 0, 0, 0.2);
    }

    .modal-glass .modal-header {
      border-bottom: 1px solid var(--border-glass);
    }

    .modal-glass .modal-footer {
      border-top: 1px solid var(--border-glass);
    }
    
    .dropdown-menu-glass {
      background: var(--bg-card) !important;
      backdrop-filter: blur(16px);
      border: 1px solid var(--border-glass) !important;
      border-radius: var(--radius-lg);
    }
    .dropdown-menu-glass .dropdown-item {
      color: var(--text-heading);
      transition: background 0.2s;
    }
    .dropdown-menu-glass .dropdown-item:hover {
      background: rgba(125, 125, 125, 0.08) !important;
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
        <a class="nav-link active" href="services.php">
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
          <form method="GET" action="services.php" class="glass-input-group d-none d-md-flex">
            <i class="bi bi-search text-muted"></i>
            <input type="text" name="search" value="<?php echo htmlspecialchars($search_query, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Search services...">
          </form>

          <div class="d-flex align-items-center gap-3 ms-auto">
            <!-- Theme Switcher Button -->
            <button class="icon-btn" id="themeToggleBtn" title="Toggle Light/Dark Theme">
              <i class="bi bi-moon-stars" id="themeIcon"></i>
            </button>
            
            <!-- Notification Dropdown -->
            <div class="dropdown">
              <button class="icon-btn position-relative border-0" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Notifications">
                <span class="pulse-dot"></span>
                <i class="bi bi-bell"></i>
              </button>
              <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 p-3 mt-2 dropdown-menu-glass" style="width: 320px;">
                <li class="d-flex align-items-center justify-content-between mb-2 pb-2 border-bottom border-secondary border-opacity-10">
                  <span class="fw-bold fs-7 text-white">Notifications</span>
                  <span class="badge bg-primary-subtle text-primary fs-8">3 New</span>
                </li>
                
                <li>
                  <a class="dropdown-item rounded p-2 mb-1 text-wrap d-flex align-items-start gap-2" href="portfolio.php">
                    <i class="bi bi-upload text-primary fs-6 mt-1"></i>
                    <div>
                      <h6 class="fs-8 mb-0 fw-semibold text-white">New Portfolio Project Added</h6>
                      <small class="text-muted fs-8">Nike Commercial VFX Rendered • 12m ago</small>
                    </div>
                  </a>
                </li>

                <li>
                  <a class="dropdown-item rounded p-2 mb-1 text-wrap d-flex align-items-start gap-2" href="clients.php">
                    <i class="bi bi-check-circle text-success fs-6 mt-1"></i>
                    <div>
                      <h6 class="fs-8 mb-0 fw-semibold text-white">Cinematic Package Booked</h6>
                      <small class="text-muted fs-8">Client deposit payment received • 1h ago</small>
                    </div>
                  </a>
                </li>

                <li>
                  <a class="dropdown-item rounded p-2 text-wrap d-flex align-items-start gap-2" href="team.php">
                    <i class="bi bi-person-plus text-info fs-6 mt-1"></i>
                    <div>
                      <h6 class="fs-8 mb-0 fw-semibold text-white">New Team Member Onboarded</h6>
                      <small class="text-muted fs-8">Added to Editing Team Pipeline • 3h ago</small>
                    </div>
                  </a>
                </li>

                <li><hr class="dropdown-divider opacity-25 my-2"></li>
                <li>
                  <a class="dropdown-item text-center text-primary fs-8 fw-semibold py-1" href="javascript:void(0);">
                    Mark all as read
                  </a>
                </li>
              </ul>
            </div>

            <div class="vr mx-1 text-secondary opacity-25"></div>

            <div class="dropdown">
              <button class="btn p-0 border-0 d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown">
                <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold shadow-sm" style="width: 38px; height: 38px; background: linear-gradient(135deg, #ff5500, #ff7733); color: #000; font-weight: 800; font-size: 0.85rem; letter-spacing: 0.05em; border: 2px solid rgba(255,85,0,0.4);">HK</div>
                <span class="text-white fw-semibold d-none d-sm-inline fs-7"><?php echo htmlspecialchars($admin_name, ENT_QUOTES, 'UTF-8'); ?></span>
                <i class="bi bi-chevron-down text-muted fs-8"></i>
              </button>
              <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 mt-2 dropdown-menu-glass">
                <li><a class="dropdown-item" href="profile.php">Profile Settings</a></li>
                <li><a class="dropdown-item" href="settings.php">Studio Configuration</a></li>
                <li><hr class="dropdown-divider border-secondary opacity-25"></li>
                <li><a class="dropdown-item text-danger" href="logout.php">Sign Out</a></li>
              </ul>
            </div>
          </div>
        </div>
      </nav>

      <!-- Services Dashboard Body -->
      <main class="p-4">
        <!-- Page Title Header -->
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
          <div>
            <h2 class="text-white fw-bold mb-1 tracking-tight">Services Management Grid</h2>
            <p class="text-muted mb-0 fs-7">Configure video creation packages, pricing models, and capabilities.</p>
          </div>
          <div class="d-flex gap-2">
            <!-- Trigger Modal for Adding Service -->
            <button class="btn btn-glow" data-bs-toggle="modal" data-bs-target="#addServiceModal"><i class="bi bi-plus-lg me-1"></i> Add New Service</button>
          </div>
        </div>

        <!-- Dynamic Metric Row -->
        <div class="row g-3 mb-4">
          <div class="col-12 col-sm-6 col-xl-3">
            <div class="glass-card stat-card glow-violet">
              <div class="stat-icon icon-violet"><i class="bi bi-sliders"></i></div>
              <p class="text-muted fs-7 font-uppercase fw-semibold mb-1">Total Services</p>
              <div class="d-flex align-items-baseline justify-content-between">
                <span class="stat-value"><?php echo (int)$total_services; ?></span>
              </div>
            </div>
          </div>

          <div class="col-12 col-sm-6 col-xl-3">
            <div class="glass-card stat-card glow-emerald">
              <div class="stat-icon icon-emerald"><i class="bi bi-check-circle-fill"></i></div>
              <p class="text-muted fs-7 font-uppercase fw-semibold mb-1">Active Services</p>
              <div class="d-flex align-items-baseline justify-content-between">
                <span class="stat-value"><?php echo (int)$active_services; ?></span>
              </div>
            </div>
          </div>

          <div class="col-12 col-sm-6 col-xl-3">
            <div class="glass-card stat-card glow-cyan">
              <div class="stat-icon icon-cyan"><i class="bi bi-star-fill"></i></div>
              <p class="text-muted fs-7 font-uppercase fw-semibold mb-1">Featured Assets</p>
              <div class="d-flex align-items-baseline justify-content-between">
                <span class="stat-value"><?php echo (int)$featured_services; ?></span>
              </div>
            </div>
          </div>

          <div class="col-12 col-sm-6 col-xl-3">
            <div class="glass-card stat-card glow-amber">
              <div class="stat-icon icon-amber"><i class="bi bi-wallet2"></i></div>
              <p class="text-muted fs-7 font-uppercase fw-semibold mb-1">Total Packages</p>
              <div class="d-flex align-items-baseline justify-content-between">
                <span class="stat-value"><?php echo (int)$total_packages; ?></span>
              </div>
            </div>
          </div>
        </div>

        <!-- Glass Search & Filter Control Bar -->
        <div class="glass-card mb-4 p-3">
          <form method="GET" action="services.php" class="row g-2 align-items-center">
            <div class="col-12 col-md-5">
              <div class="input-group">
                <span class="input-group-text bg-transparent border-end-0 border-secondary opacity-50"><i class="bi bi-search text-muted"></i></span>
                <input type="text" name="search" class="form-control glass-form-input border-start-0 ps-0" value="<?php echo htmlspecialchars($search_query, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Search by service title or details...">
              </div>
            </div>
            <div class="col-6 col-md-3">
              <select name="category" class="form-select glass-select" onchange="this.form.submit()">
                <option value="">All Categories</option>
                <?php foreach ($categories_list as $cat): ?>
                    <option value="<?php echo htmlspecialchars($cat, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $filter_category === $cat ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($cat, ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-6 col-md-2">
              <select name="status" class="form-select glass-select" onchange="this.form.submit()">
                <option value="">Status (All)</option>
                <option value="Active" <?php echo $filter_status === 'Active' ? 'selected' : ''; ?>>Active</option>
                <option value="Inactive" <?php echo $filter_status === 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
              </select>
            </div>
            <div class="col-12 col-md-2">
              <a href="services.php" class="btn btn-glass w-100 justify-content-center">Reset Filter</a>
            </div>
          </form>
        </div>

        <!-- Dynamic Datagrid Table -->
        <div class="glass-card">
          <div class="d-flex align-items-center justify-content-between mb-3">
            <div>
              <h5 class="text-white fw-bold mb-0">Active Services List</h5>
              <small class="text-muted">Dynamic service packages updated from database</small>
            </div>
          </div>

          <div class="table-responsive">
            <table class="custom-table">
              <thead>
                <tr>
                  <th style="width: 70px;">Image</th>
                  <th>Service Name</th>
                  <th>Category</th>
                  <th>Base Price</th>
                  <th>Price Unit</th>
                  <th>Status</th>
                  <th class="text-end">Action</th>
                </tr>
              </thead>
              <tbody>
                <?php if ($services_result && mysqli_num_rows($services_result) > 0): ?>
                    <?php while ($service = mysqli_fetch_assoc($services_result)): 
                        $is_act = (strtolower($service['status'] ?? '') === 'active' || strtolower($service['status'] ?? '') === 'active');
                        $status_class = $is_act ? 'pill-active' : 'pill-inactive';
                        
                        $is_feat = (isset($service['featured']) && ($service['featured'] == 1 || in_array(strtolower((string)$service['featured']), ['yes', 'featured'])));

                        $img_src = bf_media_url($service['image'] ?? '');
                    ?>
                        <tr>
                          <td>
                            <img src="<?php echo $img_src; ?>" class="rounded-3 border border-secondary object-fit-cover" style="width: 44px; height: 44px;" alt="Service">
                          </td>
                          <td>
                            <div class="fw-bold text-white"><?php echo htmlspecialchars($service['title'] ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?></div>
                            <small class="text-muted d-block text-truncate" style="max-width: 250px;"><?php echo htmlspecialchars($service['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?></small>
                          </td>
                          <td><span class="text-muted fs-8 font-uppercase fw-semibold"><?php echo htmlspecialchars($service['category'] ?? 'General', ENT_QUOTES, 'UTF-8'); ?></span></td>
                          <td><span class="fw-bold text-white">₹<?php echo number_format($service['price'] ?? 0, 0); ?></span></td>
                          <td><span class="fs-8 text-muted"><?php echo htmlspecialchars($service['price_unit'] ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?></span></td>
                          <td>
                            <div class="d-flex flex-wrap gap-1">
                              <span class="status-pill <?php echo $status_class; ?>"><?php echo htmlspecialchars($service['status'] ?? 'Active', ENT_QUOTES, 'UTF-8'); ?></span>
                              <?php if ($is_feat): ?>
                                <span class="status-pill pill-featured"><i class="bi bi-star-fill me-1"></i>Featured</span>
                              <?php endif; ?>
                            </div>
                          </td>
                          <td class="text-end">
                            <div class="d-inline-flex gap-2">
                              <a href="services.php?action=delete&id=<?php echo (int)$service['id']; ?>&csrf=<?php echo urlencode($_SESSION['csrf_token']); ?>" class="btn btn-glass btn-sm text-danger" onclick="return confirm('Are you sure you want to delete this service?')" title="Delete"><i class="bi bi-trash"></i></a>
                            </div>
                          </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                      <td colspan="7" class="text-center py-5 text-muted">
                        <i class="bi bi-sliders display-6 d-block mb-2 opacity-25"></i>
                        No services found matching your criteria.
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

  <!-- ADD SERVICE MODAL -->
  <div class="modal fade modal-glass" id="addServiceModal" tabindex="-1" aria-labelledby="addServiceModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
      <div class="modal-content">
        <form action="services.php" method="POST" enctype="multipart/form-data">
          <?php echo bf_csrf_input(); ?>
          <div class="modal-header">
            <h5 class="modal-title text-white fw-bold" id="addServiceModalLabel"><i class="bi bi-plus-circle text-primary me-2"></i>Add New Service Package</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body p-4">
            <div class="row g-3">
              <div class="col-12 col-md-8">
                <label class="form-label text-muted fs-8 font-uppercase fw-semibold">Service Title</label>
                <input type="text" name="title" class="form-control glass-form-input" placeholder="e.g. 4K Commercial Video Editing" required>
              </div>
              <div class="col-12 col-md-4">
                <label class="form-label text-muted fs-8 font-uppercase fw-semibold">Category</label>
                <input type="text" name="category" class="form-control glass-form-input" placeholder="e.g. COMMERCIAL" required>
              </div>
              <div class="col-12 col-md-6">
                <label class="form-label text-muted fs-8 font-uppercase fw-semibold">Price (₹)</label>
                <input type="number" name="price" class="form-control glass-form-input" placeholder="e.g. 15000" required>
              </div>
              <div class="col-12 col-md-6">
                <label class="form-label text-muted fs-8 font-uppercase fw-semibold">Price Unit</label>
                <input type="text" name="price_unit" class="form-control glass-form-input" placeholder="e.g. / PROJECT or / REEL" required>
              </div>
              <div class="col-12 col-md-6">
                <label class="form-label text-muted fs-8 font-uppercase fw-semibold">Status</label>
                <select name="status" class="form-select glass-select">
                  <option value="active">Active</option>
                  <option value="inactive">Inactive</option>
                </select>
              </div>
              <div class="col-12 col-md-6">
                <label class="form-label text-muted fs-8 font-uppercase fw-semibold">Image URL / Path</label>
                <input type="text" name="image" class="form-control glass-form-input" placeholder="e.g. https://images.unsplash.com/photo-...">
              </div>
              <div class="col-12 col-md-6">
                <label class="form-label text-muted fs-8 font-uppercase fw-semibold">Or Upload Image File</label>
                <input type="file" name="image_file" class="form-control glass-form-input" accept="image/*">
              </div>
              <div class="col-12">
                <label class="form-label text-muted fs-8 font-uppercase fw-semibold">Description</label>
                <textarea name="description" rows="3" class="form-control glass-form-input" placeholder="Enter service overview..."></textarea>
              </div>
              <div class="col-12">
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" name="featured" value="1" id="isFeaturedCheck">
                  <label class="form-check-label text-white fs-7" for="isFeaturedCheck">
                    Mark as Featured Service
                  </label>
                </div>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-glass" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" name="submit_add_service" class="btn btn-glow"><i class="bi bi-check-lg me-1"></i> Save Service</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script src="assets/js/bootstrap.bundle.min.js"></script>
  <script>
    document.addEventListener("DOMContentLoaded", function () {
      // Auto open modal if ?action=add is present in URL
      const urlParams = new URLSearchParams(window.location.search);
      if (urlParams.get('action') === 'add') {
        var addModal = new bootstrap.Modal(document.getElementById('addServiceModal'));
        addModal.show();
      }

      // Dynamic Dark/Light Theme Switcher Logic
      const themeBtn = document.getElementById('themeToggleBtn');
      const themeIcon = document.getElementById('themeIcon');
      const htmlTag = document.documentElement;

      function updateIcon(theme) {
        if (theme === 'light') {
          themeIcon.className = 'bi bi-sun-fill';
        } else {
          themeIcon.className = 'bi bi-moon-stars';
        }
      }

      // Initial icon update
      updateIcon(htmlTag.getAttribute('data-bs-theme'));

      themeBtn.addEventListener('click', function () {
        const currentTheme = htmlTag.getAttribute('data-bs-theme');
        const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
        
        htmlTag.setAttribute('data-bs-theme', newTheme);
        localStorage.setItem('theme', newTheme);
        updateIcon(newTheme);
      });
    });
  </script>
</body>
</html>