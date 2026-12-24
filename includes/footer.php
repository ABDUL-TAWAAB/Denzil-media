<?php
$footerServices = [];
$mainScriptVersion = filemtime(__DIR__ . '/../assets/js/main.js');
if (isset($pdo) && $pdo) {
  try {
    $footerServices = $pdo->query('SELECT slug, name, starting_price FROM services WHERE is_active = 1 ORDER BY id ASC LIMIT 3')->fetchAll();
  } catch (PDOException $e) {
    $footerServices = [];
  }
}
?>
<footer class="site-footer">
  <div class="container">
    <div class="footer-grid">
      <div class="footer-col">
        <div class="brand-logo" style="margin-bottom:16px;">
          <div class="brand-icon"><img  class="brand-icon" src="./assets/images/denzillogo.jpg" alt="logo"></div>
          <div>
            <span class="brand-title">DENZIL MEDIA</span>
          </div>
        </div>
        <p style="color:var(--text-muted);font-size:13px;line-height:1.6;margin-bottom:16px;">
          Commercial photography, cinematic films, and broadcast studio podcasting based in Kumasi and Accra, Ghana.
        </p>
        <p style="color:#fff;font-size:12px;font-weight:600;">Contact: +233 24 123 4567 • hello@denzilmedia.com</p>
      </div>

      <div class="footer-col">
        <h5>Explore</h5>
        <ul>
          <li><a href="services.php">Services & Rates</a></li>
          <li><a href="portfolio.php">Featured Work</a></li>
          <li><a href="podcast.php">Video Podcast</a></li>
          <li><a href="events.php">Upcoming Events</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h5>Core Services</h5>
        <ul>
          <?php foreach ($footerServices as $footerService): ?>
            <li><a href="booking.php?service=<?php echo urlencode($footerService['slug']); ?>"><?php echo htmlspecialchars($footerService['name']); ?> (GH₵ <?php echo number_format((float)$footerService['starting_price'], 2); ?>)</a></li>
          <?php endforeach; ?>
        </ul>
      </div>

      <div class="footer-col">
        <h5>Account</h5>
        <ul>
          <li><a href="login.php">Client Login</a></li>
          <li><a href="account.php">Booking Portal</a></li>
          <li><a href="admin.php">Admin Center</a></li>
        </ul>
      </div>
    </div>

    <div class="footer-bottom">
      <div>© <?php echo date('Y'); ?> Denzil Media. All rights reserved.</div>
    </div>
  </div>
</footer>

<script src="assets/js/main.js?v=<?php echo $mainScriptVersion; ?>"></script>
</body>
</html>
