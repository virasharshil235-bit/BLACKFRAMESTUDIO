<?php
require_once __DIR__ . '/../config/db.php';
bf_require_client_login('profile.php');

$userId = (int)$_SESSION['user_id'];
$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!bf_verify_csrf($_POST['csrf_token'] ?? '')) {
        $err = "Invalid security token.";
    } elseif (($_POST['action'] ?? '') === 'update_profile') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $company = trim($_POST['company'] ?? '');

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $err = "Please enter a valid name and email address.";
        } else {
            $oldEmail = $_SESSION['user_email'] ?? $email;
            $upd = $pdo->prepare("UPDATE users SET name = ?, email = ? WHERE id = ?");
            $upd->execute([$name, $email, $userId]);

            // Sync updates to Admin Panel's admin_client_records
            $sync = $pdo->prepare("UPDATE admin_client_records SET client_name = ?, email = ?, phone = ?, company_name = ? WHERE email = ?");
            $sync->execute([$name, $email, $phone, $company, $oldEmail]);

            $_SESSION['user_name'] = $name;
            $_SESSION['user_email'] = $email;
            $msg = "Profile updated and synced with the studio register.";
        }
    } elseif (($_POST['action'] ?? '') === 'change_password') {
        $cur = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        if (strlen($new) < 6) {
            $err = "New password must be at least 6 characters.";
        } else {
            $st = $pdo->prepare("SELECT password FROM users WHERE id = ?");
            $st->execute([$userId]);
            $row = $st->fetch();
            if ($row && password_verify($cur, $row['password'])) {
                $hash = password_hash($new, PASSWORD_DEFAULT);
                $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hash, $userId]);
                $msg = "Password changed successfully.";
            } else {
                $err = "Current password is incorrect.";
            }
        }
    }
}

$uStmt = $pdo->prepare("SELECT id, name, email, created_at FROM users WHERE id = ?");
$uStmt->execute([$userId]);
$user = $uStmt->fetch();

$cStmt = $pdo->prepare("SELECT company_name, phone, payment_status FROM admin_client_records WHERE email = ? LIMIT 1");
$cStmt->execute([$user['email']]);
$clientMeta = $cStmt->fetch() ?: ['company_name' => '', 'phone' => '', 'payment_status' => 'Pending'];

$pCountStmt = $pdo->prepare("SELECT COUNT(*) FROM client_projects WHERE user_id = ?");
$pCountStmt->execute([$userId]);
$totalProjects = (int)$pCountStmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Profile | BlackFrame Studio</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
  <link href="assets/css/blackframe-pro.css" rel="stylesheet">
</head>
<body>
<?php include __DIR__ . '/includes/navbar.php'; ?>

<div class="container py-5">
  <?php if ($msg): ?><div class="alert alert-success small"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
  <?php if ($err): ?><div class="alert alert-danger small"><?= htmlspecialchars($err) ?></div><?php endif; ?>

  <div class="row g-4">
    <div class="col-lg-4">
      <div class="bf-card text-center p-4">
        <div class="mx-auto mb-3 rounded-circle d-flex align-items-center justify-content-center fw-bold fs-2"
             style="width:84px;height:84px;background:linear-gradient(135deg,#ff5500,#ff8800);color:#fff;">
          <?= strtoupper(substr($user['name'], 0, 1)) ?>
        </div>
        <h4 class="fw-bold mb-1"><?= htmlspecialchars($user['name']) ?></h4>
        <p class="text-secondary small mb-3"><?= htmlspecialchars($user['email']) ?></p>
        <span class="bf-badge-accent">Verified Client</span>

        <hr class="border-secondary opacity-25 my-4">
        <div class="d-flex justify-content-between small mb-2">
          <span class="text-secondary">Active / Total Projects</span>
          <strong><?= $totalProjects ?></strong>
        </div>
        <div class="d-flex justify-content-between small mb-2">
          <span class="text-secondary">Billing Status</span>
          <span class="badge bg-secondary"><?= htmlspecialchars($clientMeta['payment_status']) ?></span>
        </div>
        <div class="d-flex justify-content-between small">
          <span class="text-secondary">Member Since</span>
          <span><?= date('M Y', strtotime($user['created_at'])) ?></span>
        </div>

        <a href="video.php" class="btn btn-bf-primary w-100 mt-4">Open Video Workspace</a>
      </div>
    </div>

    <div class="col-lg-8 d-grid gap-4">
      <div class="bf-card p-4">
        <h5 class="fw-bold mb-3">Account &amp; Studio Profile Details</h5>
        <form method="POST">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
          <input type="hidden" name="action" value="update_profile">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Full Name</label>
              <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($user['name']) ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Email Address</label>
              <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Phone / WhatsApp</label>
              <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($clientMeta['phone'] ?? '') ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Brand / Company Name</label>
              <input type="text" name="company" class="form-control" value="<?= htmlspecialchars($clientMeta['company_name'] ?? '') ?>">
            </div>
          </div>
          <button type="submit" class="btn btn-bf-primary mt-4">Save Profile Changes</button>
        </form>
      </div>

      <div class="bf-card p-4">
        <h5 class="fw-bold mb-3">Change Password</h5>
        <form method="POST">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
          <input type="hidden" name="action" value="change_password">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Current Password</label>
              <input type="password" name="current_password" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">New Password (min 6 chars)</label>
              <input type="password" name="new_password" class="form-control" minlength="6" required>
            </div>
          </div>
          <button type="submit" class="btn btn-bf-outline mt-4">Update Password</button>
        </form>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
