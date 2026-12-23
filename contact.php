<?php
$pageTitle = 'Contact & Inquiries';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/email.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['contact_csrf'])) {
    $_SESSION['contact_csrf'] = bin2hex(random_bytes(32));
}

$formValues = [
    'name' => '',
    'email' => '',
    'phone' => '',
    'subject' => '',
    'message' => '',
];
$errorMessage = '';
$flash = $_SESSION['contact_flash'] ?? null;
unset($_SESSION['contact_flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_inquiry'])) {
    foreach (array_keys($formValues) as $field) {
        $postedValue = $_POST[$field] ?? '';
        $formValues[$field] = is_string($postedValue) ? trim($postedValue) : '';
    }

    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!is_string($csrfToken) || !hash_equals($_SESSION['contact_csrf'], $csrfToken)) {
        $errorMessage = 'This form expired. Refresh the page and try again.';
    } elseif (
        $formValues['name'] === ''
        || strlen($formValues['name']) > 120
        || !filter_var($formValues['email'], FILTER_VALIDATE_EMAIL)
        || strlen($formValues['email']) > 150
        || strlen($formValues['phone']) > 40
        || $formValues['subject'] === ''
        || strlen($formValues['subject']) > 200
        || $formValues['message'] === ''
        || strlen($formValues['message']) > 5000
    ) {
        $errorMessage = 'Please check the required fields and their length, then try again.';
    } elseif (!$pdo) {
        $errorMessage = 'We could not save your message right now. Please try again later.';
    } else {
        try {
            $stmt = $pdo->prepare('INSERT INTO inquiries (name, email, phone, subject, message) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([
                $formValues['name'],
                $formValues['email'],
                $formValues['phone'] ?: null,
                $formValues['subject'],
                $formValues['message'],
            ]);
            $inquiryId = (int)$pdo->lastInsertId();

            $adminEmail = getenv('ADMIN_NOTIFICATION_EMAIL') ?: '';
            $notificationSent = false;
            if (filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
                $template = denzilEmailTemplate(
                    'New Website Contact Inquiry',
                    'A visitor sent a message through the Denzil Media contact page.',
                    [
                        'Name' => $formValues['name'],
                        'Email' => $formValues['email'],
                        'Phone' => $formValues['phone'] ?: 'Not provided',
                        'Subject' => $formValues['subject'],
                        'Message' => $formValues['message'],
                    ],
                    'Inquiry ID: ' . $inquiryId
                );
                $notificationSent = denzilSmtpSend(
                    $adminEmail,
                    'Denzil Media Administrator',
                    'New website contact inquiry',
                    $template,
                    $formValues['email']
                );
            } else {
                denzilMailLog('Contact inquiry notification skipped: ADMIN_NOTIFICATION_EMAIL is missing or invalid for inquiry ' . $inquiryId);
            }

            if ($notificationSent) {
                $_SESSION['contact_flash'] = [
                    'type' => 'success',
                    'message' => 'Thank you! Your message has been sent. We will get back to you within 24 hours.',
                ];
            } else {
                denzilMailLog('Admin email notification was not sent for contact inquiry ' . $inquiryId);
                $_SESSION['contact_flash'] = [
                    'type' => 'warning',
                    'message' => 'Your message was saved, but we could not notify the team by email. Please contact us by phone if your inquiry is urgent.',
                ];
            }

            header('Location: contact.php');
            exit();
        } catch (PDOException $e) {
            denzilMailLog('Contact inquiry could not be saved: ' . $e->getMessage());
            $errorMessage = 'We could not save your message right now. Please try again later.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="container section">
  <div class="section-header">
    <span class="section-tag">Direct Line</span>
    <h1 class="section-title">Contact Denzil Media</h1>
    <p class="section-desc">Have a question or custom production inquiry? Send us a direct message.</p>
  </div>

  <div style="max-width:680px;margin:0 auto;background-color:var(--bg-card);border:1px solid var(--border);border-radius:12px;padding:32px;">
    <?php if (is_array($flash)): ?>
      <?php $flashIsSuccess = ($flash['type'] ?? '') === 'success'; ?>
      <div style="background-color:<?php echo $flashIsSuccess ? 'rgba(16,185,129,0.15)' : 'rgba(250,204,21,0.15)'; ?>;border:1px solid <?php echo $flashIsSuccess ? 'var(--success)' : 'var(--accent)'; ?>;color:<?php echo $flashIsSuccess ? 'var(--success)' : 'var(--accent)'; ?>;padding:16px;border-radius:8px;margin-bottom:24px;text-align:center;">
        <?php echo htmlspecialchars((string)($flash['message'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
      </div>
    <?php endif; ?>

    <?php if ($errorMessage !== ''): ?>
      <div role="alert" style="background-color:rgba(239,68,68,0.12);border:1px solid var(--danger);color:var(--danger);padding:16px;border-radius:8px;margin-bottom:24px;text-align:center;">
        <?php echo htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8'); ?>
      </div>
    <?php endif; ?>

    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['contact_csrf'], ENT_QUOTES, 'UTF-8'); ?>">
      <div class="form-group">
        <label class="form-label" for="contact-name">Your Name</label>
        <input id="contact-name" type="text" name="name" class="form-control" required maxlength="120" placeholder="Kofi Mensah" value="<?php echo htmlspecialchars($formValues['name'], ENT_QUOTES, 'UTF-8'); ?>">
      </div>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
        <div class="form-group">
          <label class="form-label" for="contact-email">Email Address</label>
          <input id="contact-email" type="email" name="email" class="form-control" required maxlength="150" placeholder="kofi@example.com" value="<?php echo htmlspecialchars($formValues['email'], ENT_QUOTES, 'UTF-8'); ?>">
        </div>
        <div class="form-group">
          <label class="form-label" for="contact-phone">Phone</label>
          <input id="contact-phone" type="tel" name="phone" class="form-control" maxlength="40" placeholder="+233 24 123 4567" value="<?php echo htmlspecialchars($formValues['phone'], ENT_QUOTES, 'UTF-8'); ?>">
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="contact-subject">Subject</label>
        <input id="contact-subject" type="text" name="subject" class="form-control" required maxlength="200" placeholder="e.g. Commercial Shoot in Accra" value="<?php echo htmlspecialchars($formValues['subject'], ENT_QUOTES, 'UTF-8'); ?>">
      </div>

      <div class="form-group">
        <label class="form-label" for="contact-message">Message</label>
        <textarea id="contact-message" name="message" rows="4" class="form-control" required maxlength="5000" placeholder="Tell us about your project..."><?php echo htmlspecialchars($formValues['message'], ENT_QUOTES, 'UTF-8'); ?></textarea>
      </div>

      <button type="submit" name="send_inquiry" class="btn-primary" style="width:100%;">Send Message</button>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
