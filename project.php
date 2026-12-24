<?php
require_once __DIR__.'/config/db.php';

$slug=trim($_GET['slug']??''); $item=null; $media=[];
if($pdo && $slug!==''){try{$q=$pdo->prepare('SELECT * FROM portfolio WHERE (slug=? OR (slug IS NULL AND id=?)) AND status=\'published\' LIMIT 1');$q->execute([$slug,ctype_digit($slug)?(int)$slug:0]);$item=$q->fetch(PDO::FETCH_ASSOC);if($item){$q=$pdo->prepare('SELECT * FROM portfolio_media WHERE project_id=? ORDER BY sort_order,id');$q->execute([$item['id']]);$media=$q->fetchAll(PDO::FETCH_ASSOC);}}catch(PDOException $e){$item=null;}}
if(!$item){http_response_code(404);

$pageTitle='Project Not Found';

require_once __DIR__.'/includes/header.php';

echo '<div class="container section">
        <h1 class="section-title">Project not found</h1>
        <p class="section-desc">This project may have been removed or is not published.</p>
        <a class="btn-primary" href="portfolio.php">Back to portfolio</a>
    </div>';
    
    require_once __DIR__.'/includes/footer.php';
    
exit;
}

$labels=['Photography'=>'Photography','Videography'=>'Videography','Video Podcasting'=>'Podcast','Events'=>'Event'];

$pageTitle=$item['title'];

require_once __DIR__.'/includes/header.php'; 

?>
<link rel="stylesheet" href="assets/css/portfolio.css">
<div class="container section project-page"><a class="portfolio-back" href="category.php?category=<?php echo rawurlencode($item['category']); ?>">Back to <?php echo htmlspecialchars($labels[$item['category']]??'Portfolio'); ?></a>

<header class="project-heading">
    <span class="section-tag"><?php echo htmlspecialchars($labels[$item['category']]??$item['category']); ?></span>
    <h1 class="section-title"><?php echo htmlspecialchars($item['title']); ?></h1>
    <p class="section-desc"><?php echo htmlspecialchars(implode(' • ',array_filter([$item['client_name']??'',$item['location']??'']))); ?></p>
    <?php if(!empty($item['description'])):?>
        <div class="project-description"><?php echo nl2br(htmlspecialchars($item['description'])); ?></div>
        <?php endif;?></header><img loading="lazy" class="project-cover" src="<?php echo htmlspecialchars($item['cover_image']); ?>" alt="<?php echo htmlspecialchars($item['title']); ?>">

    <?php if($media): ?>
        <section class="project-gallery">
                <h2>Project Gallery</h2>
                <div class="project-media-grid"><?php foreach($media as $m): if($m['media_type']==='image'): ?><a href="<?php echo htmlspecialchars($m['media_url']); ?>" target="_blank" rel="noopener">
                    <img loading="lazy" src="<?php echo htmlspecialchars($m['media_url']); ?>" alt="Project gallery image"></a>
                    <?php else: $url=$m['media_url']; if(preg_match('~(?:youtube\.com/watch\?v=|youtu\.be/)([A-Za-z0-9_-]{6,})~',$url,$match)): ?>
                        <div class="project-video">
                            <iframe src="https://www.youtube-nocookie.com/embed/<?php echo htmlspecialchars($match[1]); ?>" title="Project video" loading="lazy" allowfullscreen>

                        </iframe>
                    </div><?php elseif(preg_match('~vimeo\.com/(\d+)~',$url,$match)): ?>
                        
                    <div class="project-video">
                        <iframe src="https://player.vimeo.com/video/<?php echo htmlspecialchars($match[1]); ?>" title="Project video" loading="lazy" allowfullscreen></iframe>
                        </div><?php else: ?><div class="project-video">
                            <video controls preload="metadata"><source src="<?php echo htmlspecialchars($url); ?>">Your browser does not support video playback.</video>
                        </div><?php endif; endif; endforeach; ?></div>
        </section><?php endif; ?>
</div>


    <?php require_once __DIR__.'/includes/footer.php'; ?>
