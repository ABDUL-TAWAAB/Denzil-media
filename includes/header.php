<?php
// Header include
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$currentUser = $_SESSION['user'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle) . ' | Denzil Media' : 'Denzil Media — Photography, Videography & Podcasting'; ?></title>
  <link rel="stylesheet" href="assets/css/style.css">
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
        <li><a href="index.php" class="nav-link">Home</a></li>
        <li><a href="services.php" class="nav-link">Services</a></li>
        <li><a href="portfolio.php" class="nav-link">Portfolio</a></li>
        <li><a href="podcast.php" class="nav-link">Podcast</a></li>
        <li><a href="events.php" class="nav-link">Events</a></li>
        <li><a href="contact.php" class="nav-link">Contact</a></li>
        <?php if ($currentUser && $currentUser['role'] === 'admin'): ?>
          <li><a href="admin.php" class="nav-link" style="color:#facc15;">Admin</a></li>
        <?php elseif ($currentUser): ?>
          <li><a href="account.php" class="nav-link">My Account</a></li>
        <?php else: ?>
          <li><a href="login.php" class="nav-link">Sign In / Sign Up</a></li>
        <?php endif; ?>
        <li><a href="booking.php" class="nav-cta-btn">Book Now</a></li>
        <?php if($currentUser) : ?>
          <li><a href="logout.php">Logout</a></li>
        <?php endif; ?>
      </ul>
    </nav>
  </div>
</header>
