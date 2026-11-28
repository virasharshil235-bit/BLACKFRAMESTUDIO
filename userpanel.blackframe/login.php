<?php
require_once __DIR__ . '/../config/db.php';

$redirect = $_GET['redirect'] ?? $_POST['redirect'] ?? 'video.php';
// Prevent open-redirect attacks
if (!preg_match('/^[a-zA-Z0-9_\-\.]+\.php(\?[a-zA-Z0-9_=&\-]+)?$/', $redirect)) {
    $redirect = 'video.php';
}

if (bf_is_client_logged_in()) {
    header("Location: " . $redirect);
    exit;
}

$error = '';
$success = '';
$activeTab = ($_GET['tab'] ?? $_POST['form_type'] ?? 'login') === 'register' ? 'register' : 'login';

if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = 0;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!bf_verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = "Security token expired. Please refresh and try again.";
    } elseif (($_POST['form_type'] ?? '') === 'login') {
        $activeTab = 'login';
        if ($_SESSION['login_attempts'] >= 5) {
            $error = "Too many failed attempts. Please wait a few minutes and try again.";
        } else {
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';

            if ($email === '' || $password === '') {
                $error = "Please enter both email and password.";
            } else {
                $stmt = $pdo->prepare("SELECT id, name, email, password, role FROM users WHERE email = ? LIMIT 1");
                $stmt->execute([$email]);
                $user = $stmt->fetch();

                if ($user && password_verify($password, $user['password'])) {
                    session_regenerate_id(true);
                    $_SESSION['login_attempts'] = 0;
                    $_SESSION['user_id'] = (int)$user['id'];
                    $_SESSION['user_name'] = $user['name'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['role'] = 'client';
                    $_SESSION['last_activity'] = time();

                    header("Location: " . $redirect);
                    exit;
                } else {
                    $_SESSION['login_attempts']++;
                    $error = "Invalid email or password.";
                }
            }
        }
    } elseif (($_POST['form_type'] ?? '') === 'register') {
        $activeTab = 'register';
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $company = trim($_POST['company'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
            $error = "Please provide a valid name, email address, and a password of at least 6 characters.";
        } else {
            $chk = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
            $chk->execute([$email]);
            if ($chk->fetch()) {
                $error = "An account with this email already exists. Please sign in.";
            } else {
                $hashed = password_hash($password, PASSWORD_DEFAULT);

                // 1. Insert into users table
                $ins = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'client')");
                $ins->execute([$name, $email, $hashed]);
                $newUserId = (int)$pdo->lastInsertId();

                // 2. Sync to Admin Panel's admin_client_records so Admin sees them immediately!
                try {
                    $syncClient = $pdo->prepare("INSERT INTO admin_client_records (client_name, company_name, email, phone, project_name, service, budget, status, payment_status, notes) VALUES (?, ?, ?, ?, 'Pending Project Selection', 'General Inquiry', 0.00, 'Active', 'Pending', 'Registered via Client Portal')");
                    $syncClient->execute([$name, $company ?: 'Independent Creator', $email, $phone]);
                } catch (Exception $e) {}

                // 3. Notify Admin Dashboard
                try {
                    $notif = $pdo->prepare("INSERT INTO notifications (title, message) VALUES (?, ?)");
                    $notif->execute(["New Client Registered", "$name ($email) created a client account."]);
                } catch (Exception $e) {}

                session_regenerate_id(true);
                $_SESSION['user_id'] = $newUserId;
                $_SESSION['user_name'] = $name;
                $_SESSION['user_email'] = $email;
                $_SESSION['role'] = 'client';
                $_SESSION['last_activity'] = time();

                header("Location: " . $redirect);
                exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Client Portal | BlackFrame Studio</title>
  
  <!-- Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700;800&display=swap" rel="stylesheet">
  
  <!-- Bootstrap & Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
  <link href="assets/css/blackframe-pro.css" rel="stylesheet">

  <style>
    :root {
      --bg-dark: #070709;
      --card-bg: rgba(18, 18, 24, 0.9);
      --accent: #FF5500;
      --accent-hover: #ff7733;
      --text-light: #FFFFFF;
      --border-subtle: rgba(255, 255, 255, 0.09);
      --font-heading: 'Space Grotesk', sans-serif;
      --font-body: 'Inter', sans-serif;
    }

    body {
      background-color: var(--bg-dark);
      color: var(--text-light);
      font-family: var(--font-body);
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      position: relative;
      overflow-x: hidden;
    }

    /* Ambient Studio Glow */
    .auth-bg-glow {
      position: absolute;
      top: -100px;
      left: 50%;
      transform: translateX(-50%);
      width: 700px;
      height: 500px;
      background: radial-gradient(circle, rgba(255, 85, 0, 0.15) 0%, transparent 70%);
      pointer-events: none;
      z-index: 0;
      filter: blur(40px);
    }

    .auth-container {
      position: relative;
      z-index: 2;
      flex: 1;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 3rem 1rem;
    }

    .auth-card {
      background: var(--card-bg);
      border: 1px solid var(--border-subtle);
      border-radius: 20px;
      backdrop-filter: blur(25px);
      -webkit-backdrop-filter: blur(25px);
      box-shadow: 0 30px 80px rgba(0, 0, 0, 0.8), 0 0 50px rgba(255, 85, 0, 0.05);
      padding: 3rem;
      width: 100%;
      max-width: 480px;
      position: relative;
      overflow: hidden;
      transition: all 0.4s ease;
    }

    .auth-card::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 2px;
      background: linear-gradient(90deg, transparent, var(--accent), transparent);
    }

    .auth-badge {
      display: inline-flex;
      align-items: center;
      gap: 0.4rem;
      background: rgba(255, 85, 0, 0.12);
      border: 1px solid rgba(255, 85, 0, 0.28);
      color: var(--accent);
      font-size: 0.72rem;
      font-weight: 800;
      letter-spacing: 0.12em;
      text-transform: uppercase;
      padding: 0.35rem 0.85rem;
      border-radius: 50px;
      margin-bottom: 1.2rem;
    }

    .auth-title {
      font-family: var(--font-heading);
      font-size: 2.1rem;
      font-weight: 800;
      letter-spacing: -0.02em;
      color: var(--text-light);
      margin-bottom: 0.4rem;
    }

    .auth-subtitle {
      font-size: 0.88rem;
      color: rgba(255, 255, 255, 0.65);
      line-height: 1.5;
      margin-bottom: 2rem;
    }

    /* Switcher Pills */
    .auth-switcher {
      display: flex;
      background: rgba(255, 255, 255, 0.04);
      border: 1px solid var(--border-subtle);
      border-radius: 50px;
      padding: 4px;
      margin-bottom: 2rem;
    }

    .switcher-btn {
      flex: 1;
      text-align: center;
      padding: 0.65rem 1rem;
      font-size: 0.85rem;
      font-weight: 700;
      letter-spacing: 0.05em;
      text-transform: uppercase;
      color: rgba(255, 255, 255, 0.6);
      text-decoration: none;
      border-radius: 50px;
      transition: all 0.3s ease;
    }

    .switcher-btn:hover {
      color: var(--text-light);
    }

    .switcher-btn.active {
      background: var(--accent);
      color: #000000 !important;
      box-shadow: 0 4px 15px rgba(255, 85, 0, 0.35);
    }

    /* Form Fields */
    .form-group {
      margin-bottom: 1.35rem;
    }

    .auth-label {
      display: block;
      font-size: 0.74rem;
      font-weight: 700;
      letter-spacing: 0.08em;
      text-transform: uppercase;
      color: rgba(255, 255, 255, 0.75);
      margin-bottom: 0.45rem;
    }

    .input-wrapper {
      position: relative;
    }

    .input-icon {
      position: absolute;
      left: 1rem;
      top: 50%;
      transform: translateY(-50%);
      color: rgba(255, 255, 255, 0.35);
      font-size: 1rem;
      transition: color 0.3s ease;
      pointer-events: none;
    }

    .auth-input {
      width: 100%;
      background: rgba(255, 255, 255, 0.035) !important;
      border: 1px solid rgba(255, 255, 255, 0.1) !important;
      color: #FFFFFF !important;
      border-radius: 12px !important;
      padding: 0.85rem 1.1rem 0.85rem 2.8rem !important;
      font-size: 0.95rem !important;
      transition: all 0.3s ease !important;
    }

    .auth-input.no-icon {
      padding-left: 1.1rem !important;
    }

    .auth-input::placeholder {
      color: rgba(255, 255, 255, 0.28) !important;
      font-size: 0.9rem;
    }

    .auth-input:focus {
      background: rgba(255, 255, 255, 0.06) !important;
      border-color: var(--accent) !important;
      box-shadow: 0 0 20px rgba(255, 85, 0, 0.22) !important;
      outline: none !important;
      color: #FFFFFF !important;
    }

    .input-wrapper:focus-within .input-icon {
      color: var(--accent);
    }

    .password-toggle {
      position: absolute;
      right: 1rem;
      top: 50%;
      transform: translateY(-50%);
      background: none;
      border: none;
      color: rgba(255, 255, 255, 0.4);
      cursor: pointer;
      font-size: 1.1rem;
      padding: 0;
      transition: color 0.3s ease;
    }

    .password-toggle:hover {
      color: var(--text-light);
    }

    /* Autofill Fix */
    input:-webkit-autofill,
    input:-webkit-autofill:hover, 
    input:-webkit-autofill:focus {
      -webkit-text-fill-color: #ffffff !important;
      -webkit-box-shadow: 0 0 0px 1000px #14141a inset !important;
      transition: background-color 5000s ease-in-out 0s !important;
    }

    /* Submit Button */
    .btn-auth-submit {
      width: 100%;
      background: var(--accent);
      color: #000000;
      font-family: var(--font-heading);
      font-weight: 800;
      font-size: 0.92rem;
      letter-spacing: 0.08em;
      text-transform: uppercase;
      padding: 0.95rem;
      border-radius: 50px;
      border: none;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.5rem;
      cursor: pointer;
      margin-top: 1rem;
      transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
      box-shadow: 0 6px 20px rgba(255, 85, 0, 0.35);
    }

    .btn-auth-submit:hover {
      background: #FFFFFF;
      color: #000000;
      transform: translateY(-2px);
      box-shadow: 0 10px 25px rgba(255, 255, 255, 0.3);
    }

    /* Trust highlights */
    .auth-trust-row {
      display: flex;
      justify-content: center;
      gap: 1.5rem;
      margin-top: 2rem;
      padding-top: 1.5rem;
      border-top: 1px solid rgba(255, 255, 255, 0.06);
    }

    .trust-item {
      display: flex;
      align-items: center;
      gap: 0.4rem;
      font-size: 0.72rem;
      color: rgba(255, 255, 255, 0.45);
      text-transform: uppercase;
      letter-spacing: 0.06em;
      font-weight: 600;
    }

    .trust-item i {
      color: var(--accent);
      font-size: 0.8rem;
    }

    .alert-custom-danger {
      background: rgba(239, 68, 68, 0.12);
      border: 1px solid rgba(239, 68, 68, 0.3);
      color: #fca5a5;
      font-size: 0.85rem;
      border-radius: 10px;
      padding: 0.75rem 1rem;
      margin-bottom: 1.5rem;
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }
  </style>
</head>
<body>

<div class="auth-bg-glow"></div>

<?php include __DIR__ . '/includes/navbar.php'; ?>

<div class="auth-container">
  <div class="auth-card">
    <div class="text-center">
      <div class="auth-badge">✦ CLIENT WORKSPACE</div>
      <h1 class="auth-title"><?= $activeTab === 'register' ? 'Create Account' : 'Welcome Back' ?></h1>
      <p class="auth-subtitle">
        <?= $activeTab === 'register' 
            ? 'Register to book edits, download 4K drafts & track live progress.' 
            : 'Access your video cuts, timestamped revisions & bookings.' ?>
      </p>
    </div>

    <!-- Switcher -->
    <div class="auth-switcher">
      <a href="login.php?tab=login&redirect=<?= urlencode($redirect) ?>" class="switcher-btn <?= $activeTab === 'login' ? 'active' : '' ?>">
        Sign In
      </a>
      <a href="login.php?tab=register&redirect=<?= urlencode($redirect) ?>" class="switcher-btn <?= $activeTab === 'register' ? 'active' : '' ?>">
        Register
      </a>
    </div>

    <?php if ($error): ?>
      <div class="alert-custom-danger">
        <i class="bi bi-exclamation-triangle-fill"></i>
        <span><?= htmlspecialchars($error) ?></span>
      </div>
    <?php endif; ?>

    <?php if ($activeTab === 'login'): ?>
      <!-- SIGN IN FORM -->
      <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
        <input type="hidden" name="form_type" value="login">
        <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">

        <div class="form-group">
          <label class="auth-label">Email Address</label>
          <div class="input-wrapper">
            <i class="bi bi-envelope input-icon"></i>
            <input type="email" name="email" class="auth-input" placeholder="name@domain.com" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
          </div>
        </div>

        <div class="form-group">
          <div class="d-flex justify-content-between align-items-center mb-1">
            <label class="auth-label mb-0">Password</label>
          </div>
          <div class="input-wrapper">
            <i class="bi bi-shield-lock input-icon"></i>
            <input type="password" name="password" id="loginPassword" class="auth-input" placeholder="••••••••" required>
            <button type="button" class="password-toggle" onclick="togglePassword('loginPassword', this)">
              <i class="bi bi-eye"></i>
            </button>
          </div>
        </div>

        <button type="submit" class="btn-auth-submit">
          Sign In to Workspace <i class="bi bi-arrow-right"></i>
        </button>
      </form>

    <?php else: ?>
      <!-- REGISTER FORM -->
      <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
        <input type="hidden" name="form_type" value="register">
        <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">

        <div class="form-group">
          <label class="auth-label">Full Name *</label>
          <div class="input-wrapper">
            <i class="bi bi-person input-icon"></i>
            <input type="text" name="name" class="auth-input" placeholder="e.g. Alex Morgan" required value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
          </div>
        </div>

        <div class="form-group">
          <label class="auth-label">Email Address *</label>
          <div class="input-wrapper">
            <i class="bi bi-envelope input-icon"></i>
            <input type="email" name="email" class="auth-input" placeholder="alex@studio.com" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
          </div>
        </div>

        <div class="row g-2">
          <div class="col-6 form-group">
            <label class="auth-label">WhatsApp / Phone</label>
            <div class="input-wrapper">
              <input type="text" name="phone" class="auth-input no-icon" placeholder="+91 98765 43210" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
            </div>
          </div>
          <div class="col-6 form-group">
            <label class="auth-label">Channel / Agency</label>
            <div class="input-wrapper">
              <input type="text" name="company" class="auth-input no-icon" placeholder="Creator / Brand" value="<?= htmlspecialchars($_POST['company'] ?? '') ?>">
            </div>
          </div>
        </div>

        <div class="form-group">
          <label class="auth-label">Create Password * (min 6 characters)</label>
          <div class="input-wrapper">
            <i class="bi bi-shield-lock input-icon"></i>
            <input type="password" name="password" id="regPassword" class="auth-input" minlength="6" placeholder="••••••••" required>
            <button type="button" class="password-toggle" onclick="togglePassword('regPassword', this)">
              <i class="bi bi-eye"></i>
            </button>
          </div>
        </div>

        <button type="submit" class="btn-auth-submit">
          Create Account &amp; Continue <i class="bi bi-arrow-right"></i>
        </button>
      </form>
    <?php endif; ?>

    <!-- Trust Badges -->
    <div class="auth-trust-row">
      <div class="trust-item"><i class="bi bi-shield-check"></i> Secure SSL</div>
      <div class="trust-item"><i class="bi bi-lightning-charge"></i> Instant Sync</div>
      <div class="trust-item"><i class="bi bi-camera-reels"></i> 4K Previews</div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function togglePassword(inputId, btn) {
  const input = document.getElementById(inputId);
  const icon = btn.querySelector('i');
  if (input.type === 'password') {
    input.type = 'text';
    icon.classList.remove('bi-eye');
    icon.classList.add('bi-eye-slash');
  } else {
    input.type = 'password';
    icon.classList.remove('bi-eye-slash');
    icon.classList.add('bi-eye');
  }
}
</script>
</body>
</html>
