<?php
$pageTitle = 'Contact & Inquiries';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/header.php';

$sent = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_inquiry'])) {
    $name    = trim($_POST['name'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $phone   = trim($_POST['phone'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if ($pdo) {
        $stmt = $pdo->prepare("INSERT INTO inquiries (name, email, phone, subject, message) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$name, $email, $phone, $subject, $message]);
    }
    $sent = true;
}
?>

<div class="container section">
  <div class="section-header">
    <span class="section-tag">Direct Line</span>
    <h1 class="section-title">Contact Denzil Media</h1>
    <p class="section-desc">Have a question or custom production inquiry? Send us a direct message.</p>
  </div>

  <div style="max-width:680px;margin:0 auto;background-color:var(--bg-card);border:1px solid var(--border);border-radius:12px;padding:32px;">
    <?php if ($sent): ?>
      <div style="background-color:rgba(16,185,129,0.15);border:1px solid var(--success);color:var(--success);padding:16px;border-radius:8px;margin-bottom:24px;text-align:center;">
        Thank you! Your message has been sent. We will get back to you within 24 hours.
      </div>
    <?php endif; ?>

    <form method="POST">
      <div class="form-group">
        <label class="form-label">Your Name</label>
        <input type="text" name="name" class="form-control" required placeholder="Kofi Mensah">
      </div>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
        <div class="form-group">
          <label class="form-label">Email Address</label>
          <input type="email" name="email" class="form-control" required placeholder="kofi@example.com">
        </div>
        <div class="form-group">
          <label class="form-label">Phone</label>
          <input type="tel" name="phone" class="form-control" placeholder="+233 24 123 4567">
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Subject</label>
        <input type="text" name="subject" class="form-control" required placeholder="e.g. Commercial Shoot in Accra">
      </div>

      <div class="form-group">
        <label class="form-label">Message</label>
        <textarea name="message" rows="4" class="form-control" required placeholder="Tell us about your project..."></textarea>
      </div>

      <button type="submit" name="send_inquiry" class="btn-primary" style="width:100%;">Send Message</button>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
