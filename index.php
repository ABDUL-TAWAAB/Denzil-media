<?php
$pageTitle = 'Home';
require_once __DIR__ . '/config/db.php';

$activeServices = [];
if ($pdo) {
  try {
    $activeServices = $pdo->query('SELECT * FROM services WHERE is_active = 1 ORDER BY id ASC')->fetchAll();
  } catch (PDOException $e) {
    $activeServices = [];
  }
}

$lowestPrice = null;
foreach ($activeServices as $activeService) {
  $price = (float)$activeService['starting_price'];
  if ($lowestPrice === null || $price < $lowestPrice) $lowestPrice = $price;
}

require_once __DIR__ . '/includes/header.php';
?>

<!-- Hero Section -->
<section class="hero">
  <div class="container">
    <div class="hero-grid">
      <div>
        <div class="hero-badge">Kumasi & Accra, Ghana</div>
        <h1 class="hero-title">Visuals That Move Audiences.</h1>
        <p class="hero-lead">
          Commercial editorial photography, high-definition cinematic films, and broadcast studio podcasting.
        </p>
        <div class="hero-actions">
          <a href="booking.php" class="btn-primary">Book a Service</a>
          <a href="portfolio.php" class="btn-secondary">View Work</a>
        </div>
        <div class="hero-stats">
          <div class="stat-item">
            <strong><?php echo $lowestPrice !== null ? 'GH₵ ' . number_format($lowestPrice, 2) . '+' : 'Custom Pricing'; ?></strong>
            <span>Starting Rates</span>
          </div>
          <div class="stat-item">
            <strong>4K HDR</strong>
            <span>Cinema Equipment</span>
          </div>
          <div class="stat-item">
            <strong>3-Cam</strong>
            <span>Studio Podcast</span>
          </div>
        </div>
      </div>

      <div class="hero-img-box">
        <img src="./assets/images/founder and CEO of Denzil Media.jpg" alt="Denzil Media Production">
      </div>
    </div>
  </div>
</section>

<!-- About the Owner -->
<section class="section">
  <div class="container">
    <div class="section-header">
      <span class="section-tag">The Creative Behind the Lens</span>
      <h2 class="section-title">Meet Denzil</h2>
      <p class="section-desc">Denzil Media is an independent creative production business serving Kumasi and Accra, Ghana.</p>
    </div>
    <div style="max-width:760px;margin:0 auto;text-align:center;">
      <p style="font-size:15px;color:var(--text-muted);line-height:1.8;margin-bottom:24px;">Led by Denzil, the studio brings photography, cinematic videography, and video podcast production together under one roof. Every project is an opportunity to help people, brands, and artists tell their stories with care and craft.</p>
      <a href="contact.php" class="btn-secondary">Get in Touch</a>
    </div>
  </div>
</section>

<!-- Services Overview -->
<section class="section">
  <div class="container">
    <div class="section-header">
      <span class="section-tag">Core Disciplines</span>
      <h2 class="section-title">Creative Services</h2>
      <p class="section-desc">Tailored production packages designed for brands, artists, and creators across Ghana.</p>
    </div>

    <div class="grid-3">
      <?php foreach ($activeServices as $service): ?>
      <div class="card">
        <div class="card-img-wrap">
          <img src="<?php echo htmlspecialchars($service['image_url'] ?: 'https://images.unsplash.com/photo-1492691527719-9d1e07e534b4?q=80&w=1200'); ?>" alt="<?php echo htmlspecialchars($service['name']); ?>">
        </div>
        <div class="card-body">
          <span class="card-badge"><?php echo htmlspecialchars($service['category']); ?></span>
          <h3 class="card-title"><?php echo htmlspecialchars($service['name']); ?></h3>
          <p class="card-text"><?php echo htmlspecialchars($service['tagline'] ?: $service['description']); ?></p>
          <div class="card-price">From GH₵ <?php echo number_format((float)$service['starting_price'], 2); ?></div>
          <a href="booking.php?service=<?php echo urlencode($service['slug']); ?>" class="btn-primary" style="padding:10px 18px;font-size:11px;">Book Session</a>
        </div>
      </div>
      <?php endforeach; ?>
      <?php if (!$activeServices): ?><p style="grid-column:1/-1;text-align:center;color:var(--text-muted);">No services are currently available.</p><?php endif; ?>
    </div>
  </div>
</section>

<!-- Featured Work Preview -->
<section class="section" style="background-color:var(--bg-card);border-top:1px solid var(--border);border-bottom:1px solid var(--border);">
  <div class="container">
    <div class="section-header">
      <span class="section-tag">Selected Portfolio</span>
      <h2 class="section-title">Recent Work</h2>
      <p class="section-desc">A selection of recent photography, film, and studio recordings.</p>
    </div>

    <div class="grid-2">
      <div class="card">
        <div class="card-img-wrap" style="height:260px;">
          <img src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?q=80&w=1200" alt="Kente Royalty">
        </div>
        <div class="card-body">
          <span class="card-badge">Photography</span>
          <h3 class="card-title">Kente Royalty Editorial</h3>
          <p class="card-text">High-fashion editorial honoring traditional Ashanti craftsmanship in Kumasi.</p>
        </div>
      </div>

      <div class="card">
        <div class="card-img-wrap" style="height:260px;">
          <img src="https://images.unsplash.com/photo-1518173946687-a4c8892bbd9f?q=80&w=1200" alt="Afrobeat Symphony">
        </div>
        <div class="card-body">
          <span class="card-badge">Videography</span>
          <h3 class="card-title">Afrobeat Symphony Video</h3>
          <p class="card-text">4K cinema narrative music video filmed across iconic locations in Accra.</p>
        </div>
      </div>
    </div>

    <div style="text-align:center;margin-top:40px;">
      <a href="portfolio.php" class="btn-secondary">Explore Complete Gallery</a>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
