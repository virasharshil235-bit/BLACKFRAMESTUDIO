<?php
/**
 * BLACKFRAME STUDIO - ULTRA-PREMIUM USER PANEL
 * File: services.php
 * Architecture: PHP 8+, PDO, GSAP, HTML5, CSS3
 * Description: Public-facing services page with cinematic layout, guaranteed text contrast, and dynamic data.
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
// 3. Data Fetching with Robust Fallbacks
$services = [];
$featured_services = [];
$portfolio = [];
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
        $stmt = $pdo->query("SELECT * FROM services WHERE LOWER(status) = 'active' ORDER BY sort_order ASC, id DESC");
        if($stmt) $services = $stmt->fetchAll();

        $stmt = $pdo->query("SELECT * FROM services WHERE LOWER(status) = 'active' AND (featured = '1' OR LOWER(featured) IN ('featured', 'yes')) ORDER BY sort_order ASC, id DESC LIMIT 4");
        if($stmt) $featured_services = $stmt->fetchAll();

        $stmt = $pdo->query("SELECT * FROM portfolio WHERE LOWER(status) IN ('completed', 'active') ORDER BY id DESC LIMIT 4");
        if($stmt) $portfolio = $stmt->fetchAll();

        $stmt = $pdo->query("SELECT * FROM testimonials WHERE LOWER(status) = 'active' ORDER BY sort_order ASC, id DESC LIMIT 5");
        if($stmt) $testimonials = $stmt->fetchAll();

        $stmt = $pdo->query("SELECT * FROM pricing WHERE LOWER(status) = 'active' ORDER BY sort_order ASC, id ASC LIMIT 3");
        if($stmt) $pricing = $stmt->fetchAll();

        $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
        if($stmt) {
            while ($row = $stmt->fetch()) {
                if (!empty($row['setting_value'])) {
                    $settings[$row['setting_key']] = $row['setting_value'];
                }
            }
        }
    } catch (Exception $e) {
        // Fail silently and use defaults
    }
}

// Fallback Data if DB is empty or disconnected
if (empty($services)) {
    $services = [
        ['id'=>1, 'title' => 'CINEMATIC EDIT', 'description' => 'Smooth slow motion, cinematic color grading, immersive sound design and dramatic finishing.', 'price' => 1200, 'price_unit' => '/ REEL', 'category' => 'CINEMATIC', 'image' => 'uploads/services/service_cinematic.jpg'],
        ['id'=>2, 'title' => 'VELOCITY EDIT', 'description' => 'Fast-paced, high-retention cuts engineered specifically for social media virality.', 'price' => 800, 'price_unit' => '/ REEL', 'category' => 'SOCIAL', 'image' => 'uploads/services/service_studio.jpg'],
        ['id'=>3, 'title' => 'COMMERCIAL PROMO', 'description' => 'High-end advertisements crafted for brands wanting a luxury digital presence.', 'price' => 3500, 'price_unit' => '/ PROJECT', 'category' => 'COMMERCIAL', 'image' => 'uploads/services/service_commercial.jpg'],
        ['id'=>4, 'title' => 'DOCUMENTARY CUT', 'description' => 'Long-form narrative building, multicam synchronization, and professional audio restoration.', 'price' => 5000, 'price_unit' => '/ PROJECT', 'category' => 'STORYTELLING', 'image' => 'uploads/services/service_cinematic.jpg'],
        ['id'=>5, 'title' => 'MOTION GRAPHICS', 'description' => 'Custom visual animations, kinetic typography, and seamless VFX integration.', 'price' => 0, 'price_unit' => '', 'category' => 'MOTION', 'image' => 'uploads/services/service_studio.jpg']
    ];
}
if (empty($featured_services)) {
    $featured_services = array_slice($services, 0, 3);
}

// Generate Categories for filtering
$categories = ['ALL'];
foreach($services as &$srv) {
    $cat = isset($srv['category']) && !empty($srv['category']) ? strtoupper(trim($srv['category'])) : '';
    if(empty($cat)) {
        if(stripos($srv['title'], 'social') !== false || stripos($srv['title'], 'reel') !== false) $cat = 'SOCIAL';
        elseif(stripos($srv['title'], 'cinematic') !== false) $cat = 'CINEMATIC';
        elseif(stripos($srv['title'], 'commercial') !== false) $cat = 'COMMERCIAL';
        elseif(stripos($srv['title'], 'motion') !== false) $cat = 'MOTION';
        else $cat = 'VIDEO';
    }
    $srv['resolved_category'] = $cat; 
    if(!in_array($cat, $categories)) {
        $categories[] = $cat;
    }
}
unset($srv);
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BlackFrame Studio — Services</title>
    <meta name="description" content="Explore BlackFrame Studio's professional video editing, cinematic color grading, and motion graphics services.">
    <meta name="theme-color" content="#030303">
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- External CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />

    <!-- Core Architecture CSS -->
    <style>
        :root {
            --bg-primary: #040404;
            --bg-secondary: #0A0A0A;
            --bg-tertiary: #121212;
            --accent: #FF6B00;
            --accent-glow: rgba(255, 107, 0, 0.2);
            --border-color: rgba(255, 255, 255, 0.15);
            --font-heading: 'Space Grotesk', sans-serif;
            --font-body: 'Inter', sans-serif;
        }

        /* Base & Solid Fonts Override */
        * { -webkit-text-stroke: 0 !important; }
        
        body, html {
            margin: 0; padding: 0; background-color: var(--bg-primary);
            color: #FFFFFF !important; font-family: var(--font-body);
            font-weight: 600; overflow-x: hidden; 
            /* scroll-behavior: smooth; removed for better touchpad tracking */
        }
        ::selection { background: var(--accent); color: var(--bg-primary); }
        a { color: #FFFFFF !important; text-decoration: none; transition: 0.3s ease; font-weight: 700 !important; opacity: 1 !important; }
        a:hover { color: var(--accent) !important; }

        /* Text Forced Solid */
        h1, h2, h3, h4, h5, h6, .font-heading { font-family: var(--font-heading); text-transform: uppercase; font-weight: 800 !important; color: #FFFFFF !important; }
        p, span, div, label, li, td { color: #FFFFFF !important; font-weight: 700; opacity: 1 !important; }
        .text-accent { color: var(--accent) !important; font-weight: 800 !important; }
        .text-muted, .text-secondary { color: #FFFFFF !important; opacity: 0.8 !important; font-weight: 700 !important; }
        
        .eyebrow { font-size: 0.85rem; letter-spacing: 0.2em; text-transform: uppercase; color: #FFFFFF !important; font-weight: 800 !important; font-family: var(--font-heading); }
        .display-huge { font-size: clamp(3rem, 9vw, 7.5rem); font-weight: 800 !important; line-height: 0.95; letter-spacing: -0.02em; color: #FFFFFF !important; }
        .display-section { font-size: clamp(2.2rem, 5vw, 4.5rem); font-weight: 800 !important; line-height: 1.05; letter-spacing: -0.02em; color: #FFFFFF !important; }

        /* Custom Cursor */
        @media (pointer: fine) {
            body { cursor: none; }
            #custom-cursor {
                position: fixed; top: 0; left: 0; width: 14px; height: 14px;
                background: #FFFFFF; border-radius: 50%;
                pointer-events: none; z-index: 999999;
                transform: translate(-50%, -50%); transition: width 0.3s, height 0.3s, background 0.3s, mix-blend-mode 0.3s;
                mix-blend-mode: difference; display: flex; align-items: center; justify-content: center;
                font-family: var(--font-heading); font-size: 11px; font-weight: 700; color: var(--bg-primary) !important; text-transform: uppercase;
            }
            #custom-cursor.active { width: 75px; height: 75px; mix-blend-mode: normal; background: var(--accent); }
            #custom-cursor::after { content: attr(data-text); opacity: 0; transition: opacity 0.3s; text-align: center; line-height: 1; }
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
        .btn-accent { background: var(--accent) !important; color: var(--bg-primary) !important; border: none !important; font-weight: 800 !important; }
        .btn-accent::before { background: #FFFFFF; }
        
        /* Sections */
        .section-padding { padding: 8rem 0; }
        .section-label { display: flex; align-items: center; gap: 1rem; margin-bottom: 2rem; font-family: var(--font-heading); font-size: 0.85rem; color: #FFFFFF !important; font-weight: 800 !important; letter-spacing: 0.15em; opacity: 0.9 !important; }
        .section-label::before { content: ''; width: 35px; height: 2px; background: var(--accent); }

        /* Cinematic Hero */
        .hero { position: relative; height: 85vh; min-height: 600px; display: flex; align-items: center; overflow: hidden; }
        .hero-bg { position: absolute; inset: 0; background: url('https://images.unsplash.com/photo-1574717024653-61fd2cf4d44d?q=80&w=2070&auto=format&fit=crop') center/cover; z-index: -2; opacity: 0.25; filter: contrast(1.15); transform: scale(1.05); }
        .hero-overlay { position: absolute; inset: 0; background: linear-gradient(180deg, var(--bg-primary) 0%, rgba(4,4,4,0.6) 50%, var(--bg-primary) 100%); z-index: -1; }
        .hero-glow { position: absolute; bottom: 0; right: 15%; width: 45vw; height: 45vw; background: radial-gradient(circle, var(--accent-glow) 0%, transparent 70%); z-index: -1; filter: blur(50px); pointer-events: none;}

        /* Featured Grid Cards */
        .featured-grid { display: grid; grid-template-columns: 1fr; gap: 2rem; }
        @media (min-width: 992px) {
            .featured-grid { grid-template-columns: 1.5fr 1fr; grid-template-rows: repeat(2, 1fr); min-height: 520px; }
            .feat-main { grid-row: 1 / -1; }
        }
        .feat-card { position: relative; overflow: hidden; border-radius: 8px; background: var(--bg-secondary); border: 1px solid var(--border-color); display: flex; flex-direction: column; height: 100%; min-height: 250px; cursor: pointer; transition: border-color 0.3s, transform 0.3s; }
        .feat-card:hover { border-color: var(--accent); transform: translateY(-3px); }
        .feat-card img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; opacity: 1; transition: transform 0.6s cubic-bezier(0.25, 1, 0.5, 1); filter: none; }
        .feat-card:hover img { transform: scale(1.04); }

        /* Filter Container */
        .filter-container { display: flex; gap: 1rem; flex-wrap: wrap; margin-bottom: 3rem; }
        .filter-btn { background: var(--bg-secondary); border: 1px solid var(--border-color); color: var(--text-light) !important; opacity: 0.85; padding: 0.6rem 1.75rem; border-radius: 50px; font-family: var(--font-heading); font-size: 0.85rem; letter-spacing: 0.1em; transition: 0.3s; cursor: pointer; text-transform: uppercase; font-weight: 800 !important; }
        .filter-btn:hover, .filter-btn.active { color: var(--bg-primary) !important; background: var(--accent); border-color: var(--accent); opacity: 1; }

        /* Master Service Row */
        .service-row-ext { 
            position: relative; padding: 2.5rem 2rem; margin-bottom: 1rem; background: var(--bg-secondary); border: 1px solid var(--border-color); border-radius: 8px; display: flex; align-items: center; 
            transition: all 0.4s cubic-bezier(0.25, 1, 0.5, 1); cursor: pointer; text-decoration: none !important; color: var(--text-light);
        }
        .service-row-ext:hover { background: var(--bg-tertiary); border-color: var(--accent); transform: translateY(-3px); box-shadow: 0 10px 30px rgba(0,0,0,0.5); }
        
        .srv-num { font-family: var(--font-heading); font-weight: 800 !important; color: var(--accent) !important; font-size: 1.1rem; width: 50px; }
        .srv-title { flex: 1.2; }
        .srv-title h3 { margin: 0; font-size: 2rem; transition: color 0.3s; font-weight: 800 !important; }
        .service-row-ext:hover .srv-title h3 { color: var(--accent) !important; }
        
        .srv-desc { flex: 2; padding: 0 2rem; font-size: 1rem; line-height: 1.6; font-weight: 700; opacity: 0.9; }
        .srv-price { text-align: right; width: 180px; }
        .srv-price .price-val { font-family: var(--font-heading); font-size: 1.25rem; font-weight: 800 !important; }
        .srv-icon { width: 50px; text-align: right; }
        .srv-icon i { font-size: 1.75rem; opacity: 0.7; transition: transform 0.3s, color 0.3s, opacity 0.3s; display: inline-block; }
        .service-row-ext:hover .srv-icon i { transform: rotate(-45deg); color: var(--accent) !important; opacity: 1; }

        @media(max-width: 991px) {
            .service-row-ext { flex-direction: column; align-items: flex-start; padding: 2rem; gap: 1.25rem; }
            .srv-title h3 { font-size: 1.6rem; }
            .srv-desc { padding: 0; }
            .srv-price { text-align: left; width: 100%; display: flex; align-items: center; gap: 1rem; }
            .srv-icon { position: absolute; right: 2rem; top: 2rem; }
        }



        /* Process Section */
        .process-card { background: var(--bg-secondary); border: 1px solid var(--border-color); border-radius: 8px; padding: 2.5rem; height: 100%; transition: border-color 0.3s; }
        .process-card:hover { border-color: var(--accent); }
        .process-number { font-family: var(--font-heading); font-size: 3rem; color: var(--accent) !important; font-weight: 800 !important; line-height: 1; margin-bottom: 1.25rem; }

        /* Deliverables List */
        .deliver-list { list-style: none; padding: 0; margin: 0; display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 1.5rem; }
        .deliver-list li { background: var(--bg-secondary); border: 1px solid var(--border-color); padding: 1.25rem 1.5rem; border-radius: 6px; display: flex; align-items: center; gap: 1rem; font-family: var(--font-heading); text-transform: uppercase; letter-spacing: 0.05em; font-size: 1rem; opacity: 0.9; transition: 0.3s; font-weight: 800 !important;}
        .deliver-list li i { color: var(--accent) !important; font-size: 1.4rem; }
        .deliver-list li:hover { border-color: var(--accent); opacity: 1; transform: translateY(-3px); }

        /* Software Ticker */
        .software-item { 
            font-family: var(--font-heading); font-size: clamp(2rem, 4.5vw, 4rem); 
            font-weight: 800 !important; text-transform: uppercase; 
            transition: all 0.3s ease; opacity: 0.9;
        }
        .software-item:hover { color: var(--accent) !important; transform: scale(1.05); opacity: 1; }

        /* Before / After Slider */
        .ba-container { position: relative; width: 100%; height: 550px; overflow: hidden; border-radius: 8px; cursor: ew-resize; border: 1px solid var(--border-color); }
        .ba-image { position: absolute; top: 0; left: 0; width: 100%; height: 100%; object-fit: cover; }
        .ba-before { z-index: 2; clip-path: inset(0 50% 0 0); }
        .ba-slider { position: absolute; top: 0; bottom: 0; left: 50%; width: 3px; background: var(--accent); z-index: 3; transform: translateX(-50%); pointer-events: none; display: flex; align-items: center; justify-content: center; }
        .ba-slider-btn { width: 44px; height: 44px; background: var(--accent); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: var(--bg-primary) !important; font-size: 1.2rem; box-shadow: 0 0 20px var(--accent-glow); }

        /* Testimonials */
        .testi-card { background: var(--bg-secondary); padding: 3rem; border: 1px solid var(--border-color); border-radius: 8px; height: 100%; display: flex; flex-direction: column; }
        .testi-quote { font-size: 1.15rem; font-style: italic; opacity: 0.9; margin-bottom: 2rem; flex-grow: 1; line-height: 1.7; font-weight: 800 !important; }
        .testi-author { font-family: var(--font-heading); font-weight: 800 !important; text-transform: uppercase; color: var(--accent) !important; letter-spacing: 0.05em; font-size: 0.95rem; }

        /* Portfolio Cards */
        .portfolio-item { position: relative; overflow: hidden; aspect-ratio: 16/9; border-radius: 8px; background: var(--bg-secondary); border: 1px solid var(--border-color); display: block; }
        .portfolio-img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.7s cubic-bezier(0.25, 0.46, 0.45, 0.94); filter: grayscale(0.5); }
        .portfolio-overlay { position: absolute; inset: 0; background: linear-gradient(to top, rgba(4,4,4,0.95) 0%, rgba(4,4,4,0.3) 60%, transparent 100%); display: flex; flex-direction: column; justify-content: flex-end; padding: 2.5rem; opacity: 0; transition: opacity 0.4s ease; }
        .portfolio-item:hover .portfolio-img { transform: scale(1.05); filter: grayscale(0); }
        .portfolio-item:hover .portfolio-overlay { opacity: 1; }
        .portfolio-category { font-size: 0.75rem; font-weight: 800 !important; letter-spacing: 0.15em; color: var(--accent) !important; margin-bottom: 0.5rem; text-transform: uppercase; }

        /* NEW PRICING CARDS - Minimalist Studio Frame (3 Uniform Slides) */
        .pricing-card-alt {
            background: transparent;
            border: 1px solid var(--border-color);
            padding: 3.5rem 2.5rem;
            border-radius: 0; /* Sharp corners for cinematic framing */
            height: 100%;
            transition: all 0.4s cubic-bezier(0.25, 1, 0.5, 1);
            color: var(--text-light);
            display: flex;
            flex-direction: column;
            position: relative;
            overflow: hidden;
        }
        .pricing-card-alt::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 0;
            height: 3px;
            background: var(--accent);
            transition: width 0.4s ease;
        }
        .pricing-card-alt:hover {
            border-color: rgba(255,255,255,0.3);
            background: rgba(255, 107, 0, 0.02);
            transform: translateY(-8px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.4);
        }
        .pricing-card-alt:hover::after {
            width: 100%;
        }
        .pricing-price-alt {
            font-size: 3.2rem;
            font-family: var(--font-heading);
            font-weight: 800 !important;
            color: #FFFFFF !important;
            line-height: 1;
            margin: 1.5rem 0;
        }
        .pricing-features-alt {
            list-style: none;
            padding: 0;
            margin: 0 0 2.5rem 0;
            flex-grow: 1;
        }
        .pricing-features-alt li {
            padding: 0.85rem 0;
            font-size: 0.9rem;
            color: rgba(255,255,255,0.75) !important;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }
        .pricing-features-alt li i {
            color: var(--accent) !important;
            font-size: 1.1rem;
        }
        /* Custom ghost button for pricing */
        .btn-ghost-pricing {
            background: transparent;
            color: #FFFFFF !important;
            border: 1px solid rgba(255,255,255,0.3);
            padding: 1rem;
            text-align: center;
            font-family: var(--font-heading);
            font-weight: 800 !important;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            transition: 0.3s;
            display: block;
            width: 100%;
            margin-top: auto;
        }
        .pricing-card-alt:hover .btn-ghost-pricing {
            background: var(--accent);
            border-color: var(--accent);
            color: var(--bg-primary) !important;
        }

        /* Footer */
        .footer { background: var(--bg-primary); border-top: 1px solid var(--border-color); padding: 6rem 0 2rem; }
        .footer-logo { font-size: clamp(3.5rem, 11vw, 11rem); font-family: var(--font-heading); font-weight: 800 !important; line-height: 0.8; letter-spacing: -0.02em; opacity: 0.04 !important; text-align: center; margin-bottom: 3rem; user-select: none; }
        
        /* Modal Content Fix */
        .modal-content { background-color: var(--bg-tertiary); border: 1px solid var(--border-color); color: #FFFFFF !important; }

        .magnetic { display: inline-block; }
    </style>
</head>
<body>

    <!-- Preloader -->
    <div id="preloader">
        <div class="loader-text">
            <span class="l-t1 text-light">BLACKFRAME</span><br>
            <span class="l-t2 text-accent" style="font-size: 0.5em; display: block; text-align: center;">SERVICES</span>
        </div>
    </div>

    <!-- Custom Cursor -->
    <div id="custom-cursor"></div>

    <!-- Navbar -->
   <?php include __DIR__ . '/includes/navbar.php'; ?>

    <!-- Mobile Menu -->
    <div id="mobile-menu">
        <div class="container">
            <div class="d-flex justify-content-end mb-4">
                <button class="btn text-light fs-1" id="menu-close" style="border:none; background:none;">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
            <nav class="d-flex flex-column gap-2">
                <a href="index.php" class="mobile-link text-light">Home</a>
                <a href="services.php" class="mobile-link text-accent">Services</a>
                <a href="work.php" class="mobile-link text-light">Work</a>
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

    <!-- HERO SECTION -->
    <section class="hero">
        <div class="hero-bg" id="hero-parallax"></div>
        <div class="hero-overlay"></div>
        <div class="hero-glow"></div>
        
        <div class="container position-relative z-1">
            <div class="row">
                <div class="col-lg-11">
                    <p class="eyebrow mb-4 gs-reveal">BLACKFRAME STUDIO® // CAPABILITIES</p>
                    <h1 class="display-huge mb-4 gs-title text-uppercase">
                        We Make <br>
                        Every <span class="text-accent">Frame</span><br>
                        Matter.
                    </h1>
                    <p class="fs-5 mb-5 mw-50 gs-reveal" style="max-width: 650px; line-height: 1.7;">
                        From clean social edits to cinematic brand films, we bring rhythm, emotion, precision, and visual identity to every project. Built for creators and enterprises.
                    </p>
                    <div class="d-flex flex-wrap gap-4 gs-reveal">
                        <a href="#services-master" class="btn-premium btn-accent magnetic" data-cursor="SCROLL">EXPLORE SERVICES ↓</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- EDITORIAL INTRO -->
    <section class="section-padding bg-primary">
        <div class="container">
            <div class="section-label">01 / WHAT WE DO</div>
            <div class="row align-items-center">
                <div class="col-lg-7">
                    <h2 class="display-section mb-4 mb-lg-0 gs-fade-up">
                        YOUR FOOTAGE <br>
                        HAS A STORY. <br>
                        <span class="text-accent">WE HELP IT SPEAK.</span>
                    </h2>
                </div>
                <div class="col-lg-5 gs-fade-up">
                    <p class="mb-0 fs-5" style="line-height: 1.8;">
                        We combine expert editing, color grading, custom motion graphics, and sound design to transform raw clips into high-impact content. No generic templates—only precision post-production.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- FEATURED SERVICES -->
    <?php if(!empty($featured_services)): ?>
    <section class="section-padding pt-0 bg-primary">
        <div class="container">
            <h3 class="font-heading fs-4 mb-5 gs-fade-up">MOST REQUESTED.</h3>
            <div class="featured-grid gs-fade-up">
                <?php 
                foreach($featured_services as $index => $fsrv): 
                    $isMain = ($index === 0);
                    $img = resolveImage($fsrv['image'] ?? '', 'https://images.unsplash.com/photo-1574717024653-61fd2cf4d44d?q=80&w=2070&auto=format&fit=crop');
                ?>
                <div class="feat-card <?= $isMain ? 'feat-main' : '' ?>" data-cursor="VIEW">
                    <img src="<?= $img ?>" alt="<?= escape($fsrv['title'] ?? 'Feature') ?>" loading="lazy">
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- MASTER SERVICES LIST -->
    <section id="services-master" class="section-padding bg-secondary">
        <div class="container">
            <div class="section-label">02 / OUR SERVICES</div>
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-5 gs-fade-up">
                <h2 class="display-section mb-4 mb-md-0">FROM RAW <br>TO REMARKABLE.</h2>
                <p class="text-uppercase d-none d-lg-block text-end mb-0" style="letter-spacing: 0.1em; opacity: 0.85;">Professional post-production <br>tailored to your exact requirements.</p>
            </div>

            <!-- Filters -->
            <?php if(count($categories) > 1): ?>
            <div class="filter-container gs-fade-up">
                <?php foreach($categories as $cat): ?>
                    <button class="filter-btn <?= $cat === 'ALL' ? 'active' : '' ?>" data-filter="<?= $cat ?>"><?= $cat ?></button>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <!-- List -->
            <div class="service-list gs-fade-up">
                <?php 
                $i = 1; 
                foreach ($services as $srv): 
                    $num = str_pad($i++, 2, '0', STR_PAD_LEFT);
                    $priceStr = ($srv['price'] > 0) ? '₹' . number_format((float)$srv['price']) . ' <span class="fs-6" style="opacity:0.6; font-weight:700;">' . escape($srv['price_unit']) . '</span>' : 'CUSTOM QUOTE';
                    $cat = isset($srv['resolved_category']) ? $srv['resolved_category'] : 'ALL';
                ?>
                <a href="start-project.php?service=<?= urlencode($srv['title']) ?>&price=<?= urlencode((string)($srv['price'] ?? '')) ?>" class="service-row-ext srv-item" data-category="<?= $cat ?>" data-cursor="EDIT">
                    <div class="srv-num"><?= $num ?></div>
                    <div class="srv-title">
                        <h3><?= escape($srv['title']) ?></h3>
                    </div>
                    <div class="srv-desc d-none d-lg-block">
                        <?= escape($srv['short_description'] ?? $srv['description']) ?>
                    </div>
                    <div class="srv-price d-none d-md-block">
                        <div class="price-val"><?= $priceStr ?></div>
                    </div>
                    <div class="srv-icon">
                        <i class="bi bi-arrow-right"></i>
                    </div>
                </a>
                <?php endforeach; ?>
                
                <div id="no-services-msg" class="text-center py-5 d-none">
                    <h4>No services found in this category.</h4>
                </div>
            </div>
        </div>
    </section>



    <!-- THE PROCESS -->
    <section class="section-padding bg-secondary">
        <div class="container">
            <div class="section-label">03 / OUR APPROACH</div>
            <h2 class="display-section mb-5 gs-fade-up">EVERY FRAME <br>HAS A PURPOSE.</h2>
            
            <div class="row g-4 mt-4 gs-fade-up">
                <?php
                $processSteps = [
                    ['UNDERSTAND', 'We review your raw footage, analyze the project brief, and establish narrative goals.'],
                    ['EDIT', 'Assembling timeline cuts, refining visual pacing, and building the core story flow.'],
                    ['REFINE', 'Applying cinematic color grades, custom soundscapes, and high-end motion graphics.'],
                    ['DELIVER', 'Final mastering and high-bitrate exports optimized for your exact platforms.']
                ];
                $c = 1;
                foreach ($processSteps as $step):
                    $num = str_pad($c++, 2, '0', STR_PAD_LEFT);
                ?>
                <div class="col-lg-3 col-md-6">
                    <div class="process-card">
                        <div class="process-number"><?= $num ?></div>
                        <h4 class="mb-3 fs-3 font-heading"><?= $step[0] ?></h4>
                        <p class="small lh-lg mb-0" style="opacity: 0.85;"><?= $step[1] ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- DELIVERABLES CHECKLIST -->
    <section class="section-padding bg-primary">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-5 mb-5 mb-lg-0 gs-fade-up">
                    <h2 class="display-section mb-4">MORE THAN <br><span class="text-accent">JUST AN EDIT.</span></h2>
                    <p class="fs-5" style="opacity: 0.9;">We ensure every technical and creative element is polished before final handoff.</p>
                </div>
                <div class="col-lg-6 offset-lg-1 gs-fade-up">
                    <ul class="deliver-list">
                        <li><i class="bi bi-check2-circle"></i> Clean Cuts & Rhythm</li>
                        <li><i class="bi bi-check2-circle"></i> Cinematic Color Grading</li>
                        <li><i class="bi bi-check2-circle"></i> Professional Audio Mix</li>
                        <li><i class="bi bi-check2-circle"></i> Foley & Sound Design</li>
                        <li><i class="bi bi-check2-circle"></i> Motion Graphics</li>
                        <li><i class="bi bi-check2-circle"></i> Kinetic Typography</li>
                        <li><i class="bi bi-check2-circle"></i> Platform Optimization</li>
                        <li><i class="bi bi-check2-circle"></i> Narrative Structuring</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>



    <!-- SOFTWARE TICKER -->
    <section class="section-padding bg-primary overflow-hidden">
        <div class="container text-center gs-fade-up">
            <p class="eyebrow mb-5">INDUSTRY STANDARD TOOLS</p>
            <div class="d-flex flex-wrap gap-4 gap-lg-5 justify-content-center align-items-center">
                <span class="software-item">PREMIERE PRO</span>
                <span class="software-item">AFTER EFFECTS</span>
                <span class="software-item">DAVINCI RESOLVE</span>
                <span class="software-item">BLENDER</span>
                <span class="software-item">FINAL CUT PRO</span>
            </div>
        </div>
    </section>

    <!-- PORTFOLIO PREVIEW -->
    <?php if(!empty($portfolio)): ?>
    <section class="section-padding bg-secondary">
        <div class="container">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-5 gs-fade-up">
                <div>
                    <h2 class="display-section mb-2">SEE SERVICES <br><span class="text-accent">IN ACTION.</span></h2>
                    <p class="fs-5 mb-0" style="opacity: 0.9;">The best editing remains invisible. The story is what shines.</p>
                </div>
                <div class="mt-4 mt-md-0">
                    <a href="work.php" class="btn-premium magnetic" data-cursor="VIEW">VIEW ALL WORK →</a>
                </div>
            </div>

            <div class="row g-4 gs-fade-up">
                <?php foreach($portfolio as $item): ?>
                <div class="col-md-6">
                    <a href="work.php" class="portfolio-item" data-cursor="PLAY">
                        <img src="<?= resolveImage($item['thumbnail'] ?? '', 'https://images.unsplash.com/photo-1574717024653-61fd2cf4d44d?q=80&w=2070&auto=format&fit=crop') ?>" alt="<?= escape($item['project_title']) ?>" class="portfolio-img" loading="lazy">
                        <div class="portfolio-overlay">
                            <span class="portfolio-category"><?= escape($item['category']) ?></span>
                            <h3 class="fs-2 mb-1"><?= escape($item['project_title']) ?></h3>
                            <p class="small mb-0" style="opacity: 0.85;"><?= escape($item['client_name']) ?></p>
                        </div>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- TESTIMONIALS -->
    <?php if(!empty($testimonials)): ?>
    <section class="section-padding bg-primary">
        <div class="container gs-fade-up">
            <h2 class="display-section mb-5 text-center">CLIENT <br>WORDS.</h2>
            
            <div class="swiper swiper-testimonial">
                <div class="swiper-wrapper">
                    <?php foreach($testimonials as $testi): ?>
                    <div class="swiper-slide h-auto">
                        <div class="testi-card">
                            <i class="bi bi-quote text-accent fs-1 mb-3"></i>
                            <p class="testi-quote">"<?= escape($testi['quote']) ?>"</p>
                            <div>
                                <h5 class="testi-author mb-1"><?= escape($testi['client_name']) ?></h5>
                                <span class="small text-uppercase" style="opacity: 0.85;"><?= escape($testi['company']) ?></span>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="swiper-pagination mt-4"></div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- NEW PRICING TIERS: 3 Uniform Slides (Minimalist Studio Frame) -->
    <?php if(!empty($pricing)): ?>
    <section class="section-padding bg-secondary border-top border-bottom" style="border-color: var(--border-color) !important;">
        <div class="container gs-fade-up">
            <div class="text-center mb-5 pb-3">
                <p class="eyebrow mb-3">TRANSPARENT PACKAGES</p>
                <h2 class="display-section mb-0">INVESTMENT.</h2>
            </div>
            
            <div class="row g-4 justify-content-center text-start">
                <?php foreach($pricing as $plan): ?>
                <div class="col-lg-4 col-md-6">
                    <div class="pricing-card-alt" data-cursor="SELECT">
                        <h3 class="fs-4 mb-0 text-uppercase" style="letter-spacing: 0.05em;"><?= escape($plan['package_name']) ?></h3>
                        
                        <div class="pricing-price-alt">
                            ₹<?= number_format((float)$plan['price']) ?>
                            <span class="fs-6 text-uppercase" style="opacity: 0.5; font-weight: 700; letter-spacing: 0.1em;"><?= escape($plan['price_unit']) ?></span>
                        </div>

                        <!-- Included dummy features for better standard UI structure -->
                        <ul class="pricing-features-alt">
                            <li><i class="bi bi-check2"></i> Industry Standard Editing</li>
                            <li><i class="bi bi-check2"></i> Color Correction & Grading</li>
                            <li><i class="bi bi-check2"></i> Professional Sound Mix</li>
                            <li><i class="bi bi-check2"></i> Final Handoff Output</li>
                        </ul>
                        
                        <a href="start-project.php?plan=<?= urlencode($plan['package_name']) ?>&price=<?= urlencode((string)($plan['price'] ?? '')) ?>" class="btn-ghost-pricing">SELECT PLAN</a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- FOOTER -->
    <footer id="contact" class="footer">
        <div class="container">
            <div class="row mb-5 pb-5 border-bottom" style="border-color: var(--border-color) !important;">
                <div class="col-lg-6 mb-4 mb-lg-0 gs-fade-up">
                    <div class="section-label">09 / CONTACT</div>
                    <h2 class="display-section mb-4">LET'S CREATE <br>SOMETHING <br>GREAT.</h2>
                    <a href="contact.php" class="btn-premium magnetic" data-cursor="CONTACT">GET IN TOUCH →</a>
                </div>
                <div class="col-lg-5 offset-lg-1 gs-fade-up">
                    <div class="row g-4 mt-lg-5 pt-lg-4">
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
                            <h6 class="text-uppercase mb-3 font-heading" style="letter-spacing: 0.1em; opacity: 0.85;">Socials</h6>
                            <div class="d-flex gap-4">
                                <a href="<?= escape($settings['instagram']) ?>" target="_blank" class="text-uppercase small hover-accent" style="letter-spacing: 0.1em;">Instagram</a>
                                <a href="<?= escape($settings['youtube']) ?>" target="_blank" class="text-uppercase small hover-accent" style="letter-spacing: 0.1em;">YouTube</a>
                                <a href="<?= escape($settings['linkedin']) ?>" target="_blank" class="text-uppercase small hover-accent" style="letter-spacing: 0.1em;">LinkedIn</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="footer-logo gs-fade-up">BLACKFRAME</div>
            
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center small font-heading text-uppercase" style="letter-spacing: 0.1em; opacity: 0.85;">
                <p class="mb-3 mb-md-0">© 2026 BlackFrame Studio. Built with PHP, MySQL & GSAP.</p>
                <div class="d-flex gap-3">
                    <a href="index.php" class="hover-accent">HOME</a>
                    <a href="services.php" class="hover-accent text-accent">SERVICES</a>
                    <a href="work.php" class="hover-accent">WORK</a>
                    <a href="pricing.php" class="hover-accent">PRICING</a>
                </div>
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

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/ScrollTrigger.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
    
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            gsap.registerPlugin(ScrollTrigger);
            
            // Preloader Animation
            const tl = gsap.timeline();
            tl.fromTo('.l-t1', { y: 50, opacity: 0 }, { y: 0, opacity: 1, duration: 0.8, ease: 'power4.out', delay: 0.2 })
              .fromTo('.l-t2', { y: 50, opacity: 0 }, { y: 0, opacity: 1, duration: 0.8, ease: 'power4.out' }, "-=0.6")
              .to('.loader-text', { opacity: 0, duration: 0.5, delay: 0.8 })
              .to('#preloader', { y: '-100%', duration: 1, ease: 'power4.inOut' })
              .set('#preloader', { display: 'none' });

            tl.fromTo('.gs-reveal', { y: 30, opacity: 0 }, { y: 0, opacity: 1, duration: 1, stagger: 0.1, ease: 'power3.out' }, "-=0.3");

            // Hero Parallax
            gsap.to('#hero-parallax', {
                yPercent: 20, ease: 'none',
                scrollTrigger: { trigger: '.hero', start: 'top top', end: 'bottom top', scrub: true }
            });

            // Custom Cursor
            const cursor = document.getElementById('custom-cursor');
            if (window.matchMedia("(pointer: fine)").matches && cursor) {
                document.addEventListener('mousemove', (e) => {
                    cursor.style.left = e.clientX + 'px';
                    cursor.style.top = e.clientY + 'px';
                });

                document.querySelectorAll('a, button, .magnetic, [data-cursor], .srv-item').forEach(el => {
                    el.addEventListener('mouseenter', () => {
                        cursor.classList.add('active');
                        let text = el.getAttribute('data-cursor');
                        if (text) cursor.setAttribute('data-text', text);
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
                    gsap.to(btn, { x: x * 0.3, y: y * 0.3, duration: 0.3, ease: 'power2.out' });
                });
                btn.addEventListener('mouseleave', () => {
                    gsap.to(btn, { x: 0, y: 0, duration: 0.6, ease: 'elastic.out(1, 0.3)' });
                });
            });

            // Navbar Scroll Effect
            const nav = document.querySelector('.bf-nav');
            window.addEventListener('scroll', () => {
                if (window.scrollY > 40) nav.classList.add('scrolled');
                else nav.classList.remove('scrolled');
            }, {passive: true});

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

            // Scroll Reveal Elements
            gsap.utils.toArray('.gs-fade-up').forEach(elem => {
                gsap.fromTo(elem, 
                    { y: 35, opacity: 0 },
                    { 
                        y: 0, opacity: 1, duration: 0.9, 
                        ease: 'power3.out', 
                        scrollTrigger: { trigger: elem, start: 'top 88%', toggleActions: 'play none none reverse' }
                    }
                );
            });

            // Category Filtering Logic
            const filterBtns = document.querySelectorAll('.filter-btn');
            const serviceItems = document.querySelectorAll('.srv-item');
            const noMsg = document.getElementById('no-services-msg');

            filterBtns.forEach(btn => {
                btn.addEventListener('click', () => {
                    filterBtns.forEach(b => b.classList.remove('active'));
                    btn.classList.add('active');
                    
                    const targetCat = btn.getAttribute('data-filter');
                    let visibleCount = 0;

                    serviceItems.forEach(item => {
                        const itemCat = item.getAttribute('data-category');
                        if(targetCat === 'ALL' || targetCat === itemCat) {
                            item.style.display = 'flex';
                            gsap.fromTo(item, {opacity: 0, y: 15}, {opacity: 1, y: 0, duration: 0.4});
                            visibleCount++;
                        } else {
                            item.style.display = 'none';
                        }
                    });

                    if(visibleCount === 0) noMsg.classList.remove('d-none');
                    else noMsg.classList.add('d-none');
                    
                    ScrollTrigger.refresh();
                });
            });

            // Before / After Slider Logic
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

            // Testimonials Swiper
            if(document.querySelector('.swiper-testimonial')) {
                new Swiper('.swiper-testimonial', {
                    slidesPerView: 1,
                    spaceBetween: 30,
                    loop: true,
                    autoplay: { delay: 4500, disableOnInteraction: false },
                    pagination: { el: '.swiper-pagination', clickable: true },
                    breakpoints: {
                        768: { slidesPerView: 2 },
                        1024: { slidesPerView: 3 }
                    }
                });
            }
        });
    </script>
</body>
</html>