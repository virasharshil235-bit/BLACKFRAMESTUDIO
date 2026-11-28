<?php
require_once __DIR__ . '/../config/db.php';

$isLoggedIn = bf_is_client_logged_in();
$userId = $isLoggedIn ? (int)$_SESSION['user_id'] : 0;
$userName = $isLoggedIn ? ($_SESSION['user_name'] ?? 'Client') : '';
$userEmail = $isLoggedIn ? ($_SESSION['user_email'] ?? '') : '';

$selectedPlan = trim($_GET['plan'] ?? '');
$selectedService = trim($_GET['service'] ?? '');
$prefillBudget = trim($_GET['price'] ?? '');

// Fetch active services & pricing plans from DB so Admin updates appear here automatically
$servicesList = $pdo->query("SELECT title, price, price_unit FROM services WHERE LOWER(status) = 'active' ORDER BY id ASC")->fetchAll();
$plansList = $pdo->query("SELECT package_name, price FROM pricing WHERE LOWER(status) = 'active' ORDER BY id ASC")->fetchAll();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!bf_verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = "Invalid security token. Please refresh and try again.";
    } else {
        $projectTitle = trim($_POST['project_title'] ?? '');
        $serviceType  = trim($_POST['service'] ?? '');
        $budget       = (float)preg_replace('/[^0-9.]/', '', $_POST['budget'] ?? '0');
        $deadline     = !empty($_POST['deadline']) ? $_POST['deadline'] : date('Y-m-d', strtotime('+7 days'));
        $driveLink    = trim($_POST['drive_link'] ?? '');
        $brief        = trim($_POST['description'] ?? '');

        // If guest user, get their contact details
        if (!$isLoggedIn) {
            $userName = trim($_POST['client_name'] ?? '');
            $userEmail = trim($_POST['client_email'] ?? '');
            $userPhone = trim($_POST['client_phone'] ?? '');

            if ($userName === '' || !filter_var($userEmail, FILTER_VALIDATE_EMAIL)) {
                $error = "Please enter your full name and a valid email address.";
            }
        }

        if (!$error) {
            if ($projectTitle === '' || $serviceType === '') {
                $error = "Please enter a project title and select a service or package.";
            } else {
                // If guest, find existing user or automatically create account
                if (!$isLoggedIn) {
                    $chkUser = $pdo->prepare("SELECT id, name, email FROM users WHERE email = ? LIMIT 1");
                    $chkUser->execute([$userEmail]);
                    $existing = $chkUser->fetch();
                    if ($existing) {
                        $userId = (int)$existing['id'];
                        $userName = $existing['name'];
                    } else {
                        $randomPass = password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT);
                        $insU = $pdo->prepare("INSERT INTO users (name, email, phone, password, role) VALUES (?, ?, ?, ?, 'client')");
                        $insU->execute([$userName, $userEmail, $userPhone, $randomPass]);
                        $userId = (int)$pdo->lastInsertId();
                    }
                    // Auto log in
                    $_SESSION['user_id'] = $userId;
                    $_SESSION['user_name'] = $userName;
                    $_SESSION['user_email'] = $userEmail;
                    $_SESSION['role'] = 'client';
                    $_SESSION['last_activity'] = time();
                    $isLoggedIn = true;
                }

                $fullDescription = $brief . ($driveLink ? "\n\nRaw Footage Link: " . $driveLink : "");

                // 1. Find or create linked admin_client_records entry
                $findClient = $pdo->prepare("SELECT id FROM admin_client_records WHERE email = ? LIMIT 1");
                $findClient->execute([$userEmail]);
                $clientRec = $findClient->fetch();

                if ($clientRec) {
                    $adminClientId = (int)$clientRec['id'];
                    $updClient = $pdo->prepare("UPDATE admin_client_records SET project_name = ?, service = ?, budget = budget + ?, status = 'Active' WHERE id = ?");
                    $updClient->execute([$projectTitle, $serviceType, $budget, $adminClientId]);
                } else {
                    $insClient = $pdo->prepare("INSERT INTO admin_client_records (client_name, email, phone, project_name, service, budget, status, payment_status) VALUES (?, ?, ?, ?, ?, ?, 'Active', 'Pending')");
                    $insClient->execute([$userName, $userEmail, $userPhone ?? '', $projectTitle, $serviceType, $budget]);
                    $adminClientId = (int)$pdo->lastInsertId();
                }

                // 2. Insert into client_projects (visible immediately in Client's "Your Videos" panel!)
                $insProj = $pdo->prepare("INSERT INTO client_projects (user_id, client_id, project_title, service, description, status, progress, deadline) VALUES (?, ?, ?, ?, ?, 'Pending', 10, ?)");
                $insProj->execute([$userId, $adminClientId, $projectTitle, $serviceType, $fullDescription, $deadline]);
                $newProjectId = (int)$pdo->lastInsertId();

                // 3. Create Client Notification
                $cNotif = $pdo->prepare("INSERT INTO project_notifications (user_id, project_id, title, message, type) VALUES (?, ?, ?, ?, 'upload')");
                $cNotif->execute([$userId, $newProjectId, "Project Submitted", "Your project '$projectTitle' has been received by our post-production team."]);

                // 4. Create Admin Notification
                $aNotif = $pdo->prepare("INSERT INTO notifications (title, message) VALUES (?, ?)");
                $aNotif->execute(["New Project Order", "$userName booked '$projectTitle' ($serviceType) - Budget: ₹" . number_format($budget, 2)]);

                header("Location: video.php?booked=1");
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
  <title>Start a Project | BlackFrame Studio</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
  <link href="assets/css/blackframe-pro.css" rel="stylesheet">
</head>
<body>
<?php include __DIR__ . '/includes/navbar.php'; ?>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-lg-8">
      <div class="bf-card p-4 p-md-5">
        <span class="bf-badge-accent mb-2 d-inline-block">New Production Order</span>
        <h1 class="h2 fw-bold mt-2 mb-1">Start Your Video Project</h1>
        <?php if ($isLoggedIn): ?>
          <p class="text-secondary small mb-4">
            Logged in as <strong><?= htmlspecialchars($userName) ?></strong> (<?= htmlspecialchars($userEmail) ?>). Your order syncs directly to your Client Video Workspace and our Studio Console.
          </p>
        <?php else: ?>
          <p class="text-secondary small mb-4">
            Fill in your project details below to begin production immediately. No upfront sign-in required!
          </p>
        <?php endif; ?>

        <?php if ($error): ?>
          <div class="alert alert-danger small"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

          <div class="row g-3">
            <?php if (!$isLoggedIn): ?>
              <div class="col-md-6">
                <label class="form-label">Your Full Name *</label>
                <input type="text" name="client_name" class="form-control" placeholder="e.g., John Doe" value="<?= htmlspecialchars($_POST['client_name'] ?? '') ?>" required>
              </div>

              <div class="col-md-6">
                <label class="form-label">Email Address *</label>
                <input type="email" name="client_email" class="form-control" placeholder="e.g., john@example.com" value="<?= htmlspecialchars($_POST['client_email'] ?? '') ?>" required>
              </div>

              <div class="col-12">
                <label class="form-label">Phone / WhatsApp Number (Optional)</label>
                <input type="text" name="client_phone" class="form-control" placeholder="+91 98765 43210" value="<?= htmlspecialchars($_POST['client_phone'] ?? '') ?>">
              </div>
            <?php endif; ?>

            <div class="col-md-6">
              <label class="form-label">Project Title *</label>
              <input type="text" name="project_title" class="form-control" placeholder="e.g., Brand Launch Commercial Reel" value="<?= htmlspecialchars($_POST['project_title'] ?? '') ?>" required>
            </div>

            <div class="col-md-6">
              <label class="form-label">Select Service or Retainer Plan *</label>
              <select name="service" id="serviceSelect" class="form-select" required>
                <option value="">Choose a service or package...</option>
                <?php if ($plansList): ?>
                  <optgroup label="Retainer Packages">
                    <?php foreach ($plansList as $p): 
                      $val = $p['package_name'] . ' Package';
                      $isSel = ($selectedPlan !== '' && stripos($p['package_name'], $selectedPlan) !== false) ? 'selected' : '';
                    ?>
                      <option value="<?= htmlspecialchars($val) ?>" data-price="<?= htmlspecialchars($p['price']) ?>" <?= $isSel ?>>
                        <?= htmlspecialchars($p['package_name']) ?> (₹<?= number_format((float)$p['price']) ?>)
                      </option>
                    <?php endforeach; ?>
                  </optgroup>
                <?php endif; ?>
                <?php if ($servicesList): ?>
                  <optgroup label="Individual Editing Services">
                    <?php foreach ($servicesList as $s): 
                      $isSel = ($selectedService !== '' && stripos($s['title'], $selectedService) !== false) ? 'selected' : '';
                    ?>
                      <option value="<?= htmlspecialchars($s['title']) ?>" data-price="<?= htmlspecialchars($s['price']) ?>" <?= $isSel ?>>
                        <?= htmlspecialchars($s['title']) ?> (₹<?= number_format((float)$s['price']) ?> <?= htmlspecialchars($s['price_unit'] ?? '') ?>)
                      </option>
                    <?php endforeach; ?>
                  </optgroup>
                <?php endif; ?>
              </select>
            </div>

            <div class="col-md-6">
              <label class="form-label">Estimated Budget (₹)</label>
              <input type="number" step="0.01" name="budget" id="budgetInput" class="form-control" value="<?= htmlspecialchars($_POST['budget'] ?? $prefillBudget) ?>" placeholder="e.g., 8500" required>
            </div>

            <div class="col-md-6">
              <label class="form-label">Target Delivery Date</label>
              <input type="date" name="deadline" class="form-control" value="<?= htmlspecialchars($_POST['deadline'] ?? date('Y-m-d', strtotime('+5 days'))) ?>" required>
            </div>

            <div class="col-12">
              <label class="form-label">Raw Footage / Google Drive Link</label>
              <input type="url" name="drive_link" class="form-control" placeholder="https://drive.google.com/drive/folders/..." value="<?= htmlspecialchars($_POST['drive_link'] ?? '') ?>">
            </div>

            <div class="col-12">
              <label class="form-label">Creative Brief &amp; Editing Instructions *</label>
              <textarea name="description" rows="4" class="form-control" placeholder="Describe pacing, reference style, aspect ratio (16:9 or 9:16), music mood, or text overlays..." required><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
            </div>
          </div>

          <div class="d-flex justify-content-between align-items-center mt-4 pt-2">
            <a href="pricing.php" class="btn btn-bf-outline">Cancel</a>
            <button type="submit" class="btn btn-bf-primary px-4">
              Submit Project to Studio <i class="fa-solid fa-paper-plane ms-1"></i>
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('serviceSelect').addEventListener('change', function() {
  const opt = this.options[this.selectedIndex];
  const price = opt.getAttribute('data-price');
  if (price && !document.getElementById('budgetInput').value) {
    document.getElementById('budgetInput').value = price;
  }
});
</script>
</body>
</html>
