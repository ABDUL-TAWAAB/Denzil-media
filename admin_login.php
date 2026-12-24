<?php
$pageTitle = 'Administrator Sign In';
require_once __DIR__ . '/config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!empty($_SESSION['user']['id'])) {
    header('Location: ' . (($_SESSION['user']['role'] ?? '') === 'admin' ? 'admin.php' : 'account.php'));
    exit();
}

if (empty($_SESSION['admin_login_csrf'])) {
    $_SESSION['admin_login_csrf'] = bin2hex(random_bytes(32));
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!is_string($csrfToken) || !hash_equals($_SESSION['admin_login_csrf'], $csrfToken)) {
        $error = 'This sign-in form expired. Reload the page and try again.';
    } elseif (!$pdo) {
        $error = 'Account access is temporarily unavailable. Please try again.';
    } else {
        $emailInput = $_POST['email'] ?? '';
        $email = is_string($emailInput) ? trim($emailInput) : '';
        $password = $_POST['password'] ?? '';
        if (!is_string($password)) {
            $password = '';
        }

        try {
            $stmt = $pdo->prepare("SELECT id, name, email, phone, password_hash, role FROM users WHERE email = ? AND role = 'admin' LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($password, $user['password_hash'])) {
                $error = 'Email or password is incorrect.';
            } else {
                session_regenerate_id(true);
                unset($user['password_hash']);
                $_SESSION['user'] = $user;
                unset($_SESSION['admin_login_csrf']);
                header('Location: admin.php');
                exit();
            }
        } catch (PDOException $e) {
            $error = 'Account access is temporarily unavailable. Please try again.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="container section">
  <div style="max-width:440px;margin:0 auto;background-color:var(--bg-card);border:1px solid var(--border);border-radius:12px;padding:32px;">
    <h1 style="font-size:24px;font-weight:800;color:#fff;margin-bottom:8px;text-align:center;">Administrator Sign In</h1>
    <p style="font-size:13px;color:var(--text-muted);margin-bottom:24px;text-align:center;">Sign in to manage Denzil Media.</p>

    <?php if ($error): ?>
      <div role="alert" style="background:rgba(239,68,68,0.15);border:1px solid var(--danger);color:var(--danger);padding:10px;border-radius:6px;font-size:12px;margin-bottom:16px;">
        <?php echo htmlspecialchars($error); ?>
      </div>
    <?php endif; ?>

    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['admin_login_csrf']); ?>">
      <div class="form-group">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" required autocomplete="username" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Password</label>
        <input type="password" name="password" class="form-control" required autocomplete="current-password">
      </div>
      <button type="submit" class="btn-primary" style="width:100%;margin-top:12px;">Admin Sign In</button>
    </form>

    <p style="font-size:12px;color:var(--text-muted);margin-top:20px;text-align:center;">Not an admin? <a href="login.php" style="color:var(--accent);">Client sign in</a></p>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
