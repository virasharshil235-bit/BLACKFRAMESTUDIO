<?php
/**
 * BLACKFRAME STUDIO ADMIN AUTHENTICATOR
 * Secure login portal featuring password verification.
 */
require_once '../config/db.php';
$db = Database::getConnection();

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim(filter_input(INPUT_POST, 'username', FILTER_SANITIZE_SPECIAL_CHARS));
    $password = trim($_POST['password'] ?? '');

    if (!empty($username) && !empty($password)) {
        try {
            $statement = $db->prepare("SELECT * FROM `admin` WHERE username = :username LIMIT 1");
            $statement->execute([':username' => $username]);
            $adminUser = $statement->fetch();

            if ($adminUser && password_verify($password, $adminUser['password'])) {
                $_SESSION['bf_admin_id']       = $adminUser['id'];
                $_SESSION['bf_admin_username'] = $adminUser['username'];
                header("Location: dashboard.php");
                exit;
            } else {
                $message = "Invalid administrator credentials matching our secure registry.";
            }
        } catch (PDOException $e) {
            $message = "Authentication error: " . $e->getMessage();
        }
    } else {
        $message = "All form control fields are mandatory.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BlackFrame Director Admin Gateway</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-black d-flex align-items-center min-vh-100">
    <div class="container" style="max-width: 450px;">
        <div class="p-4 bg-dark border border-secondary rounded shadow">
            <div class="text-center mb-4">
                <h2 class="text-white fw-bold">BLACK<span class="text-orange-gradient">FRAME</span></h2>
                <p class="text-muted small">Systems Director Control Ingress</p>
            </div>
            <?php if(!empty($message)): ?>
            <div class="alert alert-danger small p-2 border-danger bg-black text-danger text-center"><?= htmlspecialchars($message); ?></div>
            <?php endif; ?>
            <form method="POST" action="login.php">
                <div class="mb-3">
                    <label class="form-label text-muted small font-monospace">Director ID</label>
                    <input type="text" name="username" class="form-control form-control-cinematic" required autocomplete="off">
                </div>
                <div class="mb-3">
                    <label class="form-label text-muted small font-monospace">System Password</label>
                    <input type="password" name="password" class="form-control form-control-cinematic" required>
                </div>
                <button type="submit" class="btn btn-cinematic w-100 py-3 mt-2">Engage Access Loop</button>
            </form>
        </div>
    </div>
</body>
</html>