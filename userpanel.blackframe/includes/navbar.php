<?php
// Shared Session-Aware Navbar for BlackFrame Studio User Panel
$currentPage = basename($_SERVER['PHP_SELF']);
$isLoggedIn = function_exists('bf_is_client_logged_in') ? bf_is_client_logged_in() : (!empty($_SESSION['user_id']));
$clientName = $_SESSION['user_name'] ?? 'Client';
?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link rel="stylesheet" href="assets/css/blackframe-pro.css">
<nav class="navbar navbar-expand-lg navbar-dark bf-navbar">
  <div class="container">
    <a class="bf-brand" href="index.php">
      <span class="bf-brand-badge"><i class="fa-solid fa-film"></i></span>
      <span>BLACKFRAME <span style="color:#ff5500;">STUDIO</span></span>
    </a>

    <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#bfMainNav">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="bfMainNav">
      <ul class="navbar-nav mx-auto mb-2 mb-lg-0 gap-1">
        <li class="nav-item">
          <a class="nav-link bf-nav-link <?= $currentPage === 'index.php' ? 'active' : '' ?>" href="index.php">Home</a>
        </li>
        <li class="nav-item">
          <a class="nav-link bf-nav-link <?= $currentPage === 'work.php' ? 'active' : '' ?>" href="work.php">Our Work</a>
        </li>
        <li class="nav-item">
          <a class="nav-link bf-nav-link <?= $currentPage === 'services.php' ? 'active' : '' ?>" href="services.php">Services</a>
        </li>
        <li class="nav-item">
          <a class="nav-link bf-nav-link <?= $currentPage === 'team.php' ? 'active' : '' ?>" href="team.php">Team</a>
        </li>
        <li class="nav-item">
          <a class="nav-link bf-nav-link <?= $currentPage === 'pricing.php' ? 'active' : '' ?>" href="pricing.php">Pricing</a>
        </li>
        <li class="nav-item">
          <a class="nav-link bf-nav-link <?= $currentPage === 'contact.php' ? 'active' : '' ?>" href="contact.php">Contact</a>
        </li>
        <?php if ($isLoggedIn): ?>
          <li class="nav-item">
            <a class="nav-link bf-nav-link <?= $currentPage === 'video.php' ? 'active' : '' ?>" href="video.php">
              <i class="fa-solid fa-clapperboard me-1 text-warning"></i> Your Videos
            </a>
          </li>
        <?php endif; ?>
      </ul>

      <div class="d-flex align-items-center gap-2">
        <?php if ($isLoggedIn): ?>
          <a href="start-project.php" class="btn btn-bf-primary btn-sm">
            <i class="fa-solid fa-plus me-1"></i> Start Project
          </a>
          <div class="dropdown">
            <button class="btn btn-bf-outline btn-sm dropdown-toggle d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown">
              <span class="badge rounded-circle bg-warning text-dark fw-bold"><?= strtoupper(substr($clientName, 0, 1)) ?></span>
              <span><?= htmlspecialchars($clientName) ?></span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end dropdown-menu-dark shadow">
              <li><a class="dropdown-item" href="video.php"><i class="fa-solid fa-video me-2 text-warning"></i>Your Videos &amp; Reviews</a></li>
              <li><a class="dropdown-item" href="profile.php"><i class="fa-solid fa-user-gear me-2 text-info"></i>Profile Management</a></li>
              <li><a class="dropdown-item" href="start-project.php"><i class="fa-solid fa-rocket me-2 text-success"></i>New Project Order</a></li>
              <li><hr class="dropdown-divider border-secondary"></li>
              <li><a class="dropdown-item text-danger" href="logout.php"><i class="fa-solid fa-right-from-bracket me-2"></i>Logout</a></li>
            </ul>
          </div>
        <?php else: ?>
          <a href="start-project.php" class="btn btn-bf-primary btn-sm">
            Start Project
          </a>
          <a href="login.php" class="btn btn-bf-outline btn-sm">
            <i class="fa-regular fa-user me-1"></i> Login / Register
          </a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>
