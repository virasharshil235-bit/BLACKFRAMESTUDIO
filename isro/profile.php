<?php
// ==========================================
// 1. STRICT ADMIN LOGIN CHECK (FORCE LOGIN)
// ==========================================
require_once __DIR__ . '/../config/db.php';
bf_require_admin_login();

$user_id = (int)$_SESSION['user_id'];
$admin_name = $_SESSION['user_name'] ?? 'Admin';

// ==========================================
// 2. DATABASE CONNECTION & AUTO-SCHEMA
// ==========================================

try {
    if ($conn) {
        // Auto-add profile columns to users table if they don't exist
        $new_columns = [
            'phone'       => "VARCHAR(50) NULL AFTER `email`",
            'designation' => "VARCHAR(150) NULL AFTER `phone`",
            'bio'         => "TEXT NULL AFTER `designation`"
        ];
        foreach ($new_columns as $col => $def) {
            $chk = mysqli_query($conn, "SHOW COLUMNS FROM `users` LIKE '$col'");
            if ($chk && mysqli_num_rows($chk) == 0) {
                mysqli_query($conn, "ALTER TABLE `users` ADD `$col` $def");
            }
        }
    }
} catch (Exception $e) {
    $conn = false;
}

// ==========================================
// 3. HANDLE PROFILE UPDATE
// ==========================================
$msg = "";
$msgType = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile']) && $conn) {
    if (!bf_verify_csrf($_POST['csrf_token'] ?? '')) {
        $msg = "Security token mismatch. Please refresh and try again.";
        $msgType = "danger";
    } else {
        $n_name   = trim($_POST['name'] ?? '');
        $n_email  = trim($_POST['email'] ?? '');
        $n_phone  = trim($_POST['phone'] ?? '');
        $n_desig  = trim($_POST['designation'] ?? '');
        $n_bio    = trim($_POST['bio'] ?? '');

        if (!empty($n_name) && !empty($n_email)) {
            $stmt = mysqli_prepare($conn, "UPDATE users SET name=?, email=?, phone=?, designation=?, bio=? WHERE id=?");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "sssssi", $n_name, $n_email, $n_phone, $n_desig, $n_bio, $user_id);
                if (mysqli_stmt_execute($stmt)) {
                    $_SESSION['user_name'] = $n_name;
                    $_SESSION['user_email'] = $n_email;
                    $admin_name = $n_name;

                    $msg = "Profile updated successfully! Name changes are now reflected globally.";
                    $msgType = "success";
                } else {
                    $msg = "Database update failed.";
                    $msgType = "danger";
                }
                mysqli_stmt_close($stmt);
            }
        } else {
            $msg = "Name and Email are required fields.";
            $msgType = "warning";
        }
    }
}

// ==========================================
// 4. FETCH CURRENT USER DATA
// ==========================================
$user_data = [
    'name'        => $_SESSION['user_name'] ?? '',
    'email'       => $_SESSION['user_email'] ?? '',
    'phone'       => '+91 ',
    'designation' => 'Studio Administrator',
    'bio'         => 'Managing video editing workflows, post-production assets, color grading teams, and agency client relations at BlackFrame Studio.'
];

if ($conn) {
    $stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE id=?");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        if ($row = mysqli_fetch_assoc($res)) {
            $user_data['name']        = $row['name'] ?: $user_data['name'];
            $user_data['email']       = $row['email'] ?: $user_data['email'];
            $user_data['phone']       = $row['phone'] ?: $user_data['phone'];
            $user_data['designation'] = $row['designation'] ?: $user_data['designation'];
            $user_data['bio']         = $row['bio'] ?: $user_data['bio'];
        }
        mysqli_stmt_close($stmt);
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="BlackFrame Studio admin profile settings page">
  <title>Profile Settings | BlackFrame Studio</title>

  <!-- ⚡ INSTANT THEME INITIALIZER -->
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
       THEME VARIABLES (SYNCED WITH INDEX.PHP)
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

    .admin-navbar { position: relative; z-index: 1050; }
    .dropdown-menu { z-index: 9999 !important; }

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

    .admin-shell { display: flex; min-height: 100vh; position: relative; z-index: 1; }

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

    .brand-mark { display: flex; align-items: center; gap: 12px; text-decoration: none; padding: 0.5rem; margin-bottom: 2rem; }
    .brand-icon { width: 44px; height: 44px; background: linear-gradient(135deg, var(--accent-violet), var(--accent-cyan)); border-radius: var(--radius-md); display: flex; align-items: center; justify-content: center; color: #fff; font-size: 1.35rem; box-shadow: 0 0 20px rgba(99, 102, 241, 0.4); }
    .brand-title { font-weight: 800; font-size: 1.2rem; color: var(--text-heading); letter-spacing: -0.5px; line-height: 1.1; }
    .brand-subtitle { font-size: 0.7rem; color: var(--accent-violet); text-transform: uppercase; letter-spacing: 2px; font-weight: 700; }
    .nav-label { font-size: 0.68rem; text-transform: uppercase; letter-spacing: 1.5px; color: var(--text-muted); font-weight: 700; padding: 0 1rem; margin-bottom: 0.5rem; }

    .sidebar-nav { display: flex; flex-direction: column; gap: 4px; }
    .sidebar-nav .nav-link { display: flex; align-items: center; gap: 12px; padding: 12px 16px; color: var(--text-body); border-radius: var(--radius-md); font-weight: 600; font-size: 0.9rem; transition: all 0.25s; text-decoration: none; border: 1px solid transparent; }
    .sidebar-nav .nav-link:hover { color: var(--text-heading); background: rgba(125, 125, 125, 0.08); border-color: var(--border-glass); }
    
    .admin-main { flex: 1; display: flex; flex-direction: column; min-width: 0; }

    /* Header Navbar */
    .admin-navbar { background: var(--bg-dark) !important; backdrop-filter: blur(15px); border-bottom: 1px solid var(--border-glass); padding: 1rem 0; transition: background 0.3s ease; }
    .glass-input-group { background: rgba(125, 125, 125, 0.05); border: 1px solid var(--border-glass); border-radius: 30px; padding: 4px 16px; display: flex; align-items: center; width: 320px; transition: all 0.3s; }
    .glass-input-group:focus-within { border-color: var(--accent-violet); box-shadow: 0 0 15px rgba(99, 102, 241, 0.2); }
    .glass-input-group input { background: transparent; border: none; color: var(--text-heading); font-size: 0.85rem; outline: none; width: 100%; padding-left: 8px; }
    .icon-btn { width: 42px; height: 42px; border-radius: 50%; background: rgba(125, 125, 125, 0.05); border: 1px solid var(--border-glass); color: var(--text-heading); display: flex; align-items: center; justify-content: center; transition: all 0.25s; position: relative; }
    .icon-btn:hover { background: rgba(125, 125, 125, 0.12); border-color: var(--border-glow); }
    .pulse-dot { width: 8px; height: 8px; background: var(--accent-rose); border-radius: 50%; position: absolute; top: 10px; right: 10px; box-shadow: 0 0 10px var(--accent-rose); }

    /* Glassmorphism Cards */
    .glass-card { background: var(--bg-card); backdrop-filter: blur(16px); border: 1px solid var(--border-glass); border-radius: var(--radius-xl); padding: 1.5rem; transition: all 0.3s; position: relative; overflow: hidden; }
    .glass-card:hover { background: var(--bg-card-hover); border-color: var(--border-glow); transform: translateY(-3px); box-shadow: 0 12px 30px rgba(0, 0, 0, 0.08); }

    /* Buttons */
    .btn-glow { background: linear-gradient(135deg, var(--accent-violet), #4f46e5); color: #fff !important; border: none; border-radius: var(--radius-md); padding: 10px 22px; font-weight: 600; font-size: 0.85rem; box-shadow: 0 0 20px rgba(99, 102, 241, 0.35); transition: all 0.3s; }
    .btn-glow:hover { box-shadow: 0 0 30px rgba(99, 102, 241, 0.6); transform: translateY(-1px); }
    .btn-glass { background: rgba(125, 125, 125, 0.05); border: 1px solid var(--border-glass); color: var(--text-heading); border-radius: var(--radius-md); padding: 10px 22px; font-weight: 600; font-size: 0.85rem; transition: all 0.25s; }
    .btn-glass:hover { background: rgba(125, 125, 125, 0.12); border-color: var(--border-glow); color: var(--text-heading); }

    /* Profile Specific UI */
    .profile-banner { height: 140px; border-radius: var(--radius-lg); background: linear-gradient(135deg, rgba(99, 102, 241, 0.4), rgba(6, 182, 212, 0.2)); position: relative; margin-bottom: -50px; }
    .profile-avatar-wrap { position: relative; display: inline-block; }
    .profile-avatar { width: 110px; height: 110px; border-radius: 50%; border: 4px solid var(--bg-dark); object-fit: cover; box-shadow: 0 0 25px rgba(0, 0, 0, 0.3); }
    .info-tile { background: rgba(125, 125, 125, 0.05); border: 1px solid var(--border-glass); border-radius: var(--radius-md); padding: 12px 16px; margin-bottom: 10px; display: flex; justify-content: space-between; align-items: center; }

    .glass-form-control { background: rgba(125, 125, 125, 0.05); border: 1px solid var(--border-glass); color: var(--text-heading) !important; border-radius: var(--radius-md); padding: 10px 14px; font-size: 0.9rem; }
    .glass-form-control:focus { background: rgba(125, 125, 125, 0.08); border-color: var(--accent-violet); box-shadow: 0 0 15px rgba(99, 102, 241, 0.2); }
    .pill-badge { font-size: 0.72rem; padding: 4px 12px; border-radius: 20px; font-weight: 700; }
  </style>
</head>

<body>
  <div class="admin-shell">
    <!-- Sidebar Navigation (Strictly Limited as per Ledger) -->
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
            <button class="icon-btn" id="themeToggleBtn" title="Toggle Theme">
              <i class="bi bi-moon-stars" id="themeIcon"></i>
            </button>
            
            <div class="dropdown">
              <button class="icon-btn position-relative border-0" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Notifications">
                <span class="pulse-dot"></span>
                <i class="bi bi-bell"></i>
              </button>
              <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 p-3 mt-2" style="width: 320px; border-radius: var(--radius-lg); background: var(--bg-card); backdrop-filter: blur(16px);">
                <li class="d-flex align-items-center justify-content-between mb-2 pb-2 border-bottom border-secondary border-opacity-10">
                  <span class="fw-bold fs-7" style="color: var(--text-heading)">Notifications</span>
                  <span class="badge bg-primary-subtle text-primary fs-8">2 New</span>
                </li>
                <li>
                  <a class="dropdown-item rounded p-2 mb-1 text-wrap d-flex align-items-start gap-2" href="#">
                    <i class="bi bi-person-gear text-primary fs-6 mt-1"></i>
                    <div>
                      <h6 class="fs-8 mb-0 fw-semibold" style="color: var(--text-heading)">Profile Updated</h6>
                      <small class="text-muted fs-8">Account synchronized • Just now</small>
                    </div>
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
                <li><hr class="dropdown-divider border-secondary opacity-25"></li>
                <li><a class="dropdown-item text-danger" href="logout.php">Sign Out</a></li>
              </ul>
            </div>
          </div>
        </div>
      </nav>

      <!-- Profile Body -->
      <main class="p-4">
        <!-- Title Header -->
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
          <div>
            <h2 class="fw-bold mb-1 tracking-tight" style="color: var(--text-heading)">Account Profile Settings</h2>
            <p class="text-muted mb-0 fs-7">Manage your personal credentials, studio identity, and admin preferences.</p>
          </div>
        </div>

        <?php if (!empty($msg)): ?>
          <div class="alert alert-<?php echo $msgType; ?> border-0 text-white shadow-sm d-flex align-items-center" role="alert" style="background: <?php echo $msgType === 'success' ? 'rgba(16, 185, 129, 0.2)' : 'rgba(244, 63, 94, 0.2)'; ?>; border-radius: var(--radius-md);">
            <i class="bi <?php echo $msgType === 'success' ? 'bi-check-circle-fill text-emerald' : 'bi-exclamation-triangle-fill text-rose'; ?> me-2 fs-5"></i>
            <div><?php echo $msg; ?></div>
          </div>
        <?php endif; ?>

        <div class="row g-4">
          <!-- Profile Overview Column -->
          <div class="col-12 col-xl-4">
            <div class="glass-card text-center p-0 overflow-hidden h-100">
              <div class="profile-banner"></div>
              
              <div class="p-4 pt-0">
                <div class="profile-avatar-wrap mb-3">
                  <div class="profile-avatar rounded-circle d-flex align-items-center justify-content-center fw-bold shadow" style="width: 100px; height: 100px; background: linear-gradient(135deg, #ff5500, #ff7733); color: #000; font-weight: 800; font-size: 2.2rem; border: 3px solid rgba(255,85,0,0.5);">HK</div>
                </div>

                <h4 class="text-heading fw-bold mb-1 fs-5"><?php echo htmlspecialchars($user_data['name'], ENT_QUOTES, 'UTF-8'); ?></h4>
                <p class="text-muted fs-7 mb-3"><?php echo htmlspecialchars($user_data['designation'], ENT_QUOTES, 'UTF-8'); ?></p>

                <div class="d-flex justify-content-center gap-2 mb-4">
                  <span class="pill-badge bg-primary bg-opacity-25 text-primary border border-primary border-opacity-25">Super Admin</span>
                  <span class="pill-badge bg-success bg-opacity-25 text-success border border-success border-opacity-25"><i class="bi bi-patch-check-fill me-1"></i> Verified</span>
                </div>

                <!-- Info List Cards -->
                <div class="text-start">
                  <div class="info-tile">
                    <span class="text-muted fs-8">Email Address</span>
                    <strong class="text-heading fs-8 text-truncate" style="max-width:150px;"><?php echo htmlspecialchars($user_data['email'], ENT_QUOTES, 'UTF-8'); ?></strong>
                  </div>

                  <div class="info-tile">
                    <span class="text-muted fs-8">Contact Number</span>
                    <strong class="text-heading fs-8"><?php echo htmlspecialchars($user_data['phone'], ENT_QUOTES, 'UTF-8'); ?></strong>
                  </div>

                  <div class="info-tile">
                    <span class="text-muted fs-8">Workspace</span>
                    <strong class="text-heading fs-8">BlackFrame Studio OS</strong>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Edit Profile Form Column -->
          <div class="col-12 col-xl-8">
            <div class="glass-card h-100">
              <div class="d-flex align-items-center justify-content-between pb-3 mb-4 border-bottom border-secondary border-opacity-10">
                <div>
                  <h5 class="text-heading fw-bold mb-0"><i class="bi bi-person-gear text-primary me-2"></i>Personal Profile</h5>
                  <small class="text-muted fs-8">Update account information and studio bio</small>
                </div>
              </div>

              <form action="profile.php" method="POST">
                <?php echo bf_csrf_input(); ?>
                <div class="row g-3">
                  <div class="col-md-6">
                    <label class="form-label text-muted fs-7 fw-semibold">Full Name</label>
                    <input class="form-control glass-form-control" name="name" type="text" value="<?php echo htmlspecialchars($user_data['name'], ENT_QUOTES, 'UTF-8'); ?>" required>
                  </div>

                  <div class="col-md-6">
                    <label class="form-label text-muted fs-7 fw-semibold">Email Address</label>
                    <input class="form-control glass-form-control" name="email" type="email" value="<?php echo htmlspecialchars($user_data['email'], ENT_QUOTES, 'UTF-8'); ?>" required>
                  </div>

                  <div class="col-md-6">
                    <label class="form-label text-muted fs-7 fw-semibold">Contact Number</label>
                    <input class="form-control glass-form-control" name="phone" type="text" value="<?php echo htmlspecialchars($user_data['phone'], ENT_QUOTES, 'UTF-8'); ?>">
                  </div>

                  <div class="col-md-6">
                    <label class="form-label text-muted fs-7 fw-semibold">Designation</label>
                    <input class="form-control glass-form-control" name="designation" type="text" value="<?php echo htmlspecialchars($user_data['designation'], ENT_QUOTES, 'UTF-8'); ?>">
                  </div>

                  <div class="col-12">
                    <label class="form-label text-muted fs-7 fw-semibold">Executive Bio / Summary</label>
                    <textarea class="form-control glass-form-control" name="bio" rows="4"><?php echo htmlspecialchars($user_data['bio'], ENT_QUOTES, 'UTF-8'); ?></textarea>
                  </div>
                </div>

                <div class="d-flex align-items-center justify-content-end gap-3 mt-4 pt-3 border-top border-secondary border-opacity-10">
                  <button class="btn btn-glass" type="reset">Revert Options</button>
                  <button class="btn btn-glow" name="update_profile" type="submit">
                    <i class="bi bi-check2-circle me-1"></i> Save Changes
                  </button>
                </div>
              </form>
            </div>
          </div>
        </div>
      </main>
    </div>
  </div>

  <script src="assets/js/bootstrap.bundle.min.js"></script>
  <script>
    // Global Dark / Light Mode Toggle Logic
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