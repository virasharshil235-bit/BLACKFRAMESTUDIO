<?php
/**
 * BLACKFRAME STUDIO
 * File: index.php
 * Architecture: PHP 8+, PDO, GSAP, HTML5, CSS3
 */

// 1. Database Configuration & Real Session (Shared Config)
require_once __DIR__ . '/../config/db.php';
$dbConnected = isset($pdo);

$client_name = $_SESSION['user_name'] ?? 'Client';
$client_email = $_SESSION['user_email'] ?? '';
$notifications = []; // Empty array for notifications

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
// 3. Data Fetching with Graceful Fallbacks
$services = [];
$portfolio = [];
$team = [];
$clients = [];
$testimonials = [];
$pricing = [];
$settings = [
    'email' => 'hello@blackframestudio.com',
    'phone' => '+91 98765 43210',
    'location' => 'Surat, India — Working Globally',
    'instagram' => 'https://instagram.com',
    'youtube' => 'https://youtube.com',
    'linkedin' => 'https://linkedin.com'
];

if ($dbConnected) {
    try {
        // Services
        $stmt = $pdo->query("SELECT * FROM services WHERE LOWER(status) = 'active' ORDER BY sort_order ASC, id DESC LIMIT 6");
        if($stmt) $services = $stmt->fetchAll();

        // Portfolio (matches 'Featured', 'Yes', or '1' and Completed/Active)
        $stmt = $pdo->query("SELECT * FROM portfolio WHERE LOWER(status) IN ('completed', 'active') AND (featured = '1' OR LOWER(featured) IN ('featured', 'yes')) ORDER BY sort_order ASC, id DESC LIMIT 6");
        if($stmt) $portfolio = $stmt->fetchAll();
        if (empty($portfolio)) {
            $stmt = $pdo->query("SELECT * FROM portfolio WHERE LOWER(status) IN ('completed', 'active') ORDER BY id DESC LIMIT 6");
            if($stmt) $portfolio = $stmt->fetchAll();
        }

        // Team
        $stmt = $pdo->query("SELECT * FROM team WHERE LOWER(status) = 'active' ORDER BY is_core DESC, sort_order ASC, id ASC LIMIT 6");
        if($stmt) $team = $stmt->fetchAll();

        // Clients
        $stmt = $pdo->query("SELECT * FROM clients WHERE LOWER(status) = 'active' ORDER BY sort_order ASC, id DESC");
        if($stmt) $clients = $stmt->fetchAll();

        // Testimonials
        $stmt = $pdo->query("SELECT * FROM testimonials WHERE LOWER(status) = 'active' ORDER BY sort_order ASC, id DESC LIMIT 5");
        if($stmt) $testimonials = $stmt->fetchAll();

        // Pricing
        $stmt = $pdo->query("SELECT * FROM pricing WHERE LOWER(status) = 'active' ORDER BY sort_order ASC, id ASC LIMIT 3");
        if($stmt) $pricing = $stmt->fetchAll();

        // Settings
        $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
        if($stmt) {
            while ($row = $stmt->fetch()) {
                if (!empty($row['setting_value'])) {
                    $settings[$row['setting_key']] = $row['setting_value'];
                }
            }
        }
    } catch (Exception $e) {
        // Fail silently and use fallbacks
    }
}

// Fallback Data
if (empty($services)) {
    $services = [
        ['title' => 'CINEMATIC EDIT', 'description' => 'High-end color graded storytelling.', 'price' => 1200, 'price_unit' => '/ REEL'],
        ['title' => 'VELOCITY EDIT', 'description' => 'Fast-paced, high-retention cuts.', 'price' => 1200, 'price_unit' => '/ REEL'],
        ['title' => 'COMMERCIAL EDIT', 'description' => 'Premium ads for brands.', 'price' => 2500, 'price_unit' => '/ PROJECT'],
        ['title' => 'DOCUMENTARY', 'description' => 'Long-form narrative building.', 'price' => 5000, 'price_unit' => '/ PROJECT']
    ];
}
if (empty($portfolio)) {
    $portfolio = [
        ['project_title' => 'NEON DREAMS', 'client_name' => 'Sony Music', 'category' => 'MUSIC VIDEO', 'thumbnail' => ''],
        ['project_title' => 'URBAN RUN', 'client_name' => 'Nike', 'category' => 'COMMERCIAL', 'thumbnail' => ''],
        ['project_title' => 'THE CREATOR', 'client_name' => 'Tech MKB', 'category' => 'VLOG', 'thumbnail' => ''],
        ['project_title' => 'NIGHT SHIFT', 'client_name' => 'Porsche', 'category' => 'AUTOMOTIVE', 'thumbnail' => '']
    ];
}
if (empty($team)) {
    $team = [
        ['name' => 'Alex Rivera', 'role' => 'Lead Video Editor', 'image' => ''],
        ['name' => 'Sarah Chen', 'role' => 'Colorist & Visual Artist', 'image' => ''],
        ['name' => 'Marcus Vance', 'role' => 'Sound Designer & VFX', 'image' => '']
    ];
}
if (empty($clients)) {
    $clients = [['name' => 'NIKE'], ['name' => 'SONY'], ['name' => 'RED BULL'], ['name' => 'PUMA'], ['name' => 'GYMSHARK']];
}
if (empty($pricing)) {
    $pricing = [
        [
            'package_name' => 'ESSENTIAL',
            'description' => 'Perfect for quick social media content.',
            'price' => 1500,
            'price_unit' => '/ REEL',
            'popular' => 0,
            'features' => "Color Grading\nBasic Transitions\nAudio Mixing"
        ],
        [
            'package_name' => 'PREMIUM',
            'description' => 'Advanced editing for YouTube and Ads.',
            'price' => 5000,
            'price_unit' => '/ PROJECT',
            'popular' => 1,
            'features' => "Advanced VFX\nSound Design\nMotion Graphics\n2 Revisions"
        ],
        [
            'package_name' => 'CINEMATIC',
            'description' => 'Full-scale documentary or commercial edit.',
            'price' => 12000,
            'price_unit' => '/ PROJECT',
            'popular' => 0,
            'features' => "Master Color Grade\nCustom Sound Score\nUnlimited Revisions\nSource Files"
        ]
    ];
}

// Client Edited Videos Data (With Video URLs included)
$client_videos = [
    [
        'id' => 1,
        'title' => 'Client Final Master Cut',
        'category' => 'Edited Project',
        'duration' => '02:15',
        'thumbnail' => 'https://images.unsplash.com/photo-1536240478700-b869070f9279?q=80&w=2000&auto=format&fit=crop',
        'video_url' => 'https://www.w3schools.com/html/mov_bbb.mp4'
    ],
    [
        'id' => 2,
        'title' => 'Instagram Reel Deliverable',
        'category' => 'Social Edit',
        'duration' => '00:45',
        'thumbnail' => 'https://images.unsplash.com/photo-1574717024653-61fd2cf4d44d?q=80&w=2000&auto=format&fit=crop',
        'video_url' => 'https://www.w3schools.com/html/mov_bbb.mp4'
    ],
    [
        'id' => 3,
        'title' => 'Color Graded Commercial',
        'category' => 'Final Edit',
        'duration' => '03:30',
        'thumbnail' => 'https://images.unsplash.com/photo-1514525253161-7a46d19cd819?q=80&w=2000&auto=format&fit=crop',
        'video_url' => 'https://www.w3schools.com/html/mov_bbb.mp4'
    ],
    [
        'id' => 4,
        'title' => 'YouTube Brand Video',
        'category' => '4K Master',
        'duration' => '01:50',
        'thumbnail' => 'https://images.unsplash.com/photo-1601506521937-0121a7fc2a6b?q=80&w=2000&auto=format&fit=crop',
        'video_url' => 'https://www.w3schools.com/html/mov_bbb.mp4'
    ]
];
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BlackFrame Studio —  Video Editing Agency</title>
    <meta name="description" content="BlackFrame Studio transforms raw footage into cinematic stories through professional video editing, color grading, motion graphics and storytelling.">
    <meta name="theme-color" content="#050505">
    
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
            font-weight: 600; overflow-x: hidden; scroll-behavior: smooth;
        }
        ::selection { background: var(--accent); color: var(--bg-primary); }
        a { color: #FFFFFF !important; text-decoration: none; transition: 0.3s ease; font-weight: 700 !important; opacity: 1 !important; }
        a:hover { color: var(--accent) !important; }
        
        h1, h2, h3, h4, h5, h6, .font-heading { font-family: var(--font-heading); text-transform: uppercase; font-weight: 800 !important; color: #FFFFFF !important; }
        p, span, div, label, li { color: #FFFFFF !important; font-weight: 700; opacity: 1 !important; }

        .text-accent { color: var(--accent) !important; font-weight: 800 !important; }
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
        .btn-premium:hover, .btn-premium:focus, .btn-premium:active { color: #FFFFFF !important; border-color: var(--accent) !important; background: rgba(255, 85, 0, 0.22) !important; box-shadow: 0 0 20px rgba(255, 85, 0, 0.35); }
        .btn-accent, .btn-accent * { background: var(--accent) !important; color: var(--bg-primary) !important; border: none !important; font-weight: 800 !important; }
        
        /* Sections */
        .section-padding { padding: 8rem 0; }
        .section-label { display: flex; align-items: center; gap: 1rem; margin-bottom: 2rem; font-family: var(--font-heading); font-size: 0.85rem; color: #FFFFFF !important; font-weight: 800 !important; letter-spacing: 0.15em; opacity: 0.9 !important; }
        .section-label::before { content: ''; width: 30px; height: 2px; background: var(--accent); }

        /* Hero */
        .hero { position: relative; height: 100vh; display: flex; align-items: center; overflow: hidden; }
        .hero-bg { position: absolute; inset: 0; background: url('https://images.unsplash.com/photo-1492691527719-9d1e07e534b4?q=80&w=2071&auto=format&fit=crop') center/cover; z-index: -2; opacity: 0.4; filter: contrast(1.2) grayscale(0.5); }
        .hero-overlay { position: absolute; inset: 0; background: radial-gradient(circle at center, transparent 0%, var(--bg-primary) 100%); z-index: -1; }
        
        /* Services */
        .service-row {
            padding: 2.5rem 0; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;
            transition: all 0.4s ease; cursor: pointer;
        }
        .service-row:first-child { border-top: 1px solid var(--border-color); }
        .service-row:hover { background: var(--bg-secondary); padding-left: 2rem; padding-right: 2rem; border-color: var(--accent); }

        /* Portfolio */
        .portfolio-grid { display: grid; gap: 2rem; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); }
        .portfolio-item { position: relative; overflow: hidden; aspect-ratio: 4/5; border-radius: 8px; background: var(--bg-tertiary); border: 1px solid var(--border-color); }
        .portfolio-item:nth-child(4n-3), .portfolio-item:nth-child(4n) { grid-column: span 2; aspect-ratio: 16/9; }
        @media (max-width: 768px) { .portfolio-item { grid-column: span 1 !important; aspect-ratio: 1/1 !important; } }
        .portfolio-img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.7s ease; filter: grayscale(0.5); }
        .portfolio-overlay {
            position: absolute; inset: 0; background: linear-gradient(to top, rgba(5,5,5,0.95), transparent);
            display: flex; flex-direction: column; justify-content: flex-end; padding: 2.5rem; opacity: 0; transition: all 0.5s ease;
        }
        .portfolio-item:hover .portfolio-img { transform: scale(1.05); filter: grayscale(0); }
        .portfolio-item:hover .portfolio-overlay { opacity: 1; }

        /* Showreel */
        .showreel-section { height: 80vh; position: relative; display: flex; align-items: center; justify-content: center; overflow: hidden; background: #000; }
        .play-btn {
            width: 120px; height: 120px; border-radius: 50%; border: 1px solid var(--border-color); background: rgba(5,5,5,0.5);
            backdrop-filter: blur(5px); display: flex; align-items: center; justify-content: center; cursor: pointer; transition: all 0.4s ease;
        }
        .play-btn:hover { background: var(--accent); border-color: var(--accent); transform: scale(1.1); color: var(--bg-primary); }

        /* Before/After */
        .ba-container { position: relative; width: 100%; height: 60vh; max-height: 600px; overflow: hidden; border-radius: 8px; cursor: ew-resize; border: 1px solid var(--border-color); }
        .ba-image { position: absolute; top: 0; left: 0; width: 100%; height: 100%; object-fit: cover; }
        .ba-before { z-index: 2; clip-path: inset(0 50% 0 0); }
        .ba-slider {
            position: absolute; top: 0; bottom: 0; left: 50%; width: 3px; background: var(--accent); z-index: 3;
            transform: translateX(-50%); pointer-events: none; display: flex; align-items: center; justify-content: center;
        }
        .ba-slider-btn { width: 44px; height: 44px; background: var(--accent); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: var(--bg-primary); box-shadow: 0 0 20px rgba(255,107,0,0.5); font-size: 1.2rem; }

        /* Marquee */
        .marquee { overflow: hidden; white-space: nowrap; padding: 3rem 0; border-top: 1px solid var(--border-color); border-bottom: 1px solid var(--border-color); background: var(--bg-secondary); }
        .marquee-content { display: inline-block; animation: marquee 20s linear infinite; font-family: var(--font-heading); font-size: 1.5rem; color: #FFFFFF !important; opacity: 0.9; font-weight: 800 !important; letter-spacing: 0.1em; }
        .marquee-content span { margin: 0 3rem; opacity: 0.8; transition: 0.3s; }
        .marquee-content span:hover { color: var(--accent) !important; opacity: 1; }
        @keyframes marquee { 0% { transform: translateX(0); } 100% { transform: translateX(-50%); } }

        /* Pricing */
        .pricing-card { background: var(--bg-secondary); border: 1px solid var(--border-color); padding: 3rem; border-radius: 8px; height: 100%; transition: 0.3s; }
        .pricing-card.popular { border-color: var(--accent); background: linear-gradient(180deg, rgba(255,107,0,0.08) 0%, var(--bg-secondary) 100%); }
        .pricing-price { font-size: 3rem; font-family: var(--font-heading); font-weight: 800 !important; color: #FFFFFF !important; }

        /* YOUR VIDEO Section Styling (Client Delivery) */
        .video-card { background: var(--bg-tertiary); border: 1px solid var(--border-color); border-radius: 8px; overflow: hidden; transition: all 0.4s ease; cursor: pointer; }
        .video-card:hover { border-color: var(--accent); transform: translateY(-6px); box-shadow: 0 10px 30px rgba(0,0,0,0.6); }
        .video-thumb { position: relative; aspect-ratio: 16/9; overflow: hidden; }
        .video-thumb img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.6s ease; filter: brightness(0.8); }
        .video-card:hover .video-thumb img { transform: scale(1.08); filter: brightness(1); }
        .video-play-btn {
            position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 60px; height: 60px;
            background: rgba(255, 107, 0, 0.9); color: var(--bg-primary); border-radius: 50%;
            display: flex; align-items: center; justify-content: center; font-size: 1.5rem; transition: transform 0.3s ease, background 0.3s ease;
        }
        .video-card:hover .video-play-btn { transform: translate(-50%, -50%) scale(1.15); background: #ffffff; color: var(--accent); }
        .duration-badge { position: absolute; bottom: 12px; right: 12px; background: rgba(5, 5, 5, 0.85); padding: 4px 8px; border-radius: 4px; font-size: 0.75rem; font-family: var(--font-heading); font-weight: 800 !important; }

        /* Video Player Container Styling */
        #active-video-container { display: none; background: var(--bg-tertiary); border: 1px solid var(--accent); border-radius: 8px; padding: 1.5rem; margin-bottom: 2.5rem; }

        /* Contact Section */
        .contact-section { background: var(--bg-primary); border-top: 1px solid var(--border-color); padding: 6rem 0; }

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
            <span class="l-t2 text-accent" style="font-size: 0.5em;">STUDIO</span>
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
                <button class="btn text-light fs-1" id="menu-close" style="border:none; background:none;">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
            <nav class="d-flex flex-column gap-3">
                <a href="index.php" class="mobile-link text-accent">Home</a>
                <a href="services.php" class="mobile-link">Services</a>
                <a href="work.php" class="mobile-link">Work</a>
                <a href="team.php" class="mobile-link">Team</a>
                <a href="pricing.php" class="mobile-link">Pricing</a>
                <a href="video.php" class="mobile-link">Your Video</a>
                <a href="contact.php" class="mobile-link">Contact</a>
                
                <hr class="border-secondary my-3 w-50">
                <a href="#" data-bs-toggle="modal" data-bs-target="#profileModal" class="mobile-link" style="font-size: 1.5rem;"><i class="bi bi-person me-2 text-accent"></i> My Profile</a>
                <a href="logout.php" class="mobile-link text-danger" style="font-size: 1.5rem;"><i class="bi bi-box-arrow-right me-2"></i> Logout</a>
            </nav>
        </div>
    </div>

    <!-- SECTION 00: HERO -->
    <section class="hero">
        <div class="hero-bg"></div>
        <div class="hero-overlay"></div>
        
        <div class="container position-relative z-1">
            <div class="row">
                <div class="col-lg-10">
                    <p class="eyebrow mb-4 gs-reveal">BLACKFRAME STUDIO® // CREATIVE POST-PRODUCTION</p>
                    <h1 class="display-huge mb-4 gs-title text-uppercase">
                        We Turn <br>
                        RAW FOOTAGE<br>
                        Into Stories.
                    </h1>
                    <p class="fs-5 mb-5 mw-50 gs-reveal" style="max-width: 600px; line-height: 1.6;">
                        Premium video editing crafted for creators, brands and businesses that refuse to look ordinary. From cinematic storytelling to fast-paced social content, we transform raw footage into content people remember.
                    </p>
                    <div class="d-flex flex-wrap gap-4 gs-reveal">
                        <a href="pricing.php" class="btn-premium btn-accent magnetic" data-cursor="BOOK">START A PROJECT ↗</a>
                        <a href="work.php" class="btn-premium magnetic" data-cursor="VIEW">EXPLORE OUR WORK ↓</a>
                    </div>
                </div>
            </div>
        </div>

        <div class="position-absolute bottom-0 start-0 w-100 p-4 d-none d-md-flex justify-content-between font-heading text-uppercase" style="font-size: 0.85rem; letter-spacing: 0.1em; opacity: 0.8;">
            <span class="gs-reveal">Based in India</span>
            <span class="gs-reveal">Scroll to Explore ↓</span>
            <span class="gs-reveal">Working Globally</span>
        </div>
    </section>

    <!-- SECTION 01: INTRODUCTION -->
    <section class="section-padding bg-primary">
        <div class="container">
            <div class="section-label">01 / THE STUDIO</div>
            <div class="row align-items-end">
                <div class="col-lg-8">
                    <h2 class="display-section mb-4 mb-lg-0 gs-fade-up">
                        WE DON'T JUST <br>EDIT VIDEOS. <br>
                        <span class="text-accent">WE BUILD <br>EXPERIENCES.</span>
                    </h2>
                </div>
                <div class="col-lg-4 pb-3 gs-fade-up">
                    <p class="mb-4 text-uppercase" style="letter-spacing: 0.05em; line-height: 1.8; opacity: 0.9;">
                        BlackFrame Studio transforms raw footage into cinematic visual stories through precise editing, color grading, motion design, and immersive sound.
                    </p>
                    <a href="team.php" class="btn-premium magnetic" data-cursor="READ">DISCOVER BLACKFRAME →</a>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 02: SERVICES -->
    <section id="services" class="section-padding" style="background: var(--bg-secondary);">
        <div class="container">
            <div class="section-label">02 / CAPABILITIES</div>
            <div class="d-flex justify-content-between align-items-end mb-5 gs-fade-up">
                <h2 class="display-section mb-0">WHAT <br>WE DO.</h2>
                <a href="services.php" class="text-accent text-uppercase d-none d-md-block" style="letter-spacing: 0.1em;">VIEW ALL SERVICES →</a>
            </div>

            <div class="services-list gs-fade-up">
                <?php $i = 1; foreach ($services as $srv): ?>
                <div class="service-row" data-cursor="EXPLORE">
                    <div class="d-flex align-items-center gap-4 gap-md-5">
                        <span class="font-heading fs-5" style="opacity: 0.8;">0<?= $i++; ?></span>
                        <div>
                            <h3 class="mb-1 fs-3"><?= escape($srv['title']) ?></h3>
                            <p class="mb-0 small text-uppercase" style="letter-spacing: 0.05em; opacity: 0.85;"><?= escape($srv['description']) ?></p>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-4">
                        <div class="text-end d-none d-md-block">
                            <span class="d-block font-heading fs-5">₹<?= number_format((float)($srv['price'] ?? 0)) ?></span>
                            <span class="small" style="opacity: 0.7;"><?= escape($srv['price_unit'] ?? '') ?></span>
                        </div>
                        <i class="bi bi-arrow-right fs-3"></i>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- SECTION 03: PORTFOLIO -->
    <section id="work" class="section-padding">
        <div class="container">
            <div class="section-label">03 / SELECTED WORK</div>
            <div class="d-flex justify-content-between align-items-end mb-5 gs-fade-up">
                <h2 class="display-section mb-0">OUR <br>WORK.</h2>
                <p class="mb-2 text-uppercase d-none d-md-block" style="letter-spacing: 0.1em; opacity: 0.85;">A frame is never just a frame.</p>
            </div>

            <div class="portfolio-grid gs-fade-up">
                <?php foreach ($portfolio as $item): ?>
                <a href="work.php" class="portfolio-item" data-cursor="VIEW">
                    <img src="<?= resolveImage($item['thumbnail'] ?? '', 'https://images.unsplash.com/photo-1574717024653-61fd2cf4d44d?q=80&w=2070&auto=format&fit=crop') ?>" alt="<?= escape($item['project_title']) ?>" class="portfolio-img" loading="lazy" decoding="async">
                    <div class="portfolio-overlay">
                        <span class="portfolio-category text-accent"><?= escape($item['category']) ?></span>
                        <h3 class="fs-2 mb-1"><?= escape($item['project_title']) ?></h3>
                        <p class="mb-0 small" style="opacity: 0.9;"><?= escape($item['client_name']) ?></p>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
            
            <div class="text-center mt-5 gs-fade-up">
                <a href="work.php" class="btn-premium magnetic" data-cursor="VIEW">VIEW ALL WORK →</a>
            </div>
        </div>
    </section>

    <!-- SECTION 04: TEAM SECTION -->
    <section id="team" class="section-padding bg-secondary">
        <div class="container">
            <div class="section-label">04 / THE CREATIVES</div>
            <div class="d-flex justify-content-between align-items-end mb-5 gs-fade-up">
                <div>
                    <h2 class="display-section mb-0">MEET THE <br><span class="text-accent">TEAM.</span></h2>
                </div>
                <a href="team.php" class="btn-premium magnetic d-none d-md-inline-flex" data-cursor="VIEW">
                    OUR TEAM →
                </a>
            </div>

            <div class="row g-4 gs-fade-up">
                <?php foreach (array_slice($team, 0, 3) as $member): ?>
                <div class="col-md-4">
                    <div class="p-4 border rounded text-center h-100 d-flex flex-column justify-content-between" style="border-color: var(--border-color) !important; background: var(--bg-tertiary);">
                        <div>
                            <div class="mb-3 mx-auto overflow-hidden rounded-circle" style="width: 100px; height: 100px; background: var(--bg-secondary);">
                                <img src="<?= resolveImage($member['image'] ?? '', 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?q=80&w=500&auto=format&fit=crop') ?>" alt="<?= escape($member['name']) ?>" class="w-100 h-100 object-fit-cover">
                            </div>
                            <h4 class="fs-4 mb-1"><?= escape($member['name']) ?></h4>
                            <p class="text-accent small font-heading mb-0"><?= escape($member['role'] ?? 'Creative Specialist') ?></p>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- SECTION 05: SHOWREEL -->
    <section class="showreel-section">
        <div class="hero-bg" style="background-image: url('https://images.unsplash.com/photo-1601506521937-0121a7fc2a6b?q=80&w=2071&auto=format&fit=crop'); opacity: 0.3; z-index: -1;"></div>
        <div class="text-center z-1 gs-fade-up">
            <h2 class="display-huge mb-5">THE <br>SHOWREEL</h2>
            <div class="play-btn mx-auto magnetic" data-cursor="PLAY" data-bs-toggle="modal" data-bs-target="#videoModal">
                <i class="bi bi-play-fill" style="font-size: 3rem; margin-left: 5px;"></i>
            </div>
        </div>
    </section>



    <!-- SECTION 07: CLIENTS MARQUEE -->
    <section class="py-5" style="background: var(--bg-primary);">
        <div class="container mb-4">
            <div class="section-label mb-0">05 / TRUSTED BY</div>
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

    <!-- SECTION 08: PRICING -->
    <section id="pricing" class="section-padding">
        <div class="container">
            <div class="section-label">06 / INVESTMENT</div>
            <h2 class="display-section mb-5 gs-fade-up">SIMPLE. <br>TRANSPARENT.</h2>
            
            <div class="row g-4 justify-content-center gs-fade-up">
                <?php foreach ($pricing as $plan): $isPop = ($plan['popular'] ?? 0) == 1; ?>
                <div class="col-lg-4 col-md-6">
                    <div class="pricing-card <?= $isPop ? 'popular' : '' ?> position-relative" data-cursor="BOOK">
                        <?php if($isPop): ?>
                        <div class="position-absolute top-0 end-0 mt-3 me-3">
                            <span class="badge bg-accent text-dark px-3 py-2 font-heading" style="letter-spacing: 0.1em;">MOST POPULAR</span>
                        </div>
                        <?php endif; ?>
                        
                        <h3 class="fs-4 mb-2"><?= escape($plan['package_name']) ?></h3>
                        <p class="small mb-4" style="opacity: 0.85;"><?= escape($plan['description']) ?></p>
                        
                        <div class="mb-4">
                            <span class="pricing-price">₹<?= number_format((float)($plan['price'] ?? 0)) ?></span>
                            <span class="small" style="opacity: 0.7;"><?= escape($plan['price_unit'] ?? '') ?></span>
                        </div>
                        
                        <hr style="border-color: var(--border-color); margin: 2rem 0;">
                        
                        <ul class="list-unstyled mb-5">
                            <?php 
                            $feats = explode("\n", $plan['features'] ?? '');
                            foreach($feats as $f): if(trim($f)):
                            ?>
                            <li class="mb-3 small d-flex align-items-center gap-2" style="opacity: 0.95;">
                                <i class="bi bi-check2 text-accent"></i> <?= escape(trim($f)) ?>
                            </li>
                            <?php endif; endforeach; ?>
                        </ul>
                        
                        <a href="pricing.php" class="btn-premium <?= $isPop ? 'btn-accent w-100 justify-content-center' : 'w-100 justify-content-center' ?>">
                            EDIT NOW →
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- SECTION 09: YOUR VIDEO (CLIENT EDITED VIDEOS PORTAL) -->
    <section id="your-video" class="section-padding" style="background: var(--bg-secondary);">
        <div class="container">
            <div class="section-label">07 / CLIENT PORTAL</div>
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-end mb-5 gs-fade-up gap-4">
                <div>
                    <h2 class="display-section mb-0">YOUR <br><span class="text-accent">VIDEO.</span></h2>
                </div>
                <div class="d-flex flex-column align-items-md-end gap-3">
                    <p class="mb-0 text-uppercase" style="letter-spacing: 0.1em; opacity: 0.9;">Access & Stream Your Edited Content</p>
                    <a href="video.php" class="btn-premium btn-accent magnetic" data-cursor="WATCH">
                        GO TO YOUR VIDEO →
                    </a>
                </div>
            </div>

            <!-- Embedded Player -->
            <div id="active-video-container">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h3 id="active-video-title" class="fs-4 text-accent mb-0">Playing Video</h3>
                    <button class="btn text-light p-0 fs-3" onclick="closeActiveVideo()"><i class="bi bi-x-lg"></i></button>
                </div>
                <div class="ratio ratio-16x9">
                    <video id="main-video-player" controls autoplay style="width:100%; height:100%; border-radius:4px;">
                        <source src="" type="video/mp4">
                        Your browser does not support the video tag.
                    </video>
                </div>
            </div>

            <div class="row g-4 gs-fade-up">
                <?php foreach ($client_videos as $vid): ?>
                <div class="col-md-6 col-lg-3">
                    <div class="video-card h-100 d-flex flex-column" data-cursor="PLAY" onclick="playVideoJS('<?= escape($vid['video_url']) ?>', '<?= escape($vid['title']) ?>')">
                        <div class="video-thumb">
                            <img src="<?= escape($vid['thumbnail']) ?>" alt="<?= escape($vid['title']) ?>" loading="lazy">
                            <div class="video-play-btn">
                                <i class="bi bi-play-fill" style="margin-left: 3px;"></i>
                            </div>
                            <span class="duration-badge"><?= escape($vid['duration']) ?></span>
                        </div>
                        <div class="p-4 d-flex flex-column flex-grow-1 justify-content-between">
                            <div>
                                <span class="text-accent small font-heading d-block mb-1" style="letter-spacing: 0.1em;"><?= escape($vid['category']) ?></span>
                                <h4 class="fs-5 mb-0"><?= escape($vid['title']) ?></h4>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- SECTION 10: CONTACT SECTION -->
    <section id="contact" class="contact-section">
        <div class="container">
            <div class="row">
                <div class="col-lg-6 mb-5 mb-lg-0 gs-fade-up">
                    <div class="section-label">08 / CONTACT</div>
                    <h2 class="display-section mb-4">LET'S CREATE <br>SOMETHING <br><span class="text-accent">GREAT.</span></h2>
                    <p class="mb-4 fs-5" style="max-width: 500px; line-height: 1.6; opacity: 0.95;">Have a video project in mind? Drop us a line and let's bring your vision to life with precision post-production.</p>
                    <a href="contact.php" class="btn-premium btn-accent magnetic" data-cursor="CONTACT">GET IN TOUCH →</a>
                </div>
                <div class="col-lg-5 offset-lg-1 gs-fade-up">
                    <div class="row g-4 pt-lg-2">
                        <div class="col-sm-6">
                            <h6 class="text-uppercase mb-3 font-heading" style="letter-spacing: 0.1em; opacity: 0.85;">Say Hello</h6>
                            <a href="mailto:<?= escape($settings['email']) ?>" class="d-block mb-2 hover-accent"><?= escape($settings['email']) ?></a>
                            <a href="tel:<?= escape($settings['phone']) ?>" class="d-block hover-accent"><?= escape($settings['phone']) ?></a>
                        </div>
                        <div class="col-sm-6">
                            <h6 class="text-uppercase mb-3 font-heading" style="letter-spacing: 0.1em; opacity: 0.85;">Location</h6>
                            <p class="m-0"><?= escape($settings['location']) ?></p>
                        </div>
                        <div class="col-12 mt-4">
                            <h6 class="text-uppercase mb-3 font-heading" style="letter-spacing: 0.1em; opacity: 0.85;">Social Channels</h6>
                            <div class="d-flex gap-4">
                                <a href="<?= escape($settings['instagram']) ?>" target="_blank" class="text-uppercase small hover-accent" style="letter-spacing: 0.1em;">Instagram</a>
                                <a href="<?= escape($settings['youtube']) ?>" target="_blank" class="text-uppercase small hover-accent" style="letter-spacing: 0.1em;">YouTube</a>
                                <a href="<?= escape($settings['linkedin']) ?>" target="_blank" class="text-uppercase small hover-accent" style="letter-spacing: 0.1em;">LinkedIn</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- FOOTER -->
    <footer class="footer">
        <div class="container">
            <div class="footer-logo gs-fade-up">BLACKFRAME</div>
            
            <div class="d-flex flex-column flex-md-row justify-content-center align-items-center small font-heading text-uppercase text-center" style="letter-spacing: 0.1em; opacity: 0.9;">
                <p class="mb-0">© <?= date('Y') ?> BlackFrame Studio. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- Video Modal for Showreel -->
    <div class="modal fade" id="videoModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header border-0">
                    <h5 class="modal-title font-heading text-accent">BlackFrame Showreel</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-0">
                    <div class="ratio ratio-16x9">
                        <video controls style="width: 100%;">
                            <source src="https://www.w3schools.com/html/mov_bbb.mp4" type="video/mp4">
                            Your browser does not support the video tag.
                        </video>
                    </div>
                </div>
            </div>
        </div>
    </div>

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
                            <h3 class="font-heading text-light mb-1"><?= escape($client_name) ?></h3>
                            <span class="badge bg-dark border border-secondary text-light px-3 py-2 font-heading shadow mt-2">PREMIUM CLIENT</span>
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
                            <div class="fs-5 text-light fw-bold text-uppercase"><?= escape($client_name) ?></div>
                        </div>
                        
                        <div class="mb-4">
                            <label class="eyebrow d-block mb-1 text-muted">EMAIL ADDRESS</label>
                            <div class="fs-5 text-light fw-bold"><?= escape($client_email) ?></div>
                        </div>

                        <div class="mb-4">
                            <label class="eyebrow d-block mb-1 text-muted">ACCOUNT STATUS</label>
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi bi-check-circle-fill text-success fs-5"></i>
                                <span class="text-light fw-bold text-uppercase">ACTIVE & VERIFIED</span>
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

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/ScrollTrigger.min.js"></script>
    
    <script>
        function playVideoJS(url, title) {
            const container = document.getElementById('active-video-container');
            const player = document.getElementById('main-video-player');
            const titleElem = document.getElementById('active-video-title');
            titleElem.innerText = title;
            player.src = url;
            container.style.display = 'block';
            container.scrollIntoView({ behavior: 'smooth', block: 'center' });
            player.play();
        }

        function closeActiveVideo() {
            const container = document.getElementById('active-video-container');
            const player = document.getElementById('main-video-player');
            player.pause();
            container.style.display = 'none';
        }

        document.addEventListener('DOMContentLoaded', () => {
            gsap.registerPlugin(ScrollTrigger);
            
            // Preloader Timeline
            const tl = gsap.timeline();
            tl.fromTo('.l-t1', { y: '100%' }, { y: '0%', duration: 0.8, ease: 'power4.out', delay: 0.2 })
              .fromTo('.l-t2', { y: '100%' }, { y: '0%', duration: 0.8, ease: 'power4.out' }, "-=0.6")
              .to('.loader-text', { opacity: 0, duration: 0.5, delay: 0.5 })
              .to('#preloader', { y: '-100%', duration: 1, ease: 'power4.inOut' })
              .set('#preloader', { display: 'none' });

            tl.fromTo('.gs-reveal', { y: 30, opacity: 0 }, { y: 0, opacity: 1, duration: 1, stagger: 0.1, ease: 'power3.out' }, "-=0.5")
              .fromTo('.gs-title', { y: 50, opacity: 0 }, { y: 0, opacity: 1, duration: 1.2, ease: 'power4.out' }, "-=0.8");

            // Custom Cursor
            const cursor = document.getElementById('custom-cursor');
            if (window.matchMedia("(pointer: fine)").matches && cursor) {
                document.addEventListener('mousemove', (e) => {
                    cursor.style.left = e.clientX + 'px';
                    cursor.style.top = e.clientY + 'px';
                });

                document.querySelectorAll('a, button, .magnetic, [data-cursor], .video-card').forEach(el => {
                    el.addEventListener('mouseenter', () => {
                        cursor.classList.add('active');
                        let text = el.getAttribute('data-cursor');
                        if (text) {
                            cursor.setAttribute('data-text', text);
                        } else {
                            cursor.setAttribute('data-text', '');
                        }
                    });
                    el.addEventListener('mouseleave', () => {
                        cursor.classList.remove('active');
                        cursor.setAttribute('data-text', '');
                    });
                });
            }

            // Magnetic Buttons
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

            // Navbar Scroll
            const nav = document.querySelector('.bf-nav');
            window.addEventListener('scroll', () => {
                if (window.scrollY > 50) { nav.classList.add('scrolled'); } 
                else { nav.classList.remove('scrolled'); }
            });

            // Mobile Menu
            const menuToggle = document.getElementById('menu-toggle');
            const menuClose = document.getElementById('menu-close');
            const mobileMenu = document.getElementById('mobile-menu');
            const mobileLinks = document.querySelectorAll('.mobile-link');
            
            if(menuToggle && mobileMenu) {
                menuToggle.addEventListener('click', () => { mobileMenu.classList.add('open'); });
                menuClose.addEventListener('click', () => { mobileMenu.classList.remove('open'); });
                
                // Allow modal triggers in mobile menu to close the menu first
                mobileLinks.forEach(link => {
                    link.addEventListener('click', () => { 
                        mobileMenu.classList.remove('open'); 
                    });
                });
            }

            // GSAP Animations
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

            // Before/After Slider
            const baContainer = document.getElementById('ba-container');
            const baBefore = document.getElementById('ba-before');
            const baSlider = document.getElementById('ba-slider');
            
            if (baContainer) {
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
        });
    </script>
</body>
</html>