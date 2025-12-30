<?php
require_once __DIR__ . '/config.php';
$page_title = "Sign up — " . APP_NAME;
require_once __DIR__ . '/partials/header.php';
require_once __DIR__ . '/lib/db.php';

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim($_POST['full_name'] ?? '');
    $email = trim(strtolower($_POST['email'] ?? ''));
    $pass = $_POST['password'] ?? '';
    $pass2 = $_POST['password2'] ?? '';

    if ($name === '' || $email === '' || $pass === '') $err = 'Please fill all fields.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err = 'Invalid email.';
    elseif ($pass !== $pass2) $err = 'Passwords do not match.';
    elseif (strlen($pass) < 8) $err = 'Password must be at least 8 characters.';
    else {
        $stmt = db()->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) $err = 'Email already registered.';
        else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $ins = db()->prepare("INSERT INTO users (email, password_hash, full_name, role, created_at) VALUES (?,?,?,?,?)");
            $ins->execute([$email, $hash, $name, 'student', now_utc()]);
            $uid = (int)db()->lastInsertId();
            login_user($uid);
            redirect('/dashboard.php');
        }
    }
}
?>
<div class="section">
  <div class="container" style="max-width: 740px;">
    <div class="card pad">
      <div class="kicker">Account</div>
      <h1 class="h2">Create your account</h1>
      <p class="muted">Start learning today. Your progress will be saved.</p>

      <?php if ($err): ?>
        <div class="notice" style="border-color: rgba(251,113,133,.35); background: rgba(251,113,133,.08);"><?php echo e($err); ?></div>
      <?php endif; ?>

      <form method="post" style="margin-top:14px;">
        <input type="hidden" name="csrf" value="<?php echo e(csrf_token()); ?>">
        <div class="form-row">
          <div>
            <label class="small">Full name</label>
            <input class="input" name="full_name" placeholder="Your name" required>
          </div>
          <div>
            <label class="small">Email</label>
            <input class="input" name="email" type="email" placeholder="you@example.com" required>
          </div>
        </div>

        <div class="form-row" style="margin-top:12px;">
          <div>
            <label class="small">Password</label>
            <input class="input" name="password" type="password" placeholder="At least 8 characters" required>
          </div>
          <div>
            <label class="small">Confirm</label>
            <input class="input" name="password2" type="password" required>
          </div>
        </div>

        <div class="form-actions">
          <a class="small" href="<?php echo e($BASE); ?>/login.php">Already have an account?</a>
          <div style="display:flex; gap:10px;">
            <a class="btn secondary" href="<?php echo e($BASE); ?>/index.php">Cancel</a>
            <button class="btn" type="submit">Create account →</button>
          </div>
        </div>
      </form>

      <div class="small" style="margin-top:12px;">By creating an account you agree to the <a href="<?php echo e($BASE); ?>/terms.php" style="text-decoration:underline;">Terms</a>.</div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/partials/footer.php'; ?>
