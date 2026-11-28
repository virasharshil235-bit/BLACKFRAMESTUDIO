<?php
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: pricing.php");
    exit;
}

if (!bf_verify_csrf($_POST['csrf_token'] ?? '')) {
    header("Location: pricing.php?error=csrf");
    exit;
}

$package     = trim($_POST['selected_package'] ?? 'Custom Edit');
$budget      = (float)preg_replace('/[^0-9.]/', '', $_POST['selected_price'] ?? '0');
$aspectRatio = trim($_POST['aspect_ratio'] ?? '9:16');
$payMethod   = trim($_POST['payment_method'] ?? 'UPI');
$clientName  = trim($_POST['client_name'] ?? '');
$clientPhone = trim($_POST['client_phone'] ?? '');
$clientEmail = trim($_POST['client_email'] ?? '');
$footageLink = trim($_POST['footage_link'] ?? '');
$notes       = trim($_POST['instructions'] ?? '');
$upiRef      = trim($_POST['upi_transaction_id'] ?? '');

if ($clientName === '' || !filter_var($clientEmail, FILTER_VALIDATE_EMAIL) || $footageLink === '') {
    header("Location: pricing.php?error=missing_fields");
    exit;
}

$fullBrief = "Package: $package\nAspect Ratio: $aspectRatio\nPayment Method: $payMethod"
    . ($upiRef !== '' ? " (Ref: $upiRef)" : "")
    . "\nRaw Footage Link: $footageLink"
    . ($notes !== '' ? "\n\nInstructions:\n$notes" : "");

try {
    // 1. Create or update Admin Client Record
    $findClient = $pdo->prepare("SELECT id FROM admin_client_records WHERE email = ? LIMIT 1");
    $findClient->execute([$clientEmail]);
    $existing = $findClient->fetch();

    if ($existing) {
        $adminClientId = (int)$existing['id'];
        $upd = $pdo->prepare("UPDATE admin_client_records SET client_name = ?, phone = COALESCE(NULLIF(?, ''), phone), project_name = ?, service = ?, budget = budget + ?, status = 'Active', payment_status = ? WHERE id = ?");
        $payStatus = ($upiRef !== '') ? 'Paid' : 'Pending';
        $upd->execute([$clientName, $clientPhone, $package, $package, $budget, $payStatus, $adminClientId]);
    } else {
        $payStatus = ($upiRef !== '') ? 'Paid' : 'Pending';
        $ins = $pdo->prepare("INSERT INTO admin_client_records (client_name, company_name, email, phone, project_name, service, budget, status, payment_status, notes) VALUES (?, 'Direct Order', ?, ?, ?, ?, ?, 'Active', ?, ?)");
        $ins->execute([$clientName, $clientEmail, $clientPhone, $package, $package, $budget, $payStatus, $fullBrief]);
        $adminClientId = (int)$pdo->lastInsertId();
    }

    // 2. Also record into contact_messages inbox
    $msgStmt = $pdo->prepare("INSERT INTO contact_messages (name, email, phone, service, subject, message, reference_link, budget, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'New')");
    $msgStmt->execute([$clientName, $clientEmail, $clientPhone, $package, "Package Order: $package", $fullBrief, $footageLink, "₹" . number_format($budget, 2)]);

    // 3. Notify Admin Dashboard
    $notifStmt = $pdo->prepare("INSERT INTO notifications (title, message) VALUES (?, ?)");
    $notifStmt->execute(["New Package Order", "$clientName ordered '$package' (₹" . number_format($budget, 0) . ") via $payMethod."]);

    // 4. If logged in as client, create live client_projects entry and redirect to video.php
    if (bf_is_client_logged_in()) {
        $userId = (int)$_SESSION['user_id'];
        $projStmt = $pdo->prepare("INSERT INTO client_projects (user_id, client_id, project_title, service, description, status, progress, deadline) VALUES (?, ?, ?, ?, ?, 'Pending', 10, ?)");
        $projStmt->execute([$userId, $adminClientId, $package . " Order", $package, $fullBrief, date('Y-m-d', strtotime('+5 days'))]);
        $newProjId = (int)$pdo->lastInsertId();

        $cNotif = $pdo->prepare("INSERT INTO project_notifications (user_id, project_id, title, message, type) VALUES (?, ?, ?, ?, 'upload')");
        $cNotif->execute([$userId, $newProjId, "Order Confirmed", "Your '$package' order has been queued for editing."]);

        header("Location: video.php?booked=1");
        exit;
    }

    header("Location: pricing.php?ordered=1");
    exit;
} catch (Exception $e) {
    header("Location: pricing.php?error=server");
    exit;
}
