<?php
/**
 * BLACKFRAME STUDIO — ULTRA-PREMIUM CLIENT VIDEO PORTAL
 * Architecture: PHP 8.2+, PDO, Prepared Statements, Bootstrap 5, GSAP, AJAX
 */

// 1. Database Configuration & Strict Client Authentication (Shared Config)
require_once __DIR__ . '/../config/db.php';
$dbConnected = isset($pdo);
bf_require_client_login('video.php');

$user_id = (int)$_SESSION['user_id'];

// Automatically create missing client portal tables if database is connected
if ($dbConnected) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL DEFAULT 'Valued Client',
            email VARCHAR(255) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            role VARCHAR(50) DEFAULT 'client',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $pdo->exec("CREATE TABLE IF NOT EXISTS client_projects (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            client_id INT DEFAULT NULL,
            booking_id INT DEFAULT NULL,
            project_title VARCHAR(255) NOT NULL,
            service VARCHAR(100) NOT NULL,
            description TEXT,
            status VARCHAR(50) DEFAULT 'Pending',
            progress INT DEFAULT 0,
            deadline DATE DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $pdo->exec("CREATE TABLE IF NOT EXISTS project_videos (
            id INT AUTO_INCREMENT PRIMARY KEY,
            project_id INT NOT NULL,
            video_title VARCHAR(255) NOT NULL,
            video_type VARCHAR(50) DEFAULT 'Draft',
            video_file VARCHAR(500) DEFAULT NULL,
            video_url VARCHAR(500) DEFAULT NULL,
            version VARCHAR(50) DEFAULT 'V1',
            is_final TINYINT(1) DEFAULT 0,
            is_preview TINYINT(1) DEFAULT 0,
            uploaded_by VARCHAR(50) DEFAULT 'admin',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $pdo->exec("CREATE TABLE IF NOT EXISTS project_feedback (
            id INT AUTO_INCREMENT PRIMARY KEY,
            project_id INT NOT NULL,
            video_id INT DEFAULT NULL,
            user_id INT NOT NULL,
            feedback TEXT NOT NULL,
            timestamp VARCHAR(20) DEFAULT '00:00',
            rating INT DEFAULT 5,
            status VARCHAR(50) DEFAULT 'Open',
            admin_reply TEXT DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $pdo->exec("CREATE TABLE IF NOT EXISTS project_messages (
            id INT AUTO_INCREMENT PRIMARY KEY,
            project_id INT NOT NULL,
            sender_id INT NOT NULL,
            sender_type ENUM('client','admin') NOT NULL,
            message TEXT NOT NULL,
            attachment VARCHAR(500) DEFAULT NULL,
            is_read TINYINT(1) DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $pdo->exec("CREATE TABLE IF NOT EXISTS project_notifications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            project_id INT DEFAULT NULL,
            title VARCHAR(255) NOT NULL,
            message TEXT NOT NULL,
            type VARCHAR(50) NOT NULL,
            is_read TINYINT(1) DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $pdo->exec("CREATE TABLE IF NOT EXISTS project_revisions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            project_id INT NOT NULL,
            video_id INT DEFAULT NULL,
            user_id INT NOT NULL,
            revision_request TEXT NOT NULL,
            revision_status VARCHAR(50) DEFAULT 'Requested',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $pdo->exec("CREATE TABLE IF NOT EXISTS project_likes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            project_id INT NOT NULL,
            video_id INT DEFAULT NULL,
            user_id INT NOT NULL,
            action VARCHAR(50) DEFAULT 'Like',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    } catch (Exception $e) {
        // Handle table creation exception silently
    }
}

// ==========================================
// 3. HELPER FUNCTIONS
// ==========================================
function escape($string) {
    return htmlspecialchars((string)$string, ENT_QUOTES, 'UTF-8');
}

// ==========================================
// 4. HANDLE AJAX ACTIONS
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    if (!bf_verify_csrf($_POST['csrf_token'] ?? '')) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid CSRF token.']);
        exit;
    }

    $action = $_POST['action'];
    $project_id = filter_var($_POST['project_id'] ?? 0, FILTER_SANITIZE_NUMBER_INT);

    // IDOR Verification
    $stmtVerify = $pdo->prepare("SELECT id FROM client_projects WHERE id = ? AND user_id = ?");
    $stmtVerify->execute([$project_id, $user_id]);
    if (!$stmtVerify->fetch() && $project_id > 0) {
        echo json_encode(['status' => 'error', 'message' => 'Unauthorized access to project.']);
        exit;
    }

    if ($action === 'like_video') {
        $video_id = filter_var($_POST['video_id'] ?? 0, FILTER_SANITIZE_NUMBER_INT);
        $like_action = $_POST['like_action'] ?? 'Like';
        
        $stmtCheck = $pdo->prepare("SELECT id FROM project_likes WHERE project_id = ? AND video_id = ? AND user_id = ?");
        $stmtCheck->execute([$project_id, $video_id, $user_id]);
        if ($row = $stmtCheck->fetch()) {
            $stmtDel = $pdo->prepare("DELETE FROM project_likes WHERE id = ?");
            $stmtDel->execute([$row['id']]);
            echo json_encode(['status' => 'success', 'state' => 'unliked']);
        } else {
            $stmtIns = $pdo->prepare("INSERT INTO project_likes (project_id, video_id, user_id, action) VALUES (?, ?, ?, ?)");
            $stmtIns->execute([$project_id, $video_id, $user_id, $like_action]);
            echo json_encode(['status' => 'success', 'state' => 'liked']);
        }
        exit;
    }

    if ($action === 'approve_video') {
        $video_id = filter_var($_POST['video_id'] ?? 0, FILTER_SANITIZE_NUMBER_INT);
        
        $stmtDel = $pdo->prepare("DELETE FROM project_likes WHERE project_id = ? AND video_id = ? AND user_id = ? AND action = 'Approved'");
        $stmtDel->execute([$project_id, $video_id, $user_id]);

        $stmtIns = $pdo->prepare("INSERT INTO project_likes (project_id, video_id, user_id, action) VALUES (?, ?, ?, 'Approved')");
        $stmtIns->execute([$project_id, $video_id, $user_id]);

        $stmtUp = $pdo->prepare("UPDATE client_projects SET status = 'Review', updated_at = NOW() WHERE id = ?");
        $stmtUp->execute([$project_id]);

        $stmtNotif = $pdo->prepare("INSERT INTO project_notifications (user_id, project_id, title, message, type) VALUES (?, ?, ?, ?, ?)");
        $stmtNotif->execute([$user_id, $project_id, 'Video Approved', 'Client approved video version for project #' . $project_id, 'approval_received']);

        echo json_encode(['status' => 'success', 'message' => 'Video approved successfully.']);
        exit;
    }

    if ($action === 'request_revision') {
        $video_id = filter_var($_POST['video_id'] ?? 0, FILTER_SANITIZE_NUMBER_INT);
        $revision_request = trim($_POST['revision_request'] ?? '');

        if (!empty($revision_request)) {
            $stmtRev = $pdo->prepare("INSERT INTO project_revisions (project_id, video_id, user_id, revision_request, revision_status) VALUES (?, ?, ?, ?, 'Requested')");
            $stmtRev->execute([$project_id, $video_id, $user_id, $revision_request]);

            $stmtUp = $pdo->prepare("UPDATE client_projects SET status = 'Revision Requested', updated_at = NOW() WHERE id = ?");
            $stmtUp->execute([$project_id]);

            $stmtNotif = $pdo->prepare("INSERT INTO project_notifications (user_id, project_id, title, message, type) VALUES (?, ?, ?, ?, ?)");
            $stmtNotif->execute([$user_id, $project_id, 'Revision Requested', 'New revision requested for project #' . $project_id, 'revision_updated']);

            echo json_encode(['status' => 'success', 'message' => 'Revision requested successfully.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Revision description cannot be empty.']);
        }
        exit;
    }

    if ($action === 'add_feedback') {
        $video_id = filter_var($_POST['video_id'] ?? 0, FILTER_SANITIZE_NUMBER_INT);
        $timestamp = trim($_POST['timestamp'] ?? '00:00');
        $feedback = trim($_POST['feedback'] ?? '');

        if (!empty($feedback)) {
            $stmtFb = $pdo->prepare("INSERT INTO project_feedback (project_id, video_id, user_id, feedback, timestamp, status) VALUES (?, ?, ?, ?, ?, 'Open')");
            $stmtFb->execute([$project_id, $video_id, $user_id, $feedback, $timestamp]);

            $stmtNotif = $pdo->prepare("INSERT INTO project_notifications (user_id, project_id, title, message, type) VALUES (?, ?, ?, ?, ?)");
            $stmtNotif->execute([$user_id, $project_id, 'New Feedback', 'Timestamp feedback received at ' . $timestamp, 'feedback_received']);

            echo json_encode(['status' => 'success', 'message' => 'Feedback submitted successfully.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Feedback message cannot be empty.']);
        }
        exit;
    }

    if ($action === 'send_message') {
        $message = trim($_POST['message'] ?? '');
        $attachmentPath = null;

        if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
            $fileTmp = $_FILES['attachment']['tmp_name'];
            $fileName = $_FILES['attachment']['name'];
            $fileSize = $_FILES['attachment']['size'];
            $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

            $allowedExts = ['jpg', 'jpeg', 'png', 'pdf', 'zip'];
            if (in_array($fileExt, $allowedExts) && $fileSize <= 10 * 1024 * 1024) {
                $newFileName = uniqid('chat_', true) . '.' . $fileExt;
                $uploadDir = __DIR__ . '/uploads/chat/';
                if (!is_dir($uploadDir)) { mkdir($uploadDir, 0755, true); }
                if (move_uploaded_file($fileTmp, $uploadDir . $newFileName)) {
                    $attachmentPath = 'uploads/chat/' . $newFileName;
                }
            }
        }

        if (!empty($message) || $attachmentPath) {
            $stmtMsg = $pdo->prepare("INSERT INTO project_messages (project_id, sender_id, sender_type, message, attachment) VALUES (?, ?, 'client', ?, ?)");
            $stmtMsg->execute([$project_id, $user_id, $message, $attachmentPath]);
            echo json_encode(['status' => 'success', 'message' => 'Message sent successfully.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Message cannot be empty.']);
        }
        exit;
    }

    if ($action === 'mark_notification_read') {
        $notif_id = filter_var($_POST['notification_id'] ?? 0, FILTER_SANITIZE_NUMBER_INT);
        $stmtUp = $pdo->prepare("UPDATE project_notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
        $stmtUp->execute([$notif_id, $user_id]);
        echo json_encode(['status' => 'success']);
        exit;
    }
}

// ==========================================
// 5. FETCH DASHBOARD DATA
// ==========================================
$client_name = "Valued Client";
$client_email = "";
if ($dbConnected) {
    try {
        $stmtUser = $pdo->prepare("SELECT name, email FROM users WHERE id = ?");
        $stmtUser->execute([$user_id]);
        if ($usr = $stmtUser->fetch()) {
            $client_name = $usr['name'];
            $client_email = $usr['email'];
        }
    } catch (Exception $e) {}
}

$projects = [];
$completed_count = 0;
$pending_count = 0;
$total_videos_count = 0;
$feedback_waiting_count = 0;
$notifications = [];

if ($dbConnected) {
    try {
        $stmtProj = $pdo->prepare("SELECT * FROM client_projects WHERE user_id = ? ORDER BY id DESC");
        $stmtProj->execute([$user_id]);
        $projects = $stmtProj->fetchAll();

        foreach ($projects as $p) {
            $status = strtolower($p['status']);
            if (strpos($status, 'complet') !== false || strpos($status, 'deliver') !== false) {
                $completed_count++;
            } else {
                $pending_count++;
            }
        }

        if (!empty($projects)) {
            $projIds = array_column($projects, 'id');
            $placeholders = implode(',', array_fill(0, count($projIds), '?'));
            
            $stmtVids = $pdo->prepare("SELECT COUNT(*) as cnt FROM project_videos WHERE project_id IN ($placeholders)");
            $stmtVids->execute($projIds);
            $vRes = $stmtVids->fetch();
            $total_videos_count = $vRes['cnt'] ?? 0;

            $stmtFb = $pdo->prepare("SELECT COUNT(*) as cnt FROM project_feedback WHERE project_id IN ($placeholders) AND status = 'Open'");
            $stmtFb->execute($projIds);
            $fbRes = $stmtFb->fetch();
            $feedback_waiting_count = $fbRes['cnt'] ?? 0;
        }

        $stmtNotif = $pdo->prepare("SELECT * FROM project_notifications WHERE user_id = ? ORDER BY id DESC LIMIT 10");
        $stmtNotif->execute([$user_id]);
        $notifications = $stmtNotif->fetchAll();

    } catch (Exception $e) {}
}

$default_project_id = !empty($projects) ? $projects[0]['id'] : 0;
$selected_project_id = filter_var($_GET['id'] ?? $default_project_id, FILTER_SANITIZE_NUMBER_INT);
$selected_project = null;
$project_videos = [];
$project_feedback = [];
$project_messages = [];
$project_revisions = [];
$project_likes = [];

if ($dbConnected && $selected_project_id > 0) {
    $stmtSel = $pdo->prepare("SELECT * FROM client_projects WHERE id = ? AND user_id = ?");
    $stmtSel->execute([$selected_project_id, $user_id]);
    $selected_project = $stmtSel->fetch();

    if ($selected_project) {
        $stmtVid = $pdo->prepare("SELECT * FROM project_videos WHERE project_id = ? ORDER BY id DESC");
        $stmtVid->execute([$selected_project_id]);
        $project_videos = $stmtVid->fetchAll();

        $stmtFbk = $pdo->prepare("SELECT f.*, u.name as user_name FROM project_feedback f LEFT JOIN users u ON f.user_id = u.id WHERE f.project_id = ? ORDER BY f.id DESC");
        $stmtFbk->execute([$selected_project_id]);
        $project_feedback = $stmtFbk->fetchAll();

        $stmtMsg = $pdo->prepare("SELECT * FROM project_messages WHERE project_id = ? ORDER BY id ASC");
        $stmtMsg->execute([$selected_project_id]);
        $project_messages = $stmtMsg->fetchAll();

        $stmtRev = $pdo->prepare("SELECT * FROM project_revisions WHERE project_id = ? ORDER BY id DESC");
        $stmtRev->execute([$selected_project_id]);
        $project_revisions = $stmtRev->fetchAll();

        $stmtLk = $pdo->prepare("SELECT * FROM project_likes WHERE project_id = ? AND user_id = ?");
        $stmtLk->execute([$selected_project_id, $user_id]);
        $project_likes = $stmtLk->fetchAll();
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Videos — BlackFrame Studio</title>
    <meta name="description" content="Your personal client portal to view and review videos.">
    <meta name="theme-color" content="#050505">
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- External CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

    <!-- Merged Core CSS Architecture -->
    <style>
        :root {
            --bg-primary: #050505;
            --bg-secondary: #0B0B0B;
            --bg-tertiary: #111111;
            --accent: #FF6B00;
            --accent-glow: rgba(255, 107, 0, 0.15);
            --border-color: rgba(255, 255, 255, 0.15);
            --font-heading: 'Space Grotesk', sans-serif;
            --font-body: 'Inter', sans-serif;
        }

        /* Base & Reset - FORCING SOLID WHITE FONTS */
        * { -webkit-text-stroke: 0 !important; }
        
        body, html {
            margin: 0; padding: 0; background-color: var(--bg-primary);
            color: #FFFFFF !important; font-family: var(--font-body);
            font-weight: 600; overflow-x: hidden; scroll-behavior: smooth;
        }
        ::selection { background: var(--accent); color: var(--bg-primary); }
        a { color: #FFFFFF !important; text-decoration: none; transition: 0.3s ease; font-weight: 700 !important; opacity: 1 !important; }
        a:hover { color: var(--accent) !important; }
        
        h1, h2, h3, h4, h5, h6, .font-heading { font-family: var(--font-heading); text-transform: uppercase; font-weight: 800 !important; color: #FFFFFF !important; }
        p, span, div, label, li { color: #FFFFFF !important; font-weight: 700; opacity: 1 !important; }

        .text-accent, .text-accent * { color: var(--accent) !important; font-weight: 800 !important; }
        .text-success, .text-success * { color: #28a745 !important; font-weight: 800 !important; }
        .text-warning, .text-warning * { color: #ffc107 !important; font-weight: 800 !important; }
        .text-info, .text-info * { color: #17a2b8 !important; font-weight: 800 !important; }
        .text-danger, .text-danger * { color: #dc3545 !important; font-weight: 800 !important; }
        
        .text-muted, .text-secondary, .text-subdued { color: #FFFFFF !important; opacity: 0.85 !important; font-weight: 700 !important; }
        
        .eyebrow { font-size: 0.85rem; letter-spacing: 0.2em; text-transform: uppercase; color: #FFFFFF !important; font-weight: 800 !important; opacity: 0.9 !important; }
        .display-huge { font-size: clamp(3rem, 10vw, 8rem); font-weight: 800 !important; line-height: 0.9; letter-spacing: -0.02em; color: #FFFFFF !important; }
        .display-section { font-size: clamp(2.5rem, 6vw, 5rem); font-weight: 800 !important; line-height: 1; color: #FFFFFF !important; }

        /* Custom Cursor */
        @media (pointer: fine) {
            body { cursor: none; }
            #custom-cursor {
                position: fixed; top: 0; left: 0; width: 12px; height: 12px;
                background: #FFFFFF; border-radius: 50%;
                pointer-events: none; z-index: 999999;
                transform: translate(-50%, -50%); transition: width 0.3s, height 0.3s, background 0.3s, mix-blend-mode 0.3s;
                mix-blend-mode: difference; display: flex; align-items: center; justify-content: center;
                font-family: var(--font-heading); font-size: 10px; font-weight: 700; color: var(--bg-primary) !important; text-transform: uppercase;
            }
            #custom-cursor.active { width: 80px; height: 80px; mix-blend-mode: normal; background: var(--accent); }
            #custom-cursor::after { content: attr(data-text); opacity: 0; transition: opacity 0.3s; }
            #custom-cursor.active::after { opacity: 1 !important; }
        }

        /* Preloader */
        #preloader {
            position: fixed; inset: 0; background: var(--bg-primary); z-index: 100000;
            display: flex; flex-direction: column; align-items: center; justify-content: center;
        }
        .loader-text { font-family: var(--font-heading); font-size: 2.5rem; font-weight: 800; letter-spacing: 0.1em; overflow: hidden; text-align: center; color: #FFFFFF; }
        .loader-text span { display: inline-block; transform: translateY(100%); }

        /* Navbar */
        .bf-nav {
            position: fixed; top: 0; width: 100%; z-index: 1000; padding: 1.2rem 0;
            background: rgba(5, 5, 5, 0.9); backdrop-filter: blur(12px); border-bottom: 1px solid var(--border-color);
            transition: all 0.4s ease;
        }
        .nav-logo { font-family: var(--font-heading); font-weight: 800 !important; font-size: 1.25rem; line-height: 1.1; letter-spacing: 0.05em; color: #FFFFFF !important; }
        .nav-links a { font-size: 0.85rem; font-weight: 800 !important; letter-spacing: 0.1em; margin: 0 1.2rem; position: relative; color: #FFFFFF !important; opacity: 0.95; transition: all 0.3s ease; }
        .nav-links a::after {
            content: ''; position: absolute; bottom: -4px; left: 0; width: 0; height: 2px;
            background: var(--accent); transition: width 0.3s ease;
        }
        .nav-links a:hover::after, .nav-links a.active::after { width: 100%; }
        .nav-links a:hover, .nav-links a.active { color: var(--accent) !important; opacity: 1; }
        
        /* Premium Dropdown Customization */
        .dropdown-menu-dark {
            background-color: var(--bg-tertiary) !important;
            border: 1px solid var(--border-color) !important;
            border-radius: 8px;
            padding: 1rem 0;
            box-shadow: 0 15px 35px rgba(0,0,0,0.8);
        }
        .dropdown-item {
            padding: 0.7rem 1.5rem !important;
            font-family: var(--font-heading);
            font-weight: 800 !important;
            font-size: 0.85rem;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: #FFFFFF !important;
            transition: all 0.3s ease;
        }
        .dropdown-item i { font-size: 1.1rem; vertical-align: middle; transition: 0.3s; color: var(--text-light) !important; opacity: 0.7 !important; }
        .dropdown-item:hover {
            background-color: var(--bg-secondary) !important;
            color: var(--accent) !important;
            transform: translateX(5px);
        }
        .dropdown-item:hover i { color: var(--accent) !important; opacity: 1 !important; }
        .dropdown-divider { border-top-color: var(--border-color) !important; margin: 0.5rem 0; }

        /* Mobile Menu */
        #mobile-menu {
            position: fixed; inset: 0; background: var(--bg-primary); z-index: 999;
            display: flex; flex-direction: column; justify-content: center; padding: 2rem;
            clip-path: circle(0% at 100% 0%); transition: clip-path 0.6s cubic-bezier(0.85, 0, 0.15, 1);
        }
        #mobile-menu.open { clip-path: circle(150% at 100% 0%); pointer-events: auto; }
        .mobile-link { font-family: var(--font-heading); font-size: 2.8rem; font-weight: 800 !important; text-transform: uppercase; margin-bottom: 1rem; opacity: 0; transform: translateY(20px); transition: all 0.4s ease; color: #FFFFFF !important; }
        #mobile-menu.open .mobile-link { opacity: 1 !important; transform: translateY(0); }

        /* Buttons */
        .btn-premium {
            background: var(--bg-secondary); color: #FFFFFF !important; border: 1px solid var(--border-color);
            padding: 0.75rem 2rem; border-radius: 50px; font-family: var(--font-heading); font-weight: 800 !important;
            letter-spacing: 0.1em; position: relative; overflow: hidden; display: inline-flex; align-items: center; gap: 0.5rem; text-transform: uppercase; cursor: pointer; transition: 0.3s ease;
        }
        .btn-premium::before {
            content: ''; position: absolute; top: 0; left: 0; width: 100%; height: 100%;
            background: var(--accent); transform: scaleX(0); transform-origin: right; transition: transform 0.4s ease; z-index: -1;
        }
        .btn-premium:hover { color: var(--bg-primary) !important; border-color: var(--accent); }
        .btn-premium:hover::before { transform: scaleX(1); transform-origin: left; }
        .btn-accent, .btn-accent * { background: var(--accent) !important; color: var(--bg-primary) !important; border: none !important; font-weight: 800 !important; }
        
        .section-padding { padding: 8rem 0; }
        .section-label { display: flex; align-items: center; gap: 1rem; margin-bottom: 2rem; font-family: var(--font-heading); font-size: 0.85rem; color: #FFFFFF !important; font-weight: 800 !important; letter-spacing: 0.15em; opacity: 0.9 !important; }
        .section-label::before { content: ''; width: 30px; height: 2px; background: var(--accent); }

        /* Portal Specific Elements */
        .status-card { background: var(--bg-secondary); border: 1px solid var(--border-color); border-radius: 8px; padding: 2rem; transition: 0.3s ease; height: 100%; }
        .status-card:hover { border-color: var(--accent); transform: translateY(-4px); }

        .project-card { background: var(--bg-secondary); border: 1px solid var(--border-color); border-radius: 8px; overflow: hidden; transition: 0.3s ease; }
        .project-card:hover { border-color: var(--accent); transform: translateY(-4px); }
        .project-thumb { position: relative; aspect-ratio: 16/9; overflow: hidden; background: var(--bg-tertiary); }
        .project-thumb img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.6s ease; filter: brightness(0.8); }
        .project-card:hover .project-thumb img { transform: scale(1.05); filter: brightness(1); }

        .video-wrapper { background: #000; border-radius: 8px; overflow: hidden; border: 1px solid var(--border-color); }
        .chat-box { height: 350px; overflow-y: auto; background: var(--bg-tertiary); border: 1px solid var(--border-color); border-radius: 8px; padding: 1.5rem; }
        .chat-bubble { max-width: 75%; padding: 0.75rem 1rem; border-radius: 8px; margin-bottom: 1rem; font-size: 0.9rem; font-weight: 800 !important; color: #FFFFFF !important; }
        .chat-bubble.client { background: rgba(255,107,0,0.15); border: 1px solid var(--accent); margin-left: auto; }
        .chat-bubble.admin { background: var(--bg-secondary); border: 1px solid var(--border-color); margin-right: auto; }

        .filter-tab { background: var(--bg-secondary); border: 1px solid var(--border-color); color: #FFFFFF !important; padding: 0.6rem 1.4rem; border-radius: 50px; font-family: var(--font-heading); font-size: 0.85rem; font-weight: 800 !important; letter-spacing: 0.1em; cursor: pointer; transition: 0.3s; }
        .filter-tab.active, .filter-tab:hover { background: var(--accent) !important; color: var(--bg-primary) !important; border-color: var(--accent); }

        .timeline-track { display: flex; justify-content: space-between; position: relative; margin: 2rem 0; }
        .timeline-step { text-align: center; flex: 1; position: relative; }
        .timeline-dot { width: 16px; height: 16px; border-radius: 50%; background: var(--bg-secondary); margin: 0 auto 0.5rem auto; border: 2px solid #FFFFFF; position: relative; z-index: 2; }
        .timeline-step.completed .timeline-dot { background: var(--accent); border-color: var(--accent); box-shadow: 0 0 10px var(--accent); }
        .timeline-step.current .timeline-dot { background: #fff; border-color: #fff; box-shadow: 0 0 15px #fff; }

        .form-control, .form-control:focus { background-color: var(--bg-secondary) !important; color: #FFFFFF !important; font-weight: 800 !important; border-color: var(--border-color) !important; opacity: 1 !important; }
        .form-control::placeholder { color: #FFFFFF !important; font-weight: 800 !important; opacity: 1 !important; }
        
        .modal-content { background-color: var(--bg-tertiary); border: 1px solid var(--border-color); color: #FFFFFF !important; }
        
        /* Footer */
        .footer { background: var(--bg-secondary); border-top: 1px solid var(--border-color); padding: 4rem 0 2rem 0; }
        .footer-logo { font-size: clamp(3.5rem, 12vw, 11rem); font-family: var(--font-heading); font-weight: 800 !important; line-height: 0.8; letter-spacing: -0.02em; opacity: 0.05 !important; text-align: center; margin-bottom: 3rem; user-select: none; color: #FFFFFF !important; }
        
        .magnetic { display: inline-block; }
    </style>
</head>
<body>

    <!-- Preloader -->
    <div id="preloader">
        <div class="loader-text">
            <span class="l-t1 text-light">BLACKFRAME</span><br>
            <span class="l-t2 text-accent" style="font-size: 0.5em;">STUDIO PORTAL</span>
        </div>
    </div>

    <!-- Custom Cursor -->
    <div id="custom-cursor"></div>

    <!-- Navbar (Exact match from index.php) -->
    <?php include __DIR__ . '/includes/navbar.php'; ?>
    <!-- Mobile Menu (Exact match from index.php) -->
    <div id="mobile-menu">
        <div class="container">
            <div class="d-flex justify-content-end mb-5">
                <button class="btn text-light fs-1" id="menu-close" style="border:none; background:none;">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
            <nav class="d-flex flex-column gap-3">
                <a href="index.php" class="mobile-link">Home</a>
                <a href="services.php" class="mobile-link">Services</a>
                <a href="work.php" class="mobile-link">Work</a>
                <a href="team.php" class="mobile-link">Team</a>
                <a href="pricing.php" class="mobile-link">Pricing</a>
                <a href="video.php" class="mobile-link text-accent">Your Video</a>
                <a href="contact.php" class="mobile-link">Contact</a>
                
                <hr class="border-secondary my-3 w-50">
                <a href="#" data-bs-toggle="modal" data-bs-target="#profileModal" class="mobile-link" style="font-size: 1.5rem;"><i class="bi bi-person me-2 text-accent"></i> My Profile</a>
                <a href="logout.php" class="mobile-link text-danger" style="font-size: 1.5rem;"><i class="bi bi-box-arrow-right me-2"></i> Logout</a>
            </nav>
        </div>
    </div>


    <!-- MAIN CONTAINER -->
    <main style="padding-top: 130px; min-height: 100vh;">
        
        <section class="py-5 border-bottom border-secondary gs-fade-up position-relative overflow-hidden" style="background: var(--bg-secondary);">
            <div class="container position-relative z-1">
                <div class="row align-items-center">
                    <div class="col-lg-8">
                        <p class="eyebrow mb-2">CLIENT PORTAL // BLACKFRAME STUDIO</p>
                        <h1 class="display-section mb-3">YOUR VIDEOS</h1>
                        <p class="mb-0 fs-5" style="opacity: 0.9;">Track your projects, watch your edits and share feedback with the BlackFrame Studio team.</p>
                    </div>
                    <div class="col-lg-4 text-lg-end mt-4 mt-lg-0">
                        <div class="p-3 bg-dark border border-secondary rounded d-inline-block text-start">
                            <span class="eyebrow d-block text-accent mb-1">WELCOME BACK,</span>
                            <span class="font-heading fs-4"><?= escape($client_name) ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="py-5">
            <div class="container">
                <div class="row g-4 gs-fade-up">
                    <div class="col-md-3">
                        <div class="status-card">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="eyebrow text-success">COMPLETED</span>
                                <i class="bi bi-check-circle-fill text-success fs-4"></i>
                            </div>
                            <h2 class="display-5 font-heading mb-2"><?= $completed_count ?></h2>
                            <p class="small mb-0 font-heading">Projects Delivered</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="status-card">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="eyebrow text-warning">PENDING / ACTIVE</span>
                                <i class="bi bi-clock-history text-warning fs-4"></i>
                            </div>
                            <h2 class="display-5 font-heading mb-2"><?= $pending_count ?></h2>
                            <p class="small mb-0 font-heading">In Production</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="status-card">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="eyebrow text-accent">TOTAL VIDEOS</span>
                                <i class="bi bi-play-btn-fill text-accent fs-4"></i>
                            </div>
                            <h2 class="display-5 font-heading mb-2"><?= $total_videos_count ?></h2>
                            <p class="small mb-0 font-heading">Edits & Versions</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="status-card">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="eyebrow text-info">ACTION REQUIRED</span>
                                <i class="bi bi-chat-square-text-fill text-info fs-4"></i>
                            </div>
                            <h2 class="display-5 font-heading mb-2"><?= $feedback_waiting_count ?></h2>
                            <p class="small mb-0 font-heading">Open Action Items</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="pb-4 gs-fade-up">
            <div class="container">
                <?php if (isset($_GET['booked'])): ?>
                    <div class="alert alert-success border-success bg-dark text-light mb-4">
                        <i class="bi bi-check-circle-fill text-success me-2"></i>
                        <strong>Project Booked!</strong> Your project has been added to your workspace and synced with BlackFrame Studio.
                    </div>
                <?php elseif (isset($_GET['err'])): ?>
                    <div class="alert alert-warning border-warning bg-dark text-light mb-4">
                        <i class="bi bi-exclamation-circle-fill text-warning me-2"></i>
                        Final video file is not uploaded yet. Our studio team will notify you once ready!
                    </div>
                <?php endif; ?>
                <div class="row g-3 align-items-center justify-content-between">
                    <div class="col-lg-8">
                        <div class="d-flex flex-wrap gap-2" id="project-filter-tabs">
                            <button class="filter-tab active" data-filter="all">ALL</button>
                            <button class="filter-tab" data-filter="pending">PENDING</button>
                            <button class="filter-tab" data-filter="in progress">IN PROGRESS</button>
                            <button class="filter-tab" data-filter="review">REVIEW</button>
                            <button class="filter-tab" data-filter="revision requested">REVISION</button>
                            <button class="filter-tab" data-filter="completed">COMPLETED</button>
                            <button class="filter-tab" data-filter="delivered">DELIVERED</button>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="input-group">
                            <span class="input-group-text bg-secondary border-secondary"><i class="bi bi-search"></i></span>
                            <input type="text" id="project-search-input" class="form-control bg-secondary border-secondary shadow-none" placeholder="SEARCH YOUR PROJECTS..." onkeyup="filterProjects()">
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="pb-5">
            <div class="container">
                <?php if (empty($projects)): ?>
                <!-- Empty State -->
                <div class="text-center py-5 bg-secondary rounded border border-secondary gs-fade-up">
                    <i class="bi bi-film display-1 mb-4 d-block"></i>
                    <h3 class="font-heading mb-3">YOUR CREATIVE SPACE IS READY.</h3>
                    <p class="mb-5 fs-5 mx-auto" style="max-width: 500px;">You don't have any active projects yet. Let's start your cinematic journey.</p>
                    <a href="pricing.php" class="btn-premium btn-accent magnetic" data-cursor="BOOK">START YOUR FIRST PROJECT →</a>
                </div>
                <?php else: ?>

                <!-- Project Grid -->
                <div class="row g-4 mb-5 gs-fade-up" id="projects-grid">
                    <?php foreach ($projects as $proj): 
                        $status_class = strtolower($proj['status']);
                        $is_active_selected = ($selected_project && $selected_project['id'] == $proj['id']);
                    ?>
                    <div class="col-lg-4 col-md-6 project-item-card" data-status="<?= escape(strtolower($proj['status'])) ?>" data-title="<?= escape(strtolower($proj['project_title'])) ?>" data-service="<?= escape(strtolower($proj['service'])) ?>">
                        <div class="project-card h-100 d-flex flex-column <?= $is_active_selected ? 'border-accent' : '' ?>">
                            <div class="project-thumb">
                                <img src="https://images.unsplash.com/photo-1574717024653-61fd2cf4d44d?q=80&w=1000&auto=format&fit=crop" alt="<?= escape($proj['project_title']) ?>" loading="lazy">
                                <div class="position-absolute top-0 start-0 p-3">
                                    <span class="badge bg-dark border border-secondary font-heading text-uppercase"><?= escape($proj['status']) ?></span>
                                </div>
                                <div class="position-absolute bottom-0 start-0 w-100 p-3 bg-gradient-dark">
                                    <span class="text-accent small font-heading text-uppercase"><?= escape($proj['service']) ?></span>
                                </div>
                            </div>
                            <div class="p-4 d-flex flex-column flex-grow-1 justify-content-between">
                                <div>
                                    <h3 class="fs-4 mb-2"><?= escape($proj['project_title']) ?></h3>
                                    <p class="small mb-4"><?= escape(substr($proj['description'] ?? 'No description provided.', 0, 90)) ?>...</p>
                                    
                                    <!-- Progress Bar -->
                                    <div class="mb-4">
                                        <div class="d-flex justify-content-between small font-heading mb-2">
                                            <span>PROGRESS</span>
                                            <span class="text-accent"><?= (int)$proj['progress'] ?>%</span>
                                        </div>
                                        <div class="progress bg-dark border border-secondary" style="height: 6px;">
                                            <div class="progress-bar bg-accent" role="progressbar" style="width: <?= (int)$proj['progress'] ?>%;" aria-valuenow="<?= (int)$proj['progress'] ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                        </div>
                                    </div>

                                    <div class="d-flex justify-content-between small mb-4 font-heading">
                                        <span>DEADLINE:</span>
                                        <span class="text-accent"><?= escape($proj['deadline'] ?? 'TBD') ?></span>
                                    </div>
                                </div>

                                <a href="video.php?id=<?= $proj['id'] ?>" class="btn-premium w-100 justify-content-center" data-cursor="VIEW">
                                    VIEW PROJECT →
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- SELECTED PROJECT DETAIL & VIDEO REVIEW WORKSPACE -->
                <?php if ($selected_project): ?>
                <div id="project-workspace" class="p-4 p-lg-5 bg-secondary rounded border border-accent mb-5 gs-fade-up shadow-lg">
                    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center mb-4 pb-4 border-bottom border-secondary gap-3">
                        <div>
                            <span class="eyebrow text-accent mb-1 d-block">ACTIVE WORKSPACE // PROJECT #<?= $selected_project['id'] ?></span>
                            <h2 class="display-section mb-2 text-uppercase" style="font-size: 2.5rem;"><?= escape($selected_project['project_title']) ?></h2>
                            <p class="mb-0">Service: <strong class="text-accent"><?= escape($selected_project['service']) ?></strong> | Status: <strong class="text-warning"><?= escape($selected_project['status']) ?></strong></p>
                        </div>
                        <div class="d-flex gap-3">
                            <a href="#chat-section" class="btn-premium"><i class="bi bi-chat-dots"></i> CHAT TEAM</a>
                            <?php if (strtolower($selected_project['status']) === 'delivered'): ?>
                                <a href="download-video.php?id=<?= $selected_project['id'] ?>" class="btn-premium btn-accent"><i class="bi bi-download"></i> DOWNLOAD FINAL ↓</a>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Project Timeline -->
                    <div class="mb-5">
                        <h4 class="fs-5 font-heading mb-3">PROJECT TIMELINE</h4>
                        <div class="timeline-track">
                            <?php 
                            $stages = ['Booked', 'Footage Received', 'Editing', 'First Preview', 'Client Feedback', 'Revision', 'Final Approval', 'Delivered'];
                            $current_status = strtolower($selected_project['status']);
                            foreach ($stages as $index => $stage):
                                $st_lower = strtolower($stage);
                                $is_completed = false;
                                $is_current = (strpos($current_status, $st_lower) !== false);
                            ?>
                            <div class="timeline-step <?= $is_current ? 'current' : ($index < 3 ? 'completed' : '') ?>">
                                <div class="timeline-dot"></div>
                                <span class="d-none d-md-block small font-heading mt-2 text-uppercase" style="font-size: 0.7rem;"><?= escape($stage) ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Video Player Section -->
                    <div class="row g-5">
                        <div class="col-lg-8">
                            <h4 class="fs-5 font-heading mb-3">WATCH YOUR VIDEO</h4>
                            
                            <?php if (empty($project_videos)): ?>
                            <div class="video-wrapper p-5 text-center border-secondary">
                                <i class="bi bi-camera-video display-3 mb-3 d-block text-accent"></i>
                                <h5 class="font-heading">NO VIDEOS UPLOADED YET</h5>
                                <p class="small mb-0">The BlackFrame editorial team is preparing your first preview cut.</p>
                            </div>
                            <?php else: 
                                $active_video = $project_videos[0];
                                $videoSrc = !empty($active_video['video_url'])
                                    ? escape($active_video['video_url'])
                                    : (!empty($active_video['video_file']) ? bf_media_url($active_video['video_file']) : 'https://www.w3schools.com/html/mov_bbb.mp4');
                            ?>
                            <div class="video-wrapper mb-4 border-secondary shadow">
                                <div class="ratio ratio-16x9">
                                    <video id="client-main-video" controls style="width:100%; height:100%;">
                                        <source src="<?= $videoSrc ?>" type="video/mp4">
                                        Your browser does not support the video tag.
                                    </video>
                                </div>
                            </div>

                            <!-- Video Version History & Actions -->
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 p-4 bg-tertiary rounded border border-secondary mb-4">
                                <div>
                                    <span class="eyebrow d-block text-accent mb-1">CURRENT VERSION: <?= escape($active_video['version']) ?></span>
                                    <h5 class="mb-0 fs-5"><?= escape($active_video['video_title']) ?></h5>
                                </div>
                                <div class="d-flex flex-wrap gap-2">
                                    <button class="btn btn-sm btn-outline-light px-3 py-2 font-heading" onclick="handleLike(<?= $selected_project['id'] ?>, <?= $active_video['id'] ?>)">
                                        <i class="bi bi-heart-fill text-danger me-1"></i> <span id="like-text">LIKE</span>
                                    </button>
                                    <button class="btn btn-sm btn-accent px-4 py-2 font-heading" onclick="approveVideo(<?= $selected_project['id'] ?>, <?= $active_video['id'] ?>)">
                                        <i class="bi bi-check-lg me-1"></i> APPROVE VIDEO
                                    </button>
                                    <button class="btn btn-sm btn-outline-warning px-3 py-2 font-heading" data-bs-toggle="modal" data-bs-target="#revisionModal">
                                        <i class="bi bi-arrow-repeat me-1"></i> REQUEST REVISION
                                    </button>
                                </div>
                            </div>
                            <?php endif; ?>

                            <!-- Timestamp Feedback Composer -->
                            <div class="p-4 bg-tertiary rounded border border-secondary">
                                <h5 class="fs-5 font-heading mb-4"><i class="bi bi-chat-square-text text-accent me-2"></i> TIMESTAMP FEEDBACK</h5>
                                <form id="feedback-form" onsubmit="submitFeedback(event, <?= $selected_project['id'] ?>, <?= $project_videos[0]['id'] ?? 0 ?>)">
                                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                    <div class="row g-3">
                                        <div class="col-md-3">
                                            <label class="form-label small font-heading">TIMESTAMP</label>
                                            <input type="text" id="feedback-timestamp" name="timestamp" class="form-control bg-dark border-secondary shadow-none" value="00:24" placeholder="00:00">
                                        </div>
                                        <div class="col-md-9">
                                            <label class="form-label small font-heading">YOUR FEEDBACK / NOTES</label>
                                            <div class="input-group">
                                                <input type="text" id="feedback-text" name="feedback" class="form-control bg-dark border-secondary shadow-none" placeholder="e.g. Please make this color transition smoother..." required>
                                                <button type="submit" class="btn btn-accent px-4 font-heading">SEND</button>
                                            </div>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <!-- Project Chat & Feedback History Sidebar -->
                        <div class="col-lg-4">
                            <h4 class="fs-5 font-heading mb-3" id="chat-section">PROJECT CHAT</h4>
                            <div class="chat-box mb-3" id="chat-messages-container">
                                <?php if (empty($project_messages)): ?>
                                <div class="text-center py-5">
                                    <i class="bi bi-chat-quote display-4 mb-3 d-block text-secondary"></i>
                                    <p class="small mb-0">START THE CONVERSATION.<br>Have a question? Send us a message.</p>
                                </div>
                                <?php else: foreach ($project_messages as $msg): ?>
                                <div class="chat-bubble <?= escape($msg['sender_type']) ?>">
                                    <div class="d-flex justify-content-between mb-1" style="font-size: 0.75rem;">
                                        <span class="font-heading text-accent"><?= escape($msg['sender_type'] === 'client' ? 'You' : 'BlackFrame Support') ?></span>
                                        <span><?= escape($msg['created_at']) ?></span>
                                    </div>
                                    <p class="mb-0 mt-1"><?= escape($msg['message']) ?></p>
                                    <?php if (!empty($msg['attachment'])): ?>
                                        <div class="mt-2"><a href="<?= escape($msg['attachment']) ?>" target="_blank" class="text-accent small"><i class="bi bi-paperclip"></i> View Attachment</a></div>
                                    <?php endif; ?>
                                </div>
                                <?php endforeach; endif; ?>
                            </div>

                            <!-- Chat Input Form -->
                            <form id="chat-form" onsubmit="sendMessage(event, <?= $selected_project['id'] ?>)">
                                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                <div class="input-group mb-2">
                                    <input type="text" id="chat-input-msg" name="message" class="form-control bg-dark border-secondary shadow-none" placeholder="Type your message...">
                                    <button type="submit" class="btn btn-accent"><i class="bi bi-send-fill"></i></button>
                                </div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <input type="file" id="chat-attachment" name="attachment" class="d-none" accept=".jpg,.jpeg,.png,.pdf,.zip">
                                    <label for="chat-attachment" class="small cursor-pointer" style="cursor: pointer;"><i class="bi bi-paperclip"></i> Attach File (PDF/IMG/ZIP)</label>
                                    <span class="small" id="attachment-name"></span>
                                </div>
                            </form>

                            <!-- Submitted Feedback History -->
                            <div class="mt-5 pt-4 border-top border-secondary">
                                <h5 class="fs-6 font-heading mb-3">FEEDBACK HISTORY</h5>
                                <div style="max-height: 200px; overflow-y: auto; padding-right: 5px;">
                                    <?php if (empty($project_feedback)): ?>
                                        <p class="small mb-0">No feedback items submitted yet.</p>
                                    <?php else: foreach ($project_feedback as $fbk): ?>
                                        <div class="p-3 mb-2 bg-tertiary rounded border border-secondary small">
                                            <div class="d-flex justify-content-between text-accent font-heading mb-2">
                                                <span><i class="bi bi-clock me-1"></i> <?= escape($fbk['timestamp']) ?></span>
                                                <span class="badge bg-secondary"><?= escape($fbk['status']) ?></span>
                                            </div>
                                            <p class="mb-1"><?= escape($fbk['feedback']) ?></p>
                                            <?php if (!empty($fbk['admin_reply'])): ?>
                                                <div class="ps-2 border-start border-accent mt-2 pt-1" style="font-size: 0.75rem;">
                                                    <strong class="text-accent">Admin Reply:</strong> <?= escape($fbk['admin_reply']) ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <?php endif; ?>
            </div>
        </section>

        <!-- START NEW PROJECT CTA -->
        <section class="py-5 bg-tertiary border-top border-secondary text-center gs-fade-up">
            <div class="container py-4">
                <h3 class="display-section mb-3" style="font-size: 2.5rem;">NEED ANOTHER EDIT?</h3>
                <p class="mb-5 fs-5 mx-auto" style="max-width: 500px;">Start your next video editing project with BlackFrame Studio today.</p>
                <a href="pricing.php" class="btn-premium btn-accent magnetic" data-cursor="BOOK">START A NEW PROJECT →</a>
            </div>
        </section>
    </main>

    <!-- FOOTER (Exact match from index.php) -->
    <footer class="footer">
        <div class="container">
            <div class="footer-logo gs-fade-up">BLACKFRAME</div>
            
            <div class="d-flex flex-column flex-md-row justify-content-center align-items-center small font-heading text-uppercase text-center" style="letter-spacing: 0.1em; opacity: 0.9;">
                <p class="mb-0">© <?= date('Y') ?> BlackFrame Studio. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- REVISION REQUEST MODAL -->
    <div class="modal fade" id="revisionModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content p-4 border-secondary shadow-lg">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title font-heading text-accent" style="letter-spacing: 0.1em;">REQUEST REVISION</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="revision-form" onsubmit="submitRevision(event, <?= $selected_project_id ?? 0 ?>, <?= $project_videos[0]['id'] ?? 0 ?>)">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        <div class="mb-4 mt-2">
                            <label class="form-label small font-heading" style="letter-spacing: 0.1em;">REVISION DETAILS / NOTES</label>
                            <textarea id="revision-text" name="revision_request" class="form-control bg-dark border-secondary shadow-none" rows="5" placeholder="Describe the changes required..." required></textarea>
                        </div>
                        <button type="submit" class="btn-premium btn-accent w-100 justify-content-center font-heading">SUBMIT REVISION REQUEST →</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- NOTIFICATIONS MODAL -->
    <div class="modal fade" id="notificationsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content p-4 border-secondary shadow-lg">
                <div class="modal-header border-0 pb-0 mb-3">
                    <h5 class="modal-title font-heading text-accent" style="letter-spacing: 0.1em;">YOUR NOTIFICATIONS</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-2">
                    <?php if (empty($notifications)): ?>
                        <div class="text-center py-5">
                            <i class="bi bi-bell-slash fs-1 mb-2 d-block"></i>
                            <p class="mb-0 font-heading small text-uppercase" style="letter-spacing: 0.1em;">No notifications at this time.</p>
                        </div>
                    <?php else: foreach ($notifications as $notif): ?>
                        <div class="p-3 mb-3 bg-secondary rounded border border-secondary">
                            <div class="d-flex justify-content-between text-accent font-heading small mb-1">
                                <span><?= escape($notif['title']) ?></span>
                                <span style="font-size: 0.7rem;"><?= escape($notif['created_at']) ?></span>
                            </div>
                            <p class="mb-0 small mt-1 lh-sm"><?= escape($notif['message']) ?></p>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts (Merged from index.php and video.php) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/ScrollTrigger.min.js"></script>
    
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            gsap.registerPlugin(ScrollTrigger);

            // Preloader Timeline (from index.php)
            const tl = gsap.timeline();
            tl.fromTo('.l-t1', { y: '100%' }, { y: '0%', duration: 0.8, ease: 'power4.out', delay: 0.2 })
              .fromTo('.l-t2', { y: '100%' }, { y: '0%', duration: 0.8, ease: 'power4.out' }, "-=0.6")
              .to('.loader-text', { opacity: 0, duration: 0.5, delay: 0.5 })
              .to('#preloader', { y: '-100%', duration: 1, ease: 'power4.inOut' })
              .set('#preloader', { display: 'none' });

            // GSAP Animations (from index.php)
            gsap.utils.toArray('.gs-fade-up').forEach(elem => {
                gsap.fromTo(elem, 
                    { y: 50, opacity: 0 },
                    { 
                        y: 0, opacity: 1, duration: 1, 
                        ease: 'power3.out', 
                        scrollTrigger: { trigger: elem, start: 'top 85%', toggleActions: 'play none none reverse' }
                    }
                );
            });

            // Custom Cursor (from index.php)
            const cursor = document.getElementById('custom-cursor');
            if (window.matchMedia("(pointer: fine)").matches && cursor) {
                document.addEventListener('mousemove', (e) => {
                    cursor.style.left = e.clientX + 'px';
                    cursor.style.top = e.clientY + 'px';
                });
                document.querySelectorAll('a, button, .project-card, .filter-tab, .magnetic').forEach(el => {
                    el.addEventListener('mouseenter', () => {
                        cursor.classList.add('active');
                        let text = el.getAttribute('data-cursor') || '';
                        cursor.setAttribute('data-text', text);
                    });
                    el.addEventListener('mouseleave', () => {
                        cursor.classList.remove('active');
                        cursor.setAttribute('data-text', '');
                    });
                });
            }

            // Magnetic Buttons (from index.php)
            document.querySelectorAll('.magnetic').forEach(btn => {
                btn.addEventListener('mousemove', (e) => {
                    const rect = btn.getBoundingClientRect();
                    const x = e.clientX - rect.left - rect.width / 2;
                    const y = e.clientY - rect.top - rect.height / 2;
                    gsap.to(btn, { x: x * 0.3, y: y * 0.3, duration: 0.4, ease: 'power2.out' });
                });
                btn.addEventListener('mouseleave', () => {
                    gsap.to(btn, { x: 0, y: 0, duration: 0.7, ease: 'elastic.out(1, 0.3)' });
                });
            });

            // Navbar Scroll Effect (from index.php)
            const nav = document.querySelector('.bf-nav');
            window.addEventListener('scroll', () => {
                if (window.scrollY > 40) nav.classList.add('scrolled');
                else nav.classList.remove('scrolled');
            });

            // Mobile Menu (from index.php)
            const menuToggle = document.getElementById('menu-toggle');
            const menuClose = document.getElementById('menu-close');
            const mobileMenu = document.getElementById('mobile-menu');
            if (menuToggle && menuClose && mobileMenu) {
                menuToggle.addEventListener('click', () => { mobileMenu.classList.add('open'); });
                menuClose.addEventListener('click', () => { mobileMenu.classList.remove('open'); });
                document.querySelectorAll('.mobile-link').forEach(link => {
                    link.addEventListener('click', () => { mobileMenu.classList.remove('open'); });
                });
            }

            // Project Filtering
            document.querySelectorAll('.filter-tab').forEach(tab => {
                tab.addEventListener('click', function() {
                    document.querySelectorAll('.filter-tab').forEach(t => t.classList.remove('active'));
                    this.classList.add('active');
                    
                    let filter = this.getAttribute('data-filter');
                    document.querySelectorAll('.project-item-card').forEach(card => {
                        let st = card.getAttribute('data-status');
                        if (filter === 'all' || st.includes(filter)) {
                            card.style.display = 'block';
                            gsap.fromTo(card, {opacity: 0, y: 15}, {opacity: 1, y: 0, duration: 0.4});
                        } else {
                            card.style.display = 'none';
                        }
                    });
                });
            });
        });

        // Search Projects
        function filterProjects() {
            let query = document.getElementById('project-search-input').value.toLowerCase();
            document.querySelectorAll('.project-item-card').forEach(card => {
                let title = card.getAttribute('data-title');
                let service = card.getAttribute('data-service');
                if (title.includes(query) || service.includes(query)) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        }

        // AJAX Action Handlers
        function handleLike(projectId, videoId) {
            let formData = new FormData();
            formData.append('action', 'like_video');
            formData.append('project_id', projectId);
            formData.append('video_id', videoId);
            formData.append('csrf_token', '<?= $_SESSION['csrf_token'] ?>');

            fetch('video.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if(data.status === 'success') {
                    document.getElementById('like-text').innerText = data.state === 'liked' ? 'LIKED' : 'LIKE';
                }
            });
        }

        function approveVideo(projectId, videoId) {
            if(!confirm('Are you sure you want to approve this video? This confirms the project is finalized.')) return;
            let formData = new FormData();
            formData.append('action', 'approve_video');
            formData.append('project_id', projectId);
            formData.append('video_id', videoId);
            formData.append('csrf_token', '<?= $_SESSION['csrf_token'] ?>');

            fetch('video.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                alert(data.message);
                location.reload();
            });
        }

        function submitRevision(e, projectId, videoId) {
            e.preventDefault();
            let text = document.getElementById('revision-text').value;
            let formData = new FormData();
            formData.append('action', 'request_revision');
            formData.append('project_id', projectId);
            formData.append('video_id', videoId);
            formData.append('revision_request', text);
            formData.append('csrf_token', '<?= $_SESSION['csrf_token'] ?>');

            fetch('video.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                alert(data.message);
                location.reload();
            });
        }

        function submitFeedback(e, projectId, videoId) {
            e.preventDefault();
            let ts = document.getElementById('feedback-timestamp').value;
            let fb = document.getElementById('feedback-text').value;
            let formData = new FormData();
            formData.append('action', 'add_feedback');
            formData.append('project_id', projectId);
            formData.append('video_id', videoId);
            formData.append('timestamp', ts);
            formData.append('feedback', fb);
            formData.append('csrf_token', '<?= $_SESSION['csrf_token'] ?>');

            fetch('video.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                alert(data.message);
                location.reload();
            });
        }

        function sendMessage(e, projectId) {
            e.preventDefault();
            let msg = document.getElementById('chat-input-msg').value;
            let fileInput = document.getElementById('chat-attachment');
            
            let formData = new FormData();
            formData.append('action', 'send_message');
            formData.append('project_id', projectId);
            formData.append('message', msg);
            if(fileInput.files[0]) {
                formData.append('attachment', fileInput.files[0]);
            }
            formData.append('csrf_token', '<?= $_SESSION['csrf_token'] ?>');

            fetch('video.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if(data.status === 'success') {
                    location.reload();
                } else {
                    alert(data.message);
                }
            });
        }

        document.getElementById('chat-attachment')?.addEventListener('change', function() {
            if(this.files[0]) {
                document.getElementById('attachment-name').innerText = this.files[0].name;
            }
        });
    </script>
</body>
</html>