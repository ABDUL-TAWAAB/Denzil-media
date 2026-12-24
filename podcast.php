<?php
$pageTitle = 'Video Podcast';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container section">
  <div class="section-header">
    <span class="section-tag">Broadcast Studio</span>
    <h1 class="section-title">The Creative Pulse</h1>
    <p class="section-desc">Video podcast on Ghanaian cinema, creative entrepreneurship, and visual culture.</p>
  </div>

  <div class="card" style="margin-bottom:48px;">
    <div style="background-color:#000;position:relative;padding: top 10px;">
      <iframe loading="lazy" width="100%" height="600px" src="https://www.youtube.com/embed/Ri4yV6IBU2g?si=MSzXQ7bWHeu3vZam" title="YouTube video player" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen>
      </iframe>
    </div>
    <div class="card-body">
      <span class="card-badge">Latest Episode #15</span>
      <h2 class="card-title">Directing African Cinema & Color Grading with Kofi Asamoah</h2>
      <p class="card-text">
        Film director real IBS joins Denzil in our Kumasi studio to discuss cinema lighting, DaVinci Resolve color pipelines, and distributing Ghanaian films internationally.
      </p>
      <div style="display:flex;gap:12px;margin-top:16px;">
        <a href="https://youtube.com" target="_blank" class="btn-primary" style="padding:10px 20px;font-size:12px;">Watch on YouTube</a>
        <a href="booking.php?service=srv-podcast" class="btn-secondary" style="padding:10px 20px;font-size:12px;">Book Podcast Studio</a>
      </div>
    </div>
  </div>

  <div class="grid-2">
    <div class="card">
      <div class="card-img-wrap">
        <img loading="lazy" src="https://images.unsplash.com/photo-1478737270239-2f02b77fc618?q=80&w=1200" alt="Episode 14">
      </div>
      <div class="card-body">
        <span class="card-badge">Episode 14</span>
        <h3 class="card-title">Commercial Lighting on Indie Film Sets</h3>
        <p class="card-text">Ama Serwaa discusses achieving high-end cinematic looks on independent budgets.</p>
      </div>
    </div>

    <div class="card">
      <div class="card-img-wrap">
        <img loading="lazy" src="https://images.unsplash.com/photo-1590602847861-f357a9332bbc?q=80&w=1200" alt="Episode 13">
      </div>
      <div class="card-body">
        <span class="card-badge">Episode 13</span>
        <h3 class="card-title">Directing Music Videos for Afrobeats</h3>
        <p class="card-text">Creative pacing, choreography framing, and visual rhythm in modern music videos.</p>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
