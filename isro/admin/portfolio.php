<?php
/**
 * BLACKFRAME STUDIO PORTFOLIO CRUD CONTROLLER
 * Full management system to add and remove project assets.
 */
require_once '../config/db.php';

if (!isset($_SESSION['bf_admin_id'])) {
    header("Location: login.php");
    exit;
}

$db = Database::getConnection();

// Handle removal loops
if (isset($_GET['delete_id'])) {
    $deleteId = filter_input(INPUT_GET, 'delete_id', FILTER_VALIDATE_INT);
    if ($deleteId) {
        try {
            $stmt = $db->prepare("DELETE FROM portfolio WHERE id = :id");
            $stmt->execute([':id' => $deleteId]);
            header("Location: portfolio.php");
            exit;
        } catch (PDOException $e) {
            die("Error removing resource: " . $e->getMessage());
        }
    }
}

// Handle add operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $categoryId   = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT);
    $title        = filter_input(INPUT_POST, 'title', FILTER_SANITIZE_SPECIAL_CHARS);
    $clientName   = filter_input(INPUT_POST, 'client_name', FILTER_SANITIZE_SPECIAL_CHARS);
    $duration     = filter_input(INPUT_POST, 'duration', FILTER_SANITIZE_SPECIAL_CHARS);
    $thumbnailUrl = filter_input(INPUT_POST, 'thumbnail_url', FILTER_VALIDATE_URL);
    $videoUrl     = filter_input(INPUT_POST, 'video_url', FILTER_VALIDATE_URL);

    if ($categoryId && $title && $clientName && $duration && $thumbnailUrl && $videoUrl) {
        try {
            $insertStmt = $db->prepare("INSERT INTO portfolio (category_id, title, client_name, duration, thumbnail_url, video_url) 
                                        VALUES (:category_id, :title, :client_name, :duration, :thumbnail_url, :video_url)");
            $insertStmt->execute([
                ':category_id'   => $categoryId,
                ':title'        => $title,
                ':client_name'   => $clientName,
                ':duration'     => $duration,
                ':thumbnail_url' => $thumbnailUrl,
                ':video_url'     => $videoUrl
            ]);
            header("Location: portfolio.php");
            exit;
        } catch (PDOException $e) {
            die("Insertion error: " . $e->getMessage());
        }
    }
}

// Fetch categories and portfolio data
$categories = $db->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();
$portfolio  = $db->query("SELECT p.*, c.name AS cat_name FROM portfolio p JOIN categories c ON p.category_id = c.id ORDER BY p.id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BlackFrame Director | Portfolio CRUD Operations</title>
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
                    <li><a href="portfolio.php" class="nav-admin-link active"><i class="fa-solid fa-photo-film me-2"></i>Portfolio CRUD</a></li>
                    <li><a href="services.php" class="nav-admin-link"><i class="fa-solid fa-layer-group me-2"></i>Services CRUD</a></li>
                    <li><a href="logout.php" class="nav-admin-link text-danger"><i class="fa-solid fa-power-off me-2"></i>Logout</a></li>
                </ul>
            </nav>

            <!-- MAIN WORKSPACE -->
            <main class="col-md-9 col-lg-10 offset-md-3 offset-lg-2 p-4">
                <header class="d-flex justify-content-between align-items-center pb-3 mb-4 border-bottom border-secondary">
                    <div>
                        <h1 class="h2 fw-bold text-white mb-0">Portfolio Database Manager</h1>
                        <p class="text-muted small mb-0">Create, Read, and Delete live agency showcase items.</p>
                    </div>
                </header>

                <div class="row g-4">
                    <!-- ADD FORM SECTION -->
                    <div class="col-lg-4">
                        <div class="p-4 bg-dark border border-secondary rounded">
                            <h4 class="text-white mb-3 h5 font-monospace">Inject New Video Frame</h4>
                            <form method="POST" action="portfolio.php">
                                <div class="mb-3">
                                    <label class="form-label text-muted small font-monospace">Display Category</label>
                                    <select name="category_id" class="form-control form-control-cinematic" required>
                                        <?php foreach($categories as $cat): ?>
                                        <option value="<?= $cat['id']; ?>"><?= htmlspecialchars($cat['name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label text-muted small font-monospace">Title Header</label>
                                    <input type="text" name="title" class="form-control form-control-cinematic" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label text-muted small font-monospace">Client / Brand Target</label>
                                    <input type="text" name="client_name" class="form-control form-control-cinematic" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label text-muted small font-monospace">Asset Duration</label>
                                    <input type="text" name="duration" placeholder="e.g. 1:45" class="form-control form-control-cinematic" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label text-muted small font-monospace">Thumbnail URL (Unsplash Link)</label>
                                    <input type="url" name="thumbnail_url" class="form-control form-control-cinematic" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label text-muted small font-monospace">Video URL (Raw .mp4 / CDN Endpoint)</label>
                                    <input type="url" name="video_url" class="form-control form-control-cinematic" required>
                                </div>
                                <button type="submit" class="btn btn-cinematic w-100 py-3 mt-2">Publish Showcase Item</button>
                            </form>
                        </div>
                    </div>

                    <!-- ACTIVE SYSTEM RECORDS TABLE -->
                    <div class="col-lg-8">
                        <div class="p-4 bg-dark border border-secondary rounded">
                            <h4 class="text-white mb-3 h5 font-monospace">Active Showcases Manifest</h4>
                            <div class="table-responsive">
                                <table class="table table-dark table-hover align-middle small border-secondary">
                                    <thead>
                                        <tr class="text-muted font-monospace">
                                            <th>Frame Details</th>
                                            <th>Category</th>
                                            <th>Duration</th>
                                            <th class="text-end">Command Controls</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($portfolio as $item): ?>
                                        <tr>
                                            <td>
                                                <div class="text-white fw-bold"><?= htmlspecialchars($item['title']); ?></div>
                                                <div class="text-muted small">Client: <?= htmlspecialchars($item['client_name']); ?></div>
                                            </td>
                                            <td><span class="badge bg-secondary"><?= htmlspecialchars($item['cat_name']); ?></span></td>
                                            <td><?= htmlspecialchars($item['duration']); ?></td>
                                            <td class="text-end">
                                                <a href="portfolio.php?delete_id=<?= $item['id']; ?>" onclick="return confirm('Confirm complete removal loop on this item?')" class="btn btn-sm btn-outline-danger px-2"><i class="fa-solid fa-trash-can"></i></a>
                                            </td>
                                        </tr>
                                        <?php endforeach; if(empty($portfolio)): ?>
                                        <tr><td colspan="4" class="text-center text-muted py-3">No active visual showcase records loaded inside local tables.</td></tr>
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