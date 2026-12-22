<?php
$pageTitle='Portfolio Category'; require_once __DIR__.'/config/db.php';
$labels=['Photography'=>'Photography','Videography'=>'Videography','Video Podcasting'=>'Podcast','Events'=>'Event'];
$key=$_GET['category']??''; if(!isset($labels[$key])) { http_response_code(404); $key='Photography'; }
$items=[]; if($pdo){try{$q=$pdo->prepare("SELECT * FROM portfolio WHERE category=? AND status='published' ORDER BY is_featured DESC, created_at DESC, id DESC");$q->execute([$key]);$items=$q->fetchAll(PDO::FETCH_ASSOC);}catch(PDOException $e){$items=[];}}
$pageTitle=$labels[$key].' Portfolio'; require_once __DIR__.'/includes/header.php'; ?>
<link rel="stylesheet" href="assets/css/portfolio.css">

<div class="container section portfolio-page">
    <div class="section-header">
        <span class="section-tag">Denzil Media / Portfolio</span>
        <h1 class="section-title"><?php echo htmlspecialchars($labels[$key]); ?></h1>
        <p class="section-desc">Explore our <?php echo htmlspecialchars(strtolower($labels[$key])); ?> projects.</p>
    </div>
    <a class="portfolio-back" href="portfolio.php">Back to all portfolio</a>
    
    <div class="grid-3 portfolio-grid portfolio-category-grid">
        <?php foreach($items as $item): ?><a class="card portfolio-card" href="project.php?slug=<?php echo rawurlencode($item['slug']?:$item['id']); ?>">
            <div class="card-img-wrap">
                <img loading="lazy" src="<?php echo htmlspecialchars($item['cover_image']); ?>" alt="<?php echo htmlspecialchars($item['title']); ?>"></div>
                <div class="card-body">
                    <span class="card-badge"><?php echo htmlspecialchars($labels[$key]); ?></span>
                    
                    <h3 class="card-title"><?php echo htmlspecialchars($item['title']); ?></h3>
                    <p class="card-text"><?php echo htmlspecialchars(implode(' • ',array_filter([$item['client_name']??'',$item['location']??'']))); ?></p>
                    <span class="portfolio-view-link">View project</span>
                </div>
                </a><?php endforeach; ?><?php if(!$items): ?><p class="portfolio-empty">There are no published projects in this category yet.</p><?php endif; ?></div>
            </div>


<?php require_once __DIR__.'/includes/footer.php'; ?>
