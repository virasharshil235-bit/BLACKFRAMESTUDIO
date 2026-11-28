<?php
require_once __DIR__ . '/../config/db.php';
bf_require_admin_login();

$admin_name = $_SESSION['user_name'] ?? 'Admin';
$admin_id   = (int)($_SESSION['user_id'] ?? 0);

// Handle notification read actions
if (isset($_GET['mark_read'])) {
    $nid = (int)$_GET['mark_read'];
    $st = mysqli_prepare($conn, "UPDATE `notifications` SET `is_read` = 1 WHERE `id` = ?");
    mysqli_stmt_bind_param($st, "i", $nid);
    mysqli_stmt_execute($st);
    mysqli_stmt_close($st);
    header("Location: index.php");
    exit;
}
if (isset($_GET['mark_all_read'])) {
    mysqli_query($conn, "UPDATE `notifications` SET `is_read` = 1");
    header("Location: index.php");
    exit;
}

// Fetch live dashboard metrics
$active_services = 0;
$completed_videos = 0;
$active_clients = 0;
$pricing_tiers = 0;
$open_orders = 0;
$new_enquiries = 0;

if ($r = mysqli_query($conn, "SELECT COUNT(*) AS c FROM `services` WHERE LOWER(`status`) = 'active'")) {
    $active_services = (int)mysqli_fetch_assoc($r)['c'];
}
if ($r = mysqli_query($conn, "SELECT COUNT(*) AS c FROM `portfolio` WHERE LOWER(`status`) = 'completed'")) {
    $completed_videos = (int)mysqli_fetch_assoc($r)['c'];
}
if ($r = mysqli_query($conn, "SELECT COUNT(*) AS c FROM `admin_client_records` WHERE LOWER(`status`) = 'active'")) {
    $active_clients = (int)mysqli_fetch_assoc($r)['c'];
}
if ($r = mysqli_query($conn, "SELECT COUNT(*) AS c FROM `pricing`")) {
    $pricing_tiers = (int)mysqli_fetch_assoc($r)['c'];
}
if ($r = mysqli_query($conn, "SELECT COUNT(*) AS c FROM `client_projects` WHERE LOWER(`status`) NOT IN ('completed', 'delivered')")) {
    $open_orders = (int)mysqli_fetch_assoc($r)['c'];
}
if ($r = mysqli_query($conn, "SELECT COUNT(*) AS c FROM `contact_messages` WHERE LOWER(`status`) = 'new'")) {
    $new_enquiries = (int)mysqli_fetch_assoc($r)['c'];
}

// Fetch Notifications
$notifications = [];
$unread_count = 0;
if ($r = mysqli_query($conn, "SELECT COUNT(*) AS c FROM `notifications` WHERE `is_read` = 0")) {
    $unread_count = (int)mysqli_fetch_assoc($r)['c'];
}
if ($r = mysqli_query($conn, "SELECT * FROM `notifications` ORDER BY `id` DESC LIMIT 5")) {
    while ($row = mysqli_fetch_assoc($r)) {
        $notifications[] = $row;
    }
}

// Fetch Monthly Chart Data (last 7 months from portfolio + client_projects)
$chart_labels = [];
$chart_values = [];
$monthBuckets = [];
for ($m = 6; $m >= 0; $m--) {
    $ym = date('Y-m', strtotime("-$m months"));
    $chart_labels[] = date('M', strtotime("-$m months"));
    $monthBuckets[$ym] = 0;
}
if ($r = mysqli_query($conn, "SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS cnt FROM `portfolio` GROUP BY ym")) {
    while ($row = mysqli_fetch_assoc($r)) {
        if (isset($monthBuckets[$row['ym']])) {
            $monthBuckets[$row['ym']] += (int)$row['cnt'];
        }
    }
}
if ($r = mysqli_query($conn, "SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS cnt FROM `client_projects` GROUP BY ym")) {
    while ($row = mysqli_fetch_assoc($r)) {
        if (isset($monthBuckets[$row['ym']])) {
            $monthBuckets[$row['ym']] += (int)$row['cnt'];
        }
    }
}
$chart_values = array_values($monthBuckets);

// Recent Projects / Video Assets (combine recent client_projects + portfolio)
$recent_assets = [];
if ($r = mysqli_query($conn, "SELECT cp.id, cp.project_title, COALESCE(u.name, 'Client') AS client_name, cp.service AS category, cp.status, cp.deadline AS delivery_date, 'projects.php' AS manage_url FROM `client_projects` cp LEFT JOIN `users` u ON cp.user_id = u.id ORDER BY cp.id DESC LIMIT 5")) {
    while ($row = mysqli_fetch_assoc($r)) {
        $recent_assets[] = $row;
    }
}
if (count($recent_assets) < 5) {
    $limit = 5 - count($recent_assets);
    if ($r = mysqli_query($conn, "SELECT id, project_title, client_name, category, status, DATE(created_at) AS delivery_date, 'portfolio.php' AS manage_url FROM `portfolio` ORDER BY id DESC LIMIT $limit")) {
        while ($row = mysqli_fetch_assoc($r)) {
            $recent_assets[] = $row;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="BlackFrame Studio professional agency dashboard">
  <title>Dashboard | BlackFrame Studio</title>

  <script>
    (function () {
      const savedTheme = localStorage.getItem('theme') || 'dark';
      document.documentElement.setAttribute('data-bs-theme', savedTheme);
    })();
  </script>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/bootstrap.min.css">
  <link rel="stylesheet" href="assets/vendors/bootstrap-icons/bootstrap-icons.css">
  <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>

  <style>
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
    :root { --radius-xl: 20px; --radius-lg: 14px; --radius-md: 10px; }
    body { background-color: var(--bg-dark) !important; color: var(--text-body); font-family: 'Plus Jakarta Sans', sans-serif; overflow-x: hidden; transition: background-color 0.3s ease, color 0.3s ease; }
    .admin-navbar { position: relative; z-index: 1050; background: var(--bg-dark) !important; backdrop-filter: blur(15px); border-bottom: 1px solid var(--border-glass); padding: 1rem 0; }
    .dropdown-menu { z-index: 9999 !important; }
    body::before { content: ''; position: fixed; top: -15%; left: 20%; width: 600px; height: 600px; background: radial-gradient(circle, rgba(99, 102, 241, 0.12) 0%, rgba(0,0,0,0) 70%); pointer-events: none; z-index: 0; }
    .admin-shell { display: flex; min-height: 100vh; position: relative; z-index: 1; }
    .admin-sidebar { width: 280px; background: var(--sidebar-bg); backdrop-filter: blur(20px); border-right: 1px solid var(--border-glass); display: flex; flex-direction: column; padding: 1.5rem 1rem; z-index: 100; }
    .brand-mark { display: flex; align-items: center; gap: 12px; text-decoration: none; padding: 0.5rem; margin-bottom: 2rem; }
    .brand-icon { width: 44px; height: 44px; background: linear-gradient(135deg, var(--accent-violet), var(--accent-cyan)); border-radius: var(--radius-md); display: flex; align-items: center; justify-content: center; color: #fff; font-size: 1.35rem; box-shadow: 0 0 20px rgba(99, 102, 241, 0.4); }
    .brand-title { font-weight: 800; font-size: 1.2rem; color: var(--text-heading); letter-spacing: -0.5px; line-height: 1.1; display: block; }
    .brand-subtitle { font-size: 0.7rem; color: var(--accent-violet); text-transform: uppercase; letter-spacing: 2px; font-weight: 700; display: block; }
    .nav-label { font-size: 0.68rem; text-transform: uppercase; letter-spacing: 1.5px; color: var(--text-muted); font-weight: 700; padding: 0 1rem; margin-bottom: 0.5rem; }
    .sidebar-nav { display: flex; flex-direction: column; gap: 4px; }
    .sidebar-nav .nav-link { display: flex; align-items: center; gap: 12px; padding: 12px 16px; color: var(--text-body); border-radius: var(--radius-md); font-weight: 600; font-size: 0.9rem; transition: all 0.25s; text-decoration: none; border: 1px solid transparent; }
    .sidebar-nav .nav-link:hover { color: var(--text-heading); background: rgba(125, 125, 125, 0.08); border-color: var(--border-glass); }
    .sidebar-nav .nav-link.active { color: var(--text-heading); background: linear-gradient(90deg, rgba(99, 102, 241, 0.18), rgba(99, 102, 241, 0.02)); border: 1px solid var(--border-glow); }
    .sidebar-nav .nav-link.active .nav-icon { color: var(--accent-violet); filter: drop-shadow(0 0 8px var(--accent-violet)); }
    .admin-main { flex: 1; display: flex; flex-direction: column; min-width: 0; }
    .glass-input-group { background: rgba(125, 125, 125, 0.05); border: 1px solid var(--border-glass); border-radius: 30px; padding: 4px 16px; display: flex; align-items: center; width: 320px; }
    .glass-input-group input { background: transparent; border: none; color: var(--text-heading); font-size: 0.85rem; outline: none; width: 100%; padding-left: 8px; }
    .icon-btn { width: 42px; height: 42px; border-radius: 50%; background: rgba(125, 125, 125, 0.05); border: 1px solid var(--border-glass); color: var(--text-heading); display: flex; align-items: center; justify-content: center; transition: all 0.25s; position: relative; }
    .pulse-dot { width: 8px; height: 8px; background: var(--accent-rose); border-radius: 50%; position: absolute; top: 10px; right: 10px; box-shadow: 0 0 10px var(--accent-rose); }
    .glass-card { background: var(--bg-card); backdrop-filter: blur(16px); border: 1px solid var(--border-glass); border-radius: var(--radius-xl); padding: 1.5rem; transition: all 0.3s; position: relative; overflow: hidden; }
    .stat-icon { width: 48px; height: 48px; border-radius: var(--radius-lg); display: flex; align-items: center; justify-content: center; font-size: 1.35rem; margin-bottom: 1.25rem; }
    .icon-violet { background: rgba(99, 102, 241, 0.15); color: var(--accent-violet); }
    .icon-cyan { background: rgba(6, 182, 212, 0.15); color: var(--accent-cyan); }
    .icon-emerald { background: rgba(16, 185, 129, 0.15); color: var(--accent-emerald); }
    .icon-amber { background: rgba(245, 158, 11, 0.15); color: var(--accent-amber); }
    .stat-value { font-size: 2.25rem; font-weight: 800; color: var(--text-heading); letter-spacing: -1px; line-height: 1; }
    .trend-badge { font-size: 0.75rem; padding: 4px 8px; border-radius: 20px; font-weight: 700; display: inline-flex; align-items: center; gap: 4px; }
    .trend-up { background: rgba(16, 185, 129, 0.15); color: var(--accent-emerald); }
    .custom-table { width: 100%; border-collapse: separate; border-spacing: 0 8px; }
    .custom-table th { padding: 12px 16px; color: var(--text-muted); font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1px; font-weight: 700; border: none; }
    .custom-table tbody tr { background: rgba(125, 125, 125, 0.03); }
    .custom-table td { padding: 16px; color: var(--text-heading); border-top: 1px solid var(--border-glass); border-bottom: 1px solid var(--border-glass); font-size: 0.9rem; }
    .custom-table td:first-child { border-left: 1px solid var(--border-glass); border-top-left-radius: var(--radius-md); border-bottom-left-radius: var(--radius-md); }
    .custom-table td:last-child { border-right: 1px solid var(--border-glass); border-top-right-radius: var(--radius-md); border-bottom-right-radius: var(--radius-md); }
    .status-pill { padding: 5px 12px; border-radius: 30px; font-size: 0.75rem; font-weight: 700; }
    .pill-completed { background: rgba(16, 185, 129, 0.15); color: var(--accent-emerald); border: 1px solid rgba(16, 185, 129, 0.3); }
    .pill-editing { background: rgba(245, 158, 11, 0.15); color: var(--accent-amber); border: 1px solid rgba(245, 158, 11, 0.3); }
    .pill-delivered { background: rgba(6, 182, 212, 0.15); color: var(--accent-cyan); border: 1px solid rgba(6, 182, 212, 0.3); }
    .pill-pending { background: rgba(148, 163, 184, 0.15); color: var(--text-muted); border: 1px solid rgba(148, 163, 184, 0.3); }
    .btn-glow { background: linear-gradient(135deg, var(--accent-violet), #4f46e5); color: #fff !important; border: none; border-radius: var(--radius-md); padding: 8px 18px; font-weight: 600; font-size: 0.85rem; box-shadow: 0 0 20px rgba(99, 102, 241, 0.35); }
    .btn-glass { background: rgba(125, 125, 125, 0.05); border: 1px solid var(--border-glass); color: var(--text-heading); border-radius: var(--radius-md); padding: 8px 18px; font-weight: 600; font-size: 0.85rem; }
  </style>
</head>
<body>
  <div class="admin-shell">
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
        <a class="nav-link active" href="index.php"><span class="nav-icon"><i class="bi bi-grid-1x2-fill"></i></span><span>Dashboard</span></a>
        <a class="nav-link" href="projects.php"><span class="nav-icon"><i class="bi bi-camera-video"></i></span><span>Client Orders</span></a>
        <a class="nav-link" href="services.php"><span class="nav-icon"><i class="bi bi-sliders"></i></span><span>Services</span></a>
        <a class="nav-link" href="portfolio.php"><span class="nav-icon"><i class="bi bi-collection-play"></i></span><span>Portfolio</span></a>
        <a class="nav-link" href="team.php"><span class="nav-icon"><i class="bi bi-people"></i></span><span>Team</span></a>
        <a class="nav-link" href="clients.php"><span class="nav-icon"><i class="bi bi-person-check"></i></span><span>Clients</span></a>
        <a class="nav-link" href="pricing.php"><span class="nav-icon"><i class="bi bi-cash-stack"></i></span><span>Pricing</span></a>
        <a class="nav-link" href="settings.php"><span class="nav-icon"><i class="bi bi-gear-wide-connected"></i></span><span>Studio Settings</span></a>
        <a class="nav-link" href="../userpanel.blackframe/" target="_blank"><span class="nav-icon"><i class="bi bi-box-arrow-up-right"></i></span><span>View Website</span></a>
      </nav>
    </aside>

    <div class="admin-main">
      <nav class="navbar admin-navbar">
        <div class="container-fluid px-4">
          <form action="portfolio.php" method="GET" class="glass-input-group d-none d-md-flex">
            <i class="bi bi-search text-muted"></i>
            <input type="text" name="search" placeholder="Search portfolio, projects...">
          </form>

          <div class="d-flex align-items-center gap-3 ms-auto">
            <button class="icon-btn" id="themeToggleBtn" title="Toggle Theme"><i class="bi bi-moon-stars" id="themeIcon"></i></button>

            <div class="dropdown">
              <button class="icon-btn position-relative border-0" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Notifications">
                <?php if ($unread_count > 0): ?><span class="pulse-dot"></span><?php endif; ?>
                <i class="bi bi-bell"></i>
              </button>
              <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 p-3 mt-2" style="width: 320px; border-radius: var(--radius-lg); background: var(--bg-card); backdrop-filter: blur(16px);">
                <li class="d-flex align-items-center justify-content-between mb-2 pb-2 border-bottom border-secondary border-opacity-10">
                  <span class="fw-bold fs-7" style="color: var(--text-heading)">Notifications</span>
                  <span class="badge bg-primary-subtle text-primary fs-8"><?php echo $unread_count; ?> New</span>
                </li>
                <?php if (empty($notifications)): ?>
                  <li class="text-center py-3 text-muted small">No notifications yet.</li>
                <?php else: foreach ($notifications as $n): ?>
                  <li>
                    <a class="dropdown-item rounded p-2 mb-1 text-wrap d-flex align-items-start gap-2 <?php echo $n['is_read'] ? 'opacity-50' : ''; ?>" href="index.php?mark_read=<?php echo (int)$n['id']; ?>">
                      <i class="bi bi-bell-fill text-primary fs-6 mt-1"></i>
                      <div>
                        <h6 class="fs-8 mb-0 fw-semibold" style="color: var(--text-heading)"><?php echo htmlspecialchars($n['title'], ENT_QUOTES, 'UTF-8'); ?></h6>
                        <small class="text-muted fs-8"><?php echo htmlspecialchars($n['message'], ENT_QUOTES, 'UTF-8'); ?></small>
                      </div>
                    </a>
                  </li>
                <?php endforeach; endif; ?>
                <li><hr class="dropdown-divider opacity-25 my-2"></li>
                <li><a class="dropdown-item text-center text-primary fs-8 fw-semibold py-1" href="index.php?mark_all_read=1">Mark all as read</a></li>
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

      <main class="p-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
          <div>
            <h2 class="fw-bold mb-1 tracking-tight" style="color: var(--text-heading)">Studio Performance Dashboard</h2>
            <p class="text-muted mb-0 fs-7">Live database overview of services, clients, orders & production pipeline.</p>
          </div>
          <div class="d-flex gap-2">
            <a href="projects.php" class="btn btn-glass"><i class="bi bi-camera-video me-1"></i> Client Orders (<?php echo $open_orders; ?>)</a>
            <a href="services.php?action=add" class="btn btn-glass"><i class="bi bi-plus-lg me-1"></i> New Service</a>
            <a href="portfolio.php?action=add" class="btn btn-glow"><i class="bi bi-upload me-1"></i> Upload Project</a>
          </div>
        </div>

        <div class="row g-3 mb-4">
          <div class="col-12 col-sm-6 col-xl-3">
            <div class="glass-card stat-card glow-violet">
              <div class="stat-icon icon-violet"><i class="bi bi-camera-reels-fill"></i></div>
              <p class="text-muted fs-7 text-uppercase fw-semibold mb-1">Active Services</p>
              <div class="d-flex align-items-baseline justify-content-between">
                <span class="stat-value"><?php echo $active_services; ?></span>
                <span class="trend-badge trend-up">Live DB</span>
              </div>
            </div>
          </div>

          <div class="col-12 col-sm-6 col-xl-3">
            <div class="glass-card stat-card glow-cyan">
              <div class="stat-icon icon-cyan"><i class="bi bi-film"></i></div>
              <p class="text-muted fs-7 text-uppercase fw-semibold mb-1">Completed Portfolio</p>
              <div class="d-flex align-items-baseline justify-content-between">
                <span class="stat-value"><?php echo $completed_videos; ?></span>
                <span class="trend-badge trend-up">Published</span>
              </div>
            </div>
          </div>

          <div class="col-12 col-sm-6 col-xl-3">
            <div class="glass-card stat-card glow-emerald">
              <div class="stat-icon icon-emerald"><i class="bi bi-people-fill"></i></div>
              <p class="text-muted fs-7 text-uppercase fw-semibold mb-1">Active Clients</p>
              <div class="d-flex align-items-baseline justify-content-between">
                <span class="stat-value"><?php echo $active_clients; ?></span>
                <span class="trend-badge trend-up">Synced</span>
              </div>
            </div>
          </div>

          <div class="col-12 col-sm-6 col-xl-3">
            <div class="glass-card stat-card glow-amber">
              <div class="stat-icon icon-amber"><i class="bi bi-wallet2"></i></div>
              <p class="text-muted fs-7 text-uppercase fw-semibold mb-1">Pricing Tiers / Enquiries</p>
              <div class="d-flex align-items-baseline justify-content-between">
                <span class="stat-value"><?php echo $pricing_tiers; ?></span>
                <span class="text-muted fs-8"><?php echo $new_enquiries; ?> New Enquiries</span>
              </div>
            </div>
          </div>
        </div>

        <div class="row g-3 mb-4">
          <div class="col-12 col-xl-8">
            <div class="glass-card h-100">
              <div class="d-flex align-items-center justify-content-between mb-3">
                <div>
                  <h5 class="fw-bold mb-0" style="color: var(--text-heading)">Production Workflow Trend</h5>
                  <small class="text-muted">Monthly portfolio &amp; client project volume (Last 7 Months)</small>
                </div>
                <span class="btn btn-glass btn-sm"><?php echo date('Y'); ?> Analytics</span>
              </div>
              <div id="apexStudioChart" style="min-height: 250px;"></div>
            </div>
          </div>

          <div class="col-12 col-xl-4">
            <div class="glass-card h-100">
              <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0" style="color: var(--text-heading)">Live Activity Feed</h5>
                <a href="projects.php?tab=enquiries" class="small text-primary text-decoration-none">Inbox (<?php echo $new_enquiries; ?>)</a>
              </div>
              <div class="d-flex flex-column gap-3">
                <?php if (empty($notifications)): ?>
                  <p class="text-muted small mb-0">No recent activity alerts.</p>
                <?php else: foreach ($notifications as $n): ?>
                  <div class="d-flex align-items-start gap-3 pb-2 border-bottom border-secondary border-opacity-10">
                    <span class="badge bg-primary-subtle text-primary p-2 rounded-circle"><i class="bi bi-activity fs-6"></i></span>
                    <div>
                      <h6 class="fs-7 mb-0 fw-semibold" style="color: var(--text-heading)"><?php echo htmlspecialchars($n['title'], ENT_QUOTES, 'UTF-8'); ?></h6>
                      <small class="text-muted fs-8"><?php echo htmlspecialchars($n['message'], ENT_QUOTES, 'UTF-8'); ?></small>
                    </div>
                  </div>
                <?php endforeach; endif; ?>
              </div>
            </div>
          </div>
        </div>

        <div class="glass-card">
          <div class="d-flex align-items-center justify-content-between mb-3">
            <div>
              <h5 class="fw-bold mb-0" style="color: var(--text-heading)">Recent Video Assets &amp; Client Orders</h5>
              <small class="text-muted">Live records from client projects and studio portfolio</small>
            </div>
            <a href="projects.php" class="btn btn-glass btn-sm">Manage Orders</a>
          </div>

          <div class="table-responsive">
            <table class="custom-table">
              <thead>
                <tr>
                  <th>Project Title</th>
                  <th>Client Name</th>
                  <th>Category / Service</th>
                  <th>Status</th>
                  <th>Date / Deadline</th>
                  <th class="text-end">Action</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($recent_assets)): ?>
                  <tr>
                    <td colspan="6" class="text-center py-4 text-muted">No projects or portfolio assets added yet. Add a project or portfolio item to see it here!</td>
                  </tr>
                <?php else: foreach ($recent_assets as $item):
                  $st = strtolower($item['status'] ?? 'pending');
                  $pill = ($st === 'completed' || $st === 'delivered') ? 'pill-completed' : ($st === 'review' ? 'pill-delivered' : 'pill-editing');
                ?>
                  <tr>
                    <td class="fw-bold"><i class="bi bi-play-circle text-primary me-2"></i><?php echo htmlspecialchars($item['project_title'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars($item['client_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars($item['category'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><span class="status-pill <?php echo $pill; ?>"><?php echo htmlspecialchars($item['status'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                    <td><?php echo htmlspecialchars($item['delivery_date'] ?: 'TBD', ENT_QUOTES, 'UTF-8'); ?></td>
                    <td class="text-end"><a href="<?php echo htmlspecialchars($item['manage_url'], ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-glass btn-sm">Manage</a></td>
                  </tr>
                <?php endforeach; endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </main>
    </div>
  </div>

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
          const newTheme = htmlTag.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
          htmlTag.setAttribute('data-bs-theme', newTheme);
          localStorage.setItem('theme', newTheme);
          updateIcon(newTheme);
        });
      }
      function updateIcon(theme) {
        if (themeIcon) themeIcon.className = theme === 'light' ? 'bi bi-sun-fill' : 'bi bi-moon-stars';
      }

      var options = {
        series: [{ name: 'Projects', data: <?php echo json_encode($chart_values); ?> }],
        chart: { height: 240, type: 'area', toolbar: { show: false }, background: 'transparent' },
        dataLabels: { enabled: false },
        stroke: { curve: 'smooth', width: 3, colors: ['#6366f1'] },
        fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.45, opacityTo: 0.05, stops: [0, 90, 100] } },
        colors: ['#6366f1'],
        xaxis: { categories: <?php echo json_encode($chart_labels); ?>, axisBorder: { show: false }, axisTicks: { show: false } },
        grid: { borderColor: 'rgba(125, 125, 125, 0.1)', strokeDashArray: 4 }
      };
      new ApexCharts(document.querySelector("#apexStudioChart"), options).render();
    });
  </script>
</body>
</html>
