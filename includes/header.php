<?php
// Header include
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$currentUser = $_SESSION['user'] ?? null;
$styleVersion = filemtime(__DIR__ . '/../assets/css/style.css');
$currentPage = basename(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: 'index.php');
if ($currentPage === '') {
    $currentPage = 'index.php';
}
$activePageMap = [
    'index.php' => 'home',
    'services.php' => 'services',
    'portfolio.php' => 'portfolio',
    'category.php' => 'portfolio',
    'project.php' => 'portfolio',
    'podcast.php' => 'podcast',
    'events.php' => 'events',
    'event.php' => 'events',
    'contact.php' => 'contact',
    'account.php' => 'account',
    'login.php' => 'login',
    'admin_login.php' => 'login',
    'setup_admin.php' => 'login',
    'admin.php' => 'admin',
];
$activePage = $activePageMap[$currentPage] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle) . ' | Denzil Media' : 'Denzil Media — Photography, Videography & Podcasting'; ?></title>
  <link rel="stylesheet" href="assets/css/style.css?v=<?php echo $styleVersion; ?>">
  <link rel="icon" type="image/x-icon" href="./assets/images/denzillogo.jpg">
</head>
<body>

<header class="site-header">
  <div class="container nav-container">
    <a href="index.php" class="brand-logo">
      <div class="brand-icon"><img  class="brand-icon" src="./assets/images/denzillogo.jpg" alt="logo"></div>
      <div>
        <span class="brand-title">DENZIL MEDIA</span>
        <span class="brand-sub">Where Quality Meet Creativity </span>
      </div>
    </a>

    <button class="nav-toggle" type="button" aria-label="Toggle navigation" aria-controls="main-navigation" aria-expanded="false">
      <span></span>
      <span></span>
      <span></span>
    </button>

    <nav class="main-navigation" id="main-navigation">
      <ul class="nav-menu">
        <li><a href="index.php" class="nav-link<?php echo $activePage === 'home' ? ' active' : ''; ?>"<?php echo $activePage === 'home' ? ' aria-current="page"' : ''; ?>>Home</a></li>
        <li><a href="services.php" class="nav-link<?php echo $activePage === 'services' ? ' active' : ''; ?>"<?php echo $activePage === 'services' ? ' aria-current="page"' : ''; ?>>Services</a></li>
        <li><a href="portfolio.php" class="nav-link<?php echo $activePage === 'portfolio' ? ' active' : ''; ?>"<?php echo $activePage === 'portfolio' ? ' aria-current="page"' : ''; ?>>Portfolio</a></li>
        <li><a href="podcast.php" class="nav-link<?php echo $activePage === 'podcast' ? ' active' : ''; ?>"<?php echo $activePage === 'podcast' ? ' aria-current="page"' : ''; ?>>Podcast</a></li>
        <li><a href="events.php" class="nav-link<?php echo $activePage === 'events' ? ' active' : ''; ?>"<?php echo $activePage === 'events' ? ' aria-current="page"' : ''; ?>>Events</a></li>
        <li><a href="contact.php" class="nav-link<?php echo $activePage === 'contact' ? ' active' : ''; ?>"<?php echo $activePage === 'contact' ? ' aria-current="page"' : ''; ?>>Contact</a></li>
        <?php if ($currentUser && $currentUser['role'] === 'admin'): ?>
          <li><a href="admin.php" class="nav-link<?php echo $activePage === 'admin' ? ' active' : ''; ?>"<?php echo $activePage === 'admin' ? ' aria-current="page"' : ''; ?> style="color:#facc15;">Admin</a></li>
        <?php elseif ($currentUser): ?>
          <li><a href="account.php" class="nav-link<?php echo $activePage === 'account' ? ' active' : ''; ?>"<?php echo $activePage === 'account' ? ' aria-current="page"' : ''; ?>>My Account</a></li>
        <?php else: ?>
          <li><a href="login.php" class="nav-link<?php echo $activePage === 'login' ? ' active' : ''; ?>"<?php echo $activePage === 'login' ? ' aria-current="page"' : ''; ?>>Sign In / Sign Up</a></li>
        <?php endif; ?>
        <li><a href="booking.php" class="nav-cta-btn"<?php echo $currentPage === 'booking.php' ? ' aria-current="page"' : ''; ?>>Book Now</a></li>
        <?php if($currentUser) : ?>
          <li><a href="logout.php" class="nav-link">Logout</a></li>
        <?php endif; ?>
      </ul>
    </nav>
  </div>
</header>
