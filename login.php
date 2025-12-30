<?php
require_once __DIR__ . '/config.php';
$page_title = "Log in — " . APP_NAME;
require_once __DIR__ . '/partials/header.php';
require_once __DIR__ . '/lib/db.php';

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = trim(strtolower($_POST['email'] ?? ''));
    $pass = $_POST['password'] ?? '';

    $stmt = db()->prepare("SELECT id, password_hash FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $row = $stmt->fetch();
    if (!$row || !password_verify($pass, $row['password_hash'])) {
        $err = 'Invalid email or password.';
    } else {
        login_user((int)$row['id']);
        redirect('/dashboard.php');
    }
}
?>
<div class="section">
  <div class="container" style="max-width: 740px;">
    <div class="card pad">
      <div class="kicker">Account</div>
      <h1 class="h2">Log in</h1>
      <p class="muted">Welcome back.</p>

      <?php if ($err): ?>
        <div class="notice" style="border-color: rgba(251,113,133,.35); background: rgba(251,113,133,.08);"><?php echo e($err); ?></div>
      <?php endif; ?>

      <form method="post" style="margin-top:14px;">
        <input type="hidden" name="csrf" value="<?php echo e(csrf_token()); ?>">
        <div>
          <label class="small">Email</label>
          <input class="input" name="email" type="email" placeholder="you@example.com" required>
        </div>
        <div style="margin-top:12px;">
          <label class="small">Password</label>
          <input class="input" name="password" type="password" required>
        </div>

        <div class="form-actions">
          <a class="small" href="<?php echo e($BASE); ?>/redeem.php">Have a membership code?</a>
          <div style="display:flex; gap:10px;">
            <a class="btn secondary" href="<?php echo e($BASE); ?>/index.php">Cancel</a>
            <button class="btn" type="submit">Log in →</button>
          </div>
        </div>
      </form>

      <div class="small" style="margin-top:12px;">No account? <a href="<?php echo e($BASE); ?>/signup.php" style="text-decoration:underline;">Create one</a>.</div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/partials/footer.php'; ?>
