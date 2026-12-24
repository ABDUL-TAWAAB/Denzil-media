<?php
$pageTitle = 'Events & Workshops';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/event_helpers.php';
if (session_status() === PHP_SESSION_NONE) session_start();

$message = '';
$error = '';
$events = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register_event'])) {
  $eventId = (int)($_POST['event_id'] ?? 0);
  $name = trim($_POST['attendee_name'] ?? '');
  $email = trim($_POST['attendee_email'] ?? '');
  $phone = trim($_POST['attendee_phone'] ?? '');
  $csrf = $_POST['csrf_token'] ?? '';
  if (!hash_equals($_SESSION['event_csrf'] ?? '', $csrf)) {
    $error = 'The form expired. Refresh and try again.';
  } elseif ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $phone === '') {
    $error = 'Enter your name, a valid email address and phone number.';
  } elseif (!$pdo) {
    $error = 'Registration is temporarily unavailable.';
  } else {
    try {
      $pdo->beginTransaction();
      $lock = $pdo->prepare('SELECT * FROM events WHERE id = ? FOR UPDATE');
      $lock->execute([$eventId]);
      $event = $lock->fetch(PDO::FETCH_ASSOC);
      if (!$event) throw new RuntimeException('That event was not found.');
      $status = eventComputedStatus($event);
      if ($status === 'completed' || $status === 'cancelled') throw new RuntimeException('Registration is no longer available for this event.');
      $count = (int)($event['registered_count'] ?? 0);
      $capacity = (int)($event['capacity'] ?? 0);
      if ($capacity > 0 && $count >= $capacity) throw new RuntimeException('This event is already full.');
      $ticket = 'DM-TKT-' . strtoupper(bin2hex(random_bytes(5)));
      $insert = $pdo->prepare('INSERT INTO event_registrations (event_id, attendee_name, attendee_email, attendee_phone, ticket_code) VALUES (?, ?, ?, ?, ?)');
      $insert->execute([$eventId, $name, $email, $phone, $ticket]);
      $pdo->prepare('UPDATE events SET registered_count = registered_count + 1 WHERE id = ?')->execute([$eventId]);
      $pdo->commit();
      $message = 'Registration successful! Your ticket code is: <strong>' . htmlspecialchars($ticket) . '</strong>.';
    } catch (Throwable $e) {
      if ($pdo->inTransaction()) $pdo->rollBack();
      $error = $e instanceof RuntimeException ? $e->getMessage() : 'Registration could not be completed.';
    }
  }
}

if (empty($_SESSION['event_csrf'])) $_SESSION['event_csrf'] = bin2hex(random_bytes(32));

if ($pdo) {
  try {
    $rows = $pdo->query('SELECT * FROM events ORDER BY COALESCE(event_start_date, STR_TO_DATE(event_date, "%M %d, %Y"), CURDATE()) ASC, id ASC')->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $row) {
      $status = eventComputedStatus($row);
      if ($status === 'upcoming' || $status === 'ongoing') $events[] = $row;
    }
  } catch (PDOException $e) {
    $events = [];
  }
}

require_once __DIR__ . '/includes/header.php';
?>
<link rel="stylesheet" href="assets/css/portfolio.css">
<div class="container section">
  <div class="section-header">
    <span class="section-tag">Hands-on Learning</span>
    <h1 class="section-title">Events & Workshops</h1>
    <p class="section-desc">Masterclasses and community meetups for creators across Ghana.</p>
  </div>
  <?php if ($message): ?><div role="status" style="background:rgba(16,185,129,.12);border:1px solid var(--success);color:var(--success);padding:16px;border-radius:8px;margin-bottom:32px;text-align:center;"><?php echo $message; ?></div><?php endif; ?>
  <?php if ($error): ?><div role="alert" style="background:rgba(239,68,68,.12);border:1px solid var(--danger);color:var(--danger);padding:16px;border-radius:8px;margin-bottom:32px;text-align:center;"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

  <?php if (!$events): ?>
    <p class="portfolio-empty">No upcoming events are currently scheduled. Please check back soon.</p>
  <?php else: ?>
    <div class="grid-3 event-grid">
      <?php foreach ($events as $event):
        $status = eventComputedStatus($event);
        $count = $pdo ? eventRegistrationCount($pdo, (int)$event['id']) : (int)($event['registered_count'] ?? 0);
        $capacity = (int)($event['capacity'] ?? 0);
        $full = $capacity > 0 && $count >= $capacity;
      ?>
        <article class="card event-card">
          <div class="card-img-wrap" style="height:220px;"><img loading="lazy" src="<?php echo htmlspecialchars($event['banner_image'] ?: 'https://images.unsplash.com/photo-1492684223066-81342ee5ff30?q=80&w=1200'); ?>" alt="<?php echo htmlspecialchars($event['title']); ?>"></div>
          <div class="card-body">
            <span class="card-badge"><?php echo htmlspecialchars(ucfirst($status)); ?> • <?php echo htmlspecialchars(eventDisplayDate($event)); ?></span>
            <h2 class="card-title"><?php echo htmlspecialchars($event['title']); ?></h2>
            <div class="card-price"><?php echo (float)$event['price'] <= 0 ? 'Free Entry' : 'GH₵ ' . number_format((float)$event['price'], 2); ?></div>
            <p class="card-text"><?php echo htmlspecialchars($event['summary'] ?: mb_strimwidth($event['description'] ?? '', 0, 150, '...')); ?></p>
            <p class="card-text"><strong>Time:</strong> <?php echo htmlspecialchars($event['event_time'] ?: 'To be announced'); ?><br><strong>Location:</strong> <?php echo htmlspecialchars($event['location']); ?></p>
            <p class="card-text"><?php echo $capacity > 0 ? $count . ' / ' . $capacity . ' registered' : $count . ' registered'; ?><?php echo $full ? ' • Full' : ''; ?></p>
            <div style="display:flex;gap:8px;flex-wrap:wrap;"><a class="btn-secondary" href="event.php?id=<?php echo (int)$event['id']; ?>">View Details</a><?php if (!$full): ?><a class="btn-primary" href="event.php?id=<?php echo (int)$event['id']; ?>#event-registration">Register</a><?php endif; ?></div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
