<?php
$pageTitle = 'Event Details';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/event_helpers.php';
if (session_status() === PHP_SESSION_NONE) session_start();

$message = '';
$error = '';
$id = (int)($_GET['id'] ?? 0);
$event = null;

if ($pdo && $id > 0) {
  try {
    $stmt = $pdo->prepare('SELECT * FROM events WHERE id = ?');
    $stmt->execute([$id]);
    $event = $stmt->fetch(PDO::FETCH_ASSOC);
  } catch (PDOException $e) {
    $event = null;
  }
}

if (!$event) {
  http_response_code(404);
  require_once __DIR__ . '/includes/header.php';
  echo '<div class="container section"><h1 class="section-title">Event not found</h1><p class="section-desc">This event may have been removed.</p><a class="btn-primary" href="events.php">Back to events</a></div>'; 
  require_once __DIR__ . '/includes/footer.php';
  exit;
}

$status = eventComputedStatus($event);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register_event'])) {
  $name = trim($_POST['attendee_name'] ?? '');
  $email = trim($_POST['attendee_email'] ?? '');
  $phone = trim($_POST['attendee_phone'] ?? '');
  $csrf = $_POST['csrf_token'] ?? '';
  if (!hash_equals($_SESSION['event_csrf'] ?? '', $csrf)) {
    $error = 'The form expired. Refresh and try again.';
  } elseif ($status === 'completed' || $status === 'cancelled') {
    $error = 'Registration is no longer available for this event.';
  } elseif ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $phone === '') {
    $error = 'Enter your name, a valid email address and phone number.';
  } elseif (!$pdo) {
    $error = 'Registration is temporarily unavailable.';
  } else {
    try {
      $pdo->beginTransaction();
      $lock = $pdo->prepare('SELECT capacity, registered_count FROM events WHERE id = ? FOR UPDATE');
      $lock->execute([$id]);
      $row = $lock->fetch(PDO::FETCH_ASSOC);
      $count = (int)($row['registered_count'] ?? 0);
      $capacity = (int)($row['capacity'] ?? 0);
      if ($capacity > 0 && $count >= $capacity) throw new RuntimeException('This event is already full.');
      $ticket = 'DM-TKT-' . strtoupper(bin2hex(random_bytes(5)));
      $insert = $pdo->prepare('INSERT INTO event_registrations (event_id, attendee_name, attendee_email, attendee_phone, ticket_code) VALUES (?, ?, ?, ?, ?)');
      $insert->execute([$id, $name, $email, $phone, $ticket]);
      $update = $pdo->prepare('UPDATE events SET registered_count = registered_count + 1 WHERE id = ?');
      $update->execute([$id]);
      $pdo->commit();
      $message = 'Registration successful! Your ticket code is: <strong>' . htmlspecialchars($ticket) . '</strong>.';
    } catch (Throwable $e) {
      if ($pdo->inTransaction()) $pdo->rollBack();
      $error = $e instanceof RuntimeException ? $e->getMessage() : 'Registration could not be completed.';
    }
  }
}

if (empty($_SESSION['event_csrf'])) $_SESSION['event_csrf'] = bin2hex(random_bytes(32));
$count = $pdo ? eventRegistrationCount($pdo, $id) : 0;
$capacity = (int)($event['capacity'] ?? 0);
$pageTitle = $event['title'];
require_once __DIR__ . '/includes/header.php';
?>
<link rel="stylesheet" href="assets/css/portfolio.css">
<div class="container section">
  <a class="portfolio-back" href="events.php">← Back to events</a>
  <div class="project-heading">
    <span class="section-tag"><?php echo htmlspecialchars(ucfirst($status)); ?></span>
    <h1 class="section-title"><?php echo htmlspecialchars($event['title']); ?></h1>
  </div>
  <?php if ($message): ?><div role="status" style="margin-bottom:20px;padding:14px;border:1px solid var(--success);border-radius:8px;color:var(--success);background:rgba(16,185,129,.12);text-align:center;"><?php echo $message; ?></div><?php endif; ?>
  <?php if ($error): ?><div role="alert" style="margin-bottom:20px;padding:14px;border:1px solid var(--danger);border-radius:8px;color:var(--danger);text-align:center;"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
  <div class="grid-2">
    <div class="card"><div class="card-img-wrap" style="height:360px;"><img loading="lazy" src="<?php echo htmlspecialchars($event['banner_image'] ?: 'https://images.unsplash.com/photo-1492684223066-81342ee5ff30?q=80&w=1200'); ?>" alt="<?php echo htmlspecialchars($event['title']); ?>"></div></div>
    <div class="card" style="padding:24px;">
      <div class="card-price"><?php echo (float)$event['price'] <= 0 ? 'Free Entry' : 'GH₵ ' . number_format((float)$event['price'], 2); ?></div>
      <p class="card-text"><strong>Date:</strong> <?php echo htmlspecialchars(eventDisplayDate($event)); ?></p>
      <p class="card-text"><strong>Time:</strong> <?php echo htmlspecialchars($event['event_time'] ?: 'To be announced'); ?></p>
      <p class="card-text"><strong>Location:</strong> <?php echo htmlspecialchars($event['location']); ?></p>
      <p class="card-text"><strong>Registration:</strong> <?php echo $capacity > 0 ? $count . ' / ' . $capacity . ' registered' : $count . ' registered'; ?></p>
      <?php if (!empty($event['summary']) || !empty($event['description'])): ?><p class="project-description"><?php echo nl2br(htmlspecialchars($event['summary'] ?: $event['description'])); ?></p><?php endif; ?>
    </div>
  </div>

  <?php if ($status !== 'completed' && $status !== 'cancelled' && ($capacity === 0 || $count < $capacity)): ?>
    <div id="event-registration" class="card" style="max-width:680px;margin:32px auto 0;padding:24px;">
      <h2 style="font-size:20px;margin-bottom:16px;">Register for this Event</h2>
      <form method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['event_csrf']); ?>">
        <input type="hidden" name="register_event" value="1">
        <div class="form-group"><label class="form-label">Your Name</label><input class="form-control" name="attendee_name" maxlength="150" required></div>
        <div class="form-group"><label class="form-label">Email Address</label><input class="form-control" name="attendee_email" type="email" maxlength="150" required></div>
        <div class="form-group"><label class="form-label">Phone Number</label><input class="form-control" name="attendee_phone" maxlength="40" required></div>
        <button class="btn-primary" type="submit">Register</button>
      </form>
    </div>
  <?php elseif ($status === 'completed'): ?>
    <p class="portfolio-empty" style="margin-top:28px;">Registration is closed because this event has been completed.</p>
  <?php elseif ($capacity > 0 && $count >= $capacity): ?>
    <p class="portfolio-empty" style="margin-top:28px;">This event is full.</p>
  <?php endif; ?>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
