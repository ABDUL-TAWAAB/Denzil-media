<?php
$pageTitle = 'Portfolio';
require_once __DIR__ . '/config/db.php';
$categories = ['Photography'=>'Photography','Videography'=>'Videography','Video Podcasting'=>'Podcast','Events'=>'Event'];
$projectsByCategory = [];
if ($pdo) {
  foreach ($categories as $key=>$label) {
    try {
      $stmt=$pdo->prepare("SELECT * FROM portfolio WHERE category=? AND status='published' AND is_featured=1 ORDER BY created_at DESC, id DESC LIMIT 3");
      $stmt->execute([$key]); $rows=$stmt->fetchAll(PDO::FETCH_ASSOC);
      if (!$rows) { $stmt=$pdo->prepare("SELECT * FROM portfolio WHERE category=? AND status='published' ORDER BY created_at DESC, id DESC LIMIT 3"); $stmt->execute([$key]); $rows=$stmt->fetchAll(PDO::FETCH_ASSOC); }
      $projectsByCategory[$key]=$rows;
    } catch (PDOException $e) { $projectsByCategory[$key]=[]; }
  }
}
require_once __DIR__ . '/includes/header.php';
?>
<link rel="stylesheet" href="assets/css/portfolio.css">
<?php
?>
<div class="container section portfolio-page">
  <div class="section-header"><span class="section-tag">Archive of Work</span>
  <h1 class="section-title">Selected Portfolio</h1>
  <p class="section-desc">A selection of photography, films, podcast productions and event coverage by Denzil Media.</p>
</div>

  <nav class="portfolio-filter" aria-label="Filter portfolio">
    <button class="filter-btn btn-secondary active" data-filter="all" type="button">All</button>
    
    <?php foreach($categories as $key=>$label): ?><button class="filter-btn btn-secondary" data-filter="<?php echo htmlspecialchars($key); ?>" type="button"><?php echo htmlspecialchars($label); ?></button><?php endforeach; ?></nav>
  <?php foreach($categories as $key=>$label): $items=$projectsByCategory[$key]??[]; ?>
    <section class="portfolio-category-section" data-category-section="<?php echo htmlspecialchars($key); ?>">
      <div class="portfolio-category-heading"><div><span class="section-tag">Explore our work</span><h2><?php echo htmlspecialchars($label); ?></h2></div><a class="btn-secondary" href="category.php?category=<?php echo rawurlencode($key); ?>">Explore <?php echo htmlspecialchars($label); ?> <span aria-hidden="true">→</span></a></div>
      <div class="grid-3 portfolio-grid">
        <?php foreach($items as $item): ?><a class="card portfolio-card" href="project.php?slug=<?php echo rawurlencode($item['slug'] ?: (string)$item['id']); ?>"><div class="card-img-wrap"><img loading="lazy" src="<?php echo htmlspecialchars($item['cover_image']); ?>" alt="<?php echo htmlspecialchars($item['title']); ?>"></div><div class="card-body"><span class="card-badge"><?php echo htmlspecialchars($label); ?></span><h3 class="card-title"><?php echo htmlspecialchars($item['title']); ?></h3><p class="card-text"><?php echo htmlspecialchars(implode(' • ',array_filter([$item['client_name']??'',$item['location']??'']))); ?></p><span class="portfolio-view-link">View project →</span></div></a><?php endforeach; ?>
        <?php if (!$items): ?><p class="portfolio-empty">New <?php echo htmlspecialchars(strtolower($label)); ?> projects are coming soon.</p><?php endif; ?>
      </div>
    </section>
  <?php endforeach; ?>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
