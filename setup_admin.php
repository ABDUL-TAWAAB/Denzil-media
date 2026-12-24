<?php
$pageTitle = 'Set Up Administrator';
require_once __DIR__ . '/config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$error = '';
$adminExists = false;
$setupComplete = false;

if (!$pdo) {
    $error = 'The database is unavailable. Start MySQL and try again.';
} else {
    try {
        $adminExists = (bool)$pdo->query("SELECT 1 FROM users WHERE role = 'admin' LIMIT 1")->fetchColumn();
    } catch (PDOException $e) {
        $error = 'The users table is unavailable. Import database.sql and try again.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$error && !$adminExists) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $passwordConfirmation = $_POST['password_confirmation'] ?? '';

    if (!hash_equals($_SESSION['admin_setup_csrf'] ?? '', $_POST['csrf_token'] ?? '')) {
        $error = 'This setup form expired. Reload the page and try again.';
    } elseif ($name === '' || strlen($name) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150 || $phone === '' || strlen($phone) > 40) {
        $error = 'Enter a valid name, email address, and phone number.';
    } elseif (strlen($password) < 12) {
        $error = 'Choose a password with at least 12 characters.';
    } elseif ($password !== $passwordConfirmation) {
        $error = 'The password confirmation does not match.';
    } else {
        $lockAcquired = false;
        try {
            $lockAcquired = (int)$pdo->query("SELECT GET_LOCK('denzil_media_admin_setup', 5)")->fetchColumn() === 1;
            if (!$lockAcquired) {
                $error = 'Administrator setup is busy. Please try again.';
            } elseif ($pdo->query("SELECT 1 FROM users WHERE role = 'admin' LIMIT 1")->fetchColumn()) {
                $adminExists = true;
            } else {
                $stmt = $pdo->prepare("INSERT INTO users (name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, 'admin')");
                $stmt->execute([$name, $email, $phone, password_hash($password, PASSWORD_DEFAULT)]);
                $userId = (int)$pdo->lastInsertId();

                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id' => $userId,
                    'name' => $name,
                    'email' => $email,
                    'phone' => $phone,
                    'role' => 'admin'
                ];
                unset($_SESSION['admin_setup_csrf']);
                header('Location: admin.php');
                exit();
            }
        } catch (PDOException $e) {
            $error = 'The administrator account could not be created. The email may already be in use.';
        } finally {
            if ($lockAcquired) {
                $pdo->query("SELECT RELEASE_LOCK('denzil_media_admin_setup')");
            }
        }
    }
}

if (!$adminExists && empty($_SESSION['admin_setup_csrf'])) {
    $_SESSION['admin_setup_csrf'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="container section">
  <div style="max-width:520px;margin:0 auto;background-color:var(--bg-card);border:1px solid var(--border);border-radius:12px;padding:32px;">
    <h1 style="font-size:24px;font-weight:800;color:#fff;margin-bottom:8px;text-align:center;">Administrator Setup</h1>
    <?php if ($adminExists): ?>
      <p style="font-size:14px;color:var(--text-muted);line-height:1.6;text-align:center;">An administrator account already exists. Setup is disabled. <a href="admin_login.php" style="color:var(--accent);">Sign in</a>.</p>
    <?php else: ?>
      <p style="font-size:13px;color:var(--text-muted);margin-bottom:24px;text-align:center;">Create the first administrator account for Denzil Media.</p>

      <?php if ($error): ?>
        <div role="alert" style="background:rgba(239,68,68,0.15);border:1px solid var(--danger);color:var(--danger);padding:10px;border-radius:6px;font-size:12px;margin-bottom:16px;">
          <?php echo htmlspecialchars($error); ?>
        </div>
      <?php endif; ?>

      <form method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['admin_setup_csrf']); ?>">
        <div class="form-group">
          <label class="form-label">Administrator Name</label>
          <input type="text" name="name" class="form-control" maxlength="120" required autocomplete="name" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Email Address</label>
          <input type="email" name="email" class="form-control" maxlength="150" required autocomplete="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Phone Number</label>
          <input type="tel" name="phone" class="form-control" maxlength="40" required autocomplete="tel" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Password (at least 12 characters)</label>
          <input type="password" name="password" class="form-control" minlength="12" required autocomplete="new-password">
        </div>
        <div class="form-group">
          <label class="form-label">Confirm Password</label>
          <input type="password" name="password_confirmation" class="form-control" minlength="12" required autocomplete="new-password">
        </div>
        <button type="submit" class="btn-primary" style="width:100%;margin-top:12px;">Create Admin Account</button>
      </form>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>