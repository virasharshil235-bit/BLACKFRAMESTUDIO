<?php
/**
 * BLACKFRAME STUDIO - ULTRA-PREMIUM USER PANEL
 * File: team.php
 * Architecture: PHP 8+, PDO, GSAP, HTML5, CSS3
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

function resolveTeamImage($member) {
    $img = $member['image'] ?? $member['photo'] ?? '';
    if (!empty($img)) {
        return bf_media_url($img);
    }
    return 'https://images.unsplash.com/photo-1542038784456-1ea8e935640e?q=80&w=2070&auto=format&fit=crop';
}

function resolveImage($imagePath, $fallback = '') {
    if (empty($imagePath) && !empty($fallback)) {
        return escape($fallback);
    }
    return bf_media_url($imagePath);
}
// 4. Data Fetching
$team = [];
$portfolio = [];
$services = [];
$clients = [];
$testimonials = [];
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
        $stmt = $pdo->query("SELECT * FROM team WHERE LOWER(status) = 'active' ORDER BY is_core DESC, sort_order ASC, id ASC");
        if($stmt) $team = $stmt->fetchAll();
    } catch (Exception $e) {
        try {
            $stmt = $pdo->query("SELECT * FROM team ORDER BY id ASC");
            if($stmt) $team = $stmt->fetchAll();
        } catch (Exception $e2) {
            $team = [];
        }
    }

    try { $stmt = $pdo->query("SELECT * FROM portfolio WHERE LOWER(status) IN ('completed', 'active') AND (featured = '1' OR LOWER(featured) IN ('featured', 'yes')) ORDER BY id DESC LIMIT 3"); if($stmt) $portfolio = $stmt->fetchAll(); } catch (Exception $e) {}
    try { $stmt = $pdo->query("SELECT * FROM services WHERE LOWER(status) = 'active' ORDER BY sort_order ASC, id DESC LIMIT 4"); if($stmt) $services = $stmt->fetchAll(); } catch (Exception $e) {}
    try { $stmt = $pdo->query("SELECT * FROM clients WHERE LOWER(status) = 'active' ORDER BY sort_order ASC"); if($stmt) $clients = $stmt->fetchAll(); } catch (Exception $e) {}
    try { $stmt = $pdo->query("SELECT * FROM testimonials WHERE LOWER(status) = 'active' ORDER BY sort_order ASC LIMIT 3"); if($stmt) $testimonials = $stmt->fetchAll(); } catch (Exception $e) {}
    try { $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings"); if($stmt) { while ($row = $stmt->fetch()) { if (!empty($row['setting_value'])) $settings[$row['setting_key']] = $row['setting_value']; } } } catch (Exception $e) {}
}

if (empty($portfolio)) {
    $portfolio = [
        ['project_title' => 'NEON DREAMS', 'client_name' => 'Sony Music', 'category' => 'MUSIC VIDEO', 'thumbnail' => ''],
        ['project_title' => 'URBAN RUN', 'client_name' => 'Nike', 'category' => 'COMMERCIAL', 'thumbnail' => ''],
        ['project_title' => 'THE CREATOR', 'client_name' => 'Tech MKB', 'category' => 'VLOG', 'thumbnail' => '']
    ];
}
if (empty($clients)) {
    $clients = [['name' => 'NIKE'], ['name' => 'SONY'], ['name' => 'RED BULL'], ['name' => 'PUMA'], ['name' => 'GYMSHARK']];
}

$totalCreatives = count($team);
$coreMembers = count(array_filter($team, function($t) { return isset($t['is_core']) && ($t['is_core'] == 1 || strtolower((string)$t['is_core']) == 'yes'); }));
$activeDisciplines = 6; 
$yearsExperience = 12; 
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BlackFrame Studio — Our Team | Creative Video Editing Studio</title>
    <meta name="theme-color" content="#050505">
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

    <style>
        :root {
            --bg-primary: #050505;
            --bg-secondary: #0B0B0B;
            --bg-tertiary: #111111;
            --accent: #FF6B00;
            --accent-glow: rgba(255, 107, 0, 0.15);
            --text-light: #EDEDED;
            --border-color: rgba(255, 255, 255, 0.08);
            --font-heading: 'Space Grotesk', sans-serif;
            --font-body: 'Inter', sans-serif;
        }

        .bg-primary { background-color: var(--bg-primary) !important; }
        .bg-secondary { background-color: var(--bg-secondary) !important; }
        .bg-tertiary { background-color: var(--bg-tertiary) !important; }

        body, html { margin: 0; padding: 0; background-color: var(--bg-primary); color: var(--text-light); font-family: var(--font-body); overflow-x: hidden; }
        ::selection { background: var(--accent); color: var(--bg-primary); }
        a { color: var(--text-light); text-decoration: none; transition: 0.3s ease; }
        a:hover { color: var(--accent); }
        h1, h2, h3, h4, h5, h6, .font-heading { font-family: var(--font-heading); text-transform: uppercase; }

        .text-accent { color: var(--accent) !important; }
        .text-outline { color: var(--text-light) !important; font-weight: 700; } 
        .eyebrow { font-size: 0.8rem; letter-spacing: 0.2em; text-transform: uppercase; color: var(--text-light); opacity: 0.85; font-weight: 700; }
        .display-huge { font-size: clamp(3rem, 10vw, 8rem); font-weight: 700; line-height: 0.9; letter-spacing: -0.02em; color: var(--text-light); }
        .display-section { font-size: clamp(2.5rem, 6vw, 5rem); font-weight: 700; line-height: 1; color: var(--text-light); }
        .display-quote { font-size: clamp(2rem, 5vw, 6rem); font-weight: 700; line-height: 1.1; letter-spacing: -0.02em; text-transform: uppercase; color: var(--text-light); }

        @media (pointer: fine) {
            body { cursor: none; }
            #custom-cursor {
                position: fixed; top: 0; left: 0; width: 12px; height: 12px; background: var(--text-light); border-radius: 50%;
                pointer-events: none; z-index: 999999; transform: translate(-50%, -50%); transition: width 0.3s ease, height 0.3s ease, background 0.3s ease, mix-blend-mode 0.3s ease;
                mix-blend-mode: difference; display: flex; align-items: center; justify-content: center;
                font-family: var(--font-heading); font-size: 11px; font-weight: 700; color: var(--bg-primary); text-transform: uppercase; text-align: center; line-height: 1;
            }
            #custom-cursor.active { width: 80px; height: 80px; mix-blend-mode: normal; background: var(--accent); }
            #custom-cursor::after { content: attr(data-text); opacity: 0; transition: opacity 0.3s; }
            #custom-cursor.active::after { opacity: 1; }
        }

        #preloader { position: fixed; inset: 0; background: var(--bg-primary); z-index: 100000; display: flex; flex-direction: column; align-items: center; justify-content: center; }
        .loader-text { font-family: var(--font-heading); font-size: 2rem; font-weight: 700; letter-spacing: 0.1em; overflow: hidden; color: var(--text-light); }
        .loader-text span { display: inline-block; transform: translateY(100%); }

        .bf-nav { position: fixed; top: 0; width: 100%; z-index: 1000; padding: 1.5rem 0; transition: all 0.4s ease; border-bottom: 1px solid transparent; background: rgba(5, 5, 5, 0.9); backdrop-filter: blur(12px); }
        .bf-nav.scrolled { background: rgba(5, 5, 5, 0.88); backdrop-filter: blur(14px); border-bottom: 1px solid var(--border-color); padding: 1rem 0; }
        .nav-logo { font-family: var(--font-heading); font-weight: 700; font-size: 1.25rem; line-height: 1.1; letter-spacing: 0.05em; color: var(--text-light); }
        .nav-links a { font-size: 0.85rem; font-weight: 600; letter-spacing: 0.1em; margin: 0 1.5rem; position: relative; color: var(--text-light); opacity: 0.9; }
        .nav-links a.active, .nav-links a:hover { color: var(--accent); opacity: 1; }
        .nav-links a::after { content: ''; position: absolute; bottom: -4px; left: 0; width: 0; height: 1px; background: var(--accent); transition: width 0.3s ease; }
        .nav-links a:hover::after, .nav-links a.active::after { width: 100%; }

        .dropdown-menu-dark { background-color: var(--bg-tertiary) !important; border: 1px solid var(--border-color) !important; border-radius: 8px; padding: 1rem 0; box-shadow: 0 15px 35px rgba(0,0,0,0.8); }
        .dropdown-item { padding: 0.7rem 1.5rem !important; font-family: var(--font-heading); font-weight: 800 !important; font-size: 0.85rem; letter-spacing: 0.1em; text-transform: uppercase; color: #FFFFFF !important; transition: all 0.3s ease; }
        .dropdown-item i { font-size: 1.1rem; vertical-align: middle; transition: 0.3s; color: var(--text-light) !important; opacity: 0.7 !important; }
        .dropdown-item:hover { background-color: var(--bg-secondary) !important; color: var(--accent) !important; transform: translateX(5px); }
        .dropdown-item:hover i { color: var(--accent) !important; opacity: 1 !important; }
        .dropdown-divider { border-top-color: var(--border-color) !important; margin: 0.5rem 0; }

        #mobile-menu {
            position: fixed; inset: 0; background: var(--bg-primary); z-index: 999;
            display: flex; flex-direction: column; justify-content: center; padding: 2rem;
            clip-path: circle(0% at 100% 0%); transition: clip-path 0.6s cubic-bezier(0.85, 0, 0.15, 1);
            pointer-events: none;
        }
        #mobile-menu.open { clip-path: circle(150% at 100% 0%); pointer-events: auto; }
        .mobile-link { font-family: var(--font-heading); font-size: 2.8rem; font-weight: 700; text-transform: uppercase; margin-bottom: 1rem; opacity: 0; transform: translateY(20px); transition: all 0.4s ease; color: var(--text-light); }
        #mobile-menu.open .mobile-link { opacity: 1; transform: translateY(0); }

        .btn-premium {
            background: var(--bg-secondary); color: var(--text-light); border: 1px solid var(--border-color);
            padding: 1rem 2.5rem; border-radius: 50px; font-family: var(--font-heading); font-weight: 600;
            letter-spacing: 0.1em; position: relative; overflow: hidden; display: inline-flex; align-items: center; gap: 0.5rem; text-transform: uppercase; cursor: pointer; transition: border-color 0.4s ease, color 0.4s ease;
        }
        .btn-premium::before { content: ''; position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: var(--accent); transform: scaleX(0); transform-origin: right; transition: transform 0.4s ease; z-index: -1; }
        .btn-premium:hover, .btn-premium:focus, .btn-premium:active { color: #FFFFFF !important; border-color: var(--accent) !important; background: rgba(255, 85, 0, 0.22) !important; box-shadow: 0 0 20px rgba(255, 85, 0, 0.35); }
        .btn-accent { background: var(--accent) !important; color: var(--bg-primary) !important; border: none !important; font-weight: 700; }
        .btn-accent::before { background: var(--text-light); }

        .section-padding { padding: 8rem 0; position: relative; }
        .section-label { display: flex; align-items: center; gap: 1rem; margin-bottom: 2rem; font-family: var(--font-heading); font-size: 0.85rem; color: var(--text-light); font-weight: 700; letter-spacing: 0.15em; text-transform: uppercase; opacity: 0.9; }
        .section-label::before { content: ''; width: 30px; height: 1px; background: var(--accent); }

        .hero { position: relative; min-height: 85vh; display: flex; align-items: center; overflow: hidden; padding-top: 8rem; padding-bottom: 6rem; }
        .hero-bg { position: absolute; inset: 0; background: url('https://images.unsplash.com/photo-1574717024653-61fd2cf4d44d?q=80&w=2070&auto=format&fit=crop') center/cover; z-index: -2; opacity: 0.3; filter: contrast(1.2) grayscale(0.8); }
        .hero-overlay { position: absolute; inset: 0; background: linear-gradient(180deg, rgba(5,5,5,0.7) 0%, var(--bg-primary) 100%); z-index: -1; }
        .hero-grain { position: absolute; inset: 0; background: url('data:image/svg+xml,%3Csvg viewBox="0 0 200 200" xmlns="http://www.w3.org/2000/svg"%3E%3Cfilter id="noiseFilter"%3E%3CfeTurbulence type="fractalNoise" baseFrequency="0.65" numOctaves="3" stitchTiles="stitch"/%3E%3C/filter%3E%3Crect width="100%25" height="100%25" filter="url(%23noiseFilter)"/%3E%3C/svg%3E'); opacity: 0.05; z-index: -1; pointer-events: none; }

        .team-editorial-row { display: grid; grid-template-columns: 1fr 1fr; gap: 4rem; align-items: center; margin-bottom: 10rem; }
        .team-editorial-row.alt { direction: rtl; }
        .team-editorial-row.alt > * { direction: ltr; }
        .team-img-wrapper { position: relative; overflow: hidden; aspect-ratio: 4/5; width: 100%; border-radius: 4px; clip-path: inset(0 100% 0 0); cursor: pointer; }
        .team-img { width: 100%; height: 100%; object-fit: cover; filter: grayscale(1); transition: filter 0.8s ease, transform 1s cubic-bezier(0.25, 1, 0.5, 1); }
        .team-img-wrapper:hover .team-img { filter: grayscale(0) contrast(1.1); transform: scale(1.05); }
        .team-img-glow { position: absolute; inset: 0; background: radial-gradient(circle, var(--accent-glow) 0%, transparent 60%); opacity: 0; transition: opacity 0.5s ease; pointer-events: none; z-index: 2; mix-blend-mode: screen; }
        .team-img-wrapper:hover .team-img-glow { opacity: 1; }
        .team-info { padding: 2rem 0; }
        .team-info-name { font-size: clamp(2.5rem, 5vw, 4rem); font-family: var(--font-heading); font-weight: 700; line-height: 1; margin-bottom: 0.5rem; text-transform: uppercase; transition: transform 0.4s ease; color: var(--text-light); }
        .team-info-role { font-family: var(--font-heading); font-size: 1.25rem; color: var(--text-light); opacity: 0.8; margin-bottom: 2rem; transition: color 0.4s ease; text-transform: uppercase; letter-spacing: 0.05em; font-weight: bold; }
        .team-img-wrapper:hover ~ .team-info .team-info-name { transform: translateY(-10px); }
        .team-img-wrapper:hover ~ .team-info .team-info-role { color: var(--accent); opacity: 1; }
        
        @media (max-width: 991px) {
            .team-editorial-row { grid-template-columns: 1fr; gap: 2rem; margin-bottom: 6rem; direction: ltr !important; }
            .team-img-wrapper { aspect-ratio: 1/1; }
            .team-info { padding: 1rem 0; text-align: left !important; }
            .team-img { filter: grayscale(0); } 
        }

        .discipline-list { list-style: none; padding: 0; margin: 0; }
        .discipline-item { font-family: var(--font-heading); font-size: clamp(2rem, 6vw, 4.5rem); font-weight: 700; text-transform: uppercase; border-bottom: 1px solid var(--border-color); padding: 1.5rem 0; color: var(--text-light); opacity: 0.85; transition: all 0.4s ease; cursor: default; line-height: 1; }
        .discipline-item:first-child { border-top: 1px solid var(--border-color); }
        .discipline-item:hover { color: var(--accent); padding-left: 2rem; opacity: 1; }
        @media (max-width: 768px) { .discipline-item:hover { padding-left: 0; } }

        .marquee { overflow: hidden; white-space: nowrap; padding: 4rem 0; background: var(--bg-primary); border-top: 1px solid var(--border-color); border-bottom: 1px solid var(--border-color); }
        .marquee-content { display: inline-block; animation: marquee 25s linear infinite; font-family: var(--font-heading); font-size: 2rem; font-weight: 700; letter-spacing: 0.1em; color: var(--text-light); opacity: 0.9; }
        .marquee-content span { margin: 0 3rem; }
        .marquee-content .separator { color: var(--accent); margin: 0 3rem; font-size: 1.5rem; vertical-align: middle; }
        @keyframes marquee { 0% { transform: translateX(0); } 100% { transform: translateX(-50%); } }

        .process-number { font-family: var(--font-heading); font-size: 3rem; color: var(--text-light); font-weight: 700; transition: all 0.3s ease; }
        .process-card:hover .process-number { color: var(--accent); }
        .process-line { height: 1px; background: var(--border-color); width: 100%; margin: 2rem 0; position: relative; }
        @media (max-width: 768px) { .process-line { display: none; } }

        .software-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 2.5rem;
        }
        @media (max-width: 991px) {
            .software-grid {
                grid-template-columns: 1fr;
            }
        }
        .software-card {
            background: var(--bg-secondary);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 3rem 2.5rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
            overflow: hidden;
        }
        .software-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 2px;
            background: linear-gradient(90deg, transparent, var(--accent), transparent);
            opacity: 0;
            transition: opacity 0.4s ease;
        }
        .software-card:hover {
            border-color: rgba(255, 85, 0, 0.5);
            transform: translateY(-6px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.6), 0 0 25px rgba(255, 85, 0, 0.15);
        }
        .software-card:hover::before {
            opacity: 1;
        }
        .badge-free {
            background: rgba(255, 85, 0, 0.15);
            color: var(--accent);
            border: 1px solid rgba(255, 85, 0, 0.3);
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            padding: 0.35rem 0.8rem;
            border-radius: 50px;
            text-transform: uppercase;
        }
        .software-title {
            font-family: var(--font-heading);
            font-size: 2.2rem;
            font-weight: 800;
            color: var(--text-light);
            letter-spacing: -0.02em;
        }
        .software-subtitle {
            font-size: 0.88rem;
            color: var(--text-light);
            opacity: 0.6;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .software-desc {
            color: var(--text-light);
            opacity: 0.85;
            font-size: 0.95rem;
            line-height: 1.7;
        }
        .software-features {
            display: flex;
            flex-direction: column;
            gap: 0.85rem;
        }
        .feature-item {
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
            font-size: 0.9rem;
            color: var(--text-light);
            opacity: 0.9;
            line-height: 1.5;
        }
        .feature-icon {
            color: var(--accent);
            font-size: 0.9rem;
            line-height: 1.4;
            flex-shrink: 0;
        }
        .software-footer {
            margin-top: 2rem;
        }
        .btn-software {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: var(--accent);
            color: #000;
            font-family: var(--font-heading);
            font-weight: 800;
            font-size: 0.85rem;
            letter-spacing: 0.08em;
            padding: 0.75rem 1.4rem;
            border-radius: 50px;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        .btn-software:hover {
            background: #fff;
            color: #000;
            transform: scale(1.05);
            box-shadow: 0 0 20px rgba(255, 255, 255, 0.4);
        }

        .portfolio-grid { display: grid; gap: 2rem; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); }
        .portfolio-item { position: relative; overflow: hidden; aspect-ratio: 4/5; border-radius: 4px; background: var(--bg-tertiary); display: block; }
        .portfolio-img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.7s cubic-bezier(0.25, 0.46, 0.45, 0.94); filter: grayscale(0.8); }
        .portfolio-overlay { position: absolute; inset: 0; background: linear-gradient(to top, rgba(5,5,5,0.95), transparent); display: flex; flex-direction: column; justify-content: flex-end; padding: 2.5rem; opacity: 0; transition: all 0.5s ease; }
        .portfolio-item:hover .portfolio-img { transform: scale(1.05); filter: grayscale(0); }
        .portfolio-item:hover .portfolio-overlay { opacity: 1; }
        .portfolio-category { font-size: 0.75rem; font-weight: 700; letter-spacing: 0.1em; color: var(--accent); margin-bottom: 0.5rem; text-transform: uppercase; }

        /* Profile Modal */
        #profile-modal { position: fixed; inset: 0; background: rgba(5,5,5,0.95); backdrop-filter: blur(15px); z-index: 100000; display: flex; align-items: center; justify-content: center; opacity: 0; pointer-events: none; transition: opacity 0.5s ease; }
        #profile-modal.active { opacity: 1; pointer-events: all; }
        .modal-content-wrapper { background: var(--bg-secondary); border: 1px solid var(--border-color); width: 90%; max-width: 1200px; max-height: 90vh; overflow-y: auto; border-radius: 4px; position: relative; display: flex; transform: translateY(50px); transition: transform 0.6s cubic-bezier(0.16, 1, 0.3, 1); }
        #profile-modal.active .modal-content-wrapper { transform: translateY(0); }
        .modal-close { position: absolute; top: 1.5rem; right: 1.5rem; font-size: 2rem; color: var(--text-light); background: none; border: none; cursor: pointer; z-index: 10; transition: 0.3s; }
        .modal-close:hover { color: var(--accent); transform: rotate(90deg); }
        .modal-left { width: 45%; }
        .modal-left img { width: 100%; height: 100%; object-fit: cover; min-height: 500px; }
        .modal-right { width: 55%; padding: 4rem; display: flex; flex-direction: column; justify-content: center; }
        
        .m-name { font-family: var(--font-heading); font-size: 3rem; font-weight: 700; text-transform: uppercase; line-height: 1; margin-bottom: 0.5rem; color: var(--text-light); }
        .m-role { font-family: var(--font-heading); color: var(--accent); font-size: 1.25rem; text-transform: uppercase; letter-spacing: 0.1em; margin-bottom: 2rem; font-weight: bold; }
        .m-bio { font-size: 1.1rem; color: var(--text-light); opacity: 0.85; line-height: 1.8; margin-bottom: 2rem; font-weight: 500; }
        .m-section-title { font-family: var(--font-heading); font-size: 0.85rem; color: var(--text-light); text-transform: uppercase; letter-spacing: 0.1em; margin-bottom: 1rem; padding-bottom: 0.5rem; border-bottom: 1px solid var(--border-color); font-weight: bold; }
        .m-skills { display: flex; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 2rem; }
        .m-skill-tag { background: var(--bg-tertiary); border: 1px solid var(--border-color); padding: 0.4rem 1rem; font-size: 0.8rem; text-transform: uppercase; border-radius: 50px; color: var(--text-light); font-weight: bold; }
        
        @media (max-width: 991px) {
            .modal-content-wrapper { flex-direction: column; }
            .modal-left { width: 100%; height: 400px; }
            .modal-right { width: 100%; padding: 2rem; }
            .m-name { font-size: 2rem; }
        }

        .stat-item h3 { font-family: var(--font-heading); font-size: 4rem; font-weight: 700; margin-bottom: 0; color: var(--text-light); }
        .stat-item p { font-family: var(--font-heading); text-transform: uppercase; letter-spacing: 0.1em; color: var(--text-light); opacity: 0.8; font-weight: bold; font-size: 0.85rem; }

        .footer { background: var(--bg-primary); border-top: 1px solid var(--border-color); padding: 6rem 0 2rem; }
        .footer-logo { font-size: clamp(4rem, 12vw, 12rem); font-family: var(--font-heading); font-weight: 700; line-height: 0.8; letter-spacing: -0.02em; opacity: 0.05; text-align: center; margin-bottom: 4rem; user-select: none; color: var(--text-light); }
        
        .empty-state { padding: 10rem 0; text-align: center; }
        .magnetic { display: inline-block; }
    </style>
</head>
<body>

    <div id="preloader">
        <div class="loader-text">
            <span class="l-t1">BLACKFRAME</span><br>
            <span class="l-t2 text-accent" style="font-size: 0.5em;">TEAM</span>
        </div>
    </div>

    <div id="custom-cursor"></div>

    <!-- Navbar (Session-Aware Shared Navbar) -->
    <?php include __DIR__ . '/includes/navbar.php'; ?>

    <!-- TEAM HERO (WITH ADDED PADDING/MARGIN GAP) -->
    <section class="hero">
        <div class="hero-bg"></div>
        <div class="hero-overlay"></div>
        <div class="hero-grain"></div>
        
        <div class="container position-relative z-1 mt-5 pt-5 pb-5">
            <div class="row">
                <div class="col-lg-10">
                    <p class="eyebrow mb-4 gs-reveal">BLACKFRAME STUDIO® // 06 / THE PEOPLE</p>
                    <h1 class="display-huge mb-4 gs-title text-uppercase text-light">
                        BEHIND<br>
                        THE <span class="text-accent">FRAME.</span>
                    </h1>
                    <p class="fs-5 text-light opacity-90 fw-bold mb-5 mw-50 gs-reveal" style="max-width: 650px; line-height: 1.6;">
                        Great editing is not just software, timelines and effects. It's people with an eye for detail, timing, emotion and storytelling. Meet the minds that make it happen.
                    </p>
                    <div class="d-flex flex-wrap gap-4 gs-reveal mb-5">
                        <a href="#core-team" class="btn-premium magnetic fw-bold" data-cursor="MEET">MEET THE TEAM ↓</a>
                        <a href="pricing.php" class="btn-premium btn-accent magnetic fw-bold" data-cursor="BOOK">START A PROJECT ↗</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- TEAM STATISTICS (PULLED UP UNDER HERO) -->
    <section class="py-5 bg-secondary border-top border-bottom" style="border-color: var(--border-color) !important;">
        <div class="container">
            <div class="row text-center gs-fade-up">
                <div class="col-md-3 col-6 mb-4 mb-md-0 stat-item">
                    <h3><?= str_pad($totalCreatives > 0 ? $totalCreatives : 8, 2, '0', STR_PAD_LEFT) ?></h3>
                    <p>Creatives</p>
                </div>
                <div class="col-md-3 col-6 mb-4 mb-md-0 stat-item">
                    <h3><?= str_pad($coreMembers > 0 ? $coreMembers : 4, 2, '0', STR_PAD_LEFT) ?></h3>
                    <p>Core Members</p>
                </div>
                <div class="col-md-3 col-6 stat-item">
                    <h3><?= str_pad($activeDisciplines, 2, '0', STR_PAD_LEFT) ?></h3>
                    <p>Disciplines</p>
                </div>
                <div class="col-md-3 col-6 stat-item">
                    <h3><?= $yearsExperience ?>+</h3>
                    <p>Years Exp.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- 01 / THE STUDIO (Introduction) -->
    <section class="section-padding bg-primary">
        <div class="container">
            <div class="section-label">01 / THE STUDIO</div>
            <div class="row">
                <div class="col-lg-8">
                    <h2 class="display-section mb-5 gs-fade-up text-light">
                        WE ARE MORE <br>THAN EDITORS.
                    </h2>
                </div>
                </div>
            <div class="row">
                <div class="col-lg-5 offset-lg-7 gs-fade-up">
                    <p class="fs-5 text-light opacity-90 fw-bold mb-4" style="line-height: 1.8;">
                        BlackFrame Studio brings together editors, motion designers, color artists and creative storytellers who believe every frame should have a purpose.
                    </p>
                    <p class="fs-5 text-light font-heading text-uppercase fw-bold mb-0">
                        Different skills.<br>One visual language.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- 02 / THE CORE TEAM -->
    <section id="core-team" class="section-padding bg-secondary">
        <div class="container">
            <div class="section-label">02 / THE CORE TEAM</div>
            <h2 class="display-section mb-5 pb-5 gs-fade-up text-light">
                THE PEOPLE <br>BEHIND <span class="text-accent">THE WORK.</span>
            </h2>

            <?php if (!empty($team)): ?>
                <div class="team-list mt-5">
                    <?php 
                    $counter = 1;
                    foreach ($team as $index => $member): 
                        $isAlt = ($index % 2 !== 0);
                        $number = str_pad($counter, 2, '0', STR_PAD_LEFT);
                        
                        $mName = escape($member['name'] ?? 'Creative');
                        $mRole = escape($member['role'] ?? $member['designation'] ?? 'Editor');
                        $mBio = escape($member['bio'] ?? $member['short_bio'] ?? 'A creative mind dedicated to visual storytelling.');
                        $mExp = escape($member['experience'] ?? '3+ Years');
                        $mSkills = escape($member['skills'] ?? 'Video Editing, Storytelling');
                        $mImg = resolveTeamImage($member);
                        
                        $socials = [];
                        if(!empty($member['instagram'])) $socials['Instagram'] = escape($member['instagram']);
                        if(!empty($member['linkedin'])) $socials['LinkedIn'] = escape($member['linkedin']);
                        if(!empty($member['youtube'])) $socials['YouTube'] = escape($member['youtube']);
                    ?>
                    <div class="team-editorial-row <?= $isAlt ? 'alt' : '' ?> gs-fade-up">
                        
                        <div class="team-img-wrapper profile-trigger" 
                             data-cursor="VIEW"
                             data-name="<?= $mName ?>"
                             data-role="<?= $mRole ?>"
                             data-bio="<?= $mBio ?>"
                             data-exp="<?= $mExp ?>"
                             data-skills="<?= $mSkills ?>"
                             data-img="<?= $mImg ?>"
                             data-socials="<?= htmlspecialchars(json_encode($socials), ENT_QUOTES, 'UTF-8') ?>">
                             
                            <img src="<?= $mImg ?>" alt="<?= $mName ?>" class="team-img img-reveal" loading="lazy" decoding="async">
                            <div class="team-img-glow"></div>
                        </div>

                        <div class="team-info profile-trigger" style="cursor:pointer;"
                             data-name="<?= $mName ?>" data-role="<?= $mRole ?>" data-bio="<?= $mBio ?>" data-exp="<?= $mExp ?>" data-skills="<?= $mSkills ?>" data-img="<?= $mImg ?>" data-socials="<?= htmlspecialchars(json_encode($socials), ENT_QUOTES, 'UTF-8') ?>">
                            <span class="text-accent font-heading fw-bold d-block mb-3"><?= $number ?></span>
                            <h3 class="team-info-name text-light"><?= $mName ?></h3>
                            <p class="team-info-role text-light opacity-85 fw-bold"><?= $mRole ?></p>
                            <p class="text-light opacity-85 mb-4 fw-bold" style="max-width: 400px; line-height: 1.6;"><?= escape($member['short_bio'] ?? substr($mBio, 0, 100).'...') ?></p>
                            
                            <div class="d-flex align-items-center gap-2 text-uppercase font-heading small text-light fw-bold" style="letter-spacing: 0.1em;">
                                <span>VIEW PROFILE</span> <i class="bi bi-arrow-right text-accent"></i>
                            </div>
                        </div>

                    </div>
                    <?php $counter++; endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state gs-fade-up">
                    <h3 class="display-section mb-3 text-uppercase text-light">THE TEAM IS<br>GROWING.</h3>
                    <p class="text-light opacity-85 fw-bold fs-5 mb-5">WE'RE BUILDING THE NEXT FRAME.</p>
                    <a href="pricing.php" class="btn-premium btn-accent magnetic fw-bold" data-cursor="BOOK">START A PROJECT ↗</a>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- 03 / WHAT WE DO (Disciplines) -->
    <section class="section-padding bg-primary">
        <div class="container">
            <div class="section-label">03 / CREATIVE DISCIPLINES</div>
            <div class="row align-items-center">
                <div class="col-lg-5 mb-5 mb-lg-0 gs-fade-up">
                    <h2 class="display-section text-light">
                        DIFFERENT <br>MINDS. <br><span class="text-light">ONE FRAME.</span>
                    </h2>
                </div>
                <div class="col-lg-6 offset-lg-1 gs-fade-up">
                    <ul class="discipline-list">
                        <li class="discipline-item" data-cursor="EXPLORE">VIDEO EDITING</li>
                        <li class="discipline-item" data-cursor="EXPLORE">MOTION DESIGN</li>
                        <li class="discipline-item" data-cursor="EXPLORE">COLOR GRADING</li>
                        <li class="discipline-item" data-cursor="EXPLORE">SOUND DESIGN</li>
                        <li class="discipline-item" data-cursor="EXPLORE">STORYTELLING</li>
                        <li class="discipline-item" data-cursor="EXPLORE">CREATIVE DIRECTION</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <!-- SKILLS MARQUEE -->
    <div class="marquee" data-cursor="SWIPE">
        <div class="marquee-content">
            <span>PREMIERE PRO</span> <span class="separator">✦</span>
            <span>AFTER EFFECTS</span> <span class="separator">✦</span>
            <span>DAVINCI RESOLVE</span> <span class="separator">✦</span>
            <span>CAPCUT PRO</span> <span class="separator">✦</span>
            <span>FINAL CUT PRO</span> <span class="separator">✦</span>
            <span>BLENDER</span> <span class="separator">✦</span>
            
            <span>PREMIERE PRO</span> <span class="separator">✦</span>
            <span>AFTER EFFECTS</span> <span class="separator">✦</span>
            <span>DAVINCI RESOLVE</span> <span class="separator">✦</span>
            <span>CAPCUT PRO</span> <span class="separator">✦</span>
            <span>FINAL CUT PRO</span> <span class="separator">✦</span>
            <span>BLENDER</span> <span class="separator">✦</span>
        </div>
    </div>

    <!-- 04 / HOW WE WORK (Process) -->
    <section class="section-padding" style="background: var(--bg-tertiary);">
        <div class="container">
            <div class="section-label">04 / HOW WE WORK</div>
            <h2 class="display-section mb-5 gs-fade-up text-light">ONE TEAM. <br>ONE VISION.</h2>
            
            <div class="row mt-5 pt-5 gs-fade-up">
                <?php
                $steps = [
                    ['UNDERSTAND', 'We understand the story, audience and creative direction.'],
                    ['BUILD', 'Editors and designers shape the raw footage into structure.'],
                    ['REFINE', 'Color, sound, pacing and motion graphics are polished.'],
                    ['DELIVER', 'The final story is prepared for its audience and platform.']
                ];
                $c = 1;
                foreach ($steps as $step):
                ?>
                <div class="col-md-3 process-card mb-5 mb-md-0" data-cursor="READ">
                    <div class="process-number">0<?= $c++ ?></div>
                    <div class="process-line"></div>
                    <h4 class="mb-3 font-heading text-uppercase text-light"><?= $step[0] ?></h4>
                    <p class="text-light opacity-85 fw-bold small lh-lg"><?= $step[1] ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- BEHIND THE EDIT / FREE EDITING SOFTWARE -->
    <section class="section-padding bg-primary">
        <div class="container">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-5 gs-fade-up">
                <div>
                    <div class="section-label">RECOMMENDED TOOLS</div>
                    <h2 class="display-section mb-0 text-light">BEHIND <br>THE <span class="text-accent">EDIT.</span></h2>
                </div>
                <p class="text-light opacity-75 mt-3 mt-md-0 mb-0 fw-semibold" style="max-width: 440px;">
                    Professional video creation does not require expensive tools. Here are our top 2 recommended free video editor software suites.
                </p>
            </div>
            
            <div class="software-grid gs-fade-up">
                <!-- TOOL 1: DAVINCI RESOLVE -->
                <div class="software-card" data-cursor="EXPLORE">
                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="badge-free">100% FREE • HOLLYWOOD GRADE</span>
                            <span class="text-accent fw-bold small">01 / CINEMATIC</span>
                        </div>
                        <h3 class="software-title mb-2">DAVINCI RESOLVE</h3>
                        <p class="software-subtitle mb-4">By Blackmagic Design • Windows, macOS, Linux</p>
                        
                        <p class="software-desc mb-4">
                            The global industry standard for high-end color grading, visual effects, and professional video editing. Used by Hollywood filmmakers, Netflix productions, and commercial studios worldwide.
                        </p>
                        
                        <div class="software-features mb-4">
                            <div class="feature-item">
                                <span class="feature-icon">✦</span>
                                <span><strong>Legendary Color Grading:</strong> 32-bit float color science & advanced HDR tools</span>
                            </div>
                            <div class="feature-item">
                                <span class="feature-icon">✦</span>
                                <span><strong>Fairlight Audio:</strong> Professional multi-track audio workstation with up to 2,000 tracks</span>
                            </div>
                            <div class="feature-item">
                                <span class="feature-icon">✦</span>
                                <span><strong>Fusion VFX:</strong> Node-based compositing, keying, 3D titles and tracking</span>
                            </div>
                            <div class="feature-item">
                                <span class="feature-icon">✦</span>
                                <span><strong>Ultra HD Export:</strong> Up to 4K 60fps output with zero watermark forever</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="software-footer pt-4 border-top border-secondary">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="text-uppercase small text-accent fw-bold">BEST FOR</div>
                                <div class="text-light fw-bold">Cinematic Films, Travel & Commercials</div>
                            </div>
                            <a href="https://www.blackmagicdesign.com/products/davinciresolve" target="_blank" rel="noopener noreferrer" class="btn-software magnetic">
                                GET FREE ↗
                            </a>
                        </div>
                    </div>
                </div>

                <!-- TOOL 2: CAPCUT DESKTOP -->
                <div class="software-card" data-cursor="EXPLORE">
                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="badge-free">100% FREE • VIRAL CREATOR</span>
                            <span class="text-accent fw-bold small">02 / SOCIAL & REELS</span>
                        </div>
                        <h3 class="software-title mb-2">CAPCUT DESKTOP</h3>
                        <p class="software-subtitle mb-4">By ByteDance • Windows, macOS, Web, Mobile</p>
                        
                        <p class="software-desc mb-4">
                            The ultimate modern editing suite engineered for social media virality, short-form storytelling, and content creators needing fast, high-retention cuts with AI automation.
                        </p>
                        
                        <div class="software-features mb-4">
                            <div class="feature-item">
                                <span class="feature-icon">✦</span>
                                <span><strong>AI Auto-Captions:</strong> Accurate speech-to-text with viral word-by-word animated subtitles</span>
                            </div>
                            <div class="feature-item">
                                <span class="feature-icon">✦</span>
                                <span><strong>Smart AI Cutout:</strong> One-click background removal, optical flow slow-motion & body tracking</span>
                            </div>
                            <div class="feature-item">
                                <span class="feature-icon">✦</span>
                                <span><strong>Creator Assets:</strong> Massive royalty-free library of sound effects, SFX & trending transitions</span>
                            </div>
                            <div class="feature-item">
                                <span class="feature-icon">✦</span>
                                <span><strong>High-Retention Cuts:</strong> Speed curves, zooms, and instant 4K 9:16 export for Reels & Shorts</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="software-footer pt-4 border-top border-secondary">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="text-uppercase small text-accent fw-bold">BEST FOR</div>
                                <div class="text-light fw-bold">Reels, Shorts, TikTok & YouTube Vlogs</div>
                            </div>
                            <a href="https://www.capcut.com/" target="_blank" rel="noopener noreferrer" class="btn-software magnetic">
                                GET FREE ↗
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- TEAM PHILOSOPHY -->
    <section class="section-padding bg-secondary">
        <div class="container text-center gs-fade-up">
            <h2 class="display-quote mb-4" style="color: var(--text-light);">
                "EVERY FRAME <br>
                SHOULD HAVE <br>
                <span class="text-accent">A REASON."</span>
            </h2>
            <p class="font-heading text-light opacity-85 fw-bold text-uppercase tracking-wide" style="letter-spacing: 0.2em;">— BLACKFRAME STUDIO</p>
        </div>
    </section>

    <!-- 05 / WHAT WE CREATE -->
    <section class="section-padding bg-primary">
        <div class="container">
            <div class="section-label">05 / WHAT WE CREATE</div>
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-5 gs-fade-up">
                <h2 class="display-section mb-4 mb-md-0 text-light">
                    YOU'VE SEEN <br>THE WORK.
                </h2>
                <div class="text-md-end">
                    <p class="text-light opacity-85 fw-bold text-uppercase mb-3">Now meet the result of the people.</p>
                    <a href="work.php" class="btn-premium magnetic fw-bold" data-cursor="WORK">EXPLORE OUR WORK →</a>
                </div>
            </div>

            <div class="portfolio-grid gs-fade-up">
                <?php foreach ($portfolio as $item): ?>
                <a href="work.php" class="portfolio-item" data-cursor="VIEW">
                    <img src="<?= resolveImage($item['thumbnail'] ?? '', 'https://images.unsplash.com/photo-1536440136628-849c177e76a1?q=80&w=2025&auto=format&fit=crop') ?>" alt="<?= escape($item['project_title']) ?>" class="portfolio-img" loading="lazy" decoding="async">
                    <div class="portfolio-overlay">
                        <span class="portfolio-category text-accent fw-bold"><?= escape($item['category'] ?? 'FEATURED') ?></span>
                        <h3 class="fs-3 mb-1 font-heading text-uppercase text-light fw-bold"><?= escape($item['project_title']) ?></h3>
                        <p class="text-light mb-0 small fw-bold opacity-85"><?= escape($item['client_name'] ?? 'Client') ?></p>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- 06 / WHAT WE OFFER -->
    <section class="py-5 bg-tertiary border-top border-bottom" style="border-color: var(--border-color) !important;">
        <div class="container">
            <div class="d-flex flex-wrap justify-content-between align-items-center gs-fade-up gap-4">
                <h3 class="font-heading mb-0 text-uppercase fs-4 text-light">SKILLS TURN INTO <span class="text-accent">SERVICES.</span></h3>
                <div class="d-flex gap-4 flex-wrap">
                    <span class="text-light opacity-85 fw-bold text-uppercase small" style="letter-spacing:0.1em;">Cinematic Editing</span>
                    <span class="text-light opacity-85 fw-bold text-uppercase small" style="letter-spacing:0.1em;">Social Media</span>
                    <span class="text-light opacity-85 fw-bold text-uppercase small" style="letter-spacing:0.1em;">Motion Graphics</span>
                    <span class="text-light opacity-85 fw-bold text-uppercase small" style="letter-spacing:0.1em;">Color Grading</span>
                </div>
                <a href="services.php" class="text-light text-uppercase font-heading small fw-bold hover-accent" style="letter-spacing:0.1em;">EXPLORE SERVICES →</a>
            </div>
        </div>
    </section>

    <!-- CLIENTS (Trust) -->
    <?php if(!empty($clients)): ?>
    <section class="py-5 bg-primary">
        <div class="container mb-4 text-center">
            <h6 class="font-heading text-uppercase text-light fw-bold opacity-75" style="letter-spacing: 0.1em;">CREATED WITH GREAT PEOPLE.</h6>
        </div>
        <div class="marquee" data-cursor="SWIPE" style="padding: 2rem 0;">
            <div class="marquee-content" style="font-size: 1.5rem; opacity: 0.85;">
                <?php
                $marqueeText = "";
                foreach($clients as $c) { $marqueeText .= "<span>" . escape($c['name']) . "</span> <span class='separator text-light opacity-50'>/</span> "; }
                echo $marqueeText . $marqueeText; 
                ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- FOOTER -->
    <footer id="contact" class="footer">
        <div class="container">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center p-4 mb-5 rounded bg-secondary border" style="border-color: var(--border-color) !important;">
                <h5 class="font-heading text-uppercase mb-3 mb-md-0 text-light fw-bold">HAVE A PROJECT IN MIND?</h5>
                <a href="contact.php" class="btn-premium magnetic fw-bold" data-cursor="TALK" style="padding: 0.5rem 1.5rem;">LET'S TALK →</a>
            </div>

            <div class="row mb-5 pb-5 border-bottom" style="border-color: var(--border-color) !important;">
                <div class="col-lg-6 mb-4 mb-lg-0 gs-fade-up">
                    <h2 class="display-section mb-2 text-uppercase text-light">TRANSFORMING <br>RAW FOOTAGE.</h2>
                    <p class="text-light opacity-85 fw-bold font-heading text-uppercase" style="letter-spacing: 0.1em;">Into Cinematic Stories.</p>
                </div>
                <div class="col-lg-5 offset-lg-1 gs-fade-up">
                    <div class="row g-4 pt-lg-2">
                        <div class="col-sm-6">
                            <h6 class="text-uppercase text-light opacity-75 fw-bold mb-3 font-heading" style="letter-spacing: 0.1em;">Contact</h6>
                            <a href="mailto:<?= escape($settings['email']) ?>" class="d-block mb-2 text-light fw-bold hover-accent"><?= escape($settings['email']) ?></a>
                            <a href="tel:<?= escape($settings['phone']) ?>" class="d-block text-light fw-bold hover-accent"><?= escape($settings['phone']) ?></a>
                        </div>
                        <div class="col-sm-6">
                            <h6 class="text-uppercase text-light opacity-75 fw-bold mb-3 font-heading" style="letter-spacing: 0.1em;">Location</h6>
                            <p class="text-light fw-bold m-0"><?= escape($settings['location']) ?></p>
                        </div>
                        <div class="col-12 mt-4">
                            <h6 class="text-uppercase text-light opacity-75 fw-bold mb-3 font-heading" style="letter-spacing: 0.1em;">Socials</h6>
                            <div class="d-flex gap-4">
                                <?php if(isset($settings['instagram']) && $settings['instagram'] !== '#'): ?><a href="<?= escape($settings['instagram']) ?>" target="_blank" class="text-light text-uppercase fw-bold small hover-accent" style="letter-spacing: 0.1em;">Instagram</a><?php endif; ?>
                                <?php if(isset($settings['youtube']) && $settings['youtube'] !== '#'): ?><a href="<?= escape($settings['youtube']) ?>" target="_blank" class="text-light text-uppercase fw-bold small hover-accent" style="letter-spacing: 0.1em;">YouTube</a><?php endif; ?>
                                <?php if(isset($settings['linkedin']) && $settings['linkedin'] !== '#'): ?><a href="<?= escape($settings['linkedin']) ?>" target="_blank" class="text-light text-uppercase fw-bold small hover-accent" style="letter-spacing: 0.1em;">LinkedIn</a><?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="footer-logo gs-fade-up text-light">BLACKFRAME</div>
            
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center text-light opacity-85 fw-bold small font-heading text-uppercase" style="letter-spacing: 0.1em;">
                <p class="mb-3 mb-md-0">© 2026 BlackFrame Studio. BCA Final Year Project.</p>
                <div class="d-flex gap-4 flex-wrap justify-content-center">
                    <a href="index.php" class="text-light hover-accent">HOME</a>
                    <a href="services.php" class="text-light hover-accent">SERVICES</a>
                    <a href="work.php" class="text-light hover-accent">WORK</a>
                    <a href="pricing.php" class="text-light hover-accent">PRICING</a>
                </div>
            </div>
            <div class="text-center mt-3 text-light opacity-50 fw-bold" style="font-size: 0.7rem;">
                Developed using PHP, MySQL, Bootstrap and JavaScript.
            </div>
        </div>
    </footer>

    <!-- PROFILE MODAL (Injected via JS) -->
    <div id="profile-modal">
        <div class="modal-content-wrapper">
            <button class="modal-close" id="close-modal" aria-label="Close modal"><i class="bi bi-x-lg"></i></button>
            <div class="modal-left">
                <img src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='400' height='500'%3E%3Crect width='400' height='500' fill='%23141419'/%3E%3C/svg%3E" id="modal-img" alt="Profile Image">
            </div>
            <div class="modal-right">
                <h3 class="m-name" id="modal-name">Name</h3>
                <div class="m-role" id="modal-role">Role</div>
                
                <div class="m-section-title">Biography</div>
                <p class="m-bio" id="modal-bio">Bio goes here...</p>
                
                <div class="m-section-title">Experience & Skills</div>
                <p class="text-light fw-bold mb-3" style="font-family:var(--font-heading);" id="modal-exp">Experience</p>
                
                <div class="m-skills" id="modal-skills">
                    <!-- Dynamic Skills -->
                </div>
                
                <div class="m-section-title mt-2">Connect</div>
                <div class="d-flex gap-3 mt-2" id="modal-socials">
                    <!-- Dynamic Socials -->
                </div>
                
                <div class="mt-5 pt-3 border-top" style="border-color: var(--border-color) !important;">
                    <a href="pricing.php" class="btn-premium btn-accent fw-bold" style="width: 100%; justify-content: center;">START A PROJECT WITH US →</a>
                </div>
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
            
            const tl = gsap.timeline();
            tl.fromTo('.l-t1', { y: '100%' }, { y: '0%', duration: 0.8, ease: 'power4.out', delay: 0.2 })
              .fromTo('.l-t2', { y: '100%' }, { y: '0%', duration: 0.8, ease: 'power4.out' }, "-=0.6")
              .to('.loader-text', { opacity: 0, duration: 0.5, delay: 0.5 })
              .to('#preloader', { y: '-100%', duration: 1, ease: 'power4.inOut' })
              .set('#preloader', { display: 'none' });

            tl.fromTo('.gs-reveal', { y: 30, opacity: 0 }, { y: 0, opacity: 1, duration: 1, stagger: 0.1, ease: 'power3.out' }, "-=0.5")
              .fromTo('.gs-title', { y: 50, opacity: 0, clipPath: 'polygon(0 0, 100% 0, 100% 0, 0 0)' }, { y: 0, opacity: 1, clipPath: 'polygon(0 0, 100% 0, 100% 100%, 0 100%)', duration: 1.2, ease: 'power4.out' }, "-=0.8");

            const cursor = document.getElementById('custom-cursor');
            if (window.matchMedia("(pointer: fine)").matches && cursor) {
                document.addEventListener('mousemove', (e) => {
                    cursor.style.left = e.clientX + 'px';
                    cursor.style.top = e.clientY + 'px';
                });

                document.querySelectorAll('a, button, .magnetic, [data-cursor], .profile-trigger').forEach(el => {
                    el.addEventListener('mouseenter', () => {
                        cursor.classList.add('active');
                        let text = el.getAttribute('data-cursor') || (el.classList.contains('profile-trigger') ? 'VIEW' : '');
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

            const nav = document.querySelector('.bf-nav');
            window.addEventListener('scroll', () => {
                if (window.scrollY > 50) { nav.classList.add('scrolled'); } 
                else { nav.classList.remove('scrolled'); }
            });

            const menuToggle = document.getElementById('menu-toggle');
            const menuClose = document.getElementById('menu-close');
            const mobileMenu = document.getElementById('mobile-menu');
            const mobileLinks = document.querySelectorAll('.mobile-link');
            
            if(menuToggle && mobileMenu) {
                menuToggle.addEventListener('click', () => { mobileMenu.classList.add('open'); });
                menuClose.addEventListener('click', () => { mobileMenu.classList.remove('open'); });
                mobileLinks.forEach(link => {
                    link.addEventListener('click', () => { mobileMenu.classList.remove('open'); });
                });
            }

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
            
            gsap.utils.toArray('.img-reveal').forEach(img => {
                gsap.to(img.parentElement, {
                    clipPath: 'inset(0 0% 0 0)',
                    duration: 1.5,
                    ease: 'expo.out',
                    scrollTrigger: {
                        trigger: img.parentElement,
                        start: 'top 85%'
                    }
                });
            });

            const modal = document.getElementById('profile-modal');
            const closeModal = document.getElementById('close-modal');
            const triggers = document.querySelectorAll('.profile-trigger');
            
            const modalImg = document.getElementById('modal-img');
            const modalName = document.getElementById('modal-name');
            const modalRole = document.getElementById('modal-role');
            const modalBio = document.getElementById('modal-bio');
            const modalExp = document.getElementById('modal-exp');
            const modalSkills = document.getElementById('modal-skills');
            const modalSocials = document.getElementById('modal-socials');

            triggers.forEach(trigger => {
                trigger.addEventListener('click', () => {
                    modalImg.src = trigger.dataset.img;
                    modalName.textContent = trigger.dataset.name;
                    modalRole.textContent = trigger.dataset.role;
                    modalBio.textContent = trigger.dataset.bio;
                    modalExp.textContent = trigger.dataset.exp || 'N/A';
                    
                    let skillsArr = trigger.dataset.skills.split(',').map(s => s.trim()).filter(s => s);
                    modalSkills.innerHTML = '';
                    if(skillsArr.length > 0) {
                        skillsArr.forEach(skill => {
                            let span = document.createElement('span');
                            span.className = 'm-skill-tag text-light fw-bold';
                            span.textContent = skill;
                            modalSkills.appendChild(span);
                        });
                    } else {
                        modalSkills.innerHTML = '<span class="text-light opacity-50 small fw-bold">No specific skills listed.</span>';
                    }

                    let socials = {};
                    try { socials = JSON.parse(trigger.dataset.socials || '{}'); } catch(e){}
                    
                    modalSocials.innerHTML = '';
                    if(Object.keys(socials).length > 0) {
                        for(const [platform, link] of Object.entries(socials)) {
                            let a = document.createElement('a');
                            a.href = link;
                            a.target = '_blank';
                            a.className = 'text-light text-uppercase font-heading small hover-accent fw-bold';
                            a.style.letterSpacing = '0.1em';
                            a.textContent = platform;
                            modalSocials.appendChild(a);
                        }
                    } else {
                        modalSocials.innerHTML = '<span class="text-light opacity-50 small fw-bold">No social links provided.</span>';
                    }

                    modal.classList.add('active');
                    document.body.style.overflow = 'hidden'; 
                });
            });

            closeModal.addEventListener('click', () => {
                modal.classList.remove('active');
                document.body.style.overflow = '';
            });

            modal.addEventListener('click', (e) => {
                if(e.target === modal) {
                    modal.classList.remove('active');
                    document.body.style.overflow = '';
                }
            });
            
            document.addEventListener('keydown', (e) => {
                if(e.key === 'Escape' && modal.classList.contains('active')) {
                    modal.classList.remove('active');
                    document.body.style.overflow = '';
                }
            });

        });
    </script>
</body>
</html>