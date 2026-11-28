<?php
/**
 * BLACKFRAME STUDIO SERVICES CRUD CONTROLLER
 * Allows updating active post-production options on the portal.
 */
require_once '../config/db.php';

if (!isset($_SESSION['bf_admin_id'])) {
    header("Location: login.php");
    exit;
}

$db = Database::getConnection();

// Handle deletions
if (isset($_GET['delete_id'])) {
    $deleteId = filter_input(INPUT_GET, 'delete_id', FILTER_VALIDATE_INT);
    if ($deleteId) {
        try {
            $stmt = $db->prepare("DELETE FROM services WHERE id = :id");
            $stmt->execute([':id' => $deleteId]);
            header("Location: services.php");
            exit;
        } catch (PDOException $e) {
            die("Error deleting service: " . $e->getMessage());
        }
    }
}

// Handle updates/additions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title         = filter_input(INPUT_POST, 'title', FILTER_SANITIZE_SPECIAL_CHARS);
    $iconClass     = filter_input(INPUT_POST, 'icon_class', FILTER_SANITIZE_SPECIAL_CHARS);
    $description   = filter_input(INPUT_POST, 'description', FILTER_SANITIZE_SPECIAL_CHARS);
    $startingPrice = filter_input(INPUT_POST, 'starting_price', FILTER_VALIDATE_FLOAT);
    $deliveryTime  = filter_input(INPUT_POST, 'delivery_time', FILTER_SANITIZE_SPECIAL_CHARS);

    if ($title && $iconClass && $description && $startingPrice !== false && $deliveryTime) {
        try {
            $insertStmt = $db->prepare("INSERT INTO services (title, icon_class, description, starting_price, delivery_time) 
                                        VALUES (:title, :icon_class, :description, :starting_price, :delivery_time)");
            $insertStmt->execute([
                ':title'          => $title,
                ':icon_class'     => $iconClass,
                ':description'    => $description,
                ':starting_price' => $startingPrice,
                ':delivery_time'  => $deliveryTime
            ]);
            header("Location: services.php");
            exit;
        } catch (PDOException $e) {
            die("Error executing query: " . $e->getMessage());
        }
    }
}

$services = $db->query("SELECT * FROM services ORDER BY id ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BlackFrame Director | Services Database Manager</title>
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
            <!-- SIDEBAR -->
            <nav class="col-md-3 col-lg-2 sidebar-admin p-3 d-flex flex-column position-fixed h-100">
                <div class="fw-bold text-white fs-4 mb-4 px-2"><i class="fa-solid fa-film text-orange-gradient me-2"></i>BF STUDIO</div>
                <ul class="nav flex-column gap-2 mb-auto">
                    <li><a href="dashboard.php" class="nav-admin-link"><i class="fa-solid fa-chart-line me-2"></i>Dashboard</a></li>
                    <li><a href="portfolio.php" class="nav-admin-link"><i class="fa-solid fa-photo-film me-2"></i>Portfolio CRUD</a></li>
                    <li><a href="services.php" class="nav-admin-link active"><i class="fa-solid fa-layer-group me-2"></i>Services CRUD</a></li>
                    <li><a href="logout.php" class="nav-admin-link text-danger"><i class="fa-solid fa-power-off me-2"></i>Logout</a></li>
                </ul>
            </nav>

            <!-- MAIN COMMAND PORT -->
            <main class="col-md-9 col-lg-10 offset-md-3 offset-lg-2 p-4">
                <header class="d-flex justify-content-between align-items-center pb-3 mb-4 border-bottom border-secondary">
                    <div>
                        <h1 class="h2 fw-bold text-white mb-0">Services Configurator</h1>
                        <p class="text-muted small mb-0">Configure, modify, and manage production-tier offerings display limits.</p>
                    </div>
                </header>

                <div class="row g-4">
                    <!-- CREATE MODULE -->
                    <div class="col-lg-4">
                        <div class="p-4 bg-dark border border-secondary rounded">
                            <h4 class="text-white mb-3 h5 font-monospace">Inject New Offering</h4>
                            <form method="POST" action="services.php">
                                <div class="mb-3">
                                    <label class="form-label text-muted small font-monospace">Title of Offering</label>
                                    <input type="text" name="title" class="form-control form-control-cinematic" placeholder="e.g. Color Correction Sweep" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label text-muted small font-monospace">FontAwesome Icon Class</label>
                                    <input type="text" name="icon_class" class="form-control form-control-cinematic" placeholder="e.g. fa-solid fa-wand-magic" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label text-muted small font-monospace">Description Block</label>
                                    <textarea name="description" rows="3" class="form-control form-control-cinematic" required></textarea>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label text-muted small font-monospace">Starting Price (INR)</label>
                                    <input type="number" name="starting_price" step="0.01" class="form-control form-control-cinematic" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label text-muted small font-monospace">Delivery Time frame</label>
                                    <input type="text" name="delivery_time" placeholder="e.g. 48 Hours" class="form-control form-control-cinematic" required>
                                </div>
                                <button type="submit" class="btn btn-cinematic w-100 py-3 mt-2">Publish Service</button>
                            </form>
                        </div>
                    </div>

                    <!-- SHOW MANIFEST LISTING -->
                    <div class="col-lg-8">
                        <div class="p-4 bg-dark border border-secondary rounded">
                            <h4 class="text-white mb-3 h5 font-monospace">Live Service Matrices</h4>
                            <div class="table-responsive">
                                <table class="table table-dark table-hover align-middle small border-secondary">
                                    <thead>
                                        <tr class="text-muted font-monospace">
                                            <th>Icon</th>
                                            <th>Title</th>
                                            <th>Starting Price</th>
                                            <th>Delivery Speed</th>
                                            <th class="text-end">Command Controls</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($services as $srv): ?>
                                        <tr>
                                            <td class="fs-4 text-orange-gradient"><i class="<?= htmlspecialchars($srv['icon_class']); ?>"></i></td>
                                            <td>
                                                <div class="text-white fw-bold"><?= htmlspecialchars($srv['title']); ?></div>
                                                <div class="text-muted tiny-text text-truncate" style="max-width: 200px;"><?= htmlspecialchars($srv['description']); ?></div>
                                            </td>
                                            <td class="text-white fw-bold">₹<?= number_format($srv['starting_price']); ?></td>
                                            <td><?= htmlspecialchars($srv['delivery_time']); ?></td>
                                            <td class="text-end">
                                                <a href="services.php?delete_id=<?= $srv['id']; ?>" onclick="return confirm('Confirm deletion loop?')" class="btn btn-sm btn-outline-danger px-2"><i class="fa-solid fa-trash-can"></i></a>
                                            </td>
                                        </tr>
                                        <?php endforeach; if(empty($services)): ?>
                                        <tr><td colspan="5" class="text-center text-muted py-3">No active service records loaded inside local system matrices.</td></tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>