<?php
/**
 * BLACKFRAME STUDIO - ULTRA-PREMIUM USER PANEL
 * File: work.php
 * Architecture: PHP 8.2+, PDO, GSAP, HTML5, CSS3, Bootstrap 5
 */

// 1. Database Configuration & Real Session (Shared Config)
require_once __DIR__ . '/../config/db.php';
$dbConnected = isset($pdo);

$client_name = $_SESSION['user_name'] ?? 'Client';
$client_email = $_SESSION['user_email'] ?? '';
$notifications = []; // Empty array for notifications
// 
// 2. Helper Functions
function escape($string) {
    return htmlspecialchars((string)$string, ENT_QUOTES, 'UTF-8');
}

function resolveImage($imagePath, $fallback = '') {
    if (empty($imagePath) && !empty($fallback)) {
        return escape($fallback);
    }
    return bf_media_url($imagePath);
}
function getVideoEmbedUrl($url) {
    if (empty($url)) return '';
    if (strpos($url, 'youtube.com/watch?v=') !== false) {
        parse_str(parse_url($url, PHP_URL_QUERY), $vars);
        return isset($vars['v']) ? 'https://www.youtube.com/embed/' . $vars['v'] . '?autoplay=1&mute=1&loop=1&playlist=' . $vars['v'] : $url;
    } elseif (strpos($url, 'youtu.be/') !== false) {
        $path = ltrim(parse_url($url, PHP_URL_PATH), '/');
        return 'https://www.youtube.com/embed/' . $path . '?autoplay=1&mute=1&loop=1&playlist=' . $path;
    } elseif (strpos($url, 'vimeo.com/') !== false) {
        $path = ltrim(parse_url($url, PHP_URL_PATH), '/');
        return 'https://player.vimeo.com/video/' . $path . '?autoplay=1&muted=1&loop=1';
    }
    return escape($url);
}

// 3. Data Fetching with Graceful Fallbacks
$portfolio = [];
$featuredProjects = [];
$categories = [];
$clients = [];
$settings = [
    'email' => 'hello@blackframestudio.com',
    'phone' => '+91 98765 43210',
    'location' => 'Surat, India — Working Globally',
    'instagram' => '#',
    'youtube' => '#',
    'linkedin' => '#'
];
$showreelUrl = '';

$totalProjects = 0;
$featuredCount = 0;
$categoryCount = 0;
$completedCount = 0;

if ($dbConnected) {
    try {
        $stmt = $pdo->query("SELECT * FROM portfolio WHERE status IN ('Completed', 'Active', 'active', 'completed') ORDER BY featured DESC, created_at DESC, id DESC");
        if ($stmt) {
            $portfolio = $stmt->fetchAll();
            $totalProjects = count($portfolio);
        }

        $stmtFeat = $pdo->query("SELECT * FROM portfolio WHERE (featured = 1 OR featured = 'Featured' OR featured = 'Yes') AND status IN ('Completed', 'Active', 'active', 'completed') ORDER BY created_at DESC");
        if ($stmtFeat) {
            $featuredProjects = $stmtFeat->fetchAll(); 
            $featuredCount = count($featuredProjects);
        }

        $completedCount = count(array_filter($portfolio, function($p) {
            return strtolower($p['status'] ?? '') === 'completed' || strtolower($p['status'] ?? '') === 'active';
        }));

        $catSet = [];
        foreach ($portfolio as $p) {
            if (!empty($p['category'])) {
                $catSet[trim($p['category'])] = true;
            }
        }
        $categories = array_keys($catSet);
        $categoryCount = count($categories);

        $stmtClient = $pdo->query("SELECT * FROM clients WHERE LOWER(status) = 'active' ORDER BY sort_order ASC");
        if ($stmtClient) $clients = $stmtClient->fetchAll();

        $stmtSet = $pdo->query("SELECT setting_key, setting_value FROM settings");
        if ($stmtSet) {
            while ($row = $stmtSet->fetch()) {
                $settings[$row['setting_key']] = $row['setting_value'];
            }
        }
    } catch (Exception $e) {}
}

if (empty($portfolio)) {
    $portfolio = [
        ['id' => 1, 'project_title' => 'Midnight Track Mode on the Duke 250 Black Edition', 'client_name' => 'Night_Fury', 'category' => 'MOTOVLOG', 'editing_type' => 'Cinematic Night Ride & Color Grading', 'software_used' => 'DaVinci Resolve / Premiere Pro', 'thumbnail' => 'uploads/portfolio/yt_6N1Uu7px8NI.jpg', 'demo_video' => 'https://www.youtube.com/watch?v=6N1Uu7px8NI', 'featured' => 1, 'status' => 'Completed'],
        ['id' => 2, 'project_title' => 'First Vlog Mein Hi Kaand?! Police Ne Pakad Liya', 'client_name' => 'Night_Fury', 'category' => 'VLOG', 'editing_type' => 'Fast-Paced Storytelling & Sound Design', 'software_used' => 'Premiere Pro / After Effects', 'thumbnail' => 'uploads/portfolio/yt_8YstPOkPieM.jpg', 'demo_video' => 'https://www.youtube.com/watch?v=8YstPOkPieM', 'featured' => 1, 'status' => 'Completed'],
        ['id' => 3, 'project_title' => 'Public Relations On My Pet | Cute Dog Ride', 'client_name' => 'Night_Fury', 'category' => 'VLOG', 'editing_type' => 'Lifestyle & Pet Motorcycle Cinematic', 'software_used' => 'Premiere Pro', 'thumbnail' => 'uploads/portfolio/yt_AwOZbmBGjvk.jpg', 'demo_video' => 'https://www.youtube.com/watch?v=AwOZbmBGjvk', 'featured' => 1, 'status' => 'Completed'],
        ['id' => 4, 'project_title' => 'Evening Ride with Friends', 'client_name' => 'Night_Fury', 'category' => 'MOTOVLOG', 'editing_type' => 'Sunset Ambience & Multi-Cam Ingestion', 'software_used' => 'Premiere Pro', 'thumbnail' => 'uploads/portfolio/yt_laAdFHD3q80.jpg', 'demo_video' => 'https://www.youtube.com/watch?v=laAdFHD3q80', 'featured' => 0, 'status' => 'Completed'],
        ['id' => 5, 'project_title' => 'Cute Little Boy Reaction Clip', 'client_name' => 'Night_Fury', 'category' => 'SHORTS', 'editing_type' => 'Viral Short-Form & Vertical Color Grade', 'software_used' => 'CapCut Pro / Premiere Pro', 'thumbnail' => 'uploads/portfolio/yt_i1q4ZbBbPRc.jpg', 'demo_video' => 'https://www.youtube.com/shorts/i1q4ZbBbPRc', 'featured' => 0, 'status' => 'Completed'],
        ['id' => 6, 'project_title' => 'Not Always Bro vs Bro', 'client_name' => 'Night_Fury', 'category' => 'SHORTS', 'editing_type' => 'High-Energy Velocity Cut & Audio Sync', 'software_used' => 'After Effects / Premiere Pro', 'thumbnail' => 'uploads/portfolio/yt_dRzG5xnhjZk.jpg', 'demo_video' => 'https://www.youtube.com/shorts/dRzG5xnhjZk', 'featured' => 0, 'status' => 'Completed']
    ];
    $featuredProjects = array_filter($portfolio, fn($p) => $p['featured'] == 1);
    $categories = ['MUSIC VIDEO', 'COMMERCIAL', 'YOUTUBE', 'AUTOMOTIVE', 'DOCUMENTARY', 'GAMING', 'INSTAGRAM REEL'];
    $totalProjects = count($portfolio);
    $featuredCount = count($featuredProjects);
    $categoryCount = count($categories);
    $completedCount = $totalProjects;
}

if (empty($clients)) {
    $clients = [['name' => 'NIKE'], ['name' => 'SONY'], ['name' => 'RED BULL'], ['name' => 'PUMA'], ['name' => 'GYMSHARK'], ['name' => 'PORSCHE']];
}
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BlackFrame Studio — Our Work | Premium Video Editing</title>
    <meta name="description" content="Explore BlackFrame Studio's cinematic video editing portfolio, including social media edits, commercials, motion graphics, storytelling, color grading and premium post-production.">
    <meta name="theme-color" content="#050505">
    
    <!-- Open Graph -->
    <meta property="og:title" content="BlackFrame Studio — Our Work | Premium Video Editing">
    <meta property="og:description" content="Explore BlackFrame Studio's cinematic video editing portfolio and creative post-production work.">
    <meta property="og:type" content="website">
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- External CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

    <!-- Core CSS Architecture -->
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
            font-weight: 600; overflow-x: hidden;
            /* scroll-behavior: smooth; removed for precise touchpad feel */
        }
        ::selection { background: var(--accent); color: var(--bg-primary); }
        a { color: #FFFFFF !important; text-decoration: none; transition: 0.3s ease; font-weight: 700 !important; opacity: 1 !important; }
        a:hover { color: var(--accent) !important; }
        
        h1, h2, h3, h4, h5, h6, .font-heading { font-family: var(--font-heading); text-transform: uppercase; font-weight: 800 !important; color: #FFFFFF !important; }
        p, span, div, label, li { color: #FFFFFF !important; font-weight: 700; opacity: 1 !important; }

        .text-accent { color: var(--accent) !important; font-weight: 800 !important; }
        .text-muted, .text-secondary, .text-subdued { color: #FFFFFF !important; opacity: 0.85 !important; font-weight: 700 !important; }
        
        .eyebrow { font-size: 0.85rem; letter-spacing: 0.2em; text-transform: uppercase; color: #FFFFFF !important; font-weight: 800 !important; font-family: var(--font-heading); opacity: 0.9 !important; }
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
            #custom-cursor.active { width: 70px; height: 70px; mix-blend-mode: normal; background: var(--accent); }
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
            transition: all 0.4s ease; border-bottom: 1px solid transparent; background: rgba(5, 5, 5, 0.9); backdrop-filter: blur(12px);
        }
        .bf-nav.scrolled { background: rgba(4, 4, 4, 0.9); backdrop-filter: blur(16px); border-bottom: 1px solid var(--border-color); padding: 1rem 0; }
        .nav-logo { font-family: var(--font-heading); font-weight: 800 !important; font-size: 1.25rem; line-height: 1.1; letter-spacing: 0.05em; color: #FFFFFF !important; }
        .nav-links a { font-size: 0.85rem; font-weight: 800 !important; letter-spacing: 0.1em; margin: 0 1.2rem; position: relative; color: #FFFFFF !important; opacity: 0.95; transition: all 0.3s ease; }
        .nav-links a.active, .nav-links a:hover { color: var(--accent) !important; opacity: 1; }
        .nav-links a::after {
            content: ''; position: absolute; bottom: -4px; left: 0; width: 0; height: 2px;
            background: var(--accent); transition: width 0.3s ease;
        }
        .nav-links a:hover::after, .nav-links a.active::after { width: 100%; }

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

        /* Mobile Menu Setup */
        #mobile-menu {
            position: fixed; inset: 0; background: var(--bg-primary); z-index: 999;
            display: flex; flex-direction: column; justify-content: center; padding: 2rem;
            clip-path: circle(0% at 100% 0%); transition: clip-path 0.6s cubic-bezier(0.85, 0, 0.15, 1);
            pointer-events: none;
        }
        #mobile-menu.open { 
            clip-path: circle(150% at 100% 0%); 
            pointer-events: auto;
        }
        .mobile-link { font-family: var(--font-heading); font-size: 2.8rem; font-weight: 800 !important; text-transform: uppercase; margin-bottom: 1rem; opacity: 0; transform: translateY(20px); transition: all 0.4s ease; color: #FFFFFF !important; }
        #mobile-menu.open .mobile-link { opacity: 1 !important; transform: translateY(0); }

        /* Buttons */
        .btn-premium {
            background: var(--bg-secondary); color: #FFFFFF !important; border: 1px solid var(--border-color);
            padding: 1rem 2.5rem; border-radius: 50px; font-family: var(--font-heading); font-weight: 800 !important;
            letter-spacing: 0.1em; position: relative; overflow: hidden; display: inline-flex; align-items: center; gap: 0.75rem; text-transform: uppercase; cursor: pointer; transition: 0.3s ease;
        }
        .btn-premium::before {
            content: ''; position: absolute; top: 0; left: 0; width: 100%; height: 100%;
            background: var(--accent); transform: scaleX(0); transform-origin: right; transition: transform 0.4s ease; z-index: -1;
        }
        .btn-premium:hover, .btn-premium:focus, .btn-premium:active { color: #FFFFFF !important; border-color: var(--accent) !important; background: rgba(255, 85, 0, 0.22) !important; box-shadow: 0 0 20px rgba(255, 85, 0, 0.35); }
        .btn-accent, .btn-accent * { background: var(--accent) !important; color: var(--bg-primary) !important; border: none !important; font-weight: 800 !important; }
        
        /* Sections */
        .section-padding { padding: 8rem 0; position: relative; }
        .section-label { display: flex; align-items: center; gap: 1rem; margin-bottom: 2rem; font-family: var(--font-heading); font-size: 0.85rem; color: #FFFFFF !important; font-weight: 800 !important; letter-spacing: 0.15em; opacity: 0.9 !important; text-transform: uppercase; }
        .section-label::before { content: ''; width: 35px; height: 2px; background: var(--accent); }

        /* FIXED HERO SPACING */
        .hero { position: relative; min-height: 85vh; display: flex; align-items: center; overflow: hidden; padding-top: 8rem; padding-bottom: 6rem; }
        .hero-bg { position: absolute; inset: 0; background: url('https://images.unsplash.com/photo-1574717024653-61fd2cf4d44d?q=80&w=2070&auto=format&fit=crop') center/cover; z-index: -2; opacity: 0.25; filter: contrast(1.2) grayscale(0.8); transform: scale(1.05); }
        .hero-overlay { position: absolute; inset: 0; background: radial-gradient(circle at center, rgba(5,5,5,0.5) 0%, var(--bg-primary) 95%); z-index: -1; }
        .hero-glow { position: absolute; top: 20%; right: 10%; width: 45vw; height: 45vw; background: radial-gradient(circle, var(--accent-glow) 0%, transparent 70%); z-index: -1; pointer-events: none; }

        /* Filter & Search Bar */
        .filter-bar { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 3rem; align-items: center; justify-content: space-between; border-bottom: 1px solid var(--border-color); padding-bottom: 2rem; }
        .filter-tags { display: flex; flex-wrap: wrap; gap: 10px; overflow-x: auto; padding-bottom: 5px; }
        .filter-btn { background: var(--bg-secondary); border: 1px solid var(--border-color); color: var(--text-light) !important; opacity: 0.85; padding: 0.6rem 1.4rem; border-radius: 40px; font-family: var(--font-heading); font-size: 0.85rem; font-weight: 800 !important; letter-spacing: 0.1em; transition: 0.3s; cursor: pointer; text-transform: uppercase; }
        .filter-btn:hover, .filter-btn.active { background: var(--accent) !important; color: var(--bg-primary) !important; border-color: var(--accent); opacity: 1; }
        
        .search-box { position: relative; min-width: 260px; }
        .search-input { width: 100%; background: var(--bg-secondary) !important; border: 1px solid var(--border-color) !important; border-radius: 40px; padding: 0.6rem 1.2rem 0.6rem 2.5rem; color: #FFFFFF !important; font-size: 0.95rem; font-weight: 800 !important; outline: none; transition: 0.3s; }
        .search-input::placeholder { color: rgba(255,255,255,0.6) !important; font-weight: 800 !important; }
        .search-input:focus { border-color: var(--accent) !important; }
        .search-box i { position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); color: var(--text-light); opacity: 0.7; }

        /* Asymmetric Portfolio Grid */
        .portfolio-grid { display: grid; gap: 2rem; grid-template-columns: repeat(12, 1fr); }
        .portfolio-card { grid-column: span 6; position: relative; overflow: hidden; aspect-ratio: 16/10; border-radius: 8px; background: var(--bg-tertiary); border: 1px solid var(--border-color); transition: border-color 0.4s, transform 0.4s; }
        .portfolio-card:hover { border-color: var(--accent); transform: translateY(-5px); box-shadow: 0 10px 30px rgba(0,0,0,0.5); }
        .portfolio-card:nth-child(5n+1), .portfolio-card:nth-child(5n+4) { grid-column: span 7; }
        .portfolio-card:nth-child(5n+2), .portfolio-card:nth-child(5n+3), .portfolio-card:nth-child(5n+5) { grid-column: span 5; }
        @media (max-width: 992px) { .portfolio-card, .portfolio-card:nth-child(n) { grid-column: span 12 !important; aspect-ratio: 16/10; } }

        .portfolio-img-wrap { width: 100%; height: 100%; position: relative; overflow: hidden; background: #000; }
        .portfolio-img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.7s cubic-bezier(0.25, 0.46, 0.45, 0.94); filter: grayscale(0.5); }
        .portfolio-card:hover .portfolio-img { transform: scale(1.05); filter: grayscale(0); }
        
        .portfolio-overlay {
            position: absolute; inset: 0; background: linear-gradient(to top, rgba(5,5,5,0.95) 0%, rgba(5,5,5,0.4) 50%, transparent 100%);
            display: flex; flex-direction: column; justify-content: space-between; padding: 2rem; opacity: 1;
        }
        .portfolio-meta-top { display: flex; justify-content: space-between; align-items: center; }
        .portfolio-number { font-family: var(--font-heading); font-size: 0.9rem; color: var(--accent) !important; font-weight: 800 !important; letter-spacing: 0.1em; }
        .portfolio-badge { background: rgba(0,0,0,0.6); backdrop-filter: blur(5px); border: 1px solid var(--border-color); padding: 0.4rem 1rem; border-radius: 30px; font-size: 0.75rem; font-weight: 800 !important; letter-spacing: 0.1em; text-transform: uppercase; color: #FFFFFF !important; }
        
        .portfolio-meta-bottom { transition: transform 0.4s ease; }
        .portfolio-card:hover .portfolio-meta-bottom { transform: translateY(-5px); }
        .portfolio-play-btn {
            position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%);
            width: 58px; height: 58px; background: rgba(255, 85, 0, 0.9); border-radius: 50%;
            display: flex; align-items: center; justify-content: center; color: #fff;
            font-size: 2rem; box-shadow: 0 0 25px rgba(255, 85, 0, 0.6);
            transition: transform 0.35s ease, background 0.35s ease, opacity 0.35s ease;
            z-index: 2; pointer-events: none; opacity: 0.85;
        }
        .portfolio-card:hover .portfolio-play-btn {
            transform: translate(-50%, -50%) scale(1.15);
            background: #ff5500; opacity: 1; box-shadow: 0 0 35px rgba(255, 85, 0, 0.9);
        }
        .portfolio-title { font-size: 1.75rem; margin-bottom: 0.3rem; font-weight: 800 !important; color: #FFFFFF !important; text-transform: uppercase; }
        .portfolio-details { font-size: 0.85rem; color: #FFFFFF !important; opacity: 0.9; text-transform: uppercase; letter-spacing: 0.05em; display: flex; gap: 1rem; flex-wrap: wrap; font-weight: 800 !important; }

        /* Case Study Section */
        .case-card { background: var(--bg-secondary); border: 1px solid var(--border-color); border-radius: 8px; overflow: hidden; transition: 0.4s; }
        .case-card:hover { border-color: var(--accent); transform: translateY(-5px); box-shadow: 0 10px 30px rgba(0,0,0,0.5); }

        /* Before / After */
        .ba-container { position: relative; width: 100%; height: 60vh; max-height: 600px; overflow: hidden; border-radius: 8px; cursor: ew-resize; border: 1px solid var(--border-color); }
        .ba-image { position: absolute; top: 0; left: 0; width: 100%; height: 100%; object-fit: cover; }
        .ba-before { z-index: 2; clip-path: inset(0 50% 0 0); }
        .ba-slider {
            position: absolute; top: 0; bottom: 0; left: 50%; width: 3px; background: var(--accent); z-index: 3;
            transform: translateX(-50%); pointer-events: none; display: flex; align-items: center; justify-content: center;
        }
        .ba-slider-btn { width: 44px; height: 44px; background: var(--accent); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: var(--bg-primary) !important; font-size: 1.2rem; box-shadow: 0 0 20px rgba(255,107,0,0.5); }

        /* Showreel */
        .showreel-section { height: 75vh; position: relative; display: flex; align-items: center; justify-content: center; overflow: hidden; background: #000; }
        .play-btn {
            width: 120px; height: 120px; border-radius: 50%; border: 1px solid var(--border-color); background: rgba(5,5,5,0.5);
            backdrop-filter: blur(5px); display: flex; align-items: center; justify-content: center; cursor: pointer; transition: all 0.4s ease;
        }
        .play-btn:hover { background: var(--accent); border-color: var(--accent); transform: scale(1.1); color: var(--bg-primary); }

        /* Clients Marquee (Solid Fonts Now) */
        .marquee { overflow: hidden; white-space: nowrap; padding: 3rem 0; border-top: 1px solid var(--border-color); border-bottom: 1px solid var(--border-color); background: var(--bg-secondary); }
        .marquee-content { display: inline-block; animation: marquee 25s linear infinite; font-family: var(--font-heading); font-size: 1.5rem; letter-spacing: 0.1em; color: #FFFFFF !important; opacity: 0.9; font-weight: 800 !important; }
        .marquee-content span { margin: 0 3rem; transition: 0.3s; opacity: 0.8 !important; }
        .marquee-content span:hover { color: var(--accent) !important; opacity: 1 !important; }
        @keyframes marquee { 0% { transform: translateX(0); } 100% { transform: translateX(-50%); } }

        /* Footer */
        .footer { background: var(--bg-primary); border-top: 1px solid var(--border-color); padding: 6rem 0 2rem; }
        .footer-logo { font-size: clamp(3.5rem, 12vw, 11rem); font-family: var(--font-heading); font-weight: 800 !important; line-height: 0.8; letter-spacing: -0.02em; opacity: 0.05 !important; text-align: center; margin-bottom: 4rem; user-select: none; color: #FFFFFF !important; }
        
        /* Utils */
        .magnetic { display: inline-block; }
    </style>
</head>
<body>

    <!-- Preloader -->
    <div id="preloader">
        <div class="loader-text">
            <span class="l-t1">BLACKFRAME</span><br>
            <span class="l-t2 text-accent" style="font-size: 0.5em; display: block; text-align: center;">WORK</span>
        </div>
    </div>

    <!-- Custom Cursor -->
    <div id="custom-cursor"></div>

    <!-- Navbar -->
   <?php include __DIR__ . '/includes/navbar.php'; ?>

    <!-- Mobile Menu -->
    <div id="mobile-menu">
        <div class="container">
            <div class="d-flex justify-content-end mb-5">
                <button class="btn text-light fs-1" id="menu-close" style="border:none; background:none;" aria-label="Close Menu">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
            <nav class="d-flex flex-column gap-3">
                <a href="index.php" class="mobile-link text-light">Home</a>
                <a href="services.php" class="mobile-link text-light">Services</a>
                <a href="work.php" class="mobile-link text-accent">Work</a>
                <a href="team.php" class="mobile-link text-light">Team</a>
                <a href="pricing.php" class="mobile-link text-light">Pricing</a>
                <a href="video.php" class="mobile-link text-light">Your Video</a>
                <a href="contact.php" class="mobile-link text-light">Contact</a>
                
                <hr class="border-secondary my-3 w-50">
                <a href="#" data-bs-toggle="modal" data-bs-target="#profileModal" class="mobile-link" style="font-size: 1.5rem;"><i class="bi bi-person me-2 text-accent"></i> My Profile</a>
                <a href="logout.php" class="mobile-link text-danger" style="font-size: 1.5rem;"><i class="bi bi-box-arrow-right me-2"></i> Logout</a>
            </nav>
        </div>
    </div>

    <!-- SECTION 00: WORK HERO (Fixed Spacing) -->
    <section class="hero pricing-hero">
        <div class="hero-bg" style="background-image: url('<?= !empty($featuredProjects) && !empty($featuredProjects[0]['thumbnail']) ? resolveImage($featuredProjects[0]['thumbnail']) : 'https://images.unsplash.com/photo-1492691527719-9d1e07e534b4?q=80&w=2071&auto=format&fit=crop' ?>');"></div>
        <div class="hero-overlay"></div>
        <div class="hero-glow"></div>
        
        <div class="container position-relative z-1 pt-5 pb-5 mb-4">
            <div class="row">
                <div class="col-lg-10">
                    <p class="eyebrow mb-3 gs-reveal text-light fw-bold opacity-75">BLACKFRAME STUDIO® // 04 / SELECTED WORK</p>
                    <h1 class="display-huge mb-4 gs-title text-uppercase text-light">
                        WE MAKE <br>
                        THE <span class="text-accent">FRAME</span><br>
                        MATTER.
                    </h1>
                    <p class="fs-5 text-light opacity-90 fw-bold mb-5 gs-reveal" style="max-width: 600px; line-height: 1.6;">
                        A collection of cinematic edits, social content, brand films, motion graphics and visual stories crafted by BlackFrame Studio.
                    </p>
                    <!-- Added mb-5 gap for spacing from absolute bar -->
                    <div class="d-flex flex-wrap gap-4 gs-reveal mb-5">
                        <a href="pricing.php" class="btn-premium btn-accent magnetic fw-bold" data-cursor="BOOK">START A PROJECT →</a>
                    </div>
                </div>
            </div>
        </div>

        <div class="position-absolute bottom-0 start-0 w-100 p-4 d-none d-md-flex justify-content-between text-light opacity-75 fw-bold" style="font-size: 0.85rem; font-family: var(--font-heading); letter-spacing: 0.1em; text-transform: uppercase;">
            <span class="gs-reveal">Selected Projects</span>
            <span class="gs-reveal">Video / Motion / Color / Story</span>
            <span class="gs-reveal"><?= $totalProjects ?>+ Active Works</span>
        </div>
    </section>

    <!-- STATISTICS BAR -->
    <section class="py-5 bg-secondary border-bottom border-top" style="border-color: var(--border-color) !important;">
        <div class="container">
            <div class="row text-center text-md-start g-4">
                <div class="col-md-3 col-6">
                    <span class="d-block font-heading fw-bold display-6 text-accent"><?= $totalProjects ?>+</span>
                    <span class="text-light opacity-75 fw-bold small text-uppercase" style="letter-spacing: 0.1em;">Total Projects</span>
                </div>
                <div class="col-md-3 col-6">
                    <span class="d-block font-heading fw-bold display-6 text-light"><?= $categoryCount ?></span>
                    <span class="text-light opacity-75 fw-bold small text-uppercase" style="letter-spacing: 0.1em;">Categories</span>
                </div>
                <div class="col-md-3 col-6">
                    <span class="d-block font-heading fw-bold display-6 text-light"><?= $featuredCount ?></span>
                    <span class="text-light opacity-75 fw-bold small text-uppercase" style="letter-spacing: 0.1em;">Featured Works</span>
                </div>
                <div class="col-md-3 col-6">
                    <span class="d-block font-heading fw-bold display-6 text-light"><?= $completedCount ?></span>
                    <span class="text-light opacity-75 fw-bold small text-uppercase" style="letter-spacing: 0.1em;">Completed</span>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 01: FEATURED WORK -->
    <?php if (!empty($featuredProjects)): ?>
    <section class="section-padding">
        <div class="container">
            <div class="section-label">01 / FEATURED WORK</div>
            <div class="d-flex justify-content-between align-items-end mb-5">
                <h2 class="display-section mb-0 text-light">SELECTED <br>PROJECTS.</h2>
                <p class="text-light opacity-75 fw-bold mb-0 d-none d-md-block text-uppercase" style="letter-spacing: 0.1em;">Masterpieces built with precision editing.</p>
            </div>

            <div class="portfolio-grid">
                <?php 
                $fCount = 1;
                foreach ($featuredProjects as $item): 
                    $num = str_pad($fCount++, 2, '0', STR_PAD_LEFT);
                    $thumbUrl = resolveImage($item['thumbnail'] ?? '', 'https://images.unsplash.com/photo-1574717024653-61fd2cf4d44d?q=80&w=1600&auto=format&fit=crop');
                    $demoUrl = !empty($item['demo_video']) ? $item['demo_video'] : (!empty($item['video_file']) ? bf_media_url($item['video_file']) : '');
                ?>
                <a href="javascript:void(0)" onclick='openProjectPreview(<?= json_encode([
                    "title" => $item["project_title"] ?? "Project",
                    "client" => $item["client_name"] ?? "Private",
                    "category" => $item["category"] ?? "COMMERCIAL",
                    "editing" => $item["editing_type"] ?? "Cinematic Edit",
                    "software" => $item["software_used"] ?? "Premiere Pro / DaVinci",
                    "desc" => $item["description"] ?? "High-impact post-production delivered by BlackFrame Studio.",
                    "thumb" => $thumbUrl,
                    "video" => $demoUrl
                ], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)' class="portfolio-card" data-cursor="EXPLORE">
                    <div class="portfolio-img-wrap">
                        <img src="<?= $thumbUrl ?>" alt="<?= escape($item['project_title']) ?>" class="portfolio-img" loading="lazy" decoding="async">
                        <div class="portfolio-play-btn"><i class="bi bi-play-fill"></i></div>
                        <div class="portfolio-overlay">
                            <div class="portfolio-meta-top">
                                <span class="portfolio-number"><?= $num ?></span>
                            </div>
                            <div class="portfolio-meta-bottom">
                                <h3 class="portfolio-title"><?= escape($item['project_title']) ?></h3>
                                <div class="portfolio-details">
                                    <span>Client: <strong class="text-accent"><?= escape($item['client_name'] ?? 'Private') ?></strong></span>
                                    <?php if(!empty($item['editing_type'])): ?>
                                    <span>• Editing: <strong><?= escape($item['editing_type']) ?></strong></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- SECTION 02: ALL WORK & FILTER -->
    <section id="all-work" class="section-padding bg-secondary">
        <div class="container">
            <div class="section-label">02 / ALL WORK</div>
            <div class="d-flex justify-content-between align-items-end mb-4">
                <h2 class="display-section mb-0 text-light">EVERY FRAME. <br>EVERY STORY.</h2>
            </div>

            <!-- Search Toolbar (Categories Removed) -->
            <div class="d-flex justify-content-end mb-4">
                <div class="search-box">
                    <i class="bi bi-search"></i>
                    <input type="text" id="project-search" class="search-input" placeholder="SEARCH PROJECTS...">
                </div>
            </div>

            <!-- Full Project Grid -->
            <div class="portfolio-grid" id="full-portfolio-grid">
                <?php 
                if (empty($portfolio)) {
                    echo '<div class="col-12 text-center py-5"><h3 class="text-light opacity-75 fw-bold">THE NEXT FRAME COULD BE YOURS.</h3><a href="pricing.php" class="btn-premium btn-accent mt-3 fw-bold">START A PROJECT →</a></div>';
                } else {
                    $pCount = 1;
                    foreach ($portfolio as $item):
                        $num = str_pad($pCount++, 2, '0', STR_PAD_LEFT);
                        $catVal = strtoupper(trim($item['category'] ?? ''));
                        $titleVal = strtoupper(trim($item['project_title'] ?? ''));
                        $clientVal = strtoupper(trim($item['client_name'] ?? ''));
                        $thumbUrl = resolveImage($item['thumbnail'] ?? '', 'https://images.unsplash.com/photo-1492691527719-9d1e07e534b4?q=80&w=1600&auto=format&fit=crop');
                        $demoUrl = !empty($item['demo_video']) ? $item['demo_video'] : (!empty($item['video_file']) ? bf_media_url($item['video_file']) : '');
                ?>
                <a href="javascript:void(0)" onclick='openProjectPreview(<?= json_encode([
                    "title" => $item["project_title"] ?? "Project",
                    "client" => $item["client_name"] ?? "Client",
                    "category" => $item["category"] ?? "GENERAL",
                    "editing" => $item["editing_type"] ?? "Cinematic Edit",
                    "software" => $item["software_used"] ?? "Premiere Pro",
                    "desc" => $item["description"] ?? "Precision post-production crafted by BlackFrame Studio.",
                    "thumb" => $thumbUrl,
                    "video" => $demoUrl
                ], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)' class="portfolio-card project-item" data-category="<?= escape($catVal) ?>" data-search="<?= escape($titleVal . ' ' . $clientVal . ' ' . $catVal) ?>" data-cursor="VIEW">
                    <div class="portfolio-img-wrap">
                        <img src="<?= $thumbUrl ?>" alt="<?= escape($item['project_title']) ?>" class="portfolio-img" loading="lazy" decoding="async">
                        <div class="portfolio-play-btn"><i class="bi bi-play-fill"></i></div>
                        <div class="portfolio-overlay">
                            <div class="portfolio-meta-top">
                                <span class="portfolio-number"><?= $num ?></span>
                            </div>
                            <div class="portfolio-meta-bottom">
                                <h3 class="portfolio-title"><?= escape($item['project_title']) ?></h3>
                                <div class="portfolio-details">
                                    <span>Client: <strong class="text-accent"><?= escape($item['client_name'] ?? 'Client') ?></strong></span>
                                    <?php if(!empty($item['software_used'])): ?>
                                    <span>• Software: <strong><?= escape($item['software_used']) ?></strong></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </a>
                <?php 
                    endforeach;
                }
                ?>
            </div>

            <!-- Empty Filter Message -->
            <div id="no-results" class="text-center py-5 d-none">
                <h4 class="text-light opacity-75 fw-bold">No projects found matching your filter or search.</h4>
            </div>
        </div>
    </section>

    <!-- SECTION 03: CASE STUDIES -->
    <section class="section-padding">
        <div class="container">
            <div class="section-label">03 / CASE STUDIES</div>
            <h2 class="display-section mb-5 text-light">BEHIND <br>THE EDIT.</h2>
            
            <div class="row g-4">
                <?php 
                $caseStudies = array_slice($portfolio, 0, 2);
                foreach ($caseStudies as $cs):
                ?>
                <div class="col-lg-6">
                    <div class="case-card p-4 p-md-5 h-100 d-flex flex-column justify-content-between" data-cursor="READ">
                        <div>
                            <span class="text-accent small font-heading fw-bold mb-3 d-block">FEATURED PRODUCTION</span>
                            <h3 class="fs-2 mb-3 text-light fw-bold"><?= escape($cs['project_title']) ?></h3>
                            <p class="text-light opacity-90 fw-bold mb-4 lh-lg"><?= escape(!empty($cs['description']) ? $cs['description'] : 'A comprehensive deep dive into the raw footage ingestion, multi-cam synchronization, bespoke sound design, and master color grading for ' . $cs['client_name'] . '.') ?></p>
                            
                            <ul class="list-unstyled text-light opacity-85 fw-bold small mb-4">
                                <li class="mb-2"><strong class="text-accent">Client:</strong> <?= escape($cs['client_name']) ?></li>
                                <li class="mb-2"><strong class="text-accent">Editing Style:</strong> <?= escape($cs['editing_type'] ?? 'Cinematic') ?></li>
                                <li class="mb-2"><strong class="text-accent">Software:</strong> <?= escape($cs['software_used'] ?? 'Premiere Pro / DaVinci') ?></li>
                            </ul>
                        </div>
                        <a href="javascript:void(0)" onclick='openProjectPreview(<?= json_encode([
                            "title" => $cs["project_title"] ?? "Case Study",
                            "client" => $cs["client_name"] ?? "Client",
                            "category" => $cs["category"] ?? "COMMERCIAL",
                            "editing" => $cs["editing_type"] ?? "Cinematic",
                            "software" => $cs["software_used"] ?? "Premiere Pro / DaVinci",
                            "desc" => !empty($cs["description"]) ? $cs["description"] : ("A comprehensive deep dive into the raw footage ingestion, multi-cam synchronization, bespoke sound design, and master color grading for " . ($cs["client_name"] ?? "the client") . "."),
                            "thumb" => resolveImage($cs["thumbnail"] ?? "", "https://images.unsplash.com/photo-1574717024653-61fd2cf4d44d?q=80&w=1600&auto=format&fit=crop"),
                            "video" => !empty($cs["demo_video"]) ? $cs["demo_video"] : (!empty($cs["video_file"]) ? bf_media_url($cs["video_file"]) : "")
                        ], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)' class="btn-premium magnetic mt-3 fw-bold" data-cursor="VIEW">VIEW CASE STUDY →</a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>



    <!-- SECTION 05: SHOWREEL -->
    <section class="showreel-section">
        <div class="hero-bg" style="background-image: url('https://images.unsplash.com/photo-1601506521937-0121a7fc2a6b?q=80&w=2071&auto=format&fit=crop'); opacity: 0.3; z-index: -1;"></div>
        <div class="text-center z-1">
            <h2 class="display-huge mb-5 text-light font-heading" style="font-weight: bold;">WATCH <br>THE WORK</h2>
            <div class="play-btn mx-auto magnetic" data-cursor="PLAY" data-bs-toggle="modal" data-bs-target="#showreelModal">
                <i class="bi bi-play-fill" style="font-size: 3rem; margin-left: 5px; color: var(--text-light);"></i>
            </div>
            <p class="text-light opacity-90 fw-bold font-heading mt-4 text-uppercase" style="letter-spacing: 0.2em;">Blackframe Showreel 2026</p>
        </div>
    </section>

    <!-- SECTION 06: CLIENT TRUST MARQUEE -->
    <section class="py-5 bg-primary">
        <div class="container mb-4">
            <div class="section-label mb-0">05 / TRUSTED PARTNERS</div>
        </div>
        <div class="marquee" data-cursor="SWIPE">
            <div class="marquee-content">
                <?php
                $marqueeText = "";
                foreach($clients as $c) { $marqueeText .= "<span>• " . escape($c['name']) . "</span>"; }
                echo $marqueeText . $marqueeText;
                ?>
            </div>
        </div>
    </section>

    <!-- FOOTER -->
    <footer id="contact" class="footer">
        <div class="container">
            <div class="row mb-5 pb-5 border-bottom" style="border-color: var(--border-color) !important;">
                <div class="col-lg-6 mb-4 mb-lg-0">
                    <div class="section-label">06 / CONTACT</div>
                    <h2 class="display-section mb-4 text-light">TRANSFORMING <br>RAW FOOTAGE <br>INTO CINEMATIC STORIES.</h2>
                    <a href="contact.php" class="btn-premium magnetic fw-bold" data-cursor="CONTACT">GET IN TOUCH →</a>
                </div>
                <div class="col-lg-5 offset-lg-1">
                    <div class="row g-4 mt-lg-5 pt-lg-4">
                        <div class="col-sm-6">
                            <h6 class="text-uppercase text-light opacity-85 mb-3 font-heading fw-bold" style="letter-spacing: 0.1em;">Say Hello</h6>
                            <a href="mailto:<?= escape($settings['email']) ?>" class="d-block mb-2 text-light fw-bold hover-accent"><?= escape($settings['email']) ?></a>
                            <a href="tel:<?= escape($settings['phone']) ?>" class="d-block text-light fw-bold hover-accent"><?= escape($settings['phone']) ?></a>
                        </div>
                        <div class="col-sm-6">
                            <h6 class="text-uppercase text-light opacity-85 mb-3 font-heading fw-bold" style="letter-spacing: 0.1em;">Location</h6>
                            <p class="text-light fw-bold m-0"><?= escape($settings['location']) ?></p>
                        </div>
                        <div class="col-12 mt-5">
                            <h6 class="text-uppercase text-light opacity-85 mb-3 font-heading fw-bold" style="letter-spacing: 0.1em;">Socials</h6>
                            <div class="d-flex gap-4">
                                <a href="<?= escape($settings['instagram']) ?>" target="_blank" rel="noopener" class="text-light fw-bold text-uppercase small hover-accent" style="letter-spacing: 0.1em;">Instagram</a>
                                <a href="<?= escape($settings['youtube']) ?>" target="_blank" rel="noopener" class="text-light fw-bold text-uppercase small hover-accent" style="letter-spacing: 0.1em;">YouTube</a>
                                <a href="<?= escape($settings['linkedin']) ?>" target="_blank" rel="noopener" class="text-light fw-bold text-uppercase small hover-accent" style="letter-spacing: 0.1em;">LinkedIn</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Big Footer Logo Text -->
            <div class="footer-logo text-light">BLACKFRAME</div>
            
            <div class="d-flex flex-column flex-md-row justify-content-center align-items-center text-light opacity-85 fw-bold small font-heading text-uppercase text-center" style="letter-spacing: 0.1em;">
                <p class="mb-0">© <?= date('Y') ?> BlackFrame Studio. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- PROFILE MODAL (PREMIUM) -->
    <div class="modal fade" id="profileModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content p-0" style="background-color: var(--bg-secondary); border: 1px solid var(--border-color); overflow: hidden;">
                <div class="row g-0">
                    <!-- Left visual panel -->
                    <div class="col-md-5 d-flex flex-column align-items-center justify-content-center p-5 position-relative" style="background: var(--bg-tertiary);">
                        <div class="position-absolute top-50 start-50 translate-middle" style="width: 100%; height: 100%; background: radial-gradient(circle, var(--accent-glow) 0%, transparent 70%); z-index: 0; pointer-events: none;"></div>
                        <div class="z-1 text-center">
                            <div class="rounded-circle d-flex align-items-center justify-content-center border border-accent mb-4 mx-auto" style="width: 120px; height: 120px; background: rgba(255,107,0,0.1);">
                                <h1 class="display-3 mb-0 text-accent"><?= strtoupper(substr($client_name, 0, 1)) ?></h1>
                            </div>
                            <h3 class="font-heading mb-1"><?= escape($client_name) ?></h3>
                            <span class="badge bg-dark border border-secondary px-3 py-2 font-heading shadow mt-2">PREMIUM CLIENT</span>
                        </div>
                    </div>
                    <!-- Right details panel -->
                    <div class="col-md-7 p-5">
                        <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom border-secondary">
                            <h4 class="font-heading text-accent mb-0" style="letter-spacing: 0.1em;">ACCOUNT DETAILS</h4>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        
                        <div class="mb-4">
                            <label class="eyebrow d-block mb-1 text-muted">FULL NAME</label>
                            <div class="fs-5 text-uppercase"><?= escape($client_name) ?></div>
                        </div>
                        
                        <div class="mb-4">
                            <label class="eyebrow d-block mb-1 text-muted">EMAIL ADDRESS</label>
                            <div class="fs-5"><?= escape($client_email) ?></div>
                        </div>

                        <div class="mb-4">
                            <label class="eyebrow d-block mb-1 text-muted">ACCOUNT STATUS</label>
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi bi-check-circle-fill text-success fs-5"></i>
                                <span class="text-uppercase">ACTIVE & VERIFIED</span>
                            </div>
                        </div>
                        
                        <div class="mt-5 pt-4 border-top border-secondary d-flex gap-3">
                            <a href="video.php" class="btn-premium btn-accent w-100 justify-content-center text-decoration-none">VIEW MY VIDEOS →</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Notifications Modal -->
    <div class="modal fade" id="notificationsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content p-4 border-secondary shadow-lg">
                <div class="modal-header border-0 pb-0 mb-3">
                    <h5 class="modal-title font-heading text-accent">YOUR NOTIFICATIONS</h5>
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

    <!-- PROJECT PREVIEW MODAL -->
    <div class="modal fade" id="projectPreviewModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content" style="background-color: var(--bg-secondary); border: 1px solid var(--border-color);">
                <div class="modal-header border-bottom border-secondary">
                    <div>
                        <span class="d-none" id="ppCategory"></span>
                        <h4 class="font-heading text-light mb-0" id="ppTitle">Project Title</h4>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close" onclick="closeProjectPreview()"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="ratio ratio-16x9 mb-4 rounded overflow-hidden bg-dark border border-secondary" id="ppMediaWrap"></div>
                    <p class="text-light opacity-90 mb-3" id="ppDesc"></p>
                    <div class="row g-3 small font-heading text-uppercase">
                        <div class="col-md-4"><span class="text-muted d-block">Client</span><strong class="text-accent" id="ppClient"></strong></div>
                        <div class="col-md-4"><span class="text-muted d-block">Editing Scope</span><strong id="ppEditing"></strong></div>
                        <div class="col-md-4"><span class="text-muted d-block">Software Stack</span><strong id="ppSoftware"></strong></div>
                    </div>
                </div>
                <div class="modal-footer border-top border-secondary">
                    <a href="start-project.php" class="btn-premium btn-accent">BOOK SIMILAR EDIT →</a>
                </div>
            </div>
        </div>
    </div>

    <!-- SHOWREEL MODAL -->
    <div class="modal fade" id="showreelModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content" style="background-color: var(--bg-secondary); border: 1px solid var(--border-color);">
                <div class="modal-header border-0">
                    <h5 class="modal-title font-heading text-accent">BLACKFRAME SHOWREEL 2026</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-0">
                    <div class="ratio ratio-16x9">
                        <video controls style="width:100%; height:100%;">
                            <source src="https://www.w3schools.com/html/mov_bbb.mp4" type="video/mp4">
                        </video>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/ScrollTrigger.min.js"></script>
    
    <script>
        function extractYouTubeId(url) {
            if (!url) return null;
            const regExp = /^.*(youtu.be\/|v\/|u\/\w\/|embed\/|watch\?v=|&v=|shorts\/)([^#&?]*).*/;
            const match = url.match(regExp);
            return (match && match[2].length === 11) ? match[2] : null;
        }

        function openProjectPreview(data) {
            if (document.getElementById('ppCategory')) document.getElementById('ppCategory').textContent = data.category || '';
            document.getElementById('ppTitle').textContent = data.title || 'Project';
            document.getElementById('ppClient').textContent = data.client || 'Night_Fury';
            document.getElementById('ppEditing').textContent = data.editing || 'Cinematic Edit';
            document.getElementById('ppSoftware').textContent = data.software || 'Premiere Pro';
            document.getElementById('ppDesc').textContent = data.desc || '';

            const wrap = document.getElementById('ppMediaWrap');
            const v = (data.video || '').trim();
            const ytId = extractYouTubeId(v);

            if (ytId) {
                wrap.innerHTML = `<iframe src="https://www.youtube.com/embed/${ytId}?autoplay=1&rel=0&modestbranding=1" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen style="border:0;width:100%;height:100%;"></iframe>`;
            } else if (v.match(/\.(mp4|webm|ogg)$/i)) {
                wrap.innerHTML = `<video src="${v}" controls autoplay style="width:100%;height:100%;"></video>`;
            } else if (data.thumb) {
                wrap.innerHTML = `<img src="${data.thumb}" alt="${data.title}" style="width:100%;height:100%;object-fit:cover;">`;
            }
            new bootstrap.Modal(document.getElementById('projectPreviewModal')).show();
        }
        function closeProjectPreview() {
            document.getElementById('ppMediaWrap').innerHTML = '';
        }
        document.getElementById('projectPreviewModal')?.addEventListener('hidden.bs.modal', closeProjectPreview);
        document.getElementById('showreelModal')?.addEventListener('hidden.bs.modal', function () {
            this.querySelectorAll('video').forEach(v => v.pause());
        });
    </script>
    
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            gsap.registerPlugin(ScrollTrigger);
            
            // 1. Preloader Timeline
            const tl = gsap.timeline();
            tl.fromTo('.l-t1', { y: '100%' }, { y: '0%', duration: 0.8, ease: 'power4.out', delay: 0.2 })
              .fromTo('.l-t2', { y: '100%' }, { y: '0%', duration: 0.8, ease: 'power4.out' }, "-=0.6")
              .to('.loader-text', { opacity: 0, duration: 0.5, delay: 0.5 })
              .to('#preloader', { y: '-100%', duration: 1, ease: 'power4.inOut' })
              .set('#preloader', { display: 'none' });

            tl.fromTo('.gs-reveal', { y: 30, opacity: 0 }, { y: 0, opacity: 1, duration: 1, stagger: 0.1, ease: 'power3.out' }, "-=0.5")
              .fromTo('.gs-title', { y: 50, opacity: 0 }, { y: 0, opacity: 1, duration: 1.2, ease: 'power4.out' }, "-=0.8");

            // 2. Custom Cursor
            const cursor = document.getElementById('custom-cursor');
            if (window.matchMedia("(pointer: fine)").matches && cursor) {
                document.addEventListener('mousemove', (e) => {
                    cursor.style.left = e.clientX + 'px';
                    cursor.style.top = e.clientY + 'px';
                });

                document.querySelectorAll('a, button, .magnetic, [data-cursor]').forEach(el => {
                    el.addEventListener('mouseenter', () => {
                        cursor.classList.add('active');
                        let text = el.getAttribute('data-cursor');
                        cursor.setAttribute('data-text', text || '');
                    });
                    el.addEventListener('mouseleave', () => {
                        cursor.classList.remove('active');
                        cursor.setAttribute('data-text', '');
                    });
                });
            }

            // 3. Magnetic Buttons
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

            // 4. Navbar Scroll
            const nav = document.querySelector('.bf-nav');
            window.addEventListener('scroll', () => {
                if (window.scrollY > 50) { nav.classList.add('scrolled'); } 
                else { nav.classList.remove('scrolled'); }
            });

            // 5. Mobile Menu Toggle
            const menuToggle = document.getElementById('menu-toggle');
            const menuClose = document.getElementById('menu-close');
            const mobileMenu = document.getElementById('mobile-menu');
            const mobileLinks = document.querySelectorAll('.mobile-link');
            
            if (menuToggle && mobileMenu) {
                menuToggle.addEventListener('click', () => { mobileMenu.classList.add('open'); });
                menuClose.addEventListener('click', () => { mobileMenu.classList.remove('open'); });
                mobileLinks.forEach(link => {
                    link.addEventListener('click', () => { mobileMenu.classList.remove('open'); });
                });
            }

            // 6. Before/After Slider Logic
            const baContainer = document.getElementById('ba-container');
            const baBefore = document.getElementById('ba-before');
            const baSlider = document.getElementById('ba-slider');
            
            if (baContainer && baBefore && baSlider) {
                let isDragging = false;
                const slide = (e) => {
                    if (!isDragging) return;
                    let x = e.type.includes('mouse') ? e.clientX : e.touches[0].clientX;
                    let rect = baContainer.getBoundingClientRect();
                    let position = ((x - rect.left) / rect.width) * 100;
                    if(position < 0) position = 0;
                    if(position > 100) position = 100;
                    baBefore.style.clipPath = `inset(0 ${100 - position}% 0 0)`;
                    baSlider.style.left = `${position}%`;
                };

                baContainer.addEventListener('mousedown', () => isDragging = true);
                baContainer.addEventListener('touchstart', () => isDragging = true, {passive: true});
                window.addEventListener('mouseup', () => isDragging = false);
                window.addEventListener('touchend', () => isDragging = false);
                window.addEventListener('mousemove', slide);
                window.addEventListener('touchmove', slide, {passive: true});
            }

            // 7. Instant Category Filter & Search
            const filterBtns = document.querySelectorAll('.filter-btn');
            const projectItems = document.querySelectorAll('.project-item');
            const searchInput = document.getElementById('project-search');
            const noResults = document.getElementById('no-results');

            let searchQuery = '';

            function filterProjects() {
                let visibleCount = 0;
                projectItems.forEach(item => {
                    let text = (item.getAttribute('data-search') || '').toUpperCase();
                    let matchesSearch = (searchQuery === '' || text.includes(searchQuery));

                    if (matchesSearch) {
                        item.style.display = 'block';
                        visibleCount++;
                    } else {
                        item.style.display = 'none';
                    }
                });

                if (noResults) {
                    if (visibleCount === 0) {
                        noResults.classList.remove('d-none');
                    } else {
                        noResults.classList.add('d-none');
                    }
                }
            }

            if (searchInput) {
                searchInput.addEventListener('input', (e) => {
                    searchQuery = e.target.value.trim().toUpperCase();
                    filterProjects();
                });
            }
        });
    </script>
</body>
</html>