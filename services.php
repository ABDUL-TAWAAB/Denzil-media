<?php
$pageTitle = 'Services & Rates';
require_once __DIR__ . '/config/db.php';

$services = [];
if ($pdo) {
  try {
    $services = $pdo->query('SELECT * FROM services WHERE is_active = 1 ORDER BY id ASC')->fetchAll();
  } catch (PDOException $e) {
    $services = [];
  }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="container section">
  <div class="section-header">
    <span class="section-tag">Packages & Pricing</span>
    <h1 class="section-title">Production Services</h1>
    <p class="section-desc">Bringing your ideas to life through creative visuals, compelling stories, and professtional production.</p>
  </div>

  <div class="grid-3">
    <?php foreach ($services as $service): ?>
      <div class="card">
        <div class="card-img-wrap">
          <img loading="lazy" src="<?php echo htmlspecialchars($service['image_url'] ?: 'https://images.unsplash.com/photo-1492691527719-9d1e07e534b4?q=80&w=1200'); ?>" alt="<?php echo htmlspecialchars($service['name']); ?>">
        </div>
        <div class="card-body">
          <span class="card-badge"><?php echo htmlspecialchars($service['category']); ?></span>
          <h2 class="card-title"><?php echo htmlspecialchars($service['name']); ?></h2>
          <div class="card-price">GH₵ <?php echo number_format((float)$service['starting_price'], 2); ?></div>
          <?php if (!empty($service['tagline'])): ?><p class="card-text"><?php echo htmlspecialchars($service['tagline']); ?></p><?php endif; ?>
          <?php if (!empty($service['description'])): ?><p class="card-text"><?php echo htmlspecialchars($service['description']); ?></p><?php endif; ?>
          <?php if (!empty($service['duration_label'])): ?><p class="card-text">Duration: <?php echo htmlspecialchars($service['duration_label']); ?></p><?php endif; ?>
          <a href="booking.php?service=<?php echo urlencode($service['slug']); ?>" class="btn-primary" style="display:block;text-align:center;">Book <?php echo htmlspecialchars($service['name']); ?></a>
        </div>
      </div>
    <?php endforeach; ?>

    <?php if (!$services): ?>
      <p style="grid-column:1/-1;text-align:center;color:var(--text-muted);">No services are currently available for booking.</p>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
