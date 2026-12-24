<?php
$pageTitle = 'Client Portal';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/email.php';
require_once __DIR__ . '/includes/booking_schedule.php';
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
$currentUser = $_SESSION['user'] ?? null;
if (!is_array($currentUser) || empty($currentUser['id'])) {
  header('Location: login.php?next=account.php');
  exit();
}
if ($currentUser['role'] === 'admin') {
  header('Location: admin.php');
  exit();
}

if (empty($_SESSION['account_settings_csrf'])) {
  $_SESSION['account_settings_csrf'] = bin2hex(random_bytes(32));
}

$accountActionMessage = '';
$accountActionType = '';
if (isset($_SESSION['account_settings_flash']) && is_array($_SESSION['account_settings_flash'])) {
  $accountActionMessage = $_SESSION['account_settings_flash']['message'] ?? '';
  $accountActionType = $_SESSION['account_settings_flash']['type'] ?? '';
  unset($_SESSION['account_settings_flash']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_account'])) {
  $accountActionType = 'error';
  $csrfToken = $_POST['csrf_token'] ?? '';
  $nameInput = $_POST['name'] ?? '';
  $emailInput = $_POST['email'] ?? '';
  $phoneInput = $_POST['phone'] ?? '';
  $name = is_string($nameInput) ? trim($nameInput) : '';
  $email = is_string($emailInput) ? trim($emailInput) : '';
  $phone = is_string($phoneInput) ? trim($phoneInput) : '';
  $password = $_POST['current_password'] ?? '';
  if (!is_string($password)) {
    $password = '';
  }

  if (!is_string($csrfToken) || !hash_equals($_SESSION['account_settings_csrf'], $csrfToken)) {
    $accountActionMessage = 'Your session expired. Refresh the page and try again.';
  } elseif ($name === '' || strlen($name) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150 || $phone === '' || strlen($phone) > 40) {
    $accountActionMessage = 'Enter a valid name, email address, and phone number.';
  } elseif (!$pdo) {
    $accountActionMessage = 'The database is unavailable. Your account was not updated.';
  } else {
    try {
      $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ? AND role = 'client' LIMIT 1");
      $stmt->execute([$currentUser['id']]);
      $passwordHash = $stmt->fetchColumn();

      if (!$passwordHash || !password_verify($password, $passwordHash)) {
        $accountActionMessage = 'Your current password is incorrect. Your account was not updated.';
      } else {
        $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, phone = ? WHERE id = ? AND role = 'client'");
        $stmt->execute([$name, $email, $phone, $currentUser['id']]);
        $_SESSION['user']['name'] = $name;
        $_SESSION['user']['email'] = $email;
        $_SESSION['user']['phone'] = $phone;
        $currentUser = $_SESSION['user'];
        $accountActionType = 'success';
        $accountActionMessage = 'Your account details were updated.';
      }
    } catch (PDOException $e) {
      error_log('Client account update failed: ' . $e->getMessage());
      $accountActionMessage = 'Your account details could not be saved. The email may already be in use.';
    }
  }

  $_SESSION['account_settings_flash'] = [
    'message' => $accountActionMessage,
    'type' => $accountActionType,
  ];
  header('Location: account.php');
  exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_account'])) {
  $accountActionType = 'error';
  $csrfToken = $_POST['csrf_token'] ?? '';
  $password = $_POST['current_password'] ?? '';
  if (!is_string($password)) {
    $password = '';
  }

  if (!is_string($csrfToken) || !hash_equals($_SESSION['account_settings_csrf'], $csrfToken)) {
    $accountActionMessage = 'Your session expired. Refresh the page and try again.';
  } elseif (!$pdo) {
    $accountActionMessage = 'The database is unavailable. Your account was not deleted.';
  } else {
    try {
      $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ? AND role = 'client' LIMIT 1");
      $stmt->execute([$currentUser['id']]);
      $passwordHash = $stmt->fetchColumn();

      if (!$passwordHash || !password_verify($password, $passwordHash)) {
        $accountActionMessage = 'Your current password is incorrect. Your account was not deleted.';
      } else {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('UPDATE bookings SET user_id = NULL WHERE user_id = ?');
        $stmt->execute([$currentUser['id']]);
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'client'");
        $stmt->execute([$currentUser['id']]);

        if ($stmt->rowCount() !== 1) {
          $pdo->rollBack();
          $accountActionMessage = 'Your account could not be deleted. Please try again.';
        } else {
          $pdo->commit();
          $_SESSION = [];
          if (ini_get('session.use_cookies')) {
            $cookie = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $cookie['path'], $cookie['domain'], $cookie['secure'], $cookie['httponly']);
          }
          session_destroy();
          header('Location: login.php?account_deleted=1');
          exit();
        }
      }
    } catch (PDOException $e) {
      if ($pdo->inTransaction()) {
        $pdo->rollBack();
      }
      error_log('Client account deletion failed: ' . $e->getMessage());
      $accountActionMessage = 'Your account could not be deleted right now. Please try again later.';
    }
  }

  $_SESSION['account_settings_flash'] = [
    'message' => $accountActionMessage,
    'type' => $accountActionType,
  ];
  header('Location: account.php');
  exit();
}

if (empty($_SESSION['account_booking_csrf'])) {
  $_SESSION['account_booking_csrf'] = bin2hex(random_bytes(32));
}

$bookingActionMessage = '';
$bookingActionType = '';
if (isset($_SESSION['account_booking_flash']) && is_array($_SESSION['account_booking_flash'])) {
  $bookingActionMessage = $_SESSION['account_booking_flash']['message'] ?? '';
  $bookingActionType = $_SESSION['account_booking_flash']['type'] ?? '';
  unset($_SESSION['account_booking_flash']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_booking'])) {
  $csrfToken = $_POST['csrf_token'] ?? '';
  $bookingId = filter_var($_POST['booking_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
  $bookingActionType = 'error';

  if (!is_string($csrfToken) || !hash_equals($_SESSION['account_booking_csrf'], $csrfToken)) {
    $bookingActionMessage = 'Your session expired. Refresh the page and try again. The booking was not canceled.';
  } elseif ($bookingId === false) {
    $bookingActionMessage = 'That booking could not be canceled. Refresh the page and try again.';
  } elseif (!$pdo) {
    $bookingActionMessage = 'The database is unavailable. The booking was not canceled.';
  } else {
    try {
      $pdo->beginTransaction();
      $stmt = $pdo->prepare("SELECT booking_ref, client_name, client_email, client_phone, service_name, package_name, booking_date, time_slot, location, event_type, total_amount, notes FROM bookings WHERE id = ? AND user_id = ? AND status = 'Pending' FOR UPDATE");
      $stmt->execute([$bookingId, $currentUser['id']]);
      $cancelledBooking = $stmt->fetch(PDO::FETCH_ASSOC);

      if (!$cancelledBooking) {
        $pdo->rollBack();
        $bookingActionMessage = 'This booking could not be canceled. It may not belong to you or may no longer be pending.';
      } else {
        $stmt = $pdo->prepare("UPDATE bookings SET status = 'Cancelled' WHERE id = ? AND user_id = ? AND status = 'Pending'");
        $stmt->execute([$bookingId, $currentUser['id']]);

        if ($stmt->rowCount() === 1) {
          $pdo->commit();
          $adminEmail = getenv('ADMIN_NOTIFICATION_EMAIL') ?: '';

          if (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
            denzilMailLog('Client-cancelled booking notification not sent: ADMIN_NOTIFICATION_EMAIL is missing or invalid for ' . $cancelledBooking['booking_ref']);
            $bookingActionType = 'warning';
            $bookingActionMessage = 'Your booking was canceled, but the admin notification email is not configured. Please contact Denzil Media.';
          } else {
            $template = denzilEmailTemplate(
              'Pending Booking Cancelled by Client',
              'A client cancelled the following pending booking. Its status is now Cancelled.',
              [
                'Booking reference' => $cancelledBooking['booking_ref'],
                'Client name' => $cancelledBooking['client_name'],
                'Client email' => $cancelledBooking['client_email'],
                'Client phone' => $cancelledBooking['client_phone'],
                'Service' => $cancelledBooking['service_name'],
                'Package' => $cancelledBooking['package_name'],
                'Booking date' => $cancelledBooking['booking_date'],
                'Time slot' => $cancelledBooking['time_slot'],
                'Event type' => $cancelledBooking['event_type'],
                'Location' => $cancelledBooking['location'],
                'Total amount' => 'GHS ' . number_format((float)$cancelledBooking['total_amount'], 2),
                'Booking notes' => $cancelledBooking['notes'] ?: 'None',
              ],
              'The booking record is retained with Cancelled status for administrative history.'
            );

            if (denzilSmtpSend($adminEmail, 'Denzil Media Administrator', 'Client cancelled booking ' . $cancelledBooking['booking_ref'], $template)) {
              $bookingActionType = 'success';
              $bookingActionMessage = 'Your booking was canceled and the administrator was notified.';
            } else {
              denzilMailLog('Admin notification failed for client-cancelled booking ' . $cancelledBooking['booking_ref']);
              $bookingActionType = 'warning';
              $bookingActionMessage = 'Your booking was canceled, but the admin notification could not be sent. Please contact Denzil Media.';
            }
          }
        } else {
          $pdo->rollBack();
          $bookingActionMessage = 'This booking could not be canceled. It may no longer be pending.';
        }
      }
    } catch (PDOException $e) {
      if ($pdo->inTransaction()) {
        $pdo->rollBack();
      }
      error_log('Client booking cancellation failed: ' . $e->getMessage());
      $bookingActionMessage = 'The booking could not be canceled right now. Please try again later.';
    }
  }

  $_SESSION['account_booking_flash'] = [
    'message' => $bookingActionMessage,
    'type' => $bookingActionType,
  ];
  header('Location: account.php');
  exit();
}

require_once __DIR__ . '/includes/header.php';

$bookings = [];
if ($pdo) {
    try {
    $stmt = $pdo->prepare("SELECT * FROM bookings WHERE user_id = ? ORDER BY id DESC LIMIT 10");
    $stmt->execute([$currentUser['id']]);
        $bookings = $stmt->fetchAll();
    } catch (\Exception $e) {
        $bookings = [];
    }
}
?>

<div class="container section">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:32px;">
    <div>
      <span class="section-tag">Client Dashboard</span>
      <h1 class="section-title" style="margin-bottom:4px;">My Bookings & Tickets</h1>
      <p class="section-desc">Welcome, <?php echo htmlspecialchars($currentUser['name']); ?>. Manage your scheduled sessions and event access.</p>
    </div>
    <!-- <a href="booking.php" class="btn-primary">New Booking</a> -->
  </div>

  <?php if ($accountActionMessage !== ''): ?>
    <div role="<?php echo $accountActionType === 'success' ? 'status' : 'alert'; ?>" style="padding:12px 16px;margin-bottom:20px;border:1px solid <?php echo $accountActionType === 'success' ? 'var(--success)' : 'var(--danger)'; ?>;border-radius:8px;color:<?php echo $accountActionType === 'success' ? 'var(--success)' : 'var(--danger)'; ?>;background:var(--bg-card);">
      <?php echo htmlspecialchars($accountActionMessage); ?>
    </div>
  <?php endif; ?>

  <div class="card" style="padding:24px;margin-bottom:32px;">
    <h2 style="font-size:18px;font-weight:700;color:#fff;margin-bottom:8px;">Account Details</h2>
    <p style="font-size:13px;color:var(--text-muted);margin-bottom:20px;">Update your contact details. Confirm your current password to save changes.</p>
    <form method="POST" style="max-width:560px;">
      <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['account_settings_csrf']); ?>">
      <div class="form-group">
        <label class="form-label" for="account-name">Full Name</label>
        <input id="account-name" type="text" name="name" class="form-control" maxlength="120" required autocomplete="name" value="<?php echo htmlspecialchars($currentUser['name']); ?>">
      </div>
      <div class="form-group">
        <label class="form-label" for="account-email">Email</label>
        <input id="account-email" type="email" name="email" class="form-control" maxlength="150" required autocomplete="email" value="<?php echo htmlspecialchars($currentUser['email']); ?>">
      </div>
      <div class="form-group">
        <label class="form-label" for="account-phone">Phone Number</label>
        <input id="account-phone" type="tel" name="phone" class="form-control" maxlength="40" required autocomplete="tel" value="<?php echo htmlspecialchars($currentUser['phone']); ?>">
      </div>
      <div class="form-group">
        <label class="form-label" for="account-current-password">Current Password</label>
        <input id="account-current-password" type="password" name="current_password" class="form-control" required autocomplete="current-password">
      </div>
      <button type="submit" name="update_account" value="1" class="btn-primary">Save Account Details</button>
    </form>

    <div style="border-top:1px solid var(--border);margin-top:24px;padding-top:20px;">
      <h3 style="font-size:15px;font-weight:700;color:#fff;margin-bottom:8px;">Delete Account</h3>
      <p style="font-size:13px;color:var(--text-muted);margin-bottom:16px;">Your account will be removed. Booking history will be retained but disconnected from your account.</p>
      <form method="POST" onsubmit="return confirm('Permanently delete your account? This cannot be undone.');" style="max-width:560px;">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['account_settings_csrf']); ?>">
        <div class="form-group">
          <label class="form-label" for="delete-current-password">Current Password</label>
          <input id="delete-current-password" type="password" name="current_password" class="form-control" required autocomplete="current-password">
        </div>
        <button type="submit" name="delete_account" value="1" style="background:transparent;color:var(--danger);border:1px solid var(--danger);border-radius:6px;padding:10px 14px;font-weight:600;cursor:pointer;">Delete My Account</button>
      </form>
    </div>
  </div>

  <?php if ($bookingActionMessage !== ''): ?>
    <div role="<?php echo $bookingActionType === 'error' ? 'alert' : 'status'; ?>" style="padding:12px 16px;margin-bottom:20px;border:1px solid <?php echo $bookingActionType === 'success' ? 'var(--success)' : ($bookingActionType === 'warning' ? 'var(--accent)' : 'var(--danger)'); ?>;border-radius:8px;color:<?php echo $bookingActionType === 'success' ? 'var(--success)' : ($bookingActionType === 'warning' ? 'var(--accent)' : 'var(--danger)'); ?>;background:var(--bg-card);">
      <?php echo htmlspecialchars($bookingActionMessage); ?>
    </div>
  <?php endif; ?>

  <div class="card" style="padding:24px;margin-bottom:32px;">
    <h3 style="font-size:16px;font-weight:700;color:#fff;margin-bottom:16px;">Scheduled Productions</h3>

    <div style="overflow-x:auto;">
      <table class="data-table">
        <thead>
          <tr>
            <th>Reference</th>
            <th>Service</th>
            <th>Date</th>
            <th>Location</th>
            <th>Total (GH₵)</th>
            <th>Status</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($bookings)): ?>
            <tr><td colspan="7" style="text-align:center;color:var(--text-muted);padding:24px;">No bookings yet. Your confirmed requests will appear here.</td></tr>
          <?php endif; ?>
          <?php foreach ($bookings as $b): ?>
            <tr>
              <td><strong style="color:var(--accent);"><?php echo htmlspecialchars($b['booking_ref']); ?></strong></td>
              <td><?php echo htmlspecialchars($b['service_name']); ?></td>
              <td><?php echo htmlspecialchars($b['booking_date'] . ' • ' . $b['time_slot']); ?></td>
              <td><?php echo htmlspecialchars($b['location']); ?></td>
              <td><strong>GH₵ <?php echo number_format((float)$b['total_amount'], 2); ?></strong></td>
              <td>
                <span class="badge <?php echo htmlspecialchars(denzilBookingStatusBadgeClass((string)($b['status'] ?? ''))); ?>">
                  <?php echo htmlspecialchars($b['status']); ?>
                </span>
              </td>
              <td>
                <?php if ($b['status'] === 'Pending'): ?>
                  <form method="POST" onsubmit="return confirm('Cancel this pending booking?');">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['account_booking_csrf']); ?>">
                    <input type="hidden" name="booking_id" value="<?php echo (int)$b['id']; ?>">
                    <button type="submit" name="cancel_booking" value="1" style="background:transparent;color:var(--danger);border:1px solid var(--danger);border-radius:6px;padding:6px 10px;font-weight:600;cursor:pointer;white-space:nowrap;">Cancel booking</button>
                  </form>
                <?php else: ?>
                  <span style="color:var(--text-muted);">—</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Email Preferences -->
  <div class="card" style="padding:24px;">
    <h3 style="font-size:16px;font-weight:700;color:#fff;margin-bottom:12px;">Communication & Notifications</h3>
    <p style="font-size:13px;color:var(--text-muted);margin-bottom:16px;">
      Manage the updates you receive from Denzil Media.
    </p>
    <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(220px, 1fr));gap:16px;">
      <label style="display:flex;align-items:center;gap:8px;font-size:13px;color:#fff;">
        <input type="checkbox" checked style="accent-color:var(--accent);"> Booking schedule confirmations
      </label>
      <label style="display:flex;align-items:center;gap:8px;font-size:13px;color:#fff;">
        <input type="checkbox" checked style="accent-color:var(--accent);"> Masterclasses & event announcements
      </label>
      <label style="display:flex;align-items:center;gap:8px;font-size:13px;color:#fff;">
        <input type="checkbox" checked style="accent-color:var(--accent);"> Seasonal discounts & promo codes
      </label>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
