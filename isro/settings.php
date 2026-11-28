<?php
require_once __DIR__ . '/../config/db.php';
bf_require_admin_login();

$admin_name = $_SESSION['user_name'] ?? 'Admin';
$admin_id   = (int)($_SESSION['user_id'] ?? 0);

// Ensure settings table exists
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS `settings` (
    `setting_key` VARCHAR(100) NOT NULL PRIMARY KEY,
    `setting_value` TEXT DEFAULT NULL,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$defaults = [
    'studio_name'      => 'BlackFrame Studio',
    'email'            => 'hello@blackframestudio.com',
    'phone'            => '+91 98765 43210',
    'currency'         => 'INR',
    'location'         => 'Surat, Gujarat, India — Working Globally',
    'working_hours'    => 'MON - SAT: 10:00 AM - 08:00 PM IST',
    'instagram'        => 'https://instagram.com',
    'youtube'          => 'https://youtube.com',
    'linkedin'         => 'https://linkedin.com',
    'client_inquiries' => '1',
    'auto_backup'      => '1',
    'maintenance_mode' => '0',
];

$msg = "";
$msgType = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_settings'])) {
    if (!bf_verify_csrf($_POST['csrf_token'] ?? '')) {
        $msg = "Security token mismatch. Please refresh and try again.";
        $msgType = "danger";
    } else {
        $payload = [
            'studio_name'      => trim($_POST['studioName'] ?? $defaults['studio_name']),
            'email'            => trim($_POST['studioEmail'] ?? $defaults['email']),
            'phone'            => trim($_POST['contactPhone'] ?? $defaults['phone']),
            'currency'         => trim($_POST['currency'] ?? $defaults['currency']),
            'location'         => trim($_POST['studioAddress'] ?? $defaults['location']),
            'working_hours'    => trim($_POST['workingHours'] ?? $defaults['working_hours']),
            'instagram'        => trim($_POST['instagram'] ?? $defaults['instagram']),
            'youtube'          => trim($_POST['youtube'] ?? $defaults['youtube']),
            'linkedin'         => trim($_POST['linkedin'] ?? $defaults['linkedin']),
            'client_inquiries' => isset($_POST['client_inquiries']) ? '1' : '0',
            'auto_backup'      => isset($_POST['auto_backup']) ? '1' : '0',
            'maintenance_mode' => isset($_POST['maintenance_mode']) ? '1' : '0',
        ];

        $stmt = mysqli_prepare($conn, "INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`)");
        if ($stmt) {
            foreach ($payload as $k => $v) {
                mysqli_stmt_bind_param($stmt, "ss", $k, $v);
                mysqli_stmt_execute($stmt);
            }
            mysqli_stmt_close($stmt);
            $msg = "Studio Configurations saved to database and synced with the public website!";
            $msgType = "success";
        } else {
            $msg = "Failed to save settings.";
            $msgType = "danger";
        }
    }
}

$settings = $defaults;
$res = mysqli_query($conn, "SELECT `setting_key`, `setting_value` FROM `settings`");
if ($res) {
    while ($r = mysqli_fetch_assoc($res)) {
        if (isset($r['setting_key'])) {
            $settings[$r['setting_key']] = $r['setting_value'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Settings | BlackFrame Studio</title>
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
  <style>
    [data-bs-theme="dark"] {
      --bg-dark: #07090e; --bg-card: rgba(18, 22, 33, 0.75); --border-glass: rgba(255, 255, 255, 0.07);
      --border-glow: rgba(99, 102, 241, 0.3); --sidebar-bg: rgba(11, 14, 22, 0.85);
      --accent-violet: #6366f1; --accent-cyan: #06b6d4; --accent-emerald: #10b981; --accent-rose: #f43f5e;
      --text-heading: #f8fafc; --text-body: #94a3b8; --text-muted: #64748b;
    }
    [data-bs-theme="light"] {
      --bg-dark: #f1f5f9; --bg-card: rgba(255, 255, 255, 0.85); --border-glass: rgba(0, 0, 0, 0.08);
      --border-glow: rgba(99, 102, 241, 0.2); --sidebar-bg: rgba(255, 255, 255, 0.85);
      --accent-violet: #4f46e5; --accent-cyan: #0284c7; --accent-emerald: #059669; --accent-rose: #e11d48;
      --text-heading: #0f172a; --text-body: #475569; --text-muted: #64748b;
    }
    :root { --radius-xl: 20px; --radius-lg: 14px; --radius-md: 10px; }
    body { background-color: var(--bg-dark) !important; color: var(--text-body); font-family: 'Plus Jakarta Sans', sans-serif; overflow-x: hidden; }
    .admin-shell { display: flex; min-height: 100vh; }
    .admin-sidebar { width: 280px; background: var(--sidebar-bg); backdrop-filter: blur(20px); border-right: 1px solid var(--border-glass); display: flex; flex-direction: column; padding: 1.5rem 1rem; }
    .brand-mark { display: flex; align-items: center; gap: 12px; text-decoration: none; padding: 0.5rem; margin-bottom: 2rem; }
    .brand-icon { width: 44px; height: 44px; background: linear-gradient(135deg, var(--accent-violet), var(--accent-cyan)); border-radius: var(--radius-md); display: flex; align-items: center; justify-content: center; color: #fff; font-size: 1.35rem; }
    .brand-title { font-weight: 800; font-size: 1.2rem; color: var(--text-heading); display: block; }
    .brand-subtitle { font-size: 0.7rem; color: var(--accent-violet); text-transform: uppercase; letter-spacing: 2px; font-weight: 700; display: block; }
    .nav-label { font-size: 0.68rem; text-transform: uppercase; letter-spacing: 1.5px; color: var(--text-muted); font-weight: 700; padding: 0 1rem; margin-bottom: 0.5rem; }
    .sidebar-nav { display: flex; flex-direction: column; gap: 4px; }
    .sidebar-nav .nav-link { display: flex; align-items: center; gap: 12px; padding: 12px 16px; color: var(--text-body); border-radius: var(--radius-md); font-weight: 600; font-size: 0.9rem; text-decoration: none; }
    .sidebar-nav .nav-link:hover { color: var(--text-heading); background: rgba(125, 125, 125, 0.08); }
    .admin-main { flex: 1; display: flex; flex-direction: column; min-width: 0; }
    .admin-navbar { background: var(--bg-dark) !important; border-bottom: 1px solid var(--border-glass); padding: 1rem 0; }
    .icon-btn { width: 42px; height: 42px; border-radius: 50%; background: rgba(125, 125, 125, 0.05); border: 1px solid var(--border-glass); color: var(--text-heading); display: flex; align-items: center; justify-content: center; }
    .glass-card { background: var(--bg-card); border: 1px solid var(--border-glass); border-radius: var(--radius-xl); padding: 1.5rem; }
    .glass-form-control, .glass-form-select { background: rgba(125, 125, 125, 0.06); border: 1px solid var(--border-glass); color: var(--text-heading); border-radius: var(--radius-md); }
    .btn-glow { background: linear-gradient(135deg, var(--accent-violet), #4f46e5); color: #fff !important; border: none; border-radius: var(--radius-md); padding: 8px 18px; font-weight: 600; font-size: 0.85rem; }
    .btn-glass { background: rgba(125, 125, 125, 0.05); border: 1px solid var(--border-glass); color: var(--text-heading); border-radius: var(--radius-md); padding: 8px 18px; font-weight: 600; font-size: 0.85rem; }
  </style>
</head>
<body>
  <div class="admin-shell">
    <aside class="admin-sidebar">
      <a class="brand-mark" href="index.php">
        <span class="brand-icon"><i class="bi bi-camera-reels-fill"></i></span>
        <div><span class="brand-title">BlackFrame</span><span class="brand-subtitle">Studio</span></div>
      </a>
      <p class="nav-label">Main Menu</p>
      <nav class="sidebar-nav">
        <a class="nav-link" href="index.php"><span class="nav-icon"><i class="bi bi-grid-1x2-fill"></i></span><span>Dashboard</span></a>
        <a class="nav-link" href="projects.php"><span class="nav-icon"><i class="bi bi-camera-video"></i></span><span>Client Orders</span></a>
        <a class="nav-link" href="services.php"><span class="nav-icon"><i class="bi bi-sliders"></i></span><span>Services</span></a>
        <a class="nav-link" href="portfolio.php"><span class="nav-icon"><i class="bi bi-collection-play"></i></span><span>Portfolio</span></a>
        <a class="nav-link" href="team.php"><span class="nav-icon"><i class="bi bi-people"></i></span><span>Team</span></a>
        <a class="nav-link" href="clients.php"><span class="nav-icon"><i class="bi bi-person-check"></i></span><span>Clients</span></a>
        <a class="nav-link" href="pricing.php"><span class="nav-icon"><i class="bi bi-cash-stack"></i></span><span>Pricing</span></a>
      </nav>
    </aside>

    <div class="admin-main">
      <nav class="navbar admin-navbar">
        <div class="container-fluid px-4">
          <div class="d-flex align-items-center gap-3 ms-auto">
            <button class="icon-btn" id="themeToggleBtn" title="Toggle Theme"><i class="bi bi-moon-stars" id="themeIcon"></i></button>
            <div class="dropdown">
              <button class="btn p-0 border-0 d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown">
                <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold shadow-sm" style="width: 38px; height: 38px; background: linear-gradient(135deg, #ff5500, #ff7733); color: #000; font-weight: 800; font-size: 0.85rem; letter-spacing: 0.05em; border: 2px solid rgba(255,85,0,0.4);">HK</div>
                <span class="fw-semibold d-none d-sm-inline fs-7" style="color: var(--text-heading)"><?php echo htmlspecialchars($admin_name, ENT_QUOTES, 'UTF-8'); ?></span>
              </button>
              <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 mt-2">
                <li><a class="dropdown-item" href="profile.php">Profile Settings</a></li>
                <li><a class="dropdown-item active" href="settings.php">Studio Configuration</a></li>
                <li><hr class="dropdown-divider opacity-25"></li>
                <li><a class="dropdown-item text-danger" href="logout.php">Sign Out</a></li>
              </ul>
            </div>
          </div>
        </div>
      </nav>

      <main class="p-4">
        <div class="mb-4">
          <h2 class="fw-bold mb-1" style="color: var(--text-heading)">Studio Configuration</h2>
          <p class="text-muted mb-0 fs-7">Manage branding, contact info, social channels, and system controls (saved in MySQL).</p>
        </div>

        <?php if (!empty($msg)): ?>
          <div class="alert alert-<?php echo $msgType; ?> border-0 shadow-sm mb-4">
            <?php echo htmlspecialchars($msg, ENT_QUOTES, 'UTF-8'); ?>
          </div>
        <?php endif; ?>

        <form action="settings.php" method="POST">
          <?php echo bf_csrf_input(); ?>
          <div class="row g-4">
            <div class="col-12 col-xl-8">
              <div class="glass-card mb-4">
                <h5 class="fw-bold mb-4" style="color: var(--text-heading);">General Workspace Settings</h5>
                <div class="row g-3">
                  <div class="col-md-6">
                    <label class="form-label text-muted fs-7 fw-semibold">Studio Brand Name</label>
                    <input class="form-control glass-form-control" name="studioName" type="text" value="<?php echo htmlspecialchars($settings['studio_name'], ENT_QUOTES, 'UTF-8'); ?>" required>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label text-muted fs-7 fw-semibold">Support Email</label>
                    <input class="form-control glass-form-control" name="studioEmail" type="email" value="<?php echo htmlspecialchars($settings['email'], ENT_QUOTES, 'UTF-8'); ?>" required>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label text-muted fs-7 fw-semibold">Phone Hotline</label>
                    <input class="form-control glass-form-control" name="contactPhone" type="text" value="<?php echo htmlspecialchars($settings['phone'], ENT_QUOTES, 'UTF-8'); ?>">
                  </div>
                  <div class="col-md-6">
                    <label class="form-label text-muted fs-7 fw-semibold">Default Billing Currency</label>
                    <select class="form-select glass-form-select" name="currency">
                      <option value="INR" <?php echo $settings['currency'] === 'INR' ? 'selected' : ''; ?>>INR (₹) - Indian Rupee</option>
                      <option value="USD" <?php echo $settings['currency'] === 'USD' ? 'selected' : ''; ?>>USD ($) - US Dollar</option>
                      <option value="EUR" <?php echo $settings['currency'] === 'EUR' ? 'selected' : ''; ?>>EUR (€) - Euro</option>
                    </select>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label text-muted fs-7 fw-semibold">Working Hours</label>
                    <input class="form-control glass-form-control" name="workingHours" type="text" value="<?php echo htmlspecialchars($settings['working_hours'], ENT_QUOTES, 'UTF-8'); ?>">
                  </div>
                  <div class="col-md-6">
                    <label class="form-label text-muted fs-7 fw-semibold">Instagram URL</label>
                    <input class="form-control glass-form-control" name="instagram" type="url" value="<?php echo htmlspecialchars($settings['instagram'], ENT_QUOTES, 'UTF-8'); ?>">
                  </div>
                  <div class="col-md-6">
                    <label class="form-label text-muted fs-7 fw-semibold">YouTube URL</label>
                    <input class="form-control glass-form-control" name="youtube" type="url" value="<?php echo htmlspecialchars($settings['youtube'], ENT_QUOTES, 'UTF-8'); ?>">
                  </div>
                  <div class="col-md-6">
                    <label class="form-label text-muted fs-7 fw-semibold">LinkedIn URL</label>
                    <input class="form-control glass-form-control" name="linkedin" type="url" value="<?php echo htmlspecialchars($settings['linkedin'], ENT_QUOTES, 'UTF-8'); ?>">
                  </div>
                  <div class="col-12">
                    <label class="form-label text-muted fs-7 fw-semibold">Studio Physical Location</label>
                    <textarea class="form-control glass-form-control" name="studioAddress" rows="2"><?php echo htmlspecialchars($settings['location'], ENT_QUOTES, 'UTF-8'); ?></textarea>
                  </div>
                </div>
                <div class="d-flex justify-content-end gap-3 mt-4 pt-3 border-top border-secondary border-opacity-10">
                  <a href="index.php" class="btn btn-glass">Cancel</a>
                  <button class="btn btn-glow" name="save_settings" type="submit"><i class="bi bi-check2-circle me-1"></i> Save Preferences</button>
                </div>
              </div>
            </div>

            <div class="col-12 col-xl-4">
              <div class="glass-card mb-4">
                <h5 class="fw-bold mb-4" style="color: var(--text-heading);">System Controls</h5>
                <div class="d-flex flex-column gap-3">
                  <div class="d-flex align-items-center justify-content-between p-3 rounded-3" style="background: rgba(125, 125, 125, 0.05); border: 1px solid var(--border-glass);">
                    <div><h6 class="fs-7 mb-0 fw-semibold" style="color: var(--text-heading);">Client Inquiries</h6><small class="text-muted fs-8">Accept website form inquiries</small></div>
                    <div class="form-check form-switch m-0"><input class="form-check-input" type="checkbox" name="client_inquiries" value="1" <?php echo ($settings['client_inquiries'] ?? '1') === '1' ? 'checked' : ''; ?>></div>
                  </div>
                  <div class="d-flex align-items-center justify-content-between p-3 rounded-3" style="background: rgba(125, 125, 125, 0.05); border: 1px solid var(--border-glass);">
                    <div><h6 class="fs-7 mb-0 fw-semibold" style="color: var(--text-heading);">Automatic Backup</h6><small class="text-muted fs-8">Daily MySQL database backup</small></div>
                    <div class="form-check form-switch m-0"><input class="form-check-input" type="checkbox" name="auto_backup" value="1" <?php echo ($settings['auto_backup'] ?? '1') === '1' ? 'checked' : ''; ?>></div>
                  </div>
                  <div class="d-flex align-items-center justify-content-between p-3 rounded-3" style="background: rgba(125, 125, 125, 0.05); border: 1px solid var(--border-glass);">
                    <div><h6 class="fs-7 mb-0 fw-semibold" style="color: var(--text-heading);">Maintenance Mode</h6><small class="text-muted fs-8">Flag public maintenance</small></div>
                    <div class="form-check form-switch m-0"><input class="form-check-input" type="checkbox" name="maintenance_mode" value="1" <?php echo ($settings['maintenance_mode'] ?? '0') === '1' ? 'checked' : ''; ?>></div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </form>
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
      if (themeIcon) themeIcon.className = currentTheme === 'light' ? 'bi bi-sun-fill' : 'bi bi-moon-stars';
      if (themeToggleBtn) {
        themeToggleBtn.addEventListener('click', function () {
          const newTheme = htmlTag.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
          htmlTag.setAttribute('data-bs-theme', newTheme);
          localStorage.setItem('theme', newTheme);
          if (themeIcon) themeIcon.className = newTheme === 'light' ? 'bi bi-sun-fill' : 'bi bi-moon-stars';
        });
      }
    });
  </script>
</body>
</html>
