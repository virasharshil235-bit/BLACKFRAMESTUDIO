<?php
require_once __DIR__ . '/../config/db.php';
bf_require_admin_login();

$admin_name = $_SESSION['user_name'] ?? 'Admin';
$admin_id   = (int)($_SESSION['user_id'] ?? 0);
$flash = '';
$flashType = 'success';

// Handle POST Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!bf_verify_csrf($_POST['csrf_token'] ?? '')) {
        $flash = "Security token mismatch. Please refresh.";
        $flashType = "danger";
    } else {
        $action = $_POST['action'] ?? '';
        $projectId = (int)($_POST['project_id'] ?? 0);

        if ($action === 'update_project' && $projectId > 0) {
            $status   = trim($_POST['status'] ?? 'In Progress');
            $progress = max(0, min(100, (int)($_POST['progress'] ?? 0)));
            $st = mysqli_prepare($conn, "UPDATE `client_projects` SET `status` = ?, `progress` = ? WHERE `id` = ?");
            mysqli_stmt_bind_param($st, "sii", $status, $progress, $projectId);
            mysqli_stmt_execute($st);
            mysqli_stmt_close($st);

            // Notify client
            $uRes = mysqli_query($conn, "SELECT user_id, project_title FROM `client_projects` WHERE id = $projectId");
            if ($uRes && $uRow = mysqli_fetch_assoc($uRes)) {
                $cid = (int)$uRow['user_id'];
                $ptitle = $uRow['project_title'];
                $nt = "Project Status Updated";
                $nm = "Your project '$ptitle' is now '$status' ($progress%).";
                $ns = mysqli_prepare($conn, "INSERT INTO `project_notifications` (`user_id`, `project_id`, `title`, `message`, `type`) VALUES (?, ?, ?, ?, 'status_update')");
                mysqli_stmt_bind_param($ns, "iiss", $cid, $projectId, $nt, $nm);
                mysqli_stmt_execute($ns);
                mysqli_stmt_close($ns);
            }
            $flash = "Project status updated.";
        }

        if ($action === 'upload_video' && $projectId > 0) {
            $videoTitle = trim($_POST['video_title'] ?? 'Preview Cut');
            $videoType  = trim($_POST['video_type'] ?? 'Draft');
            $version    = trim($_POST['version'] ?? 'V1');
            $videoUrl   = trim($_POST['video_url'] ?? '');
            $isFinal    = ($videoType === 'Final') ? 1 : 0;
            $videoFile  = '';

            if (isset($_FILES['video_file']) && $_FILES['video_file']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['video_file']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['mp4', 'webm', 'mov', 'ogg'])) {
                    $uploadDir = __DIR__ . '/uploads/client_videos/';
                    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
                    $fname = 'cut_' . $projectId . '_' . time() . '.' . $ext;
                    if (move_uploaded_file($_FILES['video_file']['tmp_name'], $uploadDir . $fname)) {
                        $videoFile = 'uploads/client_videos/' . $fname;
                    }
                }
            }

            if ($videoFile !== '' || $videoUrl !== '') {
                $ins = mysqli_prepare($conn, "INSERT INTO `project_videos` (`project_id`, `video_title`, `video_type`, `video_file`, `video_url`, `version`, `is_final`, `uploaded_by`) VALUES (?, ?, ?, ?, ?, ?, ?, 'admin')");
                mysqli_stmt_bind_param($ins, "isssssi", $projectId, $videoTitle, $videoType, $videoFile, $videoUrl, $version, $isFinal);
                mysqli_stmt_execute($ins);
                mysqli_stmt_close($ins);

                if ($isFinal) {
                    mysqli_query($conn, "UPDATE `client_projects` SET `status` = 'Delivered', `progress` = 100 WHERE `id` = $projectId");
                } else {
                    mysqli_query($conn, "UPDATE `client_projects` SET `status` = 'Review', `progress` = GREATEST(progress, 70) WHERE `id` = $projectId");
                }

                $uRes = mysqli_query($conn, "SELECT user_id, project_title FROM `client_projects` WHERE id = $projectId");
                if ($uRes && $uRow = mysqli_fetch_assoc($uRes)) {
                    $cid = (int)$uRow['user_id'];
                    $nt = "New Video Cut Ready ($version)";
                    $nm = "BlackFrame Studio uploaded '$videoTitle' ($videoType) for '{$uRow['project_title']}'.";
                    $ns = mysqli_prepare($conn, "INSERT INTO `project_notifications` (`user_id`, `project_id`, `title`, `message`, `type`) VALUES (?, ?, ?, ?, 'upload')");
                    mysqli_stmt_bind_param($ns, "iiss", $cid, $projectId, $nt, $nm);
                    mysqli_stmt_execute($ns);
                    mysqli_stmt_close($ns);
                }
                $flash = "Video cut uploaded and client notified!";
            } else {
                $flash = "Please provide either a video file or a video URL.";
                $flashType = "danger";
            }
        }

        if ($action === 'reply_feedback') {
            $fid = (int)($_POST['feedback_id'] ?? 0);
            $reply = trim($_POST['admin_reply'] ?? '');
            $fstatus = trim($_POST['feedback_status'] ?? 'Resolved');
            if ($fid > 0 && $reply !== '') {
                $st = mysqli_prepare($conn, "UPDATE `project_feedback` SET `admin_reply` = ?, `status` = ? WHERE `id` = ?");
                mysqli_stmt_bind_param($st, "ssi", $reply, $fstatus, $fid);
                mysqli_stmt_execute($st);
                mysqli_stmt_close($st);
                $flash = "Reply saved to client feedback.";
            }
        }

        if ($action === 'send_chat' && $projectId > 0) {
            $msgText = trim($_POST['message'] ?? '');
            if ($msgText !== '') {
                $st = mysqli_prepare($conn, "INSERT INTO `project_messages` (`project_id`, `sender_id`, `sender_type`, `message`) VALUES (?, ?, 'admin', ?)");
                mysqli_stmt_bind_param($st, "iis", $projectId, $admin_id, $msgText);
                mysqli_stmt_execute($st);
                mysqli_stmt_close($st);
                $flash = "Message sent to client.";
            }
        }

        if ($action === 'update_enquiry') {
            $eid = (int)($_POST['enquiry_id'] ?? 0);
            $estatus = trim($_POST['enquiry_status'] ?? 'Reviewed');
            if ($eid > 0) {
                $st = mysqli_prepare($conn, "UPDATE `contact_messages` SET `status` = ? WHERE `id` = ?");
                mysqli_stmt_bind_param($st, "si", $estatus, $eid);
                mysqli_stmt_execute($st);
                mysqli_stmt_close($st);
                $flash = "Enquiry status updated.";
            }
        }
    }
}

$activeTab = ($_GET['tab'] ?? 'orders') === 'enquiries' ? 'enquiries' : 'orders';

// Fetch client projects
$projects = [];
$pRes = mysqli_query($conn, "SELECT cp.*, u.name AS client_name, u.email AS client_email FROM `client_projects` cp LEFT JOIN `users` u ON cp.user_id = u.id ORDER BY cp.id DESC");
if ($pRes) {
    while ($row = mysqli_fetch_assoc($pRes)) $projects[] = $row;
}

$selectedId = (int)($_GET['id'] ?? ($projects[0]['id'] ?? 0));
$selectedProject = null;
foreach ($projects as $p) {
    if ((int)$p['id'] === $selectedId) { $selectedProject = $p; break; }
}

$videos = [];
$feedbacks = [];
$revisions = [];
$messages = [];
if ($selectedProject) {
    if ($r = mysqli_query($conn, "SELECT * FROM `project_videos` WHERE `project_id` = $selectedId ORDER BY id DESC")) {
        while ($row = mysqli_fetch_assoc($r)) $videos[] = $row;
    }
    if ($r = mysqli_query($conn, "SELECT * FROM `project_feedback` WHERE `project_id` = $selectedId ORDER BY id DESC")) {
        while ($row = mysqli_fetch_assoc($r)) $feedbacks[] = $row;
    }
    if ($r = mysqli_query($conn, "SELECT * FROM `project_revisions` WHERE `project_id` = $selectedId ORDER BY id DESC")) {
        while ($row = mysqli_fetch_assoc($r)) $revisions[] = $row;
    }
    if ($r = mysqli_query($conn, "SELECT * FROM `project_messages` WHERE `project_id` = $selectedId ORDER BY id ASC")) {
        while ($row = mysqli_fetch_assoc($r)) $messages[] = $row;
    }
}

$enquiries = [];
if ($r = mysqli_query($conn, "SELECT * FROM `contact_messages` ORDER BY id DESC")) {
    while ($row = mysqli_fetch_assoc($r)) $enquiries[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Client Orders &amp; Inbox | BlackFrame Studio</title>
  <script>
    (function () {
      const savedTheme = localStorage.getItem('theme') || 'dark';
      document.documentElement.setAttribute('data-bs-theme', savedTheme);
    })();
  </script>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/bootstrap.min.css">
  <link rel="stylesheet" href="assets/vendors/bootstrap-icons/bootstrap-icons.css">
  <style>
    [data-bs-theme="dark"] {
      --bg-dark: #07090e; --bg-card: rgba(18, 22, 33, 0.78); --border-glass: rgba(255, 255, 255, 0.08);
      --border-glow: rgba(99, 102, 241, 0.35); --sidebar-bg: rgba(11, 14, 22, 0.85);
      --accent-violet: #6366f1; --accent-cyan: #06b6d4; --text-heading: #f8fafc; --text-body: #94a3b8; --text-muted: #64748b;
    }
    [data-bs-theme="light"] {
      --bg-dark: #f1f5f9; --bg-card: rgba(255, 255, 255, 0.9); --border-glass: rgba(0, 0, 0, 0.08);
      --border-glow: rgba(99, 102, 241, 0.25); --sidebar-bg: rgba(255, 255, 255, 0.85);
      --accent-violet: #4f46e5; --accent-cyan: #0284c7; --text-heading: #0f172a; --text-body: #475569; --text-muted: #64748b;
    }
    body { background: var(--bg-dark) !important; color: var(--text-body); font-family: 'Plus Jakarta Sans', sans-serif; }
    .admin-shell { display: flex; min-height: 100vh; }
    .admin-sidebar { width: 280px; background: var(--sidebar-bg); border-right: 1px solid var(--border-glass); padding: 1.5rem 1rem; display: flex; flex-direction: column; }
    .brand-mark { display: flex; align-items: center; gap: 12px; text-decoration: none; padding: 0.5rem; margin-bottom: 2rem; }
    .brand-icon { width: 44px; height: 44px; background: linear-gradient(135deg, var(--accent-violet), var(--accent-cyan)); border-radius: 10px; display: flex; align-items: center; justify-content: center; color: #fff; font-size: 1.35rem; }
    .brand-title { font-weight: 800; font-size: 1.2rem; color: var(--text-heading); display: block; }
    .brand-subtitle { font-size: 0.7rem; color: var(--accent-violet); text-transform: uppercase; letter-spacing: 2px; font-weight: 700; display: block; }
    .nav-label { font-size: 0.68rem; text-transform: uppercase; letter-spacing: 1.5px; color: var(--text-muted); font-weight: 700; padding: 0 1rem; margin-bottom: 0.5rem; }
    .sidebar-nav { display: flex; flex-direction: column; gap: 4px; }
    .sidebar-nav .nav-link { display: flex; align-items: center; gap: 12px; padding: 12px 16px; color: var(--text-body); border-radius: 10px; font-weight: 600; font-size: 0.9rem; text-decoration: none; }
    .sidebar-nav .nav-link.active { color: var(--text-heading); background: linear-gradient(90deg, rgba(99, 102, 241, 0.18), rgba(99, 102, 241, 0.02)); border: 1px solid var(--border-glow); }
    .admin-main { flex: 1; display: flex; flex-direction: column; min-width: 0; }
    .admin-navbar { border-bottom: 1px solid var(--border-glass); padding: 1rem 0; }
    .glass-card { background: var(--bg-card); border: 1px solid var(--border-glass); border-radius: 18px; padding: 1.5rem; }
    .btn-glow { background: linear-gradient(135deg, var(--accent-violet), #4f46e5); color: #fff !important; border: none; border-radius: 10px; padding: 8px 18px; font-weight: 600; font-size: 0.85rem; }
    .btn-glass { background: rgba(125, 125, 125, 0.08); border: 1px solid var(--border-glass); color: var(--text-heading); border-radius: 10px; padding: 8px 16px; font-weight: 600; font-size: 0.85rem; }
  </style>
</head>
<body>
  <div class="admin-shell">
    <aside class="admin-sidebar">
      <a class="brand-mark" href="index.php">
        <span class="brand-icon"><i class="bi bi-camera-reels-fill"></i></span>
        <div><span class="brand-title">BlackFrame</span><span class="brand-subtitle">Studio</span></div>
      </a>
      <p class="nav-label">Main Menu</p>
      <nav class="sidebar-nav">
        <a class="nav-link" href="index.php"><span class="nav-icon"><i class="bi bi-grid-1x2-fill"></i></span><span>Dashboard</span></a>
        <a class="nav-link active" href="projects.php"><span class="nav-icon"><i class="bi bi-camera-video"></i></span><span>Client Orders</span></a>
        <a class="nav-link" href="services.php"><span class="nav-icon"><i class="bi bi-sliders"></i></span><span>Services</span></a>
        <a class="nav-link" href="portfolio.php"><span class="nav-icon"><i class="bi bi-collection-play"></i></span><span>Portfolio</span></a>
        <a class="nav-link" href="team.php"><span class="nav-icon"><i class="bi bi-people"></i></span><span>Team</span></a>
        <a class="nav-link" href="clients.php"><span class="nav-icon"><i class="bi bi-person-check"></i></span><span>Clients</span></a>
        <a class="nav-link" href="pricing.php"><span class="nav-icon"><i class="bi bi-cash-stack"></i></span><span>Pricing</span></a>
      </nav>
    </aside>

    <div class="admin-main">
      <nav class="navbar admin-navbar">
        <div class="container-fluid px-4">
          <div class="d-flex gap-2">
            <a href="projects.php?tab=orders" class="btn <?php echo $activeTab === 'orders' ? 'btn-glow' : 'btn-glass'; ?>">Client Orders (<?php echo count($projects); ?>)</a>
            <a href="projects.php?tab=enquiries" class="btn <?php echo $activeTab === 'enquiries' ? 'btn-glow' : 'btn-glass'; ?>">Contact &amp; Checkout Inbox (<?php echo count($enquiries); ?>)</a>
          </div>
          <div class="ms-auto d-flex align-items-center gap-3">
            <span class="fw-semibold fs-7" style="color: var(--text-heading)"><?php echo htmlspecialchars($admin_name, ENT_QUOTES, 'UTF-8'); ?></span>
            <a href="logout.php" class="btn btn-glass btn-sm text-danger">Sign Out</a>
          </div>
        </div>
      </nav>

      <main class="p-4">
        <?php if ($flash): ?>
          <div class="alert alert-<?php echo $flashType; ?> mb-4"><?php echo htmlspecialchars($flash, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>

        <?php if ($activeTab === 'enquiries'): ?>
          <div class="glass-card">
            <h4 class="fw-bold mb-3" style="color: var(--text-heading)">Website Enquiries &amp; Checkout Orders</h4>
            <div class="table-responsive">
              <table class="table align-middle">
                <thead><tr><th>Client</th><th>Service</th><th>Message / Details</th><th>Budget</th><th>Status</th><th>Update</th></tr></thead>
                <tbody>
                  <?php if (empty($enquiries)): ?>
                    <tr><td colspan="6" class="text-center py-4 text-muted">No enquiries received yet.</td></tr>
                  <?php else: foreach ($enquiries as $eq): ?>
                    <tr>
                      <td>
                        <strong style="color: var(--text-heading)"><?php echo htmlspecialchars($eq['name'], ENT_QUOTES, 'UTF-8'); ?></strong>
                        <div class="small text-muted"><?php echo htmlspecialchars($eq['email'], ENT_QUOTES, 'UTF-8'); ?></div>
                        <?php if (!empty($eq['phone'])): ?><div class="small text-muted"><?php echo htmlspecialchars($eq['phone'], ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
                      </td>
                      <td><?php echo htmlspecialchars($eq['service'], ENT_QUOTES, 'UTF-8'); ?></td>
                      <td style="max-width:340px;"><div class="small"><?php echo nl2br(htmlspecialchars($eq['message'], ENT_QUOTES, 'UTF-8')); ?></div></td>
                      <td><?php echo htmlspecialchars($eq['budget'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                      <td><span class="badge bg-primary"><?php echo htmlspecialchars($eq['status'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                      <td>
                        <form method="POST" class="d-flex gap-1">
                          <?php echo bf_csrf_input(); ?>
                          <input type="hidden" name="action" value="update_enquiry">
                          <input type="hidden" name="enquiry_id" value="<?php echo (int)$eq['id']; ?>">
                          <select name="enquiry_status" class="form-select form-select-sm">
                            <?php foreach (['New', 'Reviewed', 'Replied', 'Closed'] as $st): ?>
                              <option value="<?php echo $st; ?>" <?php echo $eq['status'] === $st ? 'selected' : ''; ?>><?php echo $st; ?></option>
                            <?php endforeach; ?>
                          </select>
                          <button class="btn btn-glow btn-sm" type="submit">Save</button>
                        </form>
                      </td>
                    </tr>
                  <?php endforeach; endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        <?php else: ?>
          <div class="row g-4">
            <div class="col-lg-4">
              <div class="glass-card">
                <h5 class="fw-bold mb-3" style="color: var(--text-heading)">Client Projects</h5>
                <?php if (empty($projects)): ?>
                  <p class="text-muted small">No client projects booked yet. Clients can book from Start Project or Pricing.</p>
                <?php else: foreach ($projects as $p): ?>
                  <a href="projects.php?id=<?php echo (int)$p['id']; ?>" class="d-block p-3 mb-2 rounded text-decoration-none border <?php echo ((int)$p['id'] === $selectedId) ? 'border-primary bg-primary bg-opacity-10' : 'border-secondary border-opacity-25'; ?>">
                    <div class="d-flex justify-content-between">
                      <strong style="color: var(--text-heading)"><?php echo htmlspecialchars($p['project_title'], ENT_QUOTES, 'UTF-8'); ?></strong>
                      <span class="badge bg-secondary"><?php echo htmlspecialchars($p['status'], ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                    <small class="text-muted d-block"><?php echo htmlspecialchars($p['client_name'] ?? 'Client', ENT_QUOTES, 'UTF-8'); ?> • <?php echo (int)$p['progress']; ?>%</small>
                  </a>
                <?php endforeach; endif; ?>
              </div>
            </div>

            <div class="col-lg-8">
              <?php if ($selectedProject): ?>
                <div class="glass-card mb-4">
                  <h4 class="fw-bold mb-1" style="color: var(--text-heading)"><?php echo htmlspecialchars($selectedProject['project_title'], ENT_QUOTES, 'UTF-8'); ?></h4>
                  <p class="text-muted small mb-3">Client: <?php echo htmlspecialchars($selectedProject['client_name'] . ' (' . $selectedProject['client_email'] . ')', ENT_QUOTES, 'UTF-8'); ?> • Service: <?php echo htmlspecialchars($selectedProject['service'], ENT_QUOTES, 'UTF-8'); ?></p>
                  <p class="small p-3 rounded border border-secondary border-opacity-25"><?php echo nl2br(htmlspecialchars($selectedProject['description'] ?? '', ENT_QUOTES, 'UTF-8')); ?></p>

                  <form method="POST" class="row g-2 align-items-end">
                    <?php echo bf_csrf_input(); ?>
                    <input type="hidden" name="action" value="update_project">
                    <input type="hidden" name="project_id" value="<?php echo (int)$selectedProject['id']; ?>">
                    <div class="col-md-5">
                      <label class="form-label small">Status</label>
                      <select name="status" class="form-select">
                        <?php foreach (['Pending', 'In Progress', 'Review', 'Revision Requested', 'Completed', 'Delivered'] as $st): ?>
                          <option value="<?php echo $st; ?>" <?php echo $selectedProject['status'] === $st ? 'selected' : ''; ?>><?php echo $st; ?></option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                    <div class="col-md-4">
                      <label class="form-label small">Progress (%)</label>
                      <input type="number" name="progress" min="0" max="100" class="form-control" value="<?php echo (int)$selectedProject['progress']; ?>">
                    </div>
                    <div class="col-md-3">
                      <button type="submit" class="btn btn-glow w-100">Update Status</button>
                    </div>
                  </form>
                </div>

                <div class="glass-card mb-4">
                  <h5 class="fw-bold mb-3" style="color: var(--text-heading)">Deliver Draft / Final Video to Client</h5>
                  <form method="POST" enctype="multipart/form-data" class="row g-3">
                    <?php echo bf_csrf_input(); ?>
                    <input type="hidden" name="action" value="upload_video">
                    <input type="hidden" name="project_id" value="<?php echo (int)$selectedProject['id']; ?>">
                    <div class="col-md-5"><input type="text" name="video_title" class="form-control" placeholder="Video Title (e.g. First Draft Cut)" required></div>
                    <div class="col-md-3">
                      <select name="video_type" class="form-select">
                        <option value="Draft">Draft Preview</option>
                        <option value="Final">Final Delivery</option>
                      </select>
                    </div>
                    <div class="col-md-4"><input type="text" name="version" class="form-control" value="V1" placeholder="Version (e.g. V1)"></div>
                    <div class="col-md-6"><label class="form-label small">Upload MP4/WebM</label><input type="file" name="video_file" class="form-control" accept="video/*"></div>
                    <div class="col-md-6"><label class="form-label small">Or Stream URL</label><input type="url" name="video_url" class="form-control" placeholder="https://..."></div>
                    <div class="col-12"><button type="submit" class="btn btn-glow">Upload &amp; Notify Client</button></div>
                  </form>
                  <?php if (!empty($videos)): ?>
                    <hr class="opacity-25 my-3">
                    <ul class="list-unstyled mb-0 small">
                      <?php foreach ($videos as $v): ?>
                        <li class="mb-1"><strong><?php echo htmlspecialchars($v['version'] . ' — ' . $v['video_title'], ENT_QUOTES, 'UTF-8'); ?></strong> (<?php echo htmlspecialchars($v['video_type'], ENT_QUOTES, 'UTF-8'); ?>)</li>
                      <?php endforeach; ?>
                    </ul>
                  <?php endif; ?>
                </div>

                <div class="row g-4">
                  <div class="col-md-6">
                    <div class="glass-card h-100">
                      <h6 class="fw-bold mb-3" style="color: var(--text-heading)">Feedback &amp; Revisions</h6>
                      <?php if (empty($feedbacks) && empty($revisions)): ?><p class="text-muted small">No feedback or revision requests yet.</p><?php endif; ?>
                      <?php foreach ($revisions as $rev): ?>
                        <div class="p-2 mb-2 rounded border border-warning border-opacity-50 small">
                          <strong class="text-warning">Revision Request:</strong> <?php echo htmlspecialchars($rev['revision_request'], ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                      <?php endforeach; ?>
                      <?php foreach ($feedbacks as $fb): ?>
                        <div class="p-2 mb-2 rounded border border-secondary border-opacity-25 small">
                          <div><strong>[<?php echo htmlspecialchars($fb['timestamp'], ENT_QUOTES, 'UTF-8'); ?>]</strong> <?php echo htmlspecialchars($fb['feedback'], ENT_QUOTES, 'UTF-8'); ?></div>
                          <form method="POST" class="mt-2 d-flex gap-1">
                            <?php echo bf_csrf_input(); ?>
                            <input type="hidden" name="action" value="reply_feedback">
                            <input type="hidden" name="feedback_id" value="<?php echo (int)$fb['id']; ?>">
                            <input type="text" name="admin_reply" class="form-control form-control-sm" value="<?php echo htmlspecialchars($fb['admin_reply'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="Reply...">
                            <button class="btn btn-glow btn-sm" type="submit">Reply</button>
                          </form>
                        </div>
                      <?php endforeach; ?>
                    </div>
                  </div>
                  <div class="col-md-6">
                    <div class="glass-card h-100">
                      <h6 class="fw-bold mb-3" style="color: var(--text-heading)">Client Chat</h6>
                      <div class="mb-3" style="max-height:220px; overflow-y:auto;">
                        <?php if (empty($messages)): ?><p class="text-muted small">No messages yet.</p><?php endif; ?>
                        <?php foreach ($messages as $m): ?>
                          <div class="p-2 mb-2 rounded small <?php echo $m['sender_type'] === 'admin' ? 'bg-primary bg-opacity-25' : 'bg-secondary bg-opacity-25'; ?>">
                            <strong><?php echo $m['sender_type'] === 'admin' ? 'Studio' : 'Client'; ?>:</strong>
                            <?php echo htmlspecialchars($m['message'], ENT_QUOTES, 'UTF-8'); ?>
                          </div>
                        <?php endforeach; ?>
                      </div>
                      <form method="POST" class="d-flex gap-2">
                        <?php echo bf_csrf_input(); ?>
                        <input type="hidden" name="action" value="send_chat">
                        <input type="hidden" name="project_id" value="<?php echo (int)$selectedProject['id']; ?>">
                        <input type="text" name="message" class="form-control form-control-sm" placeholder="Reply to client..." required>
                        <button type="submit" class="btn btn-glow btn-sm">Send</button>
                      </form>
                    </div>
                  </div>
                </div>
              <?php else: ?>
                <div class="glass-card text-center py-5 text-muted">Select a client project on the left to manage deliveries, feedback, and chat.</div>
              <?php endif; ?>
            </div>
          </div>
        <?php endif; ?>
      </main>
    </div>
  </div>
  <script src="assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
