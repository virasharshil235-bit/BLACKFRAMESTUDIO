<?php
/**
 * BLACKFRAME STUDIO - ULTRA-PREMIUM USER PANEL
 * File: pricing.php
 * Architecture: PHP 8+, PDO, GSAP, HTML5, CSS3, Bootstrap 5
 * Description: Luxury Post-Production Pricing with Multi-Step Project Onboarding & Payment Gateway UI
 */

// 1. Database Configuration & Real Session (Shared Config)
require_once __DIR__ . '/../config/db.php';
$dbConnected = isset($pdo);

$client_name = $_SESSION['user_name'] ?? 'Client';
$client_email = $_SESSION['user_email'] ?? '';
$notifications = []; // Empty array for notifications

// 3. Helper Functions
function escape($string) {
    return htmlspecialchars((string)$string, ENT_QUOTES, 'UTF-8');
}

function processVideoUrl($url) {
    if (empty($url)) return ['type' => 'none', 'url' => ''];
    $url = trim($url);
    
    // YouTube
    if (preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/i', $url, $matches)) {
        return ['type' => 'embed', 'url' => 'https://www.youtube.com/embed/' . $matches[1] . '?autoplay=1&rel=0'];
    }
    
    // Vimeo
    if (preg_match('/vimeo\.com\/(?:.*#|.*\/)?([0-9]+)/i', $url, $matches)) {
        return ['type' => 'embed', 'url' => 'https://player.vimeo.com/video/' . $matches[1] . '?autoplay=1'];
    }
    
    // Direct HTML5 Video
    if (preg_match('/\.(mp4|webm|ogg)$/i', $url)) {
        return ['type' => 'video', 'url' => escape($url)];
    }

    return ['type' => 'embed', 'url' => escape($url)];
}

// 4. Official Fallback Pricing Data
$officialFallbackPricing = [
    [
        'id' => 1,
        'title' => 'BASIC EDIT',
        'category' => 'SOCIAL',
        'price' => 500,
        'price_unit' => '/ REEL',
        'description' => 'Clean and simple editing for straightforward social content.',
        'features' => "Cut, Trim, Join\nSimple music\nBasic transitions\nColor correction",
        'popular' => 0,
        'featured' => 0,
        'demo_video' => ''
    ],
    [
        'id' => 2,
        'title' => 'CINEMATIC EDIT',
        'category' => 'CINEMATIC',
        'price' => 1200,
        'price_unit' => '/ REEL',
        'description' => 'A cinematic treatment designed to make your footage feel more immersive and visually polished.',
        'features' => "Smooth slow motion\nCinematic color grading\nSound design\nBlack bars\nDramatic pacing",
        'popular' => 0,
        'featured' => 1,
        'demo_video' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ'
    ],
    [
        'id' => 3,
        'title' => 'VELOCITY EDIT',
        'category' => 'SOCIAL',
        'price' => 1200,
        'price_unit' => '/ REEL',
        'description' => 'Fast, energetic editing built around music, rhythm and movement.',
        'features' => "Speed ramp\nBeat sync\nFlash effects\nShake effects\nInstagram Reels style",
        'popular' => 0,
        'featured' => 0,
        'demo_video' => ''
    ],
    [
        'id' => 4,
        'title' => 'STORYTELLING EDIT',
        'category' => 'STORYTELLING',
        'price' => 1500,
        'price_unit' => '/ REEL',
        'description' => 'Story-focused editing designed to keep viewers engaged from the first frame to the final moment.',
        'features' => "Hook → Problem → Solution\nVoice-over sync\nCurated B-roll\nEmotional flow",
        'popular' => 0,
        'featured' => 0,
        'demo_video' => ''
    ],
    [
        'id' => 5,
        'title' => 'COMMERCIAL / AD EDIT',
        'category' => 'COMMERCIAL',
        'price' => 1500,
        'price_unit' => '/ REEL',
        'description' => 'Professional promotional editing for brands, products and advertisements.',
        'features' => "Product highlights\nText animations\nCall to Action\nBrand colors matching",
        'popular' => 0,
        'featured' => 0,
        'demo_video' => ''
    ],
    [
        'id' => 6,
        'title' => 'VLOG EDIT',
        'category' => 'CONTENT',
        'price' => 800,
        'price_unit' => '/ MINUTE',
        'description' => 'Engaging vlog editing with rhythm, personality and narrative pacing.',
        'features' => "Travel cuts\nMap animations\nBackground soundtrack\nDaily life storytelling",
        'popular' => 0,
        'featured' => 0,
        'demo_video' => ''
    ],
    [
        'id' => 7,
        'title' => 'DOCUMENTARY EDIT',
        'category' => 'STORYTELLING',
        'price' => 2500,
        'price_unit' => '/ REEL',
        'description' => 'Structured editing designed for informative, documentary and long-form storytelling.',
        'features' => "Multi-interviews\nHistorical B-roll\nVoice-over restoration\nInformative style",
        'popular' => 0,
        'featured' => 0,
        'demo_video' => ''
    ],
    [
        'id' => 8,
        'title' => 'PODCAST EDIT',
        'category' => 'CONTENT',
        'price' => 1200,
        'price_unit' => '/ REEL',
        'description' => 'Clean, engaging podcast editing optimized for modern video platforms.',
        'features' => "Multi-camera switching\nAuto-captions\nDynamic zoom cuts\nAudio noise removal",
        'popular' => 0,
        'featured' => 0,
        'demo_video' => ''
    ],
    [
        'id' => 9,
        'title' => 'SOCIAL MEDIA EDIT',
        'category' => 'SOCIAL',
        'price' => 1000,
        'price_unit' => '/ REEL',
        'description' => 'High-retention social content designed for Instagram, YouTube Shorts and TikTok.',
        'features' => "Fast-paced editing\nViral kinetic captions\nTrending effects\n9:16 vertical format",
        'popular' => 0,
        'featured' => 0,
        'demo_video' => ''
    ],
    [
        'id' => 10,
        'title' => 'LUXURY / PREMIUM EDIT',
        'category' => 'PREMIUM',
        'price' => 2500,
        'price_unit' => '/ REEL',
        'description' => 'Premium post-production for creators and brands that want a refined visual identity.',
        'features' => "Seamless transitions\nRich color grading\nElegant typography\nHigh-end soundscape",
        'popular' => 0,
        'featured' => 0,
        'demo_video' => ''
    ],
    [
        'id' => 11,
        'title' => 'MOTION GRAPHICS EDIT',
        'category' => 'MOTION',
        'price' => 3000,
        'price_unit' => '/ REEL',
        'description' => 'Motion-driven visual content with animated graphics and professional visual communication.',
        'features' => "Animated text\nCustom icon design\nInfographics\n3D logo animation",
        'popular' => 0,
        'featured' => 0,
        'demo_video' => ''
    ],
    [
        'id' => 12,
        'title' => 'AMV / MONTAGE EDIT',
        'category' => 'MOTION',
        'price' => 4000,
        'price_unit' => '/ REEL',
        'description' => 'High-energy edits built around music, effects, transitions and visual intensity.',
        'features' => "Beat synchronization\nHeavy VFX & Shaders\nRotoscoping / Masking\nGlow & Whip pans",
        'popular' => 0,
        'featured' => 0,
        'demo_video' => ''
    ],
    [
        'id' => 13,
        'title' => 'CUSTOM THUMBNAIL',
        'category' => 'THUMBNAIL',
        'price' => 400,
        'price_unit' => '/ THUMBNAIL',
        'description' => 'Eye-catching custom thumbnails designed for maximum click-through rate.',
        'features' => "CTR composition\nHigh-contrast glow\nCustom typography\nPlatform-ready PSD/PNG",
        'popular' => 0,
        'featured' => 0,
        'demo_video' => ''
    ]
];

// 5. Data Fetching
$pricingList = [];
$clientsList = [];
$settings = [
    'email' => 'hello@blackframestudio.com',
    'phone' => '+91 98765 43210',
    'location' => 'Surat, Gujarat, India — Working Globally',
    'instagram' => 'https://instagram.com',
    'youtube' => 'https://youtube.com',
    'linkedin' => 'https://linkedin.com'
];

if ($dbConnected) {
    try {
        $stmt = $pdo->query("SHOW TABLES LIKE 'pricing'");
        if ($stmt && $stmt->rowCount() > 0) {
            $rawPricing = $pdo->query("SELECT * FROM pricing ORDER BY id ASC")->fetchAll();
            if (!empty($rawPricing)) {
                foreach ($rawPricing as $row) {
                    $statusVal = strtolower((string)($row['status'] ?? 'active'));
                    if (in_array($statusVal, ['inactive', '0', 'disabled', 'draft'])) continue;
                    
                    $title = $row['title'] ?? $row['package_name'] ?? $row['name'] ?? 'EDITING PACKAGE';
                    $category = strtoupper((string)($row['category'] ?? 'SOCIAL'));
                    if (empty($category) || $category === 'GENERAL') $category = 'SOCIAL';

                    $priceVal = (float)($row['price'] ?? 0);
                    $priceUnitVal = (string)($row['price_unit'] ?? '/ REEL');
                    
                    $pricingList[] = [
                        'id' => $row['id'] ?? 0,
                        'title' => $title,
                        'category' => $category,
                        'price' => $priceVal,
                        'price_unit' => $priceUnitVal,
                        'description' => $row['description'] ?? '',
                        'features' => $row['features'] ?? '',
                        'popular' => 0, // Uniform styling applied, no popularity highlights
                        'featured' => (!empty($row['featured'])) ? 1 : 0,
                        'demo_video' => $row['demo_video'] ?? $row['video_url'] ?? ''
                    ];
                }
            }
        }

        $stmt = $pdo->query("SHOW TABLES LIKE 'clients'");
        if ($stmt && $stmt->rowCount() > 0) {
            $clientsList = $pdo->query("SELECT * FROM clients WHERE LOWER(status) = 'active' ORDER BY sort_order ASC")->fetchAll();
        }

        $stmt = $pdo->query("SHOW TABLES LIKE 'settings'");
        if ($stmt && $stmt->rowCount() > 0) {
            $sRows = $pdo->query("SELECT setting_key, setting_value FROM settings")->fetchAll();
            foreach ($sRows as $s) {
                if (!empty($s['setting_key']) && !empty($s['setting_value'])) {
                    $settings[$s['setting_key']] = $s['setting_value'];
                }
            }
        }
    } catch (Exception $e) {}
}

if (empty($pricingList)) {
    $pricingList = $officialFallbackPricing;
}
if (empty($clientsList)) {
    $clientsList = [
        ['name' => 'NIKE'],
        ['name' => 'SONY MUSIC'],
        ['name' => 'RED BULL'],
        ['name' => 'PUMA'],
        ['name' => 'GYMSHARK'],
        ['name' => 'PORSCHE']
    ];
}

$categoriesList = ['ALL', 'SOCIAL', 'CINEMATIC', 'STORYTELLING', 'COMMERCIAL', 'CONTENT', 'MOTION', 'PREMIUM', 'THUMBNAIL'];
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BlackFrame Studio — Video Editing Pricing & Investment</title>
    <meta name="description" content="Explore BlackFrame Studio's transparent video editing pricing, from basic social edits and cinematic reels to motion graphics, premium editing and custom creative projects.">
    <meta name="theme-color" content="#050505">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 CSS & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

    <!-- Core Dark Aesthetics Architecture -->
    <style>
        :root {
            --bg-primary: #050505;
            --bg-secondary: #0B0B0B;
            --bg-tertiary: #111111;
            --accent: #FF6B00;
            --accent-glow: rgba(255, 107, 0, 0.18);
            --text-light: #EDEDED;
            --text-muted: #9CA3AF;
            --border-color: rgba(255, 255, 255, 0.08);
            --font-heading: 'Space Grotesk', sans-serif;
            --font-body: 'Inter', sans-serif;
        }

        /* Base Reset */
        *, *::before, *::after { box-sizing: border-box; }
        body, html {
            margin: 0; padding: 0; background-color: var(--bg-primary);
            color: var(--text-light); font-family: var(--font-body);
            overflow-x: hidden; 
        }
        ::selection { background: var(--accent); color: var(--bg-primary); }
        a { color: var(--text-light); text-decoration: none; transition: all 0.3s ease; }
        a:hover { color: var(--accent); }
        
        /* SOLID TYPOGRAPHY FIX */
        h1, h2, h3, h4, h5, h6, .font-heading { font-family: var(--font-heading); text-transform: uppercase; letter-spacing: -0.01em; color: var(--text-light); font-weight: 700; }
        p { color: var(--text-light); opacity: 0.9; font-weight: 500; line-height: 1.6; }
        span, label, div { color: var(--text-light); }
        
        .text-accent { color: var(--accent) !important; font-weight: 700; }
        .text-muted { color: var(--text-light) !important; opacity: 0.85; font-weight: 600; }
        
        /* REMOVED ALL TRANSPARENT OUTLINES */
        .text-outline { color: var(--text-light) !important; font-weight: 700; -webkit-text-stroke: 0 !important; }
        
        .eyebrow { font-size: 0.85rem; letter-spacing: 0.2em; text-transform: uppercase; color: var(--text-light); font-family: var(--font-heading); font-weight: 700; opacity: 0.9; }
        .display-huge { font-size: clamp(2.8rem, 8vw, 7rem); font-weight: 700; line-height: 0.95; letter-spacing: -0.02em; color: var(--text-light) !important; }
        .display-section { font-size: clamp(2.2rem, 5vw, 4.5rem); font-weight: 700; line-height: 1; color: var(--text-light) !important; }

        /* Custom Cursor */
        @media (pointer: fine) {
            body { cursor: none; }
            #custom-cursor {
                position: fixed; top: 0; left: 0; width: 12px; height: 12px;
                background: var(--text-light); border-radius: 50%;
                pointer-events: none; z-index: 999999;
                transform: translate(-50%, -50%);
                transition: width 0.3s ease, height 0.3s ease, background 0.3s ease, mix-blend-mode 0.3s ease;
                mix-blend-mode: difference; display: flex; align-items: center; justify-content: center;
                font-family: var(--font-heading); font-size: 11px; font-weight: 700; color: var(--bg-primary); text-transform: uppercase;
            }
            #custom-cursor.active { width: 85px; height: 85px; mix-blend-mode: normal; background: var(--accent); }
            #custom-cursor::after { content: attr(data-text); opacity: 0; transition: opacity 0.2s ease; }
            #custom-cursor.active::after { opacity: 1; }
        }

        /* Preloader Transition */
        #preloader {
            position: fixed; inset: 0; background: var(--bg-primary); z-index: 100000;
            display: flex; flex-direction: column; align-items: center; justify-content: center;
        }
        .loader-text { font-family: var(--font-heading); font-size: 2.5rem; font-weight: 800; letter-spacing: 0.1em; overflow: hidden; text-align: center; color: var(--text-light); }
        .loader-text span { display: inline-block; }

        /* Navigation */
        .bf-nav {
            position: fixed; top: 0; width: 100%; z-index: 1000; padding: 1.2rem 0;
            transition: all 0.4s ease; border-bottom: 1px solid transparent; background: rgba(5, 5, 5, 0.9); backdrop-filter: blur(12px);
        }
        .bf-nav.scrolled { background: rgba(5, 5, 5, 0.88); backdrop-filter: blur(14px); border-bottom: 1px solid var(--border-color); padding: 1rem 0; }
        .nav-logo { font-family: var(--font-heading); font-weight: 700; font-size: 1.25rem; line-height: 1.1; letter-spacing: 0.05em; color: var(--text-light); }
        .nav-links a { font-size: 0.85rem; font-weight: 600; letter-spacing: 0.1em; margin: 0 1.2rem; position: relative; color: var(--text-light); opacity: 0.95; transition: all 0.3s ease; }
        .nav-links a.active { color: var(--accent); opacity: 1; }
        .nav-links a::after {
            content: ''; position: absolute; bottom: -4px; left: 0; width: 0; height: 2px;
            background: var(--accent); transition: width 0.3s ease;
        }
        .nav-links a:hover::after, .nav-links a.active::after { width: 100%; }
        .nav-links a:hover { color: var(--accent); opacity: 1; }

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

        /* Mobile Menu Overlay */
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
        .mobile-link { 
            font-family: var(--font-heading); font-size: 2.8rem; font-weight: 700; 
            text-transform: uppercase; margin-bottom: 1rem; opacity: 0; 
            transform: translateY(20px); transition: all 0.4s ease; color: var(--text-light);
        }
        #mobile-menu.open .mobile-link { opacity: 1; transform: translateY(0); }

        /* Buttons & Badges */
        .btn-premium {
            background: var(--bg-secondary);
            color: #FFFFFF !important;
            border: 1px solid var(--border-color);
            padding: 1rem 2.2rem;
            border-radius: 50px;
            font-family: var(--font-heading);
            font-weight: 700;
            letter-spacing: 0.1em;
            position: relative;
            overflow: hidden;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            font-size: 0.85rem;
            text-transform: uppercase;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none !important;
        }
        .btn-premium:hover,
        .btn-premium:focus,
        .btn-premium:active,
        .btn-premium.active {
            color: #FFFFFF !important;
            border-color: var(--accent) !important;
            background: rgba(255, 85, 0, 0.22) !important;
            box-shadow: 0 0 20px rgba(255, 85, 0, 0.35);
            outline: none !important;
        }
        .btn-accent,
        .btn-accent:hover,
        .btn-accent:focus,
        .btn-accent:active {
            background: var(--accent) !important;
            color: #000000 !important;
            border-color: var(--accent) !important;
            font-weight: 800 !important;
            box-shadow: 0 0 25px rgba(255, 85, 0, 0.4) !important;
        }

        .section-padding { padding: 7rem 0; position: relative; }
        .section-label { display: flex; align-items: center; gap: 1rem; margin-bottom: 2rem; font-family: var(--font-heading); font-size: 0.85rem; color: var(--text-light); font-weight: bold; letter-spacing: 0.15em; text-transform: uppercase; opacity: 0.9; }
        .section-label::before { content: ''; width: 30px; height: 2px; background: var(--accent); }

        /* Pricing Hero */
        .pricing-hero {
            position: relative; min-height: 75vh; display: flex; align-items: center; overflow: hidden; padding-top: 8rem; padding-bottom: 4rem;
        }
        .hero-bg {
            position: absolute; inset: 0; background: url('https://images.unsplash.com/photo-1536240478700-b869070f9279?q=80&w=2000&auto=format&fit=crop') center/cover;
            z-index: -2; opacity: 0.25; filter: contrast(1.2) grayscale(0.8);
        }
        .hero-overlay { position: absolute; inset: 0; background: radial-gradient(circle at center, rgba(5,5,5,0.4) 0%, var(--bg-primary) 95%); z-index: -1; }
        .hero-glow { position: absolute; top: 20%; right: 10%; width: 45vw; height: 45vw; background: radial-gradient(circle, var(--accent-glow) 0%, transparent 70%); z-index: -1; pointer-events: none; }

        /* Filter Pills */
        .filter-container { display: flex; flex-wrap: wrap; gap: 0.6rem; margin-bottom: 3.5rem; overflow-x: auto; padding-bottom: 0.5rem; }
        .filter-btn {
            background: var(--bg-secondary); border: 1px solid var(--border-color); color: var(--text-light); opacity: 0.85;
            padding: 0.6rem 1.4rem; border-radius: 40px; font-family: var(--font-heading); font-size: 0.85rem; font-weight: bold;
            letter-spacing: 0.1em; cursor: pointer; transition: all 0.3s ease; white-space: nowrap; text-transform: uppercase;
        }
        .filter-btn:hover, .filter-btn.active { background: var(--accent); color: var(--bg-primary); border-color: var(--accent); opacity: 1; }

        /* PRICING CARDS - UNIFIED STYLING */
        .pricing-card {
            background: var(--bg-secondary); border: 1px solid var(--border-color);
            padding: 2.8rem 2.2rem; border-radius: 8px; height: 100%; transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
            display: flex; flex-direction: column; justify-content: space-between; position: relative; overflow: hidden;
        }
        .pricing-card:hover { border-color: rgba(255, 107, 0, 0.5); transform: translateY(-6px); box-shadow: 0 20px 40px rgba(0,0,0,0.5); }
        
        .pricing-number { font-family: var(--font-heading); font-size: 0.85rem; color: var(--text-light); opacity: 0.85; font-weight: 700; }
        .pricing-title { font-size: 1.5rem; font-weight: 700; margin-top: 0.8rem; margin-bottom: 0.6rem; color: var(--text-light); }
        .pricing-desc { font-size: 0.88rem; color: var(--text-light); opacity: 0.9; line-height: 1.6; min-height: 2.8rem; font-weight: 500; }
        .pricing-price-wrap { margin: 2rem 0; display: flex; align-items: baseline; gap: 0.5rem; flex-wrap: wrap; }
        .pricing-price { font-size: clamp(2.4rem, 4vw, 3.2rem); font-family: var(--font-heading); font-weight: 700; color: var(--text-light); line-height: 1; }
        .pricing-unit { font-size: 0.85rem; font-family: var(--font-heading); color: var(--text-light); opacity: 0.8; letter-spacing: 0.1em; font-weight: bold; }
        
        .feature-list { list-style: none; padding: 0; margin: 0 0 2.5rem 0; flex-grow: 1; }
        .feature-item { font-size: 0.85rem; color: var(--text-light); font-weight: bold; opacity: 0.9; margin-bottom: 0.8rem; display: flex; align-items: center; gap: 0.7rem; }
        .feature-item i { color: var(--accent); font-size: 1.1rem; }

        /* ----------------------------------------------------
           PREMIUM CHECKOUT MODAL STYLES (STEP 1 & STEP 2)
        ---------------------------------------------------- */
        .modal-content-luxury {
            background-color: var(--bg-secondary); border: 1px solid var(--border-color);
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.8), 0 0 40px var(--accent-glow);
            border-radius: 12px; color: var(--text-light);
        }
        .step-progress-bar { display: flex; justify-content: space-between; position: relative; margin-bottom: 2rem; }
        .step-progress-bar::before { content: ''; position: absolute; top: 50%; left: 0; width: 100%; height: 2px; background: var(--border-color); z-index: 1; transform: translateY(-50%); }
        .step-indicator { position: relative; z-index: 2; background: var(--bg-secondary); padding: 0 10px; font-family: var(--font-heading); font-size: 0.85rem; font-weight: bold; color: var(--text-light); opacity: 0.7; display: flex; align-items: center; gap: 6px; }
        .step-indicator.active { color: var(--accent); opacity: 1; }
        .step-badge-num { width: 24px; height: 24px; border-radius: 50%; background: var(--bg-tertiary); border: 1px solid var(--border-color); display: inline-flex; align-items: center; justify-content: center; font-size: 0.75rem; color: var(--text-light); }
        .step-indicator.active .step-badge-num { background: var(--accent); color: var(--bg-primary); border-color: var(--accent); }

        .custom-ratio-btn {
            background: var(--bg-tertiary); border: 1px solid var(--border-color); color: var(--text-light); opacity: 0.8;
            padding: 0.7rem 1rem; border-radius: 6px; cursor: pointer; text-align: center; transition: 0.3s;
            font-family: var(--font-heading); font-size: 0.85rem; font-weight: bold;
        }
        .custom-ratio-btn.active, .custom-ratio-btn:hover {
            border-color: var(--accent); color: var(--text-light); background: rgba(255,107,0,0.08); opacity: 1;
        }

        .payment-method-card {
            background: var(--bg-tertiary); border: 1px solid var(--border-color); color: var(--text-light);
            border-radius: 8px; padding: 1.2rem; cursor: pointer; transition: 0.3s; margin-bottom: 0.8rem;
        }
        .payment-method-card.active, .payment-method-card:hover {
            border-color: var(--accent); background: rgba(255,107,0,0.05);
        }

        .order-summary-box {
            background: var(--bg-tertiary); border: 1px solid var(--border-color);
            border-radius: 8px; padding: 1.5rem; margin-bottom: 1.5rem;
        }

        .qr-mock-frame {
            width: 170px; height: 170px; background: #fff; padding: 10px; border-radius: 8px;
            margin: 0 auto; display: flex; align-items: center; justify-content: center;
        }

        /* Form Input Styling - SOLID WHITE TEXT */
        .form-label { color: var(--text-light); opacity: 0.9; font-weight: bold; letter-spacing: 0.1em; font-family: var(--font-heading); font-size: 0.85rem; }
        .form-control.bg-dark {
            background-color: rgba(0, 0, 0, 0.6) !important;
            border-color: rgba(255, 255, 255, 0.25) !important;
            color: var(--text-light) !important;
            font-weight: 500;
        }
        .form-control.bg-dark::placeholder { color: rgba(255,255,255,0.4); }
        .form-control.bg-dark:focus {
            border-color: var(--accent) !important;
            box-shadow: 0 0 0 0.2rem rgba(255, 107, 0, 0.25) !important;
            color: var(--text-light) !important;
        }

        /* Footer & Utils */
        .footer { background: var(--bg-primary); border-top: 1px solid var(--border-color); padding: 6rem 0 2rem; }
        .footer-logo { font-size: clamp(3.5rem, 12vw, 11rem); font-family: var(--font-heading); font-weight: 700; line-height: 0.8; opacity: 0.05; text-align: center; margin-bottom: 4rem; user-select: none; color: var(--text-light); }
        .magnetic { display: inline-block; }
    </style>
</head>
<body>

    <!-- Preloader -->
    <div id="preloader">
        <div class="loader-text">
            <span class="l-t1 text-light">BLACKFRAME</span><br>
            <span class="l-t2 text-accent" style="font-size: 0.5em;">STUDIO PRICING</span>
        </div>
    </div>

    <!-- Custom Cursor -->
    <div id="custom-cursor"></div>

    <!-- Public Navbar -->
   <?php include __DIR__ . '/includes/navbar.php'; ?>
    <!-- Mobile Fullscreen Navigation Overlay -->
    <div id="mobile-menu">
        <div class="container">
            <div class="d-flex justify-content-end mb-4">
                <button class="btn text-light fs-1" id="menu-close" style="border:none; background:none;">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
            <nav class="d-flex flex-column gap-2">
                <a href="index.php" class="mobile-link text-light">Home</a>
                <a href="services.php" class="mobile-link text-light">Services</a>
                <a href="work.php" class="mobile-link text-light">Work</a>
                <a href="team.php" class="mobile-link text-light">Team</a>
                <a href="pricing.php" class="mobile-link text-accent">Pricing</a>
                <a href="video.php" class="mobile-link text-light">Your Video</a>
                <a href="contact.php" class="mobile-link text-light">Contact</a>
                <a href="#packages" class="mobile-link text-accent mt-4" style="font-size: 1.8rem;">Start Project ↗</a>
            </nav>
        </div>
    </div>

    <!-- HERO SECTION -->
    <section class="pricing-hero">
        <div class="hero-bg"></div>
        <div class="hero-overlay"></div>
        <div class="hero-glow"></div>

        <div class="container position-relative z-1">
            <div class="row">
                <div class="col-lg-11">
                    <p class="eyebrow mb-4 gs-reveal">BLACKFRAME STUDIO® // 08 / INVESTMENT</p>
                    <h1 class="display-huge mb-4 gs-title">
                        GOOD EDITING <br>
                        IS AN <span class="text-accent">INVESTMENT.</span>
                    </h1>
                    <p class="fs-5 text-light fw-bold opacity-90 mb-5 gs-reveal" style="max-width: 650px; line-height: 1.7;">
                        Transparent pricing for professional video editing. Choose your package, provide raw links, and proceed directly to secure order checkout.
                    </p>
                    <div class="d-flex flex-wrap gap-4 gs-reveal mb-5">
                        <a href="#packages" class="btn-premium btn-accent magnetic fw-bold" data-cursor="BOOK">START A PROJECT →</a>
                        <a href="#packages" class="btn-premium magnetic fw-bold" data-cursor="VIEW">EXPLORE PACKAGES ↓</a>
                    </div>
                </div>
            </div>

            <!-- Micro Info Bar -->
            <div class="row mt-5 pt-4 border-top border-secondary text-light fw-bold opacity-75 small font-heading text-uppercase gs-reveal" style="letter-spacing: 0.1em;">
                <div class="col-6 col-md-3 mb-2 mb-md-0"><i class="bi bi-check2 text-accent me-2"></i>PER REEL PRICING</div>
                <div class="col-6 col-md-3 mb-2 mb-md-0"><i class="bi bi-check2 text-accent me-2"></i>PER MINUTE FLEXIBILITY</div>
                <div class="col-6 col-md-3"><i class="bi bi-check2 text-accent me-2"></i>PER PROJECT CREATIVE</div>
                <div class="col-6 col-md-3"><i class="bi bi-check2 text-accent me-2"></i>NO HIDDEN FEES</div>
            </div>
        </div>
    </section>

    <!-- SECTION 01: PRICING CATEGORY FILTERS & CARDS GRID -->
    <section id="packages" class="section-padding bg-primary">
        <div class="container">
            <div class="section-label">01 / SELECT YOUR EDIT</div>
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 gs-fade-up">
                <div>
                    <h2 class="display-section mb-2 text-light">ONE STORY.<br>MANY WAYS TO TELL IT.</h2>
                    <p class="text-light fw-bold opacity-85 max-w-md m-0">Click any package below to submit video details & complete booking.</p>
                </div>
            </div>

            <!-- Category Filters -->
            <?php if (isset($_GET['ordered'])): ?>
              <div class="alert alert-success border-success bg-dark text-light mb-4">
                <i class="bi bi-check-circle-fill text-success me-2"></i>
                <strong>Order Received!</strong> Your project order has been sent to BlackFrame Studio. <a href="login.php?redirect=video.php" class="text-accent text-decoration-underline ms-1">Sign in to track your video</a>.
              </div>
            <?php elseif (isset($_GET['error'])): ?>
              <div class="alert alert-danger border-danger bg-dark text-light mb-4">
                <i class="bi bi-exclamation-triangle-fill text-danger me-2"></i>
                Please complete all required checkout fields and try again.
              </div>
            <?php endif; ?>
            <div class="filter-container gs-fade-up">
                <?php foreach ($categoriesList as $idx => $cat): ?>
                <button class="filter-btn <?= $idx === 0 ? 'active' : '' ?>" data-filter="<?= escape($cat) ?>" data-cursor="FILTER">
                    <?= escape($cat) ?>
                </button>
                <?php endforeach; ?>
            </div>

            <!-- UNIFORM PRICING GRID (No highlight styling) -->
            <div class="row g-4" id="pricing-grid">
                <?php
                $itemIndex = 1;
                foreach ($pricingList as $item):
                    $numStr = str_pad($itemIndex++, 2, '0', STR_PAD_LEFT);
                    $catClass = escape(strtoupper($item['category']));
                    $videoData = processVideoUrl($item['demo_video']);
                ?>
                <div class="col-lg-4 col-md-6 pricing-grid-item" data-category="<?= $catClass ?>">
                    <div class="pricing-card">
                        
                        <div>
                            <div class="pricing-number"><?= $numStr ?> // <?= escape($catClass) ?></div>
                            <h3 class="pricing-title text-light fw-bold"><?= escape($item['title']) ?></h3>
                            <p class="pricing-desc text-light fw-bold opacity-85"><?= escape($item['description']) ?></p>

                            <div class="pricing-price-wrap">
                                <span class="pricing-price text-light">₹<?= number_format((float)$item['price']) ?></span>
                                <span class="pricing-unit text-light opacity-75 fw-bold"><?= escape($item['price_unit']) ?></span>
                            </div>

                            <!-- Features List -->
                            <ul class="feature-list">
                                <?php
                                $featureArr = is_array($item['features']) ? $item['features'] : explode("\n", (string)$item['features']);
                                foreach ($featureArr as $ft):
                                    $ftTrim = trim($ft);
                                    if ($ftTrim):
                                ?>
                                <li class="feature-item text-light opacity-90 fw-bold">
                                    <i class="bi bi-check2"></i> <span><?= escape($ftTrim) ?></span>
                                </li>
                                <?php endif; endforeach; ?>
                            </ul>
                        </div>

                        <div>
                            <!-- Demo Video Trigger -->
                            <?php if ($videoData['type'] !== 'none'): ?>
                            <div class="text-accent fw-bold small font-heading mb-3 d-inline-flex align-items-center gap-2" style="cursor: pointer; letter-spacing: 0.1em; text-transform: uppercase;" onclick="openVideoModal('<?= escape($videoData['url']) ?>', '<?= escape($videoData['type']) ?>', '<?= escape($item['title']) ?>')" data-cursor="PLAY">
                                <i class="bi bi-play-circle-fill fs-5"></i> WATCH DEMO ▶
                            </div>
                            <?php else: ?>
                            <div class="text-light small font-heading mb-3 opacity-50 fw-bold" style="letter-spacing: 0.1em; text-transform: uppercase;">
                                DEMO COMING SOON
                            </div>
                            <?php endif; ?>

                            <!-- EDIT NOW TRIGGER -->
                            <button type="button" 
                                    class="btn-premium w-100 justify-content-center fw-bold" 
                                    data-bs-toggle="modal" 
                                    data-bs-target="#checkoutModal" 
                                    data-package="<?= escape($item['title']) ?>" 
                                    data-price="<?= (float)$item['price'] ?>"
                                    data-unit="<?= escape($item['price_unit']) ?>"
                                    data-cursor="ORDER">
                                EDIT NOW →
                            </button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- FOOTER -->
    <footer class="footer">
        <div class="container">
            <div class="footer-logo text-light">BLACKFRAME</div>
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center text-light opacity-85 fw-bold small font-heading text-uppercase" style="letter-spacing: 0.1em;">
                <p class="mb-3 mb-md-0">© 2026 BlackFrame Studio. All rights reserved.</p>
                <div class="d-flex gap-3 flex-wrap">
                    <a href="index.php" class="text-light hover-accent">Home</a>
                    <a href="services.php" class="text-light hover-accent">Services</a>
                    <a href="work.php" class="text-light hover-accent">Work</a>
                    <a href="team.php" class="text-light hover-accent">Team</a>
                    <a href="pricing.php" class="text-light hover-accent">Pricing</a>
                    <a href="contact.php" class="text-light hover-accent">Contact</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- DEMO VIDEO MODAL CONTAINER -->
    <div id="videoModal" class="modal fade" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content bg-secondary border-secondary">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title font-heading text-accent fw-bold" id="videoModalTitle" style="letter-spacing: 0.1em;">DEMO SHOWCASE</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close" onclick="closeVideoModal()"></button>
                </div>
                <div class="modal-body p-3 pt-0">
                    <div class="ratio ratio-16x9 bg-dark border border-secondary rounded overflow-hidden" id="videoWrapper">
                        <!-- Video iframe/tag injected here via JS -->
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
                            <p class="mb-0 font-heading small text-uppercase text-light" style="letter-spacing: 0.1em;">No notifications at this time.</p>
                        </div>
                    <?php else: foreach ($notifications as $notif): ?>
                        <div class="p-3 mb-3 bg-secondary rounded border border-secondary">
                            <div class="d-flex justify-content-between text-accent font-heading small mb-1">
                                <span><?= escape($notif['title']) ?></span>
                                <span style="font-size: 0.7rem;"><?= escape($notif['created_at']) ?></span>
                            </div>
                            <p class="mb-0 small mt-1 lh-sm text-light"><?= escape($notif['message']) ?></p>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- =========================================================================
         ULTRA-PREMIUM TWO-STEP CHECKOUT & VIDEO INFORMATION MODAL
    ========================================================================== -->
    <div class="modal fade" id="checkoutModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content modal-content-luxury p-4 p-md-5">
                
                <!-- Modal Header -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <span class="eyebrow text-accent d-block mb-1">BLACKFRAME ONBOARDING</span>
                        <h4 class="font-heading mb-0 text-light fw-bold" id="modalMainHeading">PROJECT BRIEF & DETAILS</h4>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <!-- Step Indicators -->
                <div class="step-progress-bar">
                    <div class="step-indicator active" id="step1Indicator">
                        <span class="step-badge-num">1</span>
                        <span>01. VIDEO BRIEF</span>
                    </div>
                    <div class="step-indicator" id="step2Indicator">
                        <span class="step-badge-num">2</span>
                        <span>02. PAYMENT & CONFIRM</span>
                    </div>
                </div>

                <!-- Form Action -->
                <form id="projectCheckoutForm" action="process_order.php" method="POST">
                    <?= bf_csrf_input() ?>
                    
                    <input type="hidden" name="selected_package" id="hiddenPackageName">
                    <input type="hidden" name="selected_price" id="hiddenPackagePrice">
                    <input type="hidden" name="aspect_ratio" id="hiddenAspectRatio" value="9:16">
                    <input type="hidden" name="payment_method" id="hiddenPaymentMethod" value="UPI">

                    <!-- STEP 1: VIDEO DETAILS & BRIEF -->
                    <div id="checkoutStep1">
                        <div class="p-3 mb-4 rounded d-flex justify-content-between align-items-center bg-tertiary border border-secondary">
                            <div>
                                <span class="text-light opacity-75 small font-heading fw-bold d-block" style="letter-spacing: 1px;">SELECTED PACKAGE</span>
                                <h5 class="text-accent mb-0 font-heading fw-bold" id="displayModalPackage">CINEMATIC EDIT</h5>
                            </div>
                            <div class="text-end">
                                <span class="text-light opacity-75 small font-heading fw-bold d-block" style="letter-spacing: 1px;">RATE</span>
                                <h5 class="text-light mb-0 font-heading fw-bold" id="displayModalPrice">₹1,200</h5>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label">YOUR NAME / CREATOR NAME *</label>
                                <input type="text" class="form-control bg-dark text-light border-secondary shadow-none" name="client_name" id="inputClientName" value="<?= bf_is_client_logged_in() ? escape($client_name) : '' ?>" placeholder="Alex Rivera" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">WHATSAPP / PHONE NUMBER *</label>
                                <input type="tel" class="form-control bg-dark text-light border-secondary shadow-none" name="client_phone" id="inputClientPhone" placeholder="+91 98765 43210" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label">EMAIL ADDRESS (FOR DELIVERY & INVOICE) *</label>
                                <input type="email" class="form-control bg-dark text-light border-secondary shadow-none" name="client_email" id="inputClientEmail" value="<?= bf_is_client_logged_in() ? escape($client_email) : '' ?>" placeholder="alex@creator.com" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label d-block">TARGET ASPECT RATIO / FORMAT</label>
                            <div class="row g-2">
                                <div class="col-4">
                                    <div class="custom-ratio-btn active" onclick="selectRatio('9:16', this)">
                                        <i class="bi bi-phone me-1"></i> 9:16 (Reel/Shorts)
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="custom-ratio-btn" onclick="selectRatio('16:9', this)">
                                        <i class="bi bi-display me-1"></i> 16:9 (YouTube)
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="custom-ratio-btn" onclick="selectRatio('1:1', this)">
                                        <i class="bi bi-square me-1"></i> 1:1 (Square)
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">RAW FOOTAGE LINK (GOOGLE DRIVE / DROPBOX) *</label>
                            <div class="input-group">
                                <span class="input-group-text bg-dark text-accent border-secondary"><i class="bi bi-link-45deg"></i></span>
                                <input type="url" class="form-control bg-dark text-light border-secondary shadow-none" name="footage_link" id="inputFootageLink" placeholder="https://drive.google.com/drive/folders/..." required>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label">EDITING INSTRUCTIONS & VIBE</label>
                            <textarea class="form-control bg-dark text-light border-secondary shadow-none" rows="3" name="instructions" id="inputInstructions" placeholder="Specify music style, pacing, text captions vibe, or reference link..."></textarea>
                        </div>

                        <button type="button" class="btn-premium btn-accent w-100 justify-content-center py-3 fw-bold" onclick="goToStep2()">
                            PROCEED TO PAYMENT →
                        </button>
                    </div>

                    <!-- STEP 2: PAYMENT METHOD & SUMMARY -->
                    <div id="checkoutStep2" style="display: none;">
                        <div class="order-summary-box">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-light opacity-75 font-heading small fw-bold">PACKAGE:</span>
                                <span class="text-light font-heading fw-bold" id="summaryPackageTitle">CINEMATIC EDIT</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-light opacity-75 font-heading small fw-bold">TURNAROUND:</span>
                                <span class="text-light font-heading small fw-bold">24 - 48 Hours</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-light opacity-75 font-heading small fw-bold">REVISIONS:</span>
                                <span class="text-success font-heading small fw-bold">Included (2 Passes)</span>
                            </div>
                            <hr class="border-secondary my-2">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-accent font-heading fw-bold fs-6">TOTAL PAYABLE:</span>
                                <span class="text-accent font-heading fw-bold fs-4" id="summaryTotalAmount">₹1,200</span>
                            </div>
                        </div>

                        <label class="form-label mb-3">CHOOSE PAYMENT METHOD</label>
                        
                        <div class="payment-method-card active" id="methodUPI" onclick="selectPaymentMethod('UPI')">
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="d-flex align-items-center gap-3">
                                    <i class="bi bi-qr-code-scan text-accent fs-4"></i>
                                    <div>
                                        <h6 class="font-heading mb-0 text-light fw-bold">UPI / Instant QR Code</h6>
                                        <span class="text-light opacity-75 small fw-bold">Google Pay, PhonePe, Paytm, BHIM</span>
                                    </div>
                                </div>
                                <i class="bi bi-check-circle-fill text-accent fs-5 payment-check-icon"></i>
                            </div>

                            <div class="mt-3 pt-3 border-top border-secondary text-center" id="upiDetailsPanel">
                                <div class="qr-mock-frame mb-3">
                                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=upi://pay?pa=blackframe@upi&pn=BlackFrameStudio" alt="Scan UPI QR" class="img-fluid">
                                </div>
                                <p class="small text-light opacity-75 mb-2 font-heading fw-bold">UPI ID: <strong class="text-accent fw-bold">blackframe@upi</strong></p>
                                <input type="text" class="form-control bg-dark text-light border-secondary shadow-none form-control-sm text-center mx-auto" style="max-width: 320px;" name="upi_transaction_id" placeholder="Enter 12-digit UPI Reference / UTR Number">
                            </div>
                        </div>

                        <div class="payment-method-card" id="methodCard" onclick="selectPaymentMethod('CARD')">
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="d-flex align-items-center gap-3">
                                    <i class="bi bi-credit-card-2-front text-light opacity-75 fs-4"></i>
                                    <div>
                                        <h6 class="font-heading mb-0 text-light fw-bold">Credit / Debit Card</h6>
                                        <span class="text-light opacity-75 small fw-bold">Visa, Mastercard, RuPay, Amex</span>
                                    </div>
                                </div>
                                <i class="bi bi-circle text-light opacity-50 fs-5 payment-check-icon"></i>
                            </div>

                            <div class="mt-3 pt-3 border-top border-secondary" id="cardDetailsPanel" style="display: none;">
                                <div class="row g-2">
                                    <div class="col-12">
                                        <input type="text" class="form-control bg-dark text-light border-secondary shadow-none form-control-sm" placeholder="Card Number (0000 0000 0000 0000)">
                                    </div>
                                    <div class="col-6">
                                        <input type="text" class="form-control bg-dark text-light border-secondary shadow-none form-control-sm" placeholder="MM / YY">
                                    </div>
                                    <div class="col-6">
                                        <input type="password" class="form-control bg-dark text-light border-secondary shadow-none form-control-sm" placeholder="CVV">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex gap-3 mt-4">
                            <button type="button" class="btn-premium w-50 justify-content-center py-3 fw-bold" onclick="goToStep1()">← BACK</button>
                            <button type="submit" class="btn-premium btn-accent w-50 justify-content-center py-3 fw-bold">CONFIRM & PAY →</button>
                        </div>
                    </div>

                </form>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/ScrollTrigger.min.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            gsap.registerPlugin(ScrollTrigger);

            // PERFECTLY SYNCED ANIMATION FROM INDEX.PHP
            const tl = gsap.timeline();
            tl.fromTo('.l-t1', { y: '100%' }, { y: '0%', duration: 0.8, ease: 'power4.out', delay: 0.2 })
              .fromTo('.l-t2', { y: '100%' }, { y: '0%', duration: 0.8, ease: 'power4.out' }, "-=0.6")
              .to('.loader-text', { opacity: 0, duration: 0.5, delay: 0.5 })
              .to('#preloader', { y: '-100%', duration: 1, ease: 'power4.inOut' })
              .set('#preloader', { display: 'none' });

            tl.fromTo('.gs-reveal', { y: 30, opacity: 0 }, { y: 0, opacity: 1, duration: 0.9, stagger: 0.1, ease: 'power3.out' }, "-=0.4")
              .fromTo('.gs-title', { y: 40, opacity: 0 }, { y: 0, opacity: 1, duration: 1, ease: 'power4.out' }, "-=0.8");

            const cursor = document.getElementById('custom-cursor');
            if (window.matchMedia("(pointer: fine)").matches && cursor) {
                document.addEventListener('mousemove', (e) => {
                    cursor.style.left = e.clientX + 'px';
                    cursor.style.top = e.clientY + 'px';
                });
                document.querySelectorAll('a, button, .filter-btn, .payment-method-card, .magnetic, [data-cursor]').forEach(el => {
                    el.addEventListener('mouseenter', () => {
                        cursor.classList.add('active');
                        cursor.setAttribute('data-text', el.getAttribute('data-cursor') || 'SELECT');
                    });
                    el.addEventListener('mouseleave', () => {
                        cursor.classList.remove('active');
                        cursor.setAttribute('data-text', '');
                    });
                });
            }

            document.querySelectorAll('.magnetic').forEach(btn => {
                btn.addEventListener('mousemove', (e) => {
                    const rect = btn.getBoundingClientRect();
                    const x = e.clientX - rect.left - rect.width / 2;
                    const y = e.clientY - rect.top - rect.height / 2;
                    gsap.to(btn, { x: x * 0.25, y: y * 0.25, duration: 0.3, ease: 'power2.out' });
                });
                btn.addEventListener('mouseleave', () => {
                    gsap.to(btn, { x: 0, y: 0, duration: 0.6, ease: 'elastic.out(1, 0.3)' });
                });
            });

            const nav = document.querySelector('.bf-nav');
            window.addEventListener('scroll', () => {
                if (window.scrollY > 40) { nav.classList.add('scrolled'); } 
                else { nav.classList.remove('scrolled'); }
            });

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

            const filterBtns = document.querySelectorAll('.filter-btn');
            const pricingItems = document.querySelectorAll('.pricing-grid-item');
            filterBtns.forEach(btn => {
                btn.addEventListener('click', () => {
                    filterBtns.forEach(b => b.classList.remove('active'));
                    btn.classList.add('active');
                    const filter = btn.getAttribute('data-filter');

                    gsap.to(pricingItems, {
                        opacity: 0, y: 20, duration: 0.25, stagger: 0.03,
                        onComplete: () => {
                            pricingItems.forEach(item => {
                                const cat = item.getAttribute('data-category');
                                if (filter === 'ALL' || cat === filter) {
                                    item.style.display = 'block';
                                } else {
                                    item.style.display = 'none';
                                }
                            });
                            const visibleItems = Array.from(pricingItems).filter(item => item.style.display !== 'none');
                            gsap.to(visibleItems, { opacity: 1, y: 0, duration: 0.4, stagger: 0.05, ease: 'power3.out' });
                        }
                    });
                });
            });

            gsap.utils.toArray('.gs-fade-up').forEach(elem => {
                gsap.fromTo(elem, { y: 40, opacity: 0 }, { y: 0, opacity: 1, duration: 0.9, ease: 'power3.out', scrollTrigger: { trigger: elem, start: 'top 88%', toggleActions: 'play none none reverse' } });
            });

            const checkoutModal = document.getElementById('checkoutModal');
            if (checkoutModal) {
                checkoutModal.addEventListener('show.bs.modal', function (event) {
                    const button = event.relatedTarget;
                    if (!button) return;
                    let currentPackage = button.getAttribute('data-package') || 'CINEMATIC EDIT';
                    let currentPrice = parseFloat(button.getAttribute('data-price')) || 1200;
                    let unit = button.getAttribute('data-unit') || '/ REEL';

                    document.getElementById('displayModalPackage').innerText = currentPackage;
                    document.getElementById('displayModalPrice').innerText = '₹' + currentPrice.toLocaleString() + ' ' + unit;
                    document.getElementById('summaryPackageTitle').innerText = currentPackage;
                    document.getElementById('summaryTotalAmount').innerText = '₹' + currentPrice.toLocaleString();
                    document.getElementById('hiddenPackageName').value = currentPackage;
                    document.getElementById('hiddenPackagePrice').value = currentPrice;
                    goToStep1();
                });
            }
        });

        // Demo Video Modal Controls
        function openVideoModal(url, type, title) {
            const modalTitle = document.getElementById('videoModalTitle');
            const wrapper = document.getElementById('videoWrapper');
            const bsModal = new bootstrap.Modal(document.getElementById('videoModal'));
            
            modalTitle.innerText = title ? title + " - DEMO" : "DEMO SHOWCASE";
            
            if(type === 'embed') {
                wrapper.innerHTML = `<iframe src="${url}" allowfullscreen allow="autoplay" style="position:absolute; top:0; left:0; width:100%; height:100%; border:none;"></iframe>`;
            } else if (type === 'video') {
                wrapper.innerHTML = `<video src="${url}" controls autoplay style="position:absolute; top:0; left:0; width:100%; height:100%;"></video>`;
            } else {
                wrapper.innerHTML = `<div class="d-flex align-items-center justify-content-center h-100 text-muted">No demo available.</div>`;
            }
            
            bsModal.show();
        }

        function closeVideoModal() {
            document.getElementById('videoWrapper').innerHTML = '';
        }
        
        // Clear iframe when bootstrap modal hides
        document.getElementById('videoModal').addEventListener('hidden.bs.modal', function () {
            closeVideoModal();
        });

        // Checkout Modal Functions
        function selectRatio(ratio, element) {
            document.querySelectorAll('.custom-ratio-btn').forEach(btn => btn.classList.remove('active'));
            element.classList.add('active');
            document.getElementById('hiddenAspectRatio').value = ratio;
        }

        function goToStep2() {
            const name = document.getElementById('inputClientName').value.trim();
            const phone = document.getElementById('inputClientPhone').value.trim();
            const email = document.getElementById('inputClientEmail').value.trim();
            const link = document.getElementById('inputFootageLink').value.trim();

            if (!name || !phone || !email || !link) {
                alert('Please fill all required fields (*) before continuing to payment.');
                return;
            }

            document.getElementById('checkoutStep1').style.display = 'none';
            document.getElementById('checkoutStep2').style.display = 'block';
            document.getElementById('step1Indicator').classList.remove('active');
            document.getElementById('step2Indicator').classList.add('active');
            document.getElementById('modalMainHeading').innerText = 'PAYMENT & CONFIRMATION';
        }

        function goToStep1() {
            document.getElementById('checkoutStep2').style.display = 'none';
            document.getElementById('checkoutStep1').style.display = 'block';
            document.getElementById('step2Indicator').classList.remove('active');
            document.getElementById('step1Indicator').classList.add('active');
            document.getElementById('modalMainHeading').innerText = 'PROJECT BRIEF & DETAILS';
        }

        function selectPaymentMethod(method) {
            document.getElementById('hiddenPaymentMethod').value = method;
            document.querySelectorAll('.payment-method-card').forEach(c => {
                c.classList.remove('active');
                c.querySelector('.payment-check-icon').className = 'bi bi-circle text-light opacity-50 fs-5 payment-check-icon';
            });
            document.getElementById('upiDetailsPanel').style.display = 'none';
            document.getElementById('cardDetailsPanel').style.display = 'none';

            if (method === 'UPI') {
                const card = document.getElementById('methodUPI');
                card.classList.add('active');
                card.querySelector('.payment-check-icon').className = 'bi bi-check-circle-fill text-accent fs-5 payment-check-icon';
                document.getElementById('upiDetailsPanel').style.display = 'block';
            } else if (method === 'CARD') {
                const card = document.getElementById('methodCard');
                card.classList.add('active');
                card.querySelector('.payment-check-icon').className = 'bi bi-check-circle-fill text-accent fs-5 payment-check-icon';
                document.getElementById('cardDetailsPanel').style.display = 'block';
            }
        }
    </script>
</body>
</html>