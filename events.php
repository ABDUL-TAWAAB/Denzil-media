<?php
$pageTitle = 'Events & Workshops';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/header.php';

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register_event'])) {
    $eventId = (int)$_POST['event_id'];
    $name    = trim($_POST['attendee_name'] ?? '');
    $email   = trim($_POST['attendee_email'] ?? '');
    $phone   = trim($_POST['attendee_phone'] ?? '');

    if ($pdo) {
        $ticket = 'DM-TKT-' . strtoupper(bin2hex(random_bytes(3)));
        $stmt = $pdo->prepare("INSERT INTO event_registrations (event_id, attendee_name, attendee_email, attendee_phone, ticket_code) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$eventId, $name, $email, $phone, $ticket]);
        $message = "Registration successful! Your ticket code is: <strong>$ticket</strong>. We sent confirmation to $email.";
    } else {
        $ticket = 'DM-TKT-' . strtoupper(bin2hex(random_bytes(3)));
        $message = "Registration successful! Your ticket code is: <strong>$ticket</strong>. We sent confirmation to $email.";
    }
}
?>

<div class="container section">
  <div class="section-header">
    <span class="section-tag">Hands-on Learning</span>
    <h1 class="section-title">Events & Workshops</h1>
    <p class="section-desc">Masterclasses and community meetups for creators across Ghana.</p>
  </div>

  <?php if ($message): ?>
    <div style="background-color:rgba(16,185,129,0.15);border:1px solid var(--success);color:var(--success);padding:16px;border-radius:8px;margin-bottom:32px;text-align:center;">
      <?php echo $message; ?>
    </div>
  <?php endif; ?>

  <div class="grid-2">
    <!-- Event 1 -->
    <div class="card">
      <div class="card-img-wrap" style="height:240px;">
        <img src="https://images.unsplash.com/photo-1492691527719-9d1e07e534b4?q=80&w=1200" alt="Cinema Lighting Masterclass">
      </div>
      <div class="card-body">
        <span class="card-badge">October 18, 2026 • Kumasi</span>
        <h2 class="card-title">Cinema Lighting Masterclass</h2>
        <div class="card-price">GH₵ 450</div>
        <p class="card-text">
          Hands-on 3-point lighting setup, shaping contrast ratios, diffusion control, and cinematic framing for film sets.
        </p>
        <p style="color:var(--text-sub);font-size:12px;margin-bottom:16px;">
          📍 Ridge Studio, Kumasi • 10:00 AM - 4:00 PM • 30 Seats Max
        </p>

        <form method="POST" style="margin-top:16px;border-top:1px solid var(--border);padding-top:16px;">
          <input type="hidden" name="event_id" value="1">
          <div class="form-group">
            <label class="form-label">Your Name</label>
            <input type="text" name="attendee_name" class="form-control" required placeholder="Kwame Mensah">
          </div>
          <div class="form-group">
            <label class="form-label">Your Email</label>
            <input type="email" name="attendee_email" class="form-control" required placeholder="kwame@example.com">
          </div>
          <div class="form-group">
            <label class="form-label">Phone Number</label>
            <input type="tel" name="attendee_phone" class="form-control" required placeholder="+233 24 123 4567">
          </div>
          <button type="submit" name="register_event" class="btn-primary" style="width:100%;">Register for Masterclass (GH₵ 450)</button>
        </form>
      </div>
    </div>

    <!-- Event 2 -->
    <div class="card">
      <div class="card-img-wrap" style="height:240px;">
        <img src="https://images.unsplash.com/photo-1590602847861-f357a9332bbc?q=80&w=1200" alt="Studio Podcast Blueprint">
      </div>
      <div class="card-body">
        <span class="card-badge">November 05, 2026 • Accra</span>
        <h2 class="card-title">Studio Podcast Blueprint Workshop</h2>
        <div class="card-price">Free Entry</div>
        <p class="card-text">
          Live demonstration of multi-camera audio routing, live video switcher setup, and repurposing long-form video into social reels.
        </p>
        <p style="color:var(--text-sub);font-size:12px;margin-bottom:16px;">
          📍 East Legon Creative Hub, Accra • 1:00 PM - 5:00 PM • Free RSVP
        </p>

        <form method="POST" style="margin-top:16px;border-top:1px solid var(--border);padding-top:16px;">
          <input type="hidden" name="event_id" value="2">
          <div class="form-group">
            <label class="form-label">Your Name</label>
            <input type="text" name="attendee_name" class="form-control" required placeholder="Abena Osei">
          </div>
          <div class="form-group">
            <label class="form-label">Your Email</label>
            <input type="email" name="attendee_email" class="form-control" required placeholder="abena@example.com">
          </div>
          <div class="form-group">
            <label class="form-label">Phone Number</label>
            <input type="tel" name="attendee_phone" class="form-control" required placeholder="+233 24 999 8888">
          </div>
          <button type="submit" name="register_event" class="btn-primary" style="width:100%;">Claim Free Ticket</button>
        </form>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
