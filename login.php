<?php
$pageTitle = 'Sign In or Create Account';
require_once __DIR__ . '/config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$action = ($_GET['action'] ?? $_POST['action'] ?? 'signin') === 'signup' ? 'signup' : 'signin';
$next = $_GET['next'] ?? $_POST['next'] ?? 'account.php';
if (!preg_match('/^(account\.php|booking\.php(?:\?service=srv-(?:photo|video|podcast))?)$/', $next)) {
  $next = 'account.php';
}
$error = '';
$success = '';

if (!empty($_SESSION['user']['id'])) {
  header('Location: ' . (($_SESSION['user']['role'] ?? '') === 'admin' ? 'admin.php' : 'account.php'));
  exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    $email = trim($_POST['email'] ?? '');
  $password = $_POST['password'] ?? '';

  try {
    if ($action === 'signup') {
      $name = trim($_POST['name'] ?? '');
      $phone = trim($_POST['phone'] ?? '');
      if ($name === '' || $phone === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
        $error = 'Enter your name, a valid email, phone number, and a password of at least 8 characters.';
      } else {
        $stmt = $pdo->prepare('INSERT INTO users (name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, \'client\')');
        $stmt->execute([$name, $email, $phone, password_hash($password, PASSWORD_DEFAULT)]);
        $userId = (int)$pdo->lastInsertId();
        $user = ['id' => $userId, 'name' => $name, 'email' => $email, 'phone' => $phone, 'role' => 'client'];
      }
        } else {
      $stmt = $pdo->prepare('SELECT id, name, email, phone, password_hash, role FROM users WHERE email = ? LIMIT 1');
      $stmt->execute([$email]);
      $user = $stmt->fetch();
      if (!$user || !password_verify($password, $user['password_hash'])) {
        $error = 'Email or password is incorrect.';
      } elseif ($user['role'] !== 'client') {
        unset($user);
        $error = 'Administrators must use the admin sign-in page below.';
      }
    }

    if (isset($user) && !$error) {
      session_regenerate_id(true);
      unset($user['password_hash']);
      $_SESSION['user'] = $user;
      header('Location: ' . $next);
      exit();
    }
  } catch (PDOException $e) {
    $error = $action === 'signup'
      ? 'An account with that email may already exist. Please sign in or use another email.'
      : 'Account access is temporarily unavailable. Please try again.';
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $error = 'Account access is temporarily unavailable. Please try again.';
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="container section">
  <div style="max-width:440px;margin:0 auto;background-color:var(--bg-card);border:1px solid var(--border);border-radius:12px;padding:32px;">
  <h1 style="font-size:24px;font-weight:800;color:#fff;margin-bottom:8px;text-align:center;"><?php echo $action === 'signup' ? 'Create Your Account' : 'Sign In'; ?></h1>
  <p style="font-size:13px;color:var(--text-muted);margin-bottom:24px;text-align:center;">Access your bookings and manage your client details.</p>

    <?php if ($action === 'signin' && isset($_GET['account_deleted'])): ?>
      <div role="status" style="background:rgba(16,185,129,0.12);border:1px solid var(--success);color:var(--success);padding:10px;border-radius:6px;font-size:12px;margin-bottom:16px;">
        Your account was deleted. Your booking history has been retained.
      </div>
    <?php endif; ?>

    <?php if ($error): ?>
      <div style="background:rgba(239,68,68,0.15);border:1px solid var(--danger);color:var(--danger);padding:10px;border-radius:6px;font-size:12px;margin-bottom:16px;">
        <?php echo $error; ?>
      </div>
    <?php endif; ?>

    <form method="POST">
      <input type="hidden" name="action" value="<?php echo htmlspecialchars($action); ?>">
      <input type="hidden" name="next" value="<?php echo htmlspecialchars($next); ?>">
      <?php if ($action === 'signup'): ?>
      <div class="form-group">
        <label class="form-label">Full Name</label>
        <input type="text" name="name" class="form-control" required autocomplete="name" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Phone Number</label>
        <input type="tel" name="phone" class="form-control" required autocomplete="tel" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
      </div>
      <?php endif; ?>
      <div class="form-group">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" required autocomplete="email" placeholder="you@example.com" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
      </div>

      <div class="form-group">
        <label class="form-label">Password<?php echo $action === 'signup' ? ' (at least 8 characters)' : ''; ?></label>
        <input type="password" name="password" class="form-control" required minlength="<?php echo $action === 'signup' ? '8' : '1'; ?>" autocomplete="<?php echo $action === 'signup' ? 'new-password' : 'current-password'; ?>">
      </div>

      <button type="submit" class="btn-primary" style="width:100%;margin-top:12px;"><?php echo $action === 'signup' ? 'Create Account' : 'Sign In'; ?></button>
    </form>
    <p style="font-size:13px;color:var(--text-muted);margin-top:20px;text-align:center;">
      <?php if ($action === 'signup'): ?>Already have an account? <a href="login.php?next=<?php echo urlencode($next); ?>" style="color:var(--accent);">Sign in</a>
      <?php else: ?>New to Denzil Media? <a href="login.php?action=signup&amp;next=<?php echo urlencode($next); ?>" style="color:var(--accent);">Create an account</a><?php endif; ?>
    </p>
    <?php if ($action === 'signin'): ?>
      <p style="font-size:12px;color:var(--text-muted);margin-top:10px;text-align:center;">Are you an admin? <a href="admin_login.php" style="color:var(--accent);">Log in</a></p>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
