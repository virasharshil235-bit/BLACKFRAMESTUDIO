<?php
/**
 * BLACKFRAME STUDIO MASTER DASHBOARD
 * Core administrative screen summarizing production statistics, project 
 * ingestion files, client communications, and general workflow variables.
 */
require_once '../config/db.php';

// Verify session credentials
if (!isset($_SESSION['bf_admin_id'])) {
    header("Location: login.php");
    exit;
}

$db = Database::getConnection();

// Handle status updates
if (isset($_GET['update_id']) && isset($_GET['status'])) {
    $targetId     = filter_input(INPUT_GET, 'update_id', FILTER_VALIDATE_INT);
    $targetStatus = filter_input(INPUT_GET, 'status', FILTER_SANITIZE_SPECIAL_CHARS);
    if ($targetId && in_array($targetStatus, ['pending', 'active', 'completed', 'cancelled'])) {
        try {
            $updateStmt = $db->prepare("UPDATE bookings SET status = :status WHERE id = :id");
            $updateStmt->execute([':status' => $targetStatus, ':id' => $targetId]);
            header("Location: dashboard.php");
            exit;
        } catch (PDOException $e) {
            die("Error updating status: " . $e->getMessage());
        }
    }
}

// Fetch performance stats
$totalBookings      = $db->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
$activeBookings     = $db->query("SELECT COUNT(*) FROM bookings WHERE status = 'active'")->fetchColumn();
$completedBookings  = $db->query("SELECT COUNT(*) FROM bookings WHERE status = 'completed'")->fetchColumn();

// Retrieve list of recent project requests
$bookings_stmt = $db->query("SELECT * FROM bookings ORDER BY id DESC LIMIT 10");
$bookings = $bookings_stmt->fetchAll();

// Retrieve list of recent client messages
$contacts_stmt = $db->query("SELECT * FROM contacts ORDER BY id DESC LIMIT 5");
$contacts = $contacts_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BlackFrame Director Control Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        .sidebar-admin { background: #0c0c10; min-height: 100vh; border-right: 1px solid var(--bf-border); }
        .nav-admin-link { color: var(--bf-gray); text-decoration: none; display: block; padding: 12px 18px; border-radius: 4px; transition: var(--transition-snappy); }
        .nav-admin-link:hover, .nav-admin-link.active { background: rgba(255,107,0,0.1); color: var(--bf-primary); }
    </style>
</head>
<body class="bg-black">

    <div class="container-fluid">
        <div class="row">
            <!-- ADMIN NAVIGATION SIDEBAR -->
            <nav class="col-md-3 col-lg-2 sidebar-admin p-3 d-flex flex-column position-fixed h-100">
                <div class="fw-bold text-white fs-4 mb-4 px-2"><i class="fa-solid fa-film text-orange-gradient me-2"></i>BF STUDIO</div>
                <ul class="nav flex-column gap-2 mb-auto">
                    <li><a href="dashboard.php" class="nav-admin-link active"><i class="fa-solid fa-chart-line me-2"></i>Dashboard</a></li>
                    <li><a href="portfolio.php" class="nav-admin-link"><i class="fa-solid fa-photo-film me-2"></i>Portfolio CRUD</a></li>
                    <li><a href="services.php" class="nav-admin-link"><i class="fa-solid fa-layer-group me-2"></i>Services CRUD</a></li>
                    <li><a href="logout.php" class="nav-admin-link text-danger"><i class="fa-solid fa-power-off me-2"></i>Logout</a></li>
                </ul>
                <div class="pt-3 border-top border-secondary text-muted small text-center">
                    Director: <?= htmlspecialchars($_SESSION['bf_admin_username']); ?>
                </div>
            </nav>

            <!-- MAIN WORKSPACE PORTAL -->
            <main class="col-md-9 col-lg-10 offset-md-3 offset-lg-2 p-4">
                <header class="d-flex justify-content-between align-items-center pb-3 mb-4 border-bottom border-secondary">
                    <div>
                        <h1 class="h2 fw-bold text-white mb-0">Production Control Center</h1>
                        <p class="text-muted small mb-0">Central command interface for editing requests, active client deliverables, and live assets.</p>
                    </div>
                </header>

                <!-- STATS COUNTER BLOCKS -->
                <div class="row g-4 mb-4">
                    <div class="col-md-4">
                        <div class="p-3 bg-dark border border-secondary rounded d-flex justify-content-between align-items-center">
                            <div><span class="text-muted small font-monospace">TOTAL BOOKINGS</span><h2 class="fw-bold text-white mb-0 mt-1"><?= $totalBookings; ?></h2></div>
                            <i class="fa-solid fa-folder-open fs-2 text-primary opacity-50"></i>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-3 bg-dark border border-secondary rounded d-flex justify-content-between align-items-center">
                            <div><span class="text-muted small font-monospace">ACTIVE PIPELINE</span><h2 class="fw-bold text-orange-gradient mb-0 mt-1"><?= $activeBookings; ?></h2></div>
                            <i class="fa-solid fa-circle-notch fa-spin fs-2 text-warning opacity-50"></i>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-3 bg-dark border border-secondary rounded d-flex justify-content-between align-items-center">
                            <div><span class="text-muted small font-monospace">COMPLETED ORDERS</span><h2 class="fw-bold text-success mb-0 mt-1"><?= $completedBookings; ?></h2></div>
                            <i class="fa-solid fa-circle-check fs-2 text-success opacity-50"></i>
                        </div>
                    </div>
                </div>

                <!-- MAIN PROJECT LISTINGS MATRIX -->
                <div class="p-4 bg-dark border border-secondary rounded mb-4">
                    <h4 class="text-white mb-3 h5 font-monospace"><i class="fa-solid fa-file-video text-orange-gradient me-2"></i>Incoming Bookings Queue</h4>
                    <div class="table-responsive">
                        <table class="table table-dark table-hover align-middle small border-secondary">
                            <thead>
                                <tr class="text-muted font-monospace">
                                    <th>Client / Email</th>
                                    <th>Service Requested</th>
                                    <th>Budget / Deadline</th>
                                    <th>Drive Link</th>
                                    <th>Status Flag</th>
                                    <th class="text-end">Command Controls</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($bookings as $bk): ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold text-white"><?= htmlspecialchars($bk['name']); ?></div>
                                        <div class="text-muted small"><?= htmlspecialchars($bk['email']); ?></div>
                                    </td>
                                    <td><?= htmlspecialchars($bk['service_type']); ?></td>
                                    <td>
                                        <div class="text-white fw-bold"><?= htmlspecialchars($bk['budget']); ?></div>
                                        <div class="text-muted small">Target: <?= htmlspecialchars($bk['deadline']); ?></div>
                                    </td>
                                    <td>
                                        <a href="<?= htmlspecialchars($bk['drive_link']); ?>" target="_blank" class="btn btn-sm btn-outline-info px-2"><i class="fa-solid fa-link me-1"></i>Open Files</a>
                                    </td>
                                    <td>
                                        <?php 
                                        $badgeClass = 'bg-secondary';
                                        if($bk['status'] === 'active') $badgeClass = 'bg-warning text-dark';
                                        if($bk['status'] === 'completed') $badgeClass = 'bg-success';
                                        if($bk['status'] === 'cancelled') $badgeClass = 'bg-danger';
                                        ?>
                                        <span class="badge <?= $badgeClass; ?> text-uppercase"><?= htmlspecialchars($bk['status']); ?></span>
                                    </td>
                                    <td class="text-end">
                                        <div class="dropdown d-inline-block">
                                            <button class="btn btn-sm btn-outline-cinematic dropdown-toggle" type="button" data-bs-toggle="dropdown">Action</button>
                                            <ul class="dropdown-menu dropdown-menu-dark">
                                                <li><a class="dropdown-item small" href="dashboard.php?update_id=<?= $bk['id']; ?>&status=active">Mark Active</a></li>
                                                <li><a class="dropdown-item small" href="dashboard.php?update_id=<?= $bk['id']; ?>&status=completed">Mark Completed</a></li>
                                                <li><a class="dropdown-item small" href="dashboard.php?update_id=<?= $bk['id']; ?>&status=cancelled">Mark Cancelled</a></li>
                                            </ul>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; if(empty($bookings)): ?>
                                <tr><td colspan="6" class="text-center text-muted py-3">No active project booking structures in pipeline.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- CLIENT CONTACT INBOUND MATRIX -->
                <div class="p-4 bg-dark border border-secondary rounded">
                    <h4 class="text-white mb-3 h5 font-monospace"><i class="fa-solid fa-comments text-orange-gradient me-2"></i>Inbound Client Direct Messages</h4>
                    <div class="table-responsive">
                        <table class="table table-dark table-hover align-middle small border-secondary">
                            <thead>
                                <tr class="text-muted font-monospace">
                                    <th>Sender</th>
                                    <th>Email ID</th>
                                    <th>Inquiry Message</th>
                                    <th>Logged On</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($contacts as $ct): ?>
                                <tr>
                                    <td class="text-white fw-bold"><?= htmlspecialchars($ct['name']); ?></td>
                                    <td><?= htmlspecialchars($ct['email']); ?></td>
                                    <td class="text-muted"><?= htmlspecialchars($ct['message']); ?></td>
                                    <td><?= htmlspecialchars($ct['created_at']); ?></td>
                                </tr>
                                <?php endforeach; if(empty($contacts)): ?>
                                <tr><td colspan="4" class="text-center text-muted py-3">No active communications found in current memory bounds.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>