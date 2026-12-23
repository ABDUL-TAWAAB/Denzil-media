<?php
// Temporary SMTP test page. Delete this file after testing.

$remoteAddress = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($remoteAddress, ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('This test page is available only from this computer.');
}

$requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($requestMethod, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    http_response_code(405);
    exit('Method not allowed.');
}

require_once __DIR__ . '/includes/email.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$message = '';
$messageType = '';

if ($requestMethod === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? '';
    $sessionToken = $_SESSION['test_email_csrf'] ?? '';

    if (!is_string($submittedToken) || !is_string($sessionToken) || $sessionToken === '' || !hash_equals($sessionToken, $submittedToken)) {
        http_response_code(400);
        $message = 'The request could not be verified. Reload the page and try again.';
        $messageType = 'error';
    } else {
        unset($_SESSION['test_email_csrf']);
        $adminEmail = getenv('ADMIN_NOTIFICATION_EMAIL') ?: '';

        if (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
            denzilMailLog('SMTP test email not sent: ADMIN_NOTIFICATION_EMAIL is missing or invalid.');
            $message = 'Test email was not sent. Check the admin email setting and logs/mail.log.';
            $messageType = 'error';
        } else {
            $template = denzilEmailTemplate(
                'SMTP Test',
                'This is a test message confirming that Denzil Media can send email through its configured SMTP service.',
                [],
                'You can delete the temporary test_email.php file now.'
            );

            if (denzilSmtpSend($adminEmail, 'Denzil Media Administrator', 'Denzil Media SMTP test', $template)) {
                $message = 'Success: the SMTP test email was accepted for delivery to the configured admin address.';
                $messageType = 'success';
                denzilMailLog('SMTP test email sent successfully.');
            } else {
                $message = 'Failure: the SMTP test email could not be sent. Check logs/mail.log for technical details.';
                $messageType = 'error';
                denzilMailLog('SMTP test email failed. Check the preceding SMTP transport log entry for details.');
            }
        }
    }
}

if (empty($_SESSION['test_email_csrf'])) {
    $_SESSION['test_email_csrf'] = bin2hex(random_bytes(32));
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Denzil Media SMTP Test</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 3rem auto; max-width: 38rem; padding: 0 1rem; color: #1f2937; }
        button { background: #111827; border: 0; border-radius: 4px; color: #fff; cursor: pointer; padding: .75rem 1rem; }
        .message { border-radius: 4px; margin: 1rem 0; padding: .75rem; }
        .success { background: #dcfce7; color: #166534; }
        .error { background: #fee2e2; color: #991b1b; }
    </style>
</head>
<body>
    <h1>Denzil Media SMTP Test</h1>
    <p>This sends one test message to the address configured in <code>ADMIN_NOTIFICATION_EMAIL</code>. It does not create or change any booking.</p>
    <?php if ($message !== ''): ?>
        <p class="message <?= htmlspecialchars($messageType, ENT_QUOTES, 'UTF-8') ?>" role="status"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['test_email_csrf'], ENT_QUOTES, 'UTF-8') ?>">
        <button type="submit">Send test email</button>
    </form>
</body>
</html>
