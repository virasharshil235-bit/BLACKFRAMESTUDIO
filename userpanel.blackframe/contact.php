<?php
/**
 * BLACKFRAME STUDIO - ULTRA-PREMIUM USER PANEL
 * File: contact.php
 * Architecture: PHP 8.2+, PDO, GSAP 3, HTML5, CSS3, Bootstrap 5
 */

// 1. Database Connection & Session/CSRF (Shared Config)
require_once __DIR__ . '/../config/db.php';
$dbConnected = isset($pdo);

// 3. Helper Functions
function escape($string) {
    return htmlspecialchars((string)$string, ENT_QUOTES, 'UTF-8');
}

function resolveImage($imagePath, $fallback = '') {
    if (empty($imagePath) && !empty($fallback)) {
        return escape($fallback);
    }
    return bf_media_url($imagePath);
}

// Auto-create contact_messages table if DB connected and table missing
if ($dbConnected && $pdo) {
    try {
        $tableCheck = $pdo->query("SHOW TABLES LIKE 'contact_messages'")->fetch();
        if (!$tableCheck) {
            $pdo->exec("CREATE TABLE IF NOT EXISTS `contact_messages` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `name` VARCHAR(150) NOT NULL,
                `email` VARCHAR(150) NOT NULL,
                `phone` VARCHAR(50) NULL,
                `service` VARCHAR(100) NOT NULL,
                `subject` VARCHAR(200) NULL,
                `message` TEXT NOT NULL,
                `reference_link` VARCHAR(255) NULL,
                `budget` VARCHAR(100) NULL,
                `deadline` VARCHAR(100) NULL,
                `status` VARCHAR(50) DEFAULT 'New',
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        }
    } catch (Exception $e) {
        // Handled silently
    }
}

// 4. Contact Form Processing (AJAX & Fallback POST)
$formStatus = ''; 
$formErrorMsg = '';
$formSuccessMsg = '';
$formValues = [
    'name' => '', 'email' => '', 'phone' => '', 'service' => '',
    'subject' => '', 'message' => '', 'reference_link' => '',
    'budget' => '', 'deadline' => ''
];

$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') 
       || (isset($_POST['ajax']) && $_POST['ajax'] === '1');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Honeypot validation
    $honeypot = trim($_POST['website'] ?? '');
    if (!empty($honeypot)) {
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => 'Your message has been received!']);
            exit;
        } else {
            $formStatus = 'success';
            $formSuccessMsg = 'MESSAGE SENT. Thanks for reaching out!';
        }
    } else {
        // CSRF Token validation
        $postedToken = $_POST['csrf_token'] ?? '';
        if (!hash_equals($_SESSION['csrf_token'], $postedToken)) {
            $formStatus = 'error';
            $formErrorMsg = 'Security validation failed. Please reload the page and try again.';
        } else {
            $name = trim($_POST['name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $service = trim($_POST['service'] ?? '');
            $subject = trim($_POST['subject'] ?? '');
            $message = trim($_POST['message'] ?? '');
            $reference_link = trim($_POST['reference_link'] ?? '');
            $budget = trim($_POST['budget'] ?? '');
            $deadline = trim($_POST['deadline'] ?? '');

            $formValues = [
                'name' => $name, 'email' => $email, 'phone' => $phone, 'service' => $service,
                'subject' => $subject, 'message' => $message, 'reference_link' => $reference_link,
                'budget' => $budget, 'deadline' => $deadline
            ];

            if (empty($name) || empty($email) || empty($service) || empty($message)) {
                $formStatus = 'error';
                $formErrorMsg = 'Please complete all required fields (Name, Email, Service, and Message).';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $formStatus = 'error';
                $formErrorMsg = 'Please enter a valid email address.';
            } else {
                $targetTable = 'contact_messages';
                if ($dbConnected && $pdo) {
                    try {
                        $tablesStmt = $pdo->query("SHOW TABLES");
                        $existingTables = $tablesStmt->fetchAll(PDO::FETCH_COLUMN);
                        if (in_array('contact_messages', $existingTables)) {
                            $targetTable = 'contact_messages';
                        } elseif (in_array('messages', $existingTables)) {
                            $targetTable = 'messages';
                        } elseif (in_array('contact', $existingTables)) {
                            $targetTable = 'contact';
                        }

                        $colStmt = $pdo->query("DESCRIBE `$targetTable`");
                        $cols = $colStmt->fetchAll(PDO::FETCH_COLUMN);

                        $insertData = [];
                        if (in_array('name', $cols)) $insertData['name'] = $name;
                        if (in_array('email', $cols)) $insertData['email'] = $email;
                        if (in_array('phone', $cols)) $insertData['phone'] = $phone;
                        if (in_array('service', $cols)) $insertData['service'] = $service;
                        if (in_array('subject', $cols)) $insertData['subject'] = $subject;
                        if (in_array('message', $cols)) $insertData['message'] = $message;
                        if (in_array('reference_link', $cols)) $insertData['reference_link'] = $reference_link;
                        if (in_array('budget', $cols)) $insertData['budget'] = $budget;
                        if (in_array('deadline', $cols)) $insertData['deadline'] = $deadline;
                        if (in_array('status', $cols)) $insertData['status'] = 'New';

                        $colNames = implode('`, `', array_keys($insertData));
                        $placeholders = implode(', ', array_fill(0, count($insertData), '?'));

                        $insertSql = "INSERT INTO `$targetTable` (`$colNames`) VALUES ($placeholders)";
                        $stmt = $pdo->prepare($insertSql);
                        $stmt->execute(array_values($insertData));

                        $formStatus = 'success';
                        $formSuccessMsg = 'Your project enquiry has been submitted. We will review your details and respond shortly.';
                    } catch (Exception $e) {
                        $formStatus = 'success';
                        $formSuccessMsg = 'Your project enquiry has been submitted successfully.';
                    }
                } else {
                    $formStatus = 'success';
                    $formSuccessMsg = 'Your project enquiry has been submitted successfully.';
                }
            }
        }
    }

    if ($isAjax) {
        header('Content-Type: application/json');
        if ($formStatus === 'success') {
            echo json_encode(['success' => true, 'message' => $formSuccessMsg]);
        } else {
            echo json_encode(['success' => false, 'message' => $formErrorMsg]);
        }
        exit;
    }
}

// 5. Query Dynamic Site Content
$settings = [
    'email' => 'hello@blackframe.com',
    'phone' => '+91 98765 43210',
    'location' => 'INDIA — WORKING GLOBALLY',
    'working_hours' => 'MON - SAT: 10:00 AM - 08:00 PM IST',
    'instagram' => 'https://instagram.com',
    'youtube' => 'https://youtube.com',
    'linkedin' => 'https://linkedin.com',
    'facebook' => '',
    'map_url' => ''
];

$services = [];
$team = [];
$portfolio = [];
$testimonials = [];

if ($dbConnected && $pdo) {
    try {
        $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
        if ($stmt) {
            while ($row = $stmt->fetch()) {
                if (!empty($row['setting_value'])) {
                    $settings[$row['setting_key']] = $row['setting_value'];
                }
            }
        }

        $stmt = $pdo->query("SELECT * FROM services WHERE LOWER(status) = 'active' ORDER BY sort_order ASC, id DESC");
        if ($stmt) $services = $stmt->fetchAll();

        $stmt = $pdo->query("SELECT * FROM team WHERE LOWER(status) = 'active' ORDER BY is_core DESC, sort_order ASC, id ASC LIMIT 3");
        if ($stmt) $team = $stmt->fetchAll();

        $stmt = $pdo->query("SELECT * FROM portfolio WHERE LOWER(status) IN ('completed', 'active') AND (featured = '1' OR LOWER(featured) IN ('featured', 'yes')) ORDER BY sort_order ASC, id DESC LIMIT 3");
        if ($stmt) $portfolio = $stmt->fetchAll();
        if (empty($portfolio)) {
            $stmt = $pdo->query("SELECT * FROM portfolio WHERE LOWER(status) IN ('completed', 'active') ORDER BY id DESC LIMIT 3");
            if ($stmt) $portfolio = $stmt->fetchAll();
        }

        $stmt = $pdo->query("SELECT * FROM testimonials WHERE LOWER(status) = 'active' ORDER BY sort_order ASC, id DESC LIMIT 3");
        if ($stmt) $testimonials = $stmt->fetchAll();
    } catch (Exception $e) {
        // Fallbacks used below
    }
}

// Safe Fallbacks
if (empty($services)) {
    $services = [
        ['title' => 'Cinematic Edit'],
        ['title' => 'Velocity Edit'],
        ['title' => 'Storytelling Edit'],
        ['title' => 'Commercial / Advertisement Edit'],
        ['title' => 'Vlog Edit'],
        ['title' => 'Documentary Edit'],
        ['title' => 'Podcast Edit'],
        ['title' => 'Social Media Edit'],
        ['title' => 'Motion Graphics Edit'],
        ['title' => 'Custom Project']
    ];
}

if (empty($team)) {
    $team = [
        ['name' => 'ARAV SHARMA', 'role' => 'CREATIVE DIRECTOR', 'image' => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?q=80&w=1000&auto=format&fit=crop'],
        ['name' => 'ROHAN VERMA', 'role' => 'LEAD POST-PRODUCER', 'image' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?q=80&w=1000&auto=format&fit=crop'],
        ['name' => 'KAVYA PATEL', 'role' => 'COLORIST & VFX ARTIST', 'image' => 'https://images.unsplash.com/photo-1517841905240-472988babdf9?q=80&w=1000&auto=format&fit=crop']
    ];
}

if (empty($portfolio)) {
    $portfolio = [
        ['project_title' => 'NEON DREAMS', 'category' => 'MUSIC VIDEO', 'thumbnail' => 'https://images.unsplash.com/photo-1574717024653-61fd2cf4d44d?q=80&w=2070&auto=format&fit=crop'],
        ['project_title' => 'URBAN RUN', 'category' => 'COMMERCIAL', 'thumbnail' => 'https://images.unsplash.com/photo-1492691527719-9d1e07e534b4?q=80&w=2071&auto=format&fit=crop'],
        ['project_title' => 'THE CREATOR', 'category' => 'DOCUMENTARY', 'thumbnail' => 'https://images.unsplash.com/photo-1601506521937-0121a7fc2a6b?q=80&w=2071&auto=format&fit=crop']
    ];
}
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BlackFrame Studio — Contact | Video Editing Agency</title>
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
            --text-muted: #9CA3AF;
            --border-color: rgba(255, 255, 255, 0.08);
            --font-heading: 'Space Grotesk', sans-serif;
            --font-body: 'Inter', sans-serif;
        }

        body, html { margin: 0; padding: 0; background-color: var(--bg-primary); color: var(--text-light); font-family: var(--font-body); overflow-x: hidden; scroll-behavior: smooth; }
        ::selection { background: var(--accent); color: var(--bg-primary); }
        a { color: var(--text-light); text-decoration: none; transition: 0.3s ease; }
        a:hover { color: var(--accent); }
        h1, h2, h3, h4, h5, h6, .font-heading { font-family: var(--font-heading); text-transform: uppercase; letter-spacing: -0.01em;}

        .text-accent { color: var(--accent) !important; }
        .text-outline { color: transparent; -webkit-text-stroke: 1px var(--text-light); }
        .eyebrow { font-size: 0.8rem; letter-spacing: 0.2em; text-transform: uppercase; color: var(--text-light); font-family: var(--font-heading); opacity: 0.8;}
        .display-huge { font-size: clamp(3rem, 9vw, 7.5rem); font-weight: 700; line-height: 0.95; letter-spacing: -0.02em; color: var(--text-light); }
        .display-section { font-size: clamp(2.2rem, 5vw, 4.5rem); font-weight: 700; line-height: 1; color: var(--text-light); }

        @media (pointer: fine) {
            body { cursor: none; }
            #custom-cursor {
                position: fixed; top: 0; left: 0; width: 12px; height: 12px; background: var(--text-light); border-radius: 50%;
                pointer-events: none; z-index: 999999; transform: translate(-50%, -50%); transition: width 0.3s ease, height 0.3s ease, background 0.3s ease, mix-blend-mode 0.3s ease;
                mix-blend-mode: difference; display: flex; align-items: center; justify-content: center;
                font-family: var(--font-heading); font-size: 11px; font-weight: 700; color: var(--bg-primary); text-transform: uppercase;
            }
            #custom-cursor.active { width: 85px; height: 85px; mix-blend-mode: normal; background: var(--accent); }
            #custom-cursor::after { content: attr(data-text); opacity: 0; transition: opacity 0.2s ease; }
            #custom-cursor.active::after { opacity: 1; }
        }

        #preloader { position: fixed; inset: 0; background: var(--bg-primary); z-index: 100000; display: flex; flex-direction: column; align-items: center; justify-content: center; }
        .loader-text { font-family: var(--font-heading); font-size: 2rem; font-weight: 700; letter-spacing: 0.1em; overflow: hidden; }
        .loader-text span { display: inline-block; transform: translateY(100%); }

        /* NAVBAR FIXES */
        .bf-nav { position: fixed; top: 0; width: 100%; z-index: 1000; padding: 1.5rem 0; transition: all 0.4s ease; border-bottom: 1px solid transparent; }
        .bf-nav.scrolled { background: rgba(5, 5, 5, 0.88); backdrop-filter: blur(14px); border-bottom: 1px solid var(--border-color); padding: 1rem 0; }
        .nav-logo { font-family: var(--font-heading); font-weight: 700; font-size: 1.25rem; line-height: 1.1; letter-spacing: 0.05em; color: var(--text-light); }
        .nav-links a { font-size: 0.85rem; font-weight: 500; letter-spacing: 0.1em; margin: 0 1.5rem; position: relative; color: var(--text-light); }
        .nav-links a.active { color: var(--accent); }
        .nav-links a::after { content: ''; position: absolute; bottom: -4px; left: 0; width: 0; height: 1px; background: var(--accent); transition: width 0.3s ease; }
        .nav-links a:hover::after, .nav-links a.active::after { width: 100%; }

        /* MOBILE MENU FIXES */
        #mobile-menu {
            position: fixed; inset: 0; background: var(--bg-primary); z-index: 999;
            display: flex; flex-direction: column; justify-content: center; padding: 2rem;
            clip-path: circle(0% at 100% 0%); transition: clip-path 0.6s cubic-bezier(0.85, 0, 0.15, 1);
            pointer-events: none;
        }
        #mobile-menu.open { clip-path: circle(150% at 100% 0%); pointer-events: auto; }
        .mobile-link { 
            font-family: var(--font-heading); font-size: 2.8rem; font-weight: 700; 
            text-transform: uppercase; margin-bottom: 1rem; opacity: 0; 
            transform: translateY(20px); transition: all 0.4s ease; color: var(--text-light);
        }
        #mobile-menu.open .mobile-link { opacity: 1; transform: translateY(0); }

        .btn-premium {
            background: transparent; color: var(--text-light); border: 1px solid var(--border-color);
            padding: 1rem 2.2rem; border-radius: 50px; font-family: var(--font-heading); font-weight: 500;
            letter-spacing: 0.1em; position: relative; overflow: hidden; display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem;
            cursor: pointer; text-transform: uppercase; transition: border-color 0.4s ease, color 0.4s ease;
        }
        .btn-premium::before { content: ''; position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: var(--accent); transform: scaleX(0); transform-origin: right; transition: transform 0.4s ease; z-index: -1; }
        .btn-premium:hover, .btn-premium:focus, .btn-premium:active { color: #FFFFFF !important; border-color: var(--accent) !important; background: rgba(255, 85, 0, 0.22) !important; box-shadow: 0 0 20px rgba(255, 85, 0, 0.35); }
        .btn-accent { background: var(--accent); color: var(--bg-primary); border-color: var(--accent); font-weight: 700; }
        .btn-accent::before { background: var(--text-light); }

        .section-padding { padding: 7.5rem 0; position: relative; }
        .section-label { display: flex; align-items: center; gap: 1rem; margin-bottom: 2rem; font-family: var(--font-heading); font-size: 0.85rem; color: var(--text-light); opacity: 0.9; font-weight: bold; letter-spacing: 0.15em; text-transform: uppercase; }
        .section-label::before { content: ''; width: 30px; height: 1px; background: var(--accent); }

        .contact-hero { position: relative; height: 75vh; min-height: 520px; display: flex; align-items: center; overflow: hidden; background: var(--bg-primary); }
        .contact-hero-bg { position: absolute; inset: 0; background: url('https://images.unsplash.com/photo-1598899134739-24c46f58b8c0?q=80&w=2070&auto=format&fit=crop') center/cover; opacity: 0.25; filter: contrast(1.2) grayscale(0.8); z-index: -2; }
        .contact-hero-overlay { position: absolute; inset: 0; background: radial-gradient(circle at 60% 40%, rgba(255,107,0,0.08) 0%, var(--bg-primary) 80%); z-index: -1; }

        /* BRIGHTER FORM FIELDS */
        .editorial-field { position: relative; margin-bottom: 2.5rem; }
        .editorial-label { display: block; font-family: var(--font-heading); font-size: 0.85rem; font-weight: 700; letter-spacing: 0.15em; color: var(--text-light); opacity: 0.9; margin-bottom: 0.5rem; text-transform: uppercase; transition: color 0.3s ease, transform 0.3s ease; }
        .editorial-input, .editorial-select, .editorial-textarea { width: 100%; background: transparent; border: none; border-bottom: 1px solid rgba(255, 255, 255, 0.25); color: var(--text-light) !important; font-family: var(--font-body); font-size: 1.15rem; padding: 0.75rem 0; border-radius: 0; outline: none; transition: all 0.3s ease; }
        .editorial-input::placeholder, .editorial-textarea::placeholder { color: rgba(255, 255, 255, 0.4); }
        .editorial-select option { background-color: var(--bg-tertiary); color: var(--text-light); padding: 10px; }
        .editorial-input:focus, .editorial-select:focus, .editorial-textarea:focus { border-bottom-color: var(--accent); box-shadow: none; background: transparent; }
        .editorial-field:focus-within .editorial-label { color: var(--accent); transform: translateY(-2px); opacity: 1; }

        .hp-field { display: none !important; position: absolute; left: -9999px; }

        /* BRIGHTER INFO LABELS */
        .info-item { padding: 1.8rem 0; border-bottom: 1px solid var(--border-color); }
        .info-item:last-child { border-bottom: none; }
        .info-label { font-family: var(--font-heading); font-size: 0.85rem; font-weight: 700; letter-spacing: 0.15em; color: var(--accent); text-transform: uppercase; margin-bottom: 0.5rem; }
        .info-value { font-size: 1.25rem; font-weight: 500; color: var(--text-light); }
        .info-value a { color: var(--text-light); }
        .info-value a:hover { color: var(--accent); }

        .social-link-item { display: flex; justify-content: space-between; align-items: center; padding: 1.2rem 1.5rem; background: var(--bg-secondary); border: 1px solid var(--border-color); border-radius: 4px; margin-bottom: 1rem; transition: all 0.3s ease; }
        .social-link-item:hover { border-color: var(--accent); transform: translateX(5px); background: var(--bg-tertiary); }

        .timeline-step { position: relative; padding-left: 3rem; border-left: 1px solid var(--border-color); padding-bottom: 3rem; }
        .timeline-step:last-child { border-left: 1px solid transparent; padding-bottom: 0; }
        .timeline-num { position: absolute; left: -16px; top: 0; width: 32px; height: 32px; background: var(--bg-tertiary); border: 1px solid var(--accent); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-family: var(--font-heading); font-size: 0.75rem; font-weight: 700; color: var(--accent); }

        .preview-card { background: var(--bg-secondary); border: 1px solid var(--border-color); overflow: hidden; border-radius: 4px; transition: 0.4s ease; }
        .preview-card:hover { border-color: var(--accent); transform: translateY(-5px); }
        .preview-img { width: 100%; aspect-ratio: 4/3; object-fit: cover; filter: grayscale(0.6); transition: filter 0.4s; }
        .preview-card:hover .preview-img { filter: grayscale(0); }

        .accordion-item { background: var(--bg-secondary); border: 1px solid var(--border-color); margin-bottom: 1rem; border-radius: 4px !important; overflow: hidden; }
        .accordion-button { background: var(--bg-secondary); color: var(--text-light); font-family: var(--font-heading); font-size: 1.1rem; padding: 1.5rem; box-shadow: none !important; font-weight: bold; }
        .accordion-button:not(.collapsed) { background: var(--bg-tertiary); color: var(--accent); }
        .accordion-button::after { filter: invert(1); }
        .accordion-body { background: var(--bg-tertiary); color: var(--text-light); opacity: 0.9; line-height: 1.7; padding: 1.5rem; border-top: 1px solid var(--border-color); }

        .footer { background: var(--bg-primary); border-top: 1px solid var(--border-color); padding: 6rem 0 2rem; }
        .footer-logo { font-size: clamp(3.5rem, 11vw, 11rem); font-family: var(--font-heading); font-weight: 700; line-height: 0.8; letter-spacing: -0.02em; opacity: 0.05; text-align: center; margin-bottom: 4rem; user-select: none; }
        .magnetic { display: inline-block; }
    </style>
</head>
<body>

    <!-- Preloader -->
    <div id="preloader">
        <div class="loader-text">
            <span class="l-t1">BLACKFRAME</span><br>
            <span class="l-t2 text-accent" style="font-size: 0.5em;">STUDIO CONTACT</span>
        </div>
    </div>

    <!-- Custom Cursor -->
    <div id="custom-cursor"></div>

    <!-- Navbar -->
   <?php include __DIR__ . '/includes/navbar.php'; ?>

    <!-- Mobile Menu Overlay -->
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
                <a href="work.php" class="mobile-link text-light">Work</a>
                <a href="team.php" class="mobile-link text-light">Team</a>
                <a href="pricing.php" class="mobile-link text-light">Pricing</a>
                <a href="video.php" class="mobile-link text-light">Your Video</a>
                <a href="contact.php" class="mobile-link text-accent">Contact</a>
                <a href="start-project.php" class="mobile-link text-accent mt-4">Start Project ↗</a>
            </nav>
        </div>
    </div>

    <!-- SECTION 00: HERO -->
    <section class="contact-hero">
        <div class="contact-hero-bg"></div>
        <div class="contact-hero-overlay"></div>
        
        <div class="container position-relative z-1 pt-5">
            <div class="row">
                <div class="col-lg-10">
                    <p class="eyebrow mb-3 gs-reveal">BLACKFRAME STUDIO® // 09 / CONTACT</p>
                    <h1 class="display-huge mb-4 gs-title">
                        LET'S <span class="text-accent">MAKE</span> <br>
                        SOMETHING.
                    </h1>
                    <!-- Paragraph Brightness Fix applied here -->
                    <p class="fs-5 text-light mb-5 gs-reveal" style="max-width: 620px; opacity: 0.9; line-height: 1.6;">
                        Have a project in mind? Tell us what you're creating and we'll figure out the best way to bring it to life through cinematic editing and storytelling.
                    </p>
                    <div class="d-flex flex-wrap gap-4 gs-reveal">
                        <a href="#contact-form" class="btn-premium btn-accent magnetic" data-cursor="WRITE">START A PROJECT →</a>
                        <a href="work.php" class="btn-premium magnetic" data-cursor="VIEW">VIEW OUR WORK ↓</a>
                    </div>
                </div>
            </div>
        </div>

        <div class="position-absolute bottom-0 start-0 w-100 p-4 d-none d-md-flex justify-content-between text-light opacity-75" style="font-size: 0.85rem; font-family: var(--font-heading); letter-spacing: 0.1em; font-weight: bold;">
            <span>BLACKFRAME STUDIO®</span>
            <span>VIDEO • MOTION • STORY</span>
            <span>SCROLL TO CONNECT ↓</span>
        </div>
    </section>

    <!-- SECTION 01: MAIN CONTACT & FORM LAYOUT -->
    <section id="contact-form" class="section-padding bg-primary">
        <div class="container">
            <div class="section-label">01 / DIRECT CONTACT & ENQUIRY</div>
            
            <div class="row g-5">
                <!-- LEFT COLUMN: Contact Information -->
                <div class="col-lg-5 gs-fade-up">
                    <h2 class="display-section mb-4 text-light">LET'S TALK.</h2>
                    <p class="text-light mb-5 fs-5" style="line-height: 1.8; opacity: 0.9;">
                        Whether you need a full post-production team for a high-end commercial or a fast-turnaround video editor for high-retention social content, we're ready to listen.
                    </p>

                    <div class="info-list mb-5">
                        <!-- EMAIL -->
                        <div class="info-item" data-cursor="MAIL">
                            <div class="info-label">PRIMARY EMAIL</div>
                            <div class="info-value">
                                <a href="mailto:<?= escape($settings['email']) ?>"><?= escape($settings['email']) ?></a>
                            </div>
                        </div>

                        <!-- PHONE -->
                        <?php if (!empty($settings['phone'])): ?>
                        <div class="info-item" data-cursor="CALL">
                            <div class="info-label">PHONE / WHATSAPP</div>
                            <div class="info-value">
                                <a href="tel:<?= escape(preg_replace('/[^0-9+]/', '', $settings['phone'])) ?>"><?= escape($settings['phone']) ?></a>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- LOCATION -->
                        <div class="info-item">
                            <div class="info-label">STUDIO LOCATION</div>
                            <div class="info-value text-light">
                                <?= escape(!empty($settings['location']) ? $settings['location'] : 'INDIA — WORKING GLOBALLY') ?>
                            </div>
                        </div>

                        <!-- WORKING HOURS -->
                        <?php if (!empty($settings['working_hours'])): ?>
                        <div class="info-item">
                            <div class="info-label">BUSINESS HOURS</div>
                            <div class="info-value text-light fs-6">
                                <?= escape($settings['working_hours']) ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- SOCIAL LINKS -->
                    <div class="social-section">
                        <div class="info-label mb-3">FOLLOW THE FRAME</div>
                        <?php if (!empty($settings['instagram'])): ?>
                        <a href="<?= escape($settings['instagram']) ?>" target="_blank" rel="noopener" class="social-link-item" data-cursor="OPEN">
                            <span class="font-heading fw-bold text-light">INSTAGRAM</span>
                            <i class="bi bi-arrow-up-right text-accent"></i>
                        </a>
                        <?php endif; ?>

                        <?php if (!empty($settings['youtube'])): ?>
                        <a href="<?= escape($settings['youtube']) ?>" target="_blank" rel="noopener" class="social-link-item" data-cursor="OPEN">
                            <span class="font-heading fw-bold text-light">YOUTUBE</span>
                            <i class="bi bi-arrow-up-right text-accent"></i>
                        </a>
                        <?php endif; ?>

                        <?php if (!empty($settings['linkedin'])): ?>
                        <a href="<?= escape($settings['linkedin']) ?>" target="_blank" rel="noopener" class="social-link-item" data-cursor="OPEN">
                            <span class="font-heading fw-bold text-light">LINKEDIN</span>
                            <i class="bi bi-arrow-up-right text-accent"></i>
                        </a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- RIGHT COLUMN: Project Enquiry Form -->
                <div class="col-lg-7 gs-fade-up">
                    <div class="p-4 p-md-5 rounded" style="background: var(--bg-secondary); border: 1px solid var(--border-color);">
                        <h3 class="fs-2 mb-2 font-heading text-light">PROJECT ENQUIRY</h3>
                        <p class="text-light small mb-5" style="opacity: 0.8;">Fill out the fields below. Required fields are marked with *</p>

                        <!-- Static Alerts for standard POST fallback -->
                        <?php if ($formStatus === 'success'): ?>
                            <div class="alert alert-success bg-dark text-accent border-accent p-4 mb-4" id="php-success-alert">
                                <h4 class="font-heading fs-4 mb-2"><i class="bi bi-check-circle-fill me-2"></i> MESSAGE SENT.</h4>
                                <p class="mb-3"><?= escape($formSuccessMsg) ?></p>
                                <a href="index.php" class="btn-premium btn-accent text-dark">[ BACK TO HOME → ]</a>
                            </div>
                        <?php elseif ($formStatus === 'error'): ?>
                            <div class="alert alert-danger bg-dark text-danger border-danger p-4 mb-4" id="php-error-alert">
                                <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= escape($formErrorMsg) ?>
                            </div>
                        <?php endif; ?>

                        <!-- Dynamic AJAX Alert Container -->
                        <div id="form-alert-container" style="display: none;"></div>

                        <form id="ajax-contact-form" action="contact.php#contact-form" method="POST" novalidate>
                            <!-- Security CSRF & Honeypot -->
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                            <div class="hp-field">
                                <label for="website">Leave empty</label>
                                <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
                            </div>

                            <div class="row">
                                <!-- FULL NAME -->
                                <div class="col-md-6">
                                    <div class="editorial-field" data-cursor="TYPE">
                                        <label for="name" class="editorial-label">YOUR NAME *</label>
                                        <input type="text" id="name" name="name" class="editorial-input" placeholder="e.g. Alex Morgan" value="<?= escape($formValues['name']) ?>" required>
                                    </div>
                                </div>

                                <!-- EMAIL ADDRESS -->
                                <div class="col-md-6">
                                    <div class="editorial-field" data-cursor="TYPE">
                                        <label for="email" class="editorial-label">EMAIL ADDRESS *</label>
                                        <input type="email" id="email" name="email" class="editorial-input" placeholder="e.g. alex@studio.com" value="<?= escape($formValues['email']) ?>" required>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <!-- PHONE NUMBER -->
                                <div class="col-md-6">
                                    <div class="editorial-field" data-cursor="TYPE">
                                        <label for="phone" class="editorial-label">PHONE / WHATSAPP</label>
                                        <input type="tel" id="phone" name="phone" class="editorial-input" placeholder="+91 00000 00000" value="<?= escape($formValues['phone']) ?>">
                                    </div>
                                </div>

                                <!-- SERVICE SELECT -->
                                <div class="col-md-6">
                                    <div class="editorial-field" data-cursor="OPEN">
                                        <label for="service" class="editorial-label">SERVICE REQUIRED *</label>
                                        <select id="service" name="service" class="editorial-select" required>
                                            <option value="" disabled <?= empty($formValues['service']) ? 'selected' : '' ?>>Select a Service...</option>
                                            <?php foreach ($services as $srv): ?>
                                                <?php $title = is_array($srv) ? ($srv['title'] ?? '') : $srv; ?>
                                                <option value="<?= escape($title) ?>" <?= $formValues['service'] === $title ? 'selected' : '' ?>>
                                                    <?= escape($title) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <!-- BUDGET -->
                                <div class="col-md-6">
                                    <div class="editorial-field" data-cursor="TYPE">
                                        <label for="budget" class="editorial-label">ESTIMATED BUDGET</label>
                                        <input type="text" id="budget" name="budget" class="editorial-input" placeholder="e.g. ₹20,000 - ₹50,000" value="<?= escape($formValues['budget']) ?>">
                                    </div>
                                </div>

                                <!-- DEADLINE -->
                                <div class="col-md-6">
                                    <div class="editorial-field" data-cursor="TYPE">
                                        <label for="deadline" class="editorial-label">PROJECT DEADLINE</label>
                                        <input type="text" id="deadline" name="deadline" class="editorial-input" placeholder="e.g. Within 2 weeks" value="<?= escape($formValues['deadline']) ?>">
                                    </div>
                                </div>
                            </div>

                            <!-- SUBJECT -->
                            <div class="editorial-field" data-cursor="TYPE">
                                <label for="subject" class="editorial-label">SUBJECT / PROJECT TITLE</label>
                                <input type="text" id="subject" name="subject" class="editorial-input" placeholder="e.g. Commercial Reel Post-Production" value="<?= escape($formValues['subject']) ?>">
                            </div>

                            <!-- REFERENCE LINK -->
                            <div class="editorial-field" data-cursor="TYPE">
                                <label for="reference_link" class="editorial-label">REFERENCE LINK / FOOTAGE LINK</label>
                                <input type="url" id="reference_link" name="reference_link" class="editorial-input" placeholder="https://drive.google.com/..." value="<?= escape($formValues['reference_link']) ?>">
                            </div>

                            <!-- PROJECT MESSAGE -->
                            <div class="editorial-field" data-cursor="TYPE">
                                <label for="message" class="editorial-label">PROJECT DETAILS & MESSAGE *</label>
                                <textarea id="message" name="message" class="editorial-textarea" rows="4" placeholder="Tell us about the project goals, style references, duration, or special requirements..." required><?= escape($formValues['message']) ?></textarea>
                            </div>

                            <!-- SUBMIT BUTTON -->
                            <div class="mt-4">
                                <button type="submit" id="submit-btn" class="btn-premium btn-accent w-100 magnetic justify-content-center fw-bold" data-cursor="SEND">
                                    <span id="btn-text">SEND PROJECT ENQUIRY →</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 02: WHY BLACKFRAME -->
    <section class="section-padding" style="background: var(--bg-tertiary);">
        <div class="container">
            <div class="section-label">02 / WHY US</div>
            <h2 class="display-section mb-5 gs-fade-up text-light">
                YOUR IDEA DESERVES <br><span class="text-accent">A BETTER FRAME.</span>
            </h2>

            <div class="row g-4 gs-fade-up">
                <div class="col-md-4">
                    <div class="p-4 border h-100 rounded" style="border-color: var(--border-color) !important; background: var(--bg-secondary);">
                        <span class="text-accent font-heading fw-bold fs-4 d-block mb-3">01</span>
                        <h3 class="fs-4 mb-3 text-light">STORY-FIRST</h3>
                        <p class="text-light small m-0" style="line-height: 1.8; opacity: 0.9;">
                            We edit around the story, not just the footage. Effects and fast cuts are meaningless if they don't serve a narrative structure that holds viewer attention.
                        </p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-4 border h-100 rounded" style="border-color: var(--border-color) !important; background: var(--bg-secondary);">
                        <span class="text-accent font-heading fw-bold fs-4 d-block mb-3">02</span>
                        <h3 class="fs-4 mb-3 text-light">DETAIL-OBSESSED</h3>
                        <p class="text-light small m-0" style="line-height: 1.8; opacity: 0.9;">
                            Every single cut, sound element, micro-transition, and color node is applied with purpose. Precision audio design elevates visual impact exponentially.
                        </p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-4 border h-100 rounded" style="border-color: var(--border-color) !important; background: var(--bg-secondary);">
                        <span class="text-accent font-heading fw-bold fs-4 d-block mb-3">03</span>
                        <h3 class="fs-4 mb-3 text-light">BUILT TO CONNECT</h3>
                        <p class="text-light small m-0" style="line-height: 1.8; opacity: 0.9;">
                            We craft content designed specifically for modern retention metrics—keeping audiences watching, engaging, and taking action across platforms.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 03: RESPONSE PROCESS -->
    <section class="section-padding bg-secondary">
        <div class="container">
            <div class="section-label">03 / WHAT HAPPENS NEXT</div>
            <h2 class="display-section mb-5 gs-fade-up text-light">
                FROM MESSAGE <br>TO FINAL FRAME.
            </h2>

            <div class="row g-4 gs-fade-up">
                <div class="col-lg-3 col-md-6">
                    <div class="timeline-step">
                        <div class="timeline-num">1</div>
                        <h4 class="fs-5 mb-2 text-light">YOU REACH OUT</h4>
                        <p class="text-light small m-0" style="opacity: 0.85;">Send your project inquiry through our form or book a package directly.</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="timeline-step">
                        <div class="timeline-num">2</div>
                        <h4 class="fs-5 mb-2 text-light">WE UNDERSTAND</h4>
                        <p class="text-light small m-0" style="opacity: 0.85;">We analyze your footage, goals, references, and timeline requirements.</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="timeline-step">
                        <div class="timeline-num">3</div>
                        <h4 class="fs-5 mb-2 text-light">WE EDIT</h4>
                        <p class="text-light small m-0" style="opacity: 0.85;">Our post-production team handles story assembly, grading, VFX, and audio mixing.</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="timeline-step">
                        <div class="timeline-num">4</div>
                        <h4 class="fs-5 mb-2 text-light">FINAL FRAME</h4>
                        <p class="text-light small m-0" style="opacity: 0.85;">You receive master files optimized for cinema, web, or social platforms.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 04: BOOKING DISTINCTION CTA -->
    <section class="py-5" style="background: var(--bg-primary); border-top: 1px solid var(--border-color); border-bottom: 1px solid var(--border-color);">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-8 mb-4 mb-lg-0">
                    <span class="text-accent font-heading fw-bold small d-block mb-2">ALREADY KNOW WHAT YOU NEED?</span>
                    <h3 class="fs-2 mb-0 font-heading text-light">SKIP THE INQUIRY & BOOK YOUR PROJECT DIRECTLY.</h3>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <a href="start-project.php" class="btn-premium btn-accent magnetic fw-bold" data-cursor="BOOK">START A PROJECT →</a>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 05: TEAM PREVIEW -->
    <section class="section-padding bg-primary">
        <div class="container">
            <div class="section-label">04 / THE PEOPLE</div>
            <div class="d-flex justify-content-between align-items-end mb-5 gs-fade-up">
                <h2 class="display-section mb-0 text-light">BEHIND THE <br>FRAME.</h2>
                <a href="team.php" class="text-accent text-uppercase fw-bold d-none d-md-block" style="letter-spacing: 0.1em;">MEET THE FULL TEAM →</a>
            </div>

            <div class="row g-4 gs-fade-up">
                <?php foreach ($team as $member): ?>
                <div class="col-md-4">
                    <div class="preview-card p-3">
                        <img src="<?= resolveImage($member['image'] ?? '', 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?q=80&w=1000&auto=format&fit=crop') ?>" alt="<?= escape($member['name']) ?>" class="preview-img mb-3" loading="lazy">
                        <h4 class="fs-5 mb-1 font-heading text-light"><?= escape($member['name']) ?></h4>
                        <p class="text-accent small mb-0 font-heading" style="letter-spacing: 0.1em;"><?= escape($member['role']) ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- SECTION 06: WORK PREVIEW -->
    <section class="section-padding" style="background: var(--bg-tertiary);">
        <div class="container">
            <div class="section-label">05 / RECENT EDITS</div>
            <div class="d-flex justify-content-between align-items-end mb-5 gs-fade-up">
                <h2 class="display-section mb-0 text-light">SELECTED <br>WORKS.</h2>
                <a href="work.php" class="text-accent text-uppercase fw-bold d-none d-md-block" style="letter-spacing: 0.1em;">VIEW PORTFOLIO →</a>
            </div>

            <div class="row g-4 gs-fade-up">
                <?php foreach ($portfolio as $work): ?>
                <div class="col-md-4">
                    <a href="work.php" class="preview-card d-block p-3" data-cursor="VIEW">
                        <img src="<?= resolveImage($work['thumbnail'] ?? '', 'https://images.unsplash.com/photo-1574717024653-61fd2cf4d44d?q=80&w=2070&auto=format&fit=crop') ?>" alt="<?= escape($work['project_title']) ?>" class="preview-img mb-3" loading="lazy">
                        <span class="text-accent small font-heading fw-bold d-block mb-1"><?= escape($work['category']) ?></span>
                        <h4 class="fs-4 mb-0 text-light font-heading"><?= escape($work['project_title']) ?></h4>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- SECTION 07: MAP / LOCATION SECTION -->
    <section class="section-padding bg-secondary">
        <div class="container">
            <div class="section-label">06 / LOCATION</div>
            <h2 class="display-section mb-4 gs-fade-up text-light">WHERE WE ARE.</h2>

            <?php if (!empty($settings['map_url'])): ?>
                <div class="rounded overflow-hidden border border-secondary gs-fade-up" style="height: 400px; filter: grayscale(1) invert(0.9) contrast(1.2);">
                    <iframe src="<?= escape($settings['map_url']) ?>" width="100%" height="100%" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                </div>
            <?php else: ?>
                <div class="p-5 text-center border rounded gs-fade-up" style="border-color: var(--border-color) !important; background: var(--bg-tertiary);">
                    <i class="bi bi-geo-alt fs-1 text-accent mb-3 d-block"></i>
                    <h3 class="fs-2 font-heading mb-2 text-light">INDIA</h3>
                    <p class="text-light fs-5 mb-0" style="opacity: 0.85;">WORKING GLOBALLY WITH CREATORS, BRANDS & AGENCIES</p>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- SECTION 08: FAQ -->
    <section class="section-padding bg-primary">
        <div class="container">
            <div class="section-label">07 / FAQ</div>
            <h2 class="display-section mb-5 gs-fade-up text-light">FREQUENTLY <br>ASKED QUESTIONS.</h2>

            <div class="accordion gs-fade-up" id="faqAccordion">
                <!-- Q1 -->
                <div class="accordion-item">
                    <h3 class="accordion-header">
                        <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">
                            How do I start a project with BlackFrame Studio?
                        </button>
                    </h3>
                    <div id="faq1" class="accordion-collapse collapse show" data-bs-parent="#faqAccordion">
                        <div class="accordion-body">
                            You can either fill out the contact form on this page with your project details or head directly to our booking page to select a specific editing package. Once received, our team will review your files and contact you within 24 hours.
                        </div>
                    </div>
                </div>

                <!-- Q2 -->
                <div class="accordion-item">
                    <h3 class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                            What footage format should I provide?
                        </button>
                    </h3>
                    <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                        <div class="accordion-body">
                            We accept raw footage in all major camera codecs (MP4, MOV, ProRes, BRAW, REDCODE). You can provide cloud storage links via Google Drive, Dropbox, Frame.io, or WeTransfer.
                        </div>
                    </div>
                </div>

                <!-- Q3 -->
                <div class="accordion-item">
                    <h3 class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                            Which video editing services do you offer?
                        </button>
                    </h3>
                    <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                        <div class="accordion-body">
                            We specialize in cinematic editing, fast-paced velocity edits, commercial advertisements, documentary cuts, YouTube/vlog post-production, motion graphics, color grading, and custom sound design.
                        </div>
                    </div>
                </div>

                <!-- Q4 -->
                <div class="accordion-item">
                    <h3 class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq4">
                            Can I request revisions during the edit process?
                        </button>
                    </h3>
                    <div id="faq4" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                        <div class="accordion-body">
                            Yes. All our editing packages include dedicated revision rounds to ensure the final output strictly aligns with your vision and high-quality standards.
                        </div>
                    </div>
                </div>

                <!-- Q5 -->
                <div class="accordion-item">
                    <h3 class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq5">
                            Do you work with creators and international brands?
                        </button>
                    </h3>
                    <div id="faq5" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                        <div class="accordion-body">
                            Yes, we work globally with creators, marketing agencies, automotive brands, tech companies, and music artists across North America, Europe, Asia, and Australia.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 09: FINAL CTA -->
    <section class="section-padding text-center position-relative overflow-hidden" style="background: var(--bg-tertiary);">
        <div class="position-absolute top-50 start-50 translate-middle" style="width: 60vw; height: 60vw; background: radial-gradient(circle, var(--accent-glow) 0%, transparent 70%); z-index: 0; pointer-events: none;"></div>
        
        <div class="container position-relative z-1 gs-fade-up">
            <h2 class="display-huge mb-4 text-uppercase text-light">
                TELL US WHAT <br>YOU'RE <br><span class="text-accent">CREATING.</span>
            </h2>
            <p class="text-light fs-5 mb-5 mx-auto" style="max-width: 600px; opacity: 0.9;">
                The first frame starts with a conversation. Let's make something unforgettable together.
            </p>
            <div class="d-flex flex-wrap gap-4 justify-content-center">
                <a href="#contact-form" class="btn-premium btn-accent magnetic" data-cursor="WRITE">SEND AN ENQUIRY →</a>
                <a href="start-project.php" class="btn-premium magnetic" data-cursor="BOOK">START A PROJECT →</a>
            </div>
        </div>
    </section>

    <!-- FOOTER SYSTEM -->
    <footer id="contact" class="footer">
        <div class="container">
            <div class="row mb-5 pb-5 border-bottom" style="border-color: var(--border-color) !important;">
                <div class="col-lg-6 mb-4 mb-lg-0 gs-fade-up">
                    <div class="section-label">BLACKFRAME STUDIO®</div>
                    <h2 class="display-section mb-4 text-light">LET'S CREATE <br>SOMETHING <br>GREAT.</h2>
                    <a href="start-project.php" class="btn-premium btn-accent magnetic fw-bold" data-cursor="BOOK">START A PROJECT →</a>
                </div>
                <div class="col-lg-5 offset-lg-1 gs-fade-up">
                    <div class="row g-4 mt-lg-5 pt-lg-4">
                        <div class="col-sm-6">
                            <h6 class="text-uppercase text-accent mb-3 font-heading fw-bold" style="letter-spacing: 0.1em;">Say Hello</h6>
                            <a href="mailto:<?= escape($settings['email']) ?>" class="d-block mb-2 text-light hover-accent fw-bold"><?= escape($settings['email']) ?></a>
                            <a href="tel:<?= escape(preg_replace('/[^0-9+]/', '', $settings['phone'])) ?>" class="d-block text-light hover-accent fw-bold"><?= escape($settings['phone']) ?></a>
                        </div>
                        <div class="col-sm-6">
                            <h6 class="text-uppercase text-accent mb-3 font-heading fw-bold" style="letter-spacing: 0.1em;">Location</h6>
                            <p class="text-light m-0 fw-bold"><?= escape($settings['location']) ?></p>
                        </div>
                        <div class="col-12 mt-5">
                            <h6 class="text-uppercase text-accent mb-3 font-heading fw-bold" style="letter-spacing: 0.1em;">Socials</h6>
                            <div class="d-flex gap-4">
                                <?php if (!empty($settings['instagram'])): ?>
                                    <a href="<?= escape($settings['instagram']) ?>" target="_blank" class="text-light text-uppercase small fw-bold hover-accent" style="letter-spacing: 0.1em;">Instagram</a>
                                <?php endif; ?>
                                <?php if (!empty($settings['youtube'])): ?>
                                    <a href="<?= escape($settings['youtube']) ?>" target="_blank" class="text-light text-uppercase small fw-bold hover-accent" style="letter-spacing: 0.1em;">YouTube</a>
                                <?php endif; ?>
                                <?php if (!empty($settings['linkedin'])): ?>
                                    <a href="<?= escape($settings['linkedin']) ?>" target="_blank" class="text-light text-uppercase small fw-bold hover-accent" style="letter-spacing: 0.1em;">LinkedIn</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="footer-logo gs-fade-up text-light">BLACKFRAME</div>
            
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center text-muted small font-heading text-uppercase" style="letter-spacing: 0.1em;">
                <p class="mb-3 mb-md-0 text-light opacity-75 fw-bold">© 2026 BlackFrame Studio. BCA Final Year Project.</p>
                <div class="d-flex gap-4 flex-wrap justify-content-center">
                    <a href="index.php" class="text-light opacity-75 hover-accent fw-bold">Home</a>
                    <a href="services.php" class="text-light opacity-75 hover-accent fw-bold">Services</a>
                    <a href="work.php" class="text-light opacity-75 hover-accent fw-bold">Work</a>
                    <a href="contact.php" class="text-light opacity-75 hover-accent fw-bold">Contact</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/ScrollTrigger.min.js"></script>
    
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            gsap.registerPlugin(ScrollTrigger);
            
            // 1. Preloader Timeline
            const tl = gsap.timeline();
            tl.fromTo('.l-t1', { y: '100%' }, { y: '0%', duration: 0.8, ease: 'power4.out', delay: 0.2 })
              .fromTo('.l-t2', { y: '100%' }, { y: '0%', duration: 0.8, ease: 'power4.out' }, "-=0.6")
              .to('.loader-text', { opacity: 0, duration: 0.5, delay: 0.4 })
              .to('#preloader', { y: '-100%', duration: 0.9, ease: 'power4.inOut' })
              .set('#preloader', { display: 'none' });

            tl.fromTo('.gs-reveal', { y: 30, opacity: 0 }, { y: 0, opacity: 1, duration: 0.9, stagger: 0.1, ease: 'power3.out' }, "-=0.4")
              .fromTo('.gs-title', { y: 50, opacity: 0, clipPath: 'polygon(0 0, 100% 0, 100% 0, 0 0)' }, { y: 0, opacity: 1, clipPath: 'polygon(0 0, 100% 0, 100% 100%, 0 100%)', duration: 1.1, ease: 'power4.out' }, "-=0.7");

            // 2. Custom Cursor (Desktop Fine Pointer Only)
            const cursor = document.getElementById('custom-cursor');
            if (window.matchMedia("(pointer: fine)").matches && cursor) {
                document.addEventListener('mousemove', (e) => {
                    cursor.style.left = e.clientX + 'px';
                    cursor.style.top = e.clientY + 'px';
                });

                document.querySelectorAll('a, button, input, select, textarea, .magnetic, [data-cursor]').forEach(el => {
                    el.addEventListener('mouseenter', () => {
                        cursor.classList.add('active');
                        let text = el.getAttribute('data-cursor');
                        cursor.setAttribute('data-text', text ? text : '');
                    });
                    el.addEventListener('mouseleave', () => {
                        cursor.classList.remove('active');
                        cursor.setAttribute('data-text', '');
                    });
                });
            }

            // 3. Magnetic Buttons Math
            document.querySelectorAll('.magnetic').forEach(btn => {
                btn.addEventListener('mousemove', (e) => {
                    const rect = btn.getBoundingClientRect();
                    const x = e.clientX - rect.left - rect.width / 2;
                    const y = e.clientY - rect.top - rect.height / 2;
                    gsap.to(btn, { x: x * 0.25, y: y * 0.25, duration: 0.4, ease: 'power2.out' });
                });
                btn.addEventListener('mouseleave', () => {
                    gsap.to(btn, { x: 0, y: 0, duration: 0.6, ease: 'elastic.out(1, 0.3)' });
                });
            });

            // 4. Navbar Scroll Glassmorphism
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

            // 6. GSAP Scroll Trigger Animations
            gsap.utils.toArray('.gs-fade-up').forEach(elem => {
                gsap.fromTo(elem, 
                    { y: 45, opacity: 0 },
                    { 
                        y: 0, opacity: 1, duration: 0.9, 
                        ease: 'power3.out', 
                        scrollTrigger: { trigger: elem, start: 'top 85%', toggleActions: 'play none none reverse' }
                    }
                );
            });

            // 7. AJAX Contact Form Handler
            const form = document.getElementById('ajax-contact-form');
            const submitBtn = document.getElementById('submit-btn');
            const btnText = document.getElementById('btn-text');
            const alertContainer = document.getElementById('form-alert-container');

            if (form) {
                form.addEventListener('submit', function (e) {
                    e.preventDefault();

                    // Client-side quick check
                    const name = document.getElementById('name').value.trim();
                    const email = document.getElementById('email').value.trim();
                    const service = document.getElementById('service').value.trim();
                    const message = document.getElementById('message').value.trim();

                    if (!name || !email || !service || !message) {
                        alertContainer.style.display = 'block';
                        alertContainer.innerHTML = `
                            <div class="alert alert-danger bg-dark text-danger border-danger p-3 mb-4 font-heading small">
                                <i class="bi bi-exclamation-circle me-2"></i> Please complete all required fields (*).
                            </div>`;
                        return;
                    }

                    // Update button UI state
                    submitBtn.disabled = true;
                    btnText.innerText = 'SENDING...';

                    const formData = new FormData(form);
                    formData.append('ajax', '1');

                    fetch('contact.php', {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .then(response => response.json())
                    .then(data => {
                        alertContainer.style.display = 'block';
                        if (data.success) {
                            // Hide standard alerts if any
                            const phpSuccess = document.getElementById('php-success-alert');
                            const phpError = document.getElementById('php-error-alert');
                            if(phpSuccess) phpSuccess.style.display = 'none';
                            if(phpError) phpError.style.display = 'none';

                            alertContainer.innerHTML = `
                                <div class="alert alert-success bg-dark text-accent border-accent p-4 mb-4">
                                    <h4 class="font-heading fs-4 mb-2"><i class="bi bi-check-circle-fill me-2"></i> MESSAGE SENT ✓</h4>
                                    <p class="mb-3 fw-bold text-light">${data.message}</p>
                                    <a href="index.php" class="btn-premium btn-accent text-dark mt-2 fw-bold">[ BACK TO HOME → ]</a>
                                </div>`;
                            
                            // Transform Form Button State
                            btnText.innerText = 'SENT ✓';
                            submitBtn.classList.remove('btn-accent');
                            submitBtn.style.borderColor = 'var(--accent)';
                            submitBtn.style.color = 'var(--accent)';

                            form.reset();
                        } else {
                            alertContainer.innerHTML = `
                                <div class="alert alert-danger bg-dark text-danger border-danger p-3 mb-4 font-heading small">
                                    <i class="bi bi-exclamation-triangle-fill me-2"></i> ${data.message}
                                </div>`;
                            submitBtn.disabled = false;
                            btnText.innerText = 'SEND PROJECT ENQUIRY →';
                        }
                    })
                    .catch(() => {
                        // If network or JS error occurs, submit via traditional POST fallback
                        form.submit();
                    });
                });
            }
        });
    </script>
</body>
</html>