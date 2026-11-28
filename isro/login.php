<?php
/**
 * BlackFrame Studio - Modern Admin Login Portal
 * Secure Session & Auto-Database Engine Included
 */
require_once __DIR__ . '/../config/db.php';

// Redirect if already authenticated as Admin
if (bf_is_admin_logged_in()) {
    header("Location: index.php");
    exit;
}

if ($conn) {
    // Auto-insert Default Admin ONLY if no admin exists yet
    $check = mysqli_query($conn, "SELECT COUNT(*) FROM `users` WHERE `role` = 'admin'");
    if ($check && (int)mysqli_fetch_row($check)[0] === 0) {
        $hash = password_hash('123456', PASSWORD_DEFAULT);
        $seedStmt = mysqli_prepare($conn, "INSERT IGNORE INTO `users` (`name`, `username`, `email`, `password`, `role`) VALUES ('Harshil Krishu', 'harshilkrishu123', 'harshilkrishu123@blackframestudio.com', ?, 'admin')");
        if ($seedStmt) {
            mysqli_stmt_bind_param($seedStmt, "s", $hash);
            mysqli_stmt_execute($seedStmt);
            mysqli_stmt_close($seedStmt);
        }
    }
}

$error_msg = '';
$success_msg = '';
$username_val = $_COOKIE['bf_remember_user'] ?? '';
$active_tab = $_POST['form_action'] ?? 'login';

if (isset($_GET['status']) && $_GET['status'] === 'logged_out') {
    $success_msg = "You have been signed out securely.";
}

// =========================================================================
// FORM SUBMISSION PIPELINE
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submitted_csrf = $_POST['csrf_token'] ?? '';
    $form_action    = $_POST['form_action'] ?? 'login';

    if (!bf_verify_csrf($submitted_csrf)) {
        $error_msg = "Security validation failed. Please refresh the page.";
    } else {
        // FORGOT PASSWORD HANDLER
        if ($form_action === 'forgot') {
            $active_tab = 'forgot';
            $recovery_email = trim($_POST['recovery_email'] ?? '');

            if (empty($recovery_email) || !filter_var($recovery_email, FILTER_VALIDATE_EMAIL)) {
                $error_msg = "Please provide a valid email address.";
            } else {
                $success_msg = "If an account matches this email, password reset instructions have been dispatched.";
            }
        }
        // STANDARD LOGIN HANDLER
        else {
            $active_tab = 'login';
            $username   = trim($_POST['username'] ?? '');
            $password   = $_POST['password'] ?? '';
            $remember_me = isset($_POST['remember_me']);

            if (empty($username) || empty($password)) {
                $error_msg = "Please fill in all credentials.";
            } else {
                $authenticated = false;
                $admin_name = 'Harshil Krishu';
                $admin_id = 0;
                $admin_email = 'harshilkrishu123@blackframestudio.com';

                // Strictly validate credentials: ONLY 'harshilkrishu123' allowed
                if ($username === 'harshilkrishu123') {
                    if ($conn) {
                        $stmt = mysqli_prepare($conn, "SELECT id, name, username, email, password FROM users WHERE role = 'admin' AND username = ? LIMIT 1");
                        if ($stmt) {
                            mysqli_stmt_bind_param($stmt, "s", $username);
                            mysqli_stmt_execute($stmt);
                            $res = mysqli_stmt_get_result($stmt);
                            if ($row = mysqli_fetch_assoc($res)) {
                                if (password_verify($password, $row['password'])) {
                                    $authenticated = true;
                                    $admin_id = (int)$row['id'];
                                    $admin_name = !empty($row['name']) ? $row['name'] : 'Harshil Krishu';
                                    $admin_email = !empty($row['email']) ? $row['email'] : 'harshilkrishu123@blackframestudio.com';
                                }
                            }
                            mysqli_stmt_close($stmt);
                        }
                    }
                }

                // If Authentication is successful, map session with strict admin role and redirect
                if ($authenticated) {
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = $admin_id;
                    $_SESSION['user_name'] = $admin_name;
                    $_SESSION['user_email'] = $admin_email;
                    $_SESSION['role'] = 'admin';
                    $_SESSION['last_activity'] = time();

                    if ($remember_me) {
                        setcookie('bf_remember_user', $username, time() + (86400 * 30), "/");
                    } else {
                        setcookie('bf_remember_user', '', time() - 3600, "/");
                    }

                    header("Location: index.php");
                    exit;
                } else {
                    $error_msg = "Invalid username or password.";
                    $username_val = $username;
                }
            }
        }
    }
}

// Close connection early before HTML blocks
if (isset($conn) && $conn) {
    mysqli_close($conn);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="BlackFrame Studio Professional Auth Portal">
  <title>Admin Sign In | BlackFrame Studio</title>

  <link rel="stylesheet" href="assets/css/bootstrap.min.css">
  <link rel="stylesheet" href="assets/vendors/bootstrap-icons/bootstrap-icons.css">

  <style>
    :root {
      --bf-bg: #0b0f19;
      --bf-panel: #151c2c;
      --bf-border: rgba(255, 255, 255, 0.12);
      --bf-accent: #0d6efd;
    }

    body.login-body { background-color: var(--bf-bg) !important; color: #f8fafc !important; font-family: system-ui, -apple-system, sans-serif; min-height: 100vh; display: flex; flex-direction: column; }
    .login-wrapper { flex: 1; display: flex; }
    .studio-hero-side { background: linear-gradient(135deg, rgba(13, 110, 253, 0.25), rgba(11, 15, 25, 0.98)); border-right: 1px solid var(--bf-border); display: flex; flex-direction: column; justify-content: space-between; padding: 3rem; position: relative; overflow: hidden; }
    .hero-heading { color: #ffffff !important; font-weight: 800; }
    .hero-desc { color: #e2e8f0 !important; font-size: 1.05rem; line-height: 1.6; }
    .form-side { display: flex; align-items: center; justify-content: center; padding: 2.5rem 1.5rem; background-color: var(--bf-bg); }
    .login-box { width: 100%; max-width: 420px; }
    .form-title { color: #ffffff !important; font-weight: 700; }
    .form-subtitle { color: #94a3b8 !important; font-size: 0.9rem; }
    
    .btn-social { background: var(--bf-panel); border: 1px solid var(--bf-border); color: #ffffff !important; font-weight: 500; padding: 0.75rem 1rem; border-radius: 10px; display: flex; align-items: center; justify-content: center; gap: 10px; transition: all 0.2s ease; text-decoration: none; font-size: 0.9rem; }
    .btn-social:hover { background: #1e293b; border-color: rgba(255, 255, 255, 0.3); color: #ffffff !important; transform: translateY(-1px); }
    
    .auth-divider { display: flex; align-items: center; text-align: center; color: #94a3b8 !important; margin: 1.5rem 0; font-size: 0.8rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.8px; }
    .auth-divider::before, .auth-divider::after { content: ''; flex: 1; border-bottom: 1px solid var(--bf-border); }
    .auth-divider span { padding: 0 0.75rem; }

    .form-label-custom { color: #e2e8f0 !important; font-size: 0.875rem; font-weight: 600; }
    .form-control-dark { background-color: var(--bf-panel) !important; border: 1px solid var(--bf-border) !important; color: #ffffff !important; border-radius: 10px; padding: 0.75rem 3.2rem 0.75rem 2.6rem; font-size: 0.95rem; }
    .form-control-dark:focus { background-color: #1a2336 !important; border-color: var(--bf-accent) !important; box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25); color: #ffffff !important; }
    .input-wrapper { position: relative; }
    .input-wrapper .input-icon { position: absolute; left: 0.95rem; top: 50%; transform: translateY(-50%); color: #94a3b8 !important; font-size: 1.1rem; pointer-events: none; }
    
    .password-toggle { position: absolute; right: 0.5rem; top: 50%; transform: translateY(-50%); background: rgba(255, 255, 255, 0.08); border: 1px solid rgba(255, 255, 255, 0.15); color: #ffffff !important; cursor: pointer; padding: 0.35rem 0.65rem; border-radius: 6px; font-size: 0.85rem; font-weight: 500; display: flex; align-items: center; gap: 5px; transition: all 0.2s ease; }
    .password-toggle:hover { background: rgba(13, 110, 253, 0.25); border-color: var(--bf-accent); }
    
    .btn-submit-login { background: var(--bf-accent); border: none; color: #ffffff !important; font-weight: 600; padding: 0.85rem; border-radius: 10px; width: 100%; font-size: 0.95rem; box-shadow: 0 8px 20px rgba(13, 110, 253, 0.35); transition: all 0.2s ease; }
    .btn-submit-login:hover { background: #0b5ed7; transform: translateY(-1px); box-shadow: 0 10px 22px rgba(13, 110, 253, 0.45); }
    
    .forgot-password-link { display: inline-flex; align-items: center; gap: 6px; color: #60a5fa !important; font-size: 0.9rem; font-weight: 600; text-decoration: none; padding: 4px 0; }
    .forgot-password-link:hover { color: #93c5fd !important; text-decoration: underline; }
    
    .brand-mark-lg { display: inline-flex; align-items: center; gap: 12px; text-decoration: none; }
    .brand-mark-lg .brand-icon { width: 44px; height: 44px; background: var(--bf-accent); color: #fff; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.3rem; box-shadow: 0 0 15px rgba(13, 110, 253, 0.4); }
    .brand-mark-lg .brand-title { font-size: 1.35rem; font-weight: 700; color: #ffffff !important; line-height: 1; }
    .brand-mark-lg .brand-subtitle { font-size: 0.75rem; color: #94a3b8 !important; letter-spacing: 1.2px; text-transform: uppercase; display: block; margin-top: 3px; }
  </style>
</head>

<body class="login-body">
  <div class="login-wrapper container-fluid p-0">
    <div class="row g-0 w-100">

      <div class="col-lg-6 d-none d-lg-flex studio-hero-side">
        <div>
          <div class="brand-mark-lg">
            <span class="brand-icon"><i class="bi bi-camera-reels-fill"></i></span>
            <span>
              <span class="brand-title">BlackFrame</span>
              <span class="brand-subtitle">Studio</span>
            </span>
          </div>
        </div>

        <div class="my-auto py-5">
          <span class="badge bg-primary bg-opacity-25 text-info border border-info border-opacity-30 px-3 py-2 rounded-pill mb-3 fw-medium">
            <i class="bi bi-shield-lock-fill me-1"></i> Admin Portal
          </span>
          <h1 class="display-5 hero-heading mb-3">Manage Your Production Operations.</h1>
          <p class="hero-desc mb-0" style="max-width: 500px;">
            Securely login to configure services, manage portfolios, monitor client activity, and control the team workflow.
          </p>
        </div>
      </div>

      <div class="col-lg-6 form-side">
        <div class="login-box">
          <div class="d-lg-none text-center mb-4">
            <div class="brand-mark-lg justify-content-center">
              <span class="brand-icon"><i class="bi bi-camera-reels-fill"></i></span>
              <span class="text-start">
                <span class="brand-title">BlackFrame</span>
                <span class="brand-subtitle">Studio</span>
              </span>
            </div>
          </div>

          <?php if (!empty($error_msg)): ?>
            <div class="alert alert-danger d-flex align-items-center gap-2 py-2 px-3 mb-3 border-0 small" style="background: rgba(220, 53, 69, 0.25); color: #fca5a5; border-radius: 8px;">
              <i class="bi bi-exclamation-octagon-fill"></i>
              <div><?php echo htmlspecialchars($error_msg, ENT_QUOTES, 'UTF-8'); ?></div>
            </div>
          <?php endif; ?>

          <?php if (!empty($success_msg)): ?>
            <div class="alert alert-success d-flex align-items-center gap-2 py-2 px-3 mb-3 border-0 small" style="background: rgba(25, 135, 84, 0.25); color: #86efac; border-radius: 8px;">
              <i class="bi bi-check-circle-fill"></i>
              <div><?php echo $success_msg; ?></div>
            </div>
          <?php endif; ?>

          <!-- LOGIN FORM -->
          <div id="loginView" style="display: <?php echo ($active_tab === 'forgot') ? 'none' : 'block'; ?>;">
            <div class="mb-4 text-center text-lg-start">
              <h2 class="h3 form-title mb-1">Sign In</h2>
              <p class="form-subtitle mb-0">Use your admin credentials to continue</p>
            </div>

            <form action="login.php" method="POST" id="authForm" novalidate>
              <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
              <input type="hidden" name="form_action" value="login">

              <div class="mb-3">
                <label for="username" class="form-label form-label-custom mb-1">Admin Username</label>
                <div class="input-wrapper">
                  <i class="bi bi-person-fill input-icon"></i>
                  <input type="text" class="form-control form-control-dark" id="username" name="username" placeholder="harshilkrishu123" value="<?php echo htmlspecialchars($username_val, ENT_QUOTES, 'UTF-8'); ?>" required autofocus>
                </div>
              </div>

              <div class="mb-2">
                <label for="password" class="form-label form-label-custom mb-1">Password</label>
                <div class="input-wrapper">
                  <i class="bi bi-key input-icon"></i>
                  <input type="password" class="form-control form-control-dark" id="password" name="password" placeholder="••••••••" required>
                  <button type="button" class="password-toggle" id="togglePass">
                    <i class="bi bi-eye-slash" id="passIcon"></i>
                    <span id="passToggleText" class="d-none d-sm-inline">Show</span>
                  </button>
                </div>
              </div>

              <div class="mb-3 text-end">
                <a href="#" id="showForgotBtn" class="forgot-password-link"><i class="bi bi-question-circle-fill"></i> Forgot Password?</a>
              </div>

              <div class="d-flex align-items-center justify-content-between mb-4">
                <div class="form-check mb-0">
                  <input type="checkbox" class="form-check-input bg-dark border-secondary" id="remember_me" name="remember_me" <?php echo !empty($username_val) ? 'checked' : ''; ?>>
                  <label class="form-check-label ms-1" style="color:#cbd5e1" for="remember_me">Keep me logged in</label>
                </div>
              </div>

              <button type="submit" class="btn btn-submit-login" id="subBtn">
                <span id="subBtnText">Sign In<i class="bi bi-arrow-right ms-1"></i></span>
                <span class="spinner-border spinner-border-sm d-none" id="subBtnSpinner"></span>
              </button>
            </form>
          </div>

          <!-- FORGOT PASSWORD FORM -->
          <div id="forgotView" style="display: <?php echo ($active_tab === 'forgot') ? 'block' : 'none'; ?>;">
            <div class="mb-4 text-center text-lg-start">
              <h2 class="h3 form-title mb-1">Reset Password</h2>
              <p class="form-subtitle mb-0">Enter your email address to receive recovery steps</p>
            </div>

            <form action="login.php" method="POST" id="forgotForm" novalidate>
              <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
              <input type="hidden" name="form_action" value="forgot">

              <div class="mb-4">
                <label for="recovery_email" class="form-label form-label-custom mb-1">Registered Email Address</label>
                <div class="input-wrapper">
                  <i class="bi bi-envelope input-icon"></i>
                  <input type="email" class="form-control form-control-dark" id="recovery_email" name="recovery_email" placeholder="admin@blackframe.com" required>
                </div>
              </div>

              <button type="submit" class="btn btn-submit-login mb-3" id="forgotBtn">
                <span id="forgotBtnText">Send Recovery Link <i class="bi bi-send ms-1"></i></span>
                <span class="spinner-border spinner-border-sm d-none" id="forgotBtnSpinner"></span>
              </button>

              <div class="text-center">
                <a href="#" id="showLoginBtn" class="small text-decoration-none text-muted"><i class="bi bi-arrow-left me-1"></i> Back to Sign In</a>
              </div>
            </form>
          </div>

        </div>
      </div>
    </div>
  </div>

  <script src="assets/js/bootstrap.bundle.min.js"></script>
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const loginView = document.getElementById('loginView');
      const forgotView = document.getElementById('forgotView');
      
      document.getElementById('showForgotBtn').addEventListener('click', e => { e.preventDefault(); loginView.style.display = 'none'; forgotView.style.display = 'block'; });
      document.getElementById('showLoginBtn').addEventListener('click', e => { e.preventDefault(); forgotView.style.display = 'none'; loginView.style.display = 'block'; });

      const passInput = document.getElementById('password');
      const toggleBtn = document.getElementById('togglePass');
      const passIcon = document.getElementById('passIcon');
      const passToggleText = document.getElementById('passToggleText');

      toggleBtn.addEventListener('click', function () {
        const isPass = passInput.getAttribute('type') === 'password';
        passInput.setAttribute('type', isPass ? 'text' : 'password');
        passIcon.className = isPass ? 'bi bi-eye' : 'bi bi-eye-slash';
        passToggleText.textContent = isPass ? 'Hide' : 'Show';
      });

      document.getElementById('authForm').addEventListener('submit', () => { document.getElementById('subBtn').disabled = true; document.getElementById('subBtnText').textContent = 'Authenticating...'; document.getElementById('subBtnSpinner').classList.remove('d-none'); });
      document.getElementById('forgotForm').addEventListener('submit', () => { document.getElementById('forgotBtn').disabled = true; document.getElementById('forgotBtnText').textContent = 'Sending...'; document.getElementById('forgotBtnSpinner').classList.remove('d-none'); });
    });
  </script>
</body>
</html>