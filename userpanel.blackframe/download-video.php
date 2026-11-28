<?php
require_once __DIR__ . '/../config/db.php';
bf_require_client_login('video.php');

$userId    = (int)$_SESSION['user_id'];
$projectId = (int)($_GET['id'] ?? 0);

if ($projectId <= 0) {
    header("Location: video.php");
    exit;
}

// Verify ownership (IDOR protection)
$stmt = $pdo->prepare("SELECT id, project_title FROM client_projects WHERE id = ? AND user_id = ? LIMIT 1");
$stmt->execute([$projectId, $userId]);
$project = $stmt->fetch();

if (!$project) {
    http_response_code(403);
    die("Unauthorized project access.");
}

// Fetch latest final (or latest available) video for this project
$vStmt = $pdo->prepare("SELECT video_title, video_file, video_url FROM project_videos WHERE project_id = ? ORDER BY is_final DESC, id DESC LIMIT 1");
$vStmt->execute([$projectId]);
$video = $vStmt->fetch();

if (!$video) {
    header("Location: video.php?id=" . $projectId . "&err=no_video");
    exit;
}

$fileRel = trim((string)($video['video_file'] ?? ''));
if ($fileRel !== '') {
    $projectDiskRoot = dirname(__DIR__);
    $clean = ltrim(str_replace(['../', './', '\\'], ['', '', '/'], $fileRel), '/');
    $candidates = [
        $projectDiskRoot . '/' . $clean,
        $projectDiskRoot . '/isro/' . $clean,
        $projectDiskRoot . '/isro/uploads/' . basename($clean),
        $projectDiskRoot . '/isro/uploads/portfolio/' . basename($clean),
        $projectDiskRoot . '/userpanel.blackframe/' . $clean,
        $projectDiskRoot . '/userpanel.blackframe/uploads/' . basename($clean),
    ];

    foreach ($candidates as $diskPath) {
        if (is_file($diskPath)) {
            $ext = pathinfo($diskPath, PATHINFO_EXTENSION) ?: 'mp4';
            $safeName = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $project['project_title']) . '.' . $ext;
            header('Content-Description: File Transfer');
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . $safeName . '"');
            header('Content-Length: ' . filesize($diskPath));
            readfile($diskPath);
            exit;
        }
    }
}

$url = trim((string)($video['video_url'] ?? ''));
if ($url !== '' && filter_var($url, FILTER_VALIDATE_URL)) {
    header("Location: " . $url);
    exit;
}

header("Location: video.php?id=" . $projectId . "&err=file_missing");
exit;
