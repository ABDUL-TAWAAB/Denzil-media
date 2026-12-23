<?php
$pageTitle = 'Book a Service';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/email.php';
require_once __DIR__ . '/includes/booking_schedule.php';
date_default_timezone_set('Africa/Accra');
$bookingTimezone = new DateTimeZone('Africa/Accra');
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
$currentUser = $_SESSION['user'] ?? null;
if (!is_array($currentUser) || empty($currentUser['id']) || ($currentUser['role'] ?? '') !== 'client') {
  $currentUser = null;
}

$successMessage = '';
if (isset($_SESSION['booking_success_message'])) {
  $successMessage = $_SESSION['booking_success_message'];
  unset($_SESSION['booking_success_message']);
}
$errorMessage = '';
$postedSubmissionToken = $_POST['submission_token'] ?? null;
$submissionTokenIsValid = is_string($postedSubmissionToken) && preg_match('/\A[a-f0-9]{64}\z/', $postedSubmissionToken) === 1;
$submissionToken = $submissionTokenIsValid ? $postedSubmissionToken : bin2hex(random_bytes(32));
$durationOptions = ['1' => 1, '1.5' => 1.5, '2' => 2];
$timeWindows = denzilBookingTimeWindows();
$services = [];
if ($pdo) {
  try {
    $services = $pdo->query("SELECT * FROM services WHERE is_active = 1 ORDER BY id ASC")->fetchAll();
  } catch (PDOException $e) {
    $errorMessage = 'Services are temporarily unavailable.';
  }
}

$validServices = array_column($services, 'slug');
$postedServiceSlug = $_POST['service_slug'] ?? '';
$preselected = $_GET['service'] ?? (is_string($postedServiceSlug) ? $postedServiceSlug : ($validServices[0] ?? ''));
if (!in_array($preselected, $validServices, true)) {
  $preselected = $validServices[0] ?? '';
}
$formBookingDate = is_string($_POST['booking_date'] ?? null)
  ? $_POST['booking_date']
  : date('Y-m-d', strtotime('+3 days'));
$formTimeSlot = is_string($_POST['time_slot'] ?? null) ? $_POST['time_slot'] : '';
$formDuration = is_string($_POST['duration_multiplier'] ?? null) ? $_POST['duration_multiplier'] : '1';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$currentUser) {
  $requestedService = is_string($postedServiceSlug) ? $postedServiceSlug : ($validServices[0] ?? '');
  if (!in_array($requestedService, $validServices, true)) {
    $requestedService = $validServices[0] ?? '';
  }
  header('Location: login.php?next=' . urlencode('booking.php?service=' . $requestedService));
  exit();
}

if (empty($_SESSION['booking_csrf'])) {
  $_SESSION['booking_csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_booking'])) {
  $csrf = $_POST['csrf_token'] ?? '';
  $serviceSlug = is_string($postedServiceSlug) ? $postedServiceSlug : '';
  $clientName  = $currentUser['name'] ?? '';
  $clientEmail = $currentUser['email'] ?? '';
  $clientPhone = $currentUser['phone'] ?? '';
  $bookingDate = is_string($_POST['booking_date'] ?? null) ? $_POST['booking_date'] : '';
  $timeSlot = is_string($_POST['time_slot'] ?? null) ? trim($_POST['time_slot']) : '';
  $location = is_string($_POST['location'] ?? null) ? trim($_POST['location']) : '';
  $eventType = is_string($_POST['event_type'] ?? null) ? trim($_POST['event_type']) : '';
  $durationValue = is_string($_POST['duration_multiplier'] ?? null) ? $_POST['duration_multiplier'] : '';
  $notes = is_string($_POST['notes'] ?? null) ? trim($_POST['notes']) : '';
  $dateObject = DateTimeImmutable::createFromFormat('!Y-m-d', $bookingDate, $bookingTimezone);
  $dateErrors = DateTimeImmutable::getLastErrors();
  $dateHasNoErrors = $dateErrors === false;
  if (is_array($dateErrors)) {
    $dateHasNoErrors = $dateErrors['warning_count'] === 0 && $dateErrors['error_count'] === 0;
  }
  $dateIsValid = $dateObject
    && $dateObject->format('Y-m-d') === $bookingDate
    && $dateHasNoErrors;
  $today = new DateTimeImmutable('today', $bookingTimezone);

  if (!is_string($csrf) || !hash_equals($_SESSION['booking_csrf'] ?? '', $csrf)) {
    $errorMessage = 'The booking form expired and this submission was not processed. If you already received a booking confirmation, check your client portal before submitting again; otherwise refresh and try again.';
  } elseif (!$submissionTokenIsValid) {
    $errorMessage = 'This booking form is invalid. Refresh the page and try again.';
  } elseif (!array_key_exists($durationValue, $durationOptions)) {
    $errorMessage = 'Please select a valid duration option.';
  } elseif (!$dateIsValid || $dateObject < $today) {
    $errorMessage = 'Please select a valid future booking date.';
  } elseif (strlen($location) < 3 || strlen($location) > 255 || strlen($eventType) < 3 || strlen($eventType) > 150 || strlen($notes) > 3000) {
    $errorMessage = 'Check your location, event type, and booking notes.';
  } elseif (!isset($timeWindows[$timeSlot])) {
    $errorMessage = 'Please select a valid booking time window.';
  } else {
    $selectedService = null;
    foreach ($services as $service) {
      if ($service['slug'] === $serviceSlug) { $selectedService = $service; break; }
    }

    if (!$selectedService) {
      $errorMessage = 'Please select an available service.';
    } else {
      $serviceName = $selectedService['name'];
      $packageName = trim($selectedService['duration_label'] ?: $serviceName);
      $serviceId = (int)$selectedService['id'];
      $totalAmount = (float)$selectedService['starting_price'] * $durationOptions[$durationValue];
      $startTime = $timeWindows[$timeSlot]['start'];
      $endTime = $timeWindows[$timeSlot]['end'];

      if (!$pdo) {
        $errorMessage = 'Booking is temporarily unavailable. Please try again shortly.';
      } else {
        try {
          $pdo->beginTransaction();

          denzilLockBookingDate($pdo, $bookingDate);
          $existingReference = denzilFindBookingBySubmissionToken($pdo, $submissionToken, (int)$currentUser['id']);
          if ($existingReference) {
            $pdo->commit();
            $_SESSION['booking_success_message'] = 'Your booking request has already been received. Please avoid submitting it again. Reference: ' . htmlspecialchars($existingReference);
            header('Location: booking.php?service=' . urlencode($serviceSlug));
            exit();
          }

          $stmt = $pdo->prepare('SELECT id FROM services WHERE id = ? AND is_active = 1 FOR UPDATE');
          $stmt->execute([$serviceId]);
          if (!$stmt->fetchColumn()) {
            $pdo->rollBack();
            $errorMessage = 'That service is no longer available. Please refresh the page and try again.';
          } else {
            $conflict = denzilFindBookingConflict($pdo, $serviceId, $bookingDate, $startTime, $endTime);
            if ($conflict) {
              $pdo->rollBack();
              $errorMessage = 'Sorry, this time slot is no longer available. Please select another date or time.';
            } else {
              $bookingRef = 'DM-' . strtoupper(bin2hex(random_bytes(4)));
              $stmt = $pdo->prepare("INSERT INTO bookings (booking_ref, submission_token, user_id, service_id, client_name, client_email, client_phone, service_name, package_name, booking_date, time_slot, start_time, end_time, location, event_type, total_amount, status, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending', ?)");
              $stmt->execute([
                $bookingRef, $submissionToken, $currentUser['id'], $serviceId,
                $clientName, $clientEmail, $clientPhone, $serviceName, $packageName,
                $bookingDate, $timeSlot, $startTime, $endTime, $location, $eventType,
                $totalAmount, $notes ?: null,
              ]);
              $bookingId = (int)$pdo->lastInsertId();
              $pdo->commit();

              $booking = [
                'id' => $bookingId, 'booking_ref' => $bookingRef, 'client_name' => $clientName,
                'client_email' => $clientEmail, 'client_phone' => $clientPhone, 'service_name' => $serviceName,
                'package_name' => $packageName, 'booking_date' => $bookingDate, 'time_slot' => $timeSlot,
                'start_time' => $startTime, 'end_time' => $endTime, 'location' => $location,
                'event_type' => $eventType, 'total_amount' => $totalAmount, 'status' => 'Pending', 'notes' => $notes,
              ];

              $adminEmail = getenv('ADMIN_NOTIFICATION_EMAIL') ?: '';
              if ($adminEmail && filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
                if (denzilSendBookingEmail($adminEmail, 'Denzil Media Administrator', 'New booking ' . $bookingRef, $booking, true)) {
                  try {
                    $pdo->prepare('UPDATE bookings SET admin_email_sent_at = NOW() WHERE id = ?')->execute([$bookingId]);
                  } catch (PDOException $e) {
                    denzilMailLog('Admin email status could not be recorded for booking ' . $bookingRef);
                  }
                }
              } else {
                denzilMailLog('Admin notification email was not configured for booking ' . $bookingRef);
              }

              if (denzilSendBookingEmail($clientEmail, $clientName, 'Booking received - ' . $bookingRef, $booking, false)) {
                try {
                  $pdo->prepare('UPDATE bookings SET customer_email_sent_at = NOW() WHERE id = ?')->execute([$bookingId]);
                } catch (PDOException $e) {
                  denzilMailLog('Customer email status could not be recorded for booking ' . $bookingRef);
                }
              }

              $_SESSION['booking_success_message'] = "Your booking request has been recorded with reference <strong>$bookingRef</strong>. Your booking is pending administrator confirmation. We will contact you at " . htmlspecialchars($clientPhone) . ' / ' . htmlspecialchars($clientEmail) . '.';
              header('Location: booking.php?service=' . urlencode($serviceSlug));
              exit();
            }
          }
        } catch (Throwable $e) {
          if ($pdo->inTransaction()) {
            $pdo->rollBack();
          }

          $isDuplicateKey = $e instanceof PDOException
            && isset($e->errorInfo[1])
            && (int)$e->errorInfo[1] === 1062;
          if ($isDuplicateKey) {
            $existingReference = denzilFindBookingBySubmissionToken($pdo, $submissionToken, (int)$currentUser['id']);
            if ($existingReference) {
              $_SESSION['booking_success_message'] = 'Your booking request has already been received. Please avoid submitting it again. Reference: ' . htmlspecialchars($existingReference);
              header('Location: booking.php?service=' . urlencode($serviceSlug));
              exit();
            }
          }

          denzilMailLog('Booking submission failed: ' . $e->getMessage());
          $errorMessage = 'We could not save your booking right now. Please try again shortly.';
        }
      }
    }
  }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="container section">
  <div class="section-header">
    <span class="section-tag">Direct Scheduling</span>
    <h1 class="section-title">Book a Service</h1>
    <p class="section-desc">Select your multimedia service, date, and project specifications.</p>
  </div>

  <?php if ($successMessage): ?>
    <div style="max-width:640px;margin:0 auto 32px;background-color:rgba(16,185,129,0.15);border:1px solid var(--success);color:var(--success);padding:20px;border-radius:12px;text-align:center;">
      <h3 style="margin-bottom:8px;font-size:18px;">Booking Request Received</h3>
      <p style="font-size:13px;line-height:1.6;"><?php echo $successMessage; ?></p>
      <div style="margin-top:16px;">
        <a href="account.php" class="btn-primary" style="padding:8px 18px;font-size:11px;">View Client Portal</a>
      </div>
    </div>
  <?php endif; ?>

  <?php if ($errorMessage): ?>
    <div role="alert" style="max-width:640px;margin:0 auto 24px;background-color:rgba(239,68,68,0.15);border:1px solid var(--danger);color:var(--danger);padding:16px;border-radius:8px;text-align:center;">
      <?php echo htmlspecialchars($errorMessage); ?>
    </div>
  <?php endif; ?>

  <?php if (!$currentUser): ?>
    <div style="max-width:720px;margin:0 auto;background-color:var(--bg-card);border:1px solid var(--border);border-radius:12px;padding:32px;text-align:center;">
      <h2 style="font-size:20px;color:#fff;margin-bottom:10px;">Sign in to book your session</h2>
      <p style="color:var(--text-muted);font-size:14px;line-height:1.6;margin-bottom:20px;">You can explore our services and work without an account. Sign in or create a free client account when you are ready to request an appointment.</p>
      <a href="login.php?next=<?php echo urlencode('booking.php?service=' . $preselected); ?>" class="btn-primary" style="margin-right:8px;">Sign In</a>
      <a href="login.php?action=signup&amp;next=<?php echo urlencode('booking.php?service=' . $preselected); ?>" class="btn-secondary">Create Account</a>
    </div>
  <?php else: ?>
  <div style="max-width:720px;margin:0 auto;background-color:var(--bg-card);border:1px solid var(--border);border-radius:12px;padding:32px;">
    <form method="POST" data-booking-form>
      <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['booking_csrf']); ?>">
      <input type="hidden" name="submission_token" value="<?php echo htmlspecialchars($submissionToken); ?>">
      <!-- Service Selection -->
      <div class="form-group">
        <label class="form-label">Select Service</label>
        <select name="service_slug" id="service_select" class="form-control" required>
          <?php foreach ($services as $service): ?>
            <option value="<?php echo htmlspecialchars($service['slug']); ?>" data-price="<?php echo htmlspecialchars((string)$service['starting_price']); ?>" <?php echo $preselected === $service['slug'] ? 'selected' : ''; ?>>
              <?php echo htmlspecialchars($service['name'] . ' (Base: GHS ' . number_format($service['starting_price'], 2) . ')'); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label class="form-label">Duration & Coverage</label>
        <select name="duration_multiplier" id="duration_select" class="form-control">
          <option value="1" <?php echo $formDuration === '1' ? 'selected' : ''; ?>>Standard Session (Included base hours)</option>
          <option value="1.5" <?php echo $formDuration === '1.5' ? 'selected' : ''; ?>>Extended Session (1.5x coverage)</option>
          <option value="2" <?php echo $formDuration === '2' ? 'selected' : ''; ?>>Full Day Intensive (2x coverage)</option>
        </select>
      </div>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
        <div class="form-group">
          <label class="form-label">Preferred Date</label>
          <input type="date" name="booking_date" class="form-control" required min="<?php echo date('Y-m-d'); ?>" value="<?php echo htmlspecialchars($formBookingDate); ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Time Window</label>
          <select name="time_slot" class="form-control" required>
            <option value="Morning (9:00 AM - 1:00 PM)" <?php echo $formTimeSlot === 'Morning (9:00 AM - 1:00 PM)' ? 'selected' : ''; ?>>Morning (9:00 AM - 1:00 PM)</option>
            <option value="Afternoon (2:00 PM - 6:00 PM)" <?php echo $formTimeSlot === 'Afternoon (2:00 PM - 6:00 PM)' ? 'selected' : ''; ?>>Afternoon (2:00 PM - 6:00 PM)</option>
            <option value="Golden Hour / Sunset (4:00 PM - 7:00 PM)" <?php echo $formTimeSlot === 'Golden Hour / Sunset (4:00 PM - 7:00 PM)' ? 'selected' : ''; ?>>Sunset (4:00 PM - 7:00 PM)</option>
          </select>
        </div>
      </div>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
        <div class="form-group">
          <label class="form-label">Location / City</label>
          <input type="text" name="location" class="form-control" required placeholder="e.g. Ridge, Kumasi or Airport City, Accra">
        </div>
        <div class="form-group">
          <label class="form-label">Project / Event Type</label>
          <input type="text" name="event_type" class="form-control" required placeholder="e.g. Fashion Lookbook / Music Film / Ep Recording">
        </div>
      </div>

      <!-- Contact Details -->
      <div style="border-top:1px solid var(--border);margin-top:20px;padding-top:20px;">
        <h4 style="font-size:14px;font-weight:700;margin-bottom:8px;color:#fff;">Booking as <?php echo htmlspecialchars($currentUser['name']); ?></h4>
        <p style="font-size:13px;color:var(--text-muted);margin-bottom:16px;"><?php echo htmlspecialchars($currentUser['email'] . ' · ' . $currentUser['phone']); ?> · <a href="account.php" style="color:var(--accent);">Manage account</a></p>

        <div class="form-group">
          <label class="form-label">Project Notes & Creative Vision</label>
          <textarea name="notes" class="form-control" rows="3" placeholder="Briefly describe what you would like to achieve..."></textarea>
        </div>
      </div>

      <!-- Live Calculation Box -->
      <div style="background-color:var(--bg-surface);border:1px solid var(--border);border-radius:8px;padding:16px;display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;">
        <div>
          <span style="font-size:11px;color:var(--text-sub);text-transform:uppercase;font-weight:700;display:block;">Estimated Total GHS</span>
          <?php
          $initialPrice = 0;
          foreach ($services as $service) {
            if ($service['slug'] === $preselected) {
              $initialPrice = (float)$service['starting_price'];
              break;
            }
          }
          ?>
          <span id="total_price_display" style="font-size:18px;font-weight:800;color:var(--accent);">GHS <?php echo number_format($initialPrice, 2); ?></span>
          <input type="hidden" name="total_amount" id="total_amount_input" value="<?php echo htmlspecialchars((string)$initialPrice); ?>">
        </div>
        <button type="submit" name="submit_booking" class="btn-primary" style="padding:12px 15px;">Submit Booking</button>
      </div>
    </form>
  </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
