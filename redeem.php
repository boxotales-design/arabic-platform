<?php
require_once __DIR__ . '/config.php';
$page_title = "Redeem — " . APP_NAME;
require_once __DIR__ . '/partials/header.php';
require_once __DIR__ . '/lib/db.php';

$u = require_login();
$uid = (int)$u['id'];
$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $code = strtoupper(trim($_POST['code'] ?? ''));
    if ($code === '') $err = 'Enter a code.';
    else {
        $stmt = db()->prepare("SELECT * FROM membership_codes WHERE code = ?");
        $stmt->execute([$code]);
        $row = $stmt->fetch();
        if (!$row) $err = 'Invalid code.';
        else {
            if (!empty($row['expires_at']) && strtotime($row['expires_at']) < time()) $err = 'This code has expired.';
            elseif ((int)$row['uses'] >= (int)$row['max_uses']) $err = 'This code has already been used.';
            else {
                $days = max(1, (int)$row['duration_days']);
                $until = gmdate('Y-m-d H:i:s', time() + $days*86400);

                db()->prepare("UPDATE users SET membership_active=1, membership_until=? WHERE id=?")->execute([$until, $uid]);
                db()->prepare("UPDATE membership_codes SET uses = uses + 1 WHERE id=?")->execute([(int)$row['id']]);

                $msg = "Membership activated for {$days} days.";
                $u = current_user();
            }
        }
    }
}
?>
<div class="section">
  <div class="container" style="max-width: 780px;">
    <div class="card pad">
      <div class="kicker">Membership</div>
      <h1 class="h2">Redeem a code</h1>
      <p class="muted">If you purchased membership manually, enter your code here.</p>

      <?php if ($msg): ?><div class="notice" style="border-color: rgba(52,211,153,.35); background: rgba(52,211,153,.08);"><?php echo e($msg); ?></div><?php endif; ?>
      <?php if ($err): ?><div class="notice" style="border-color: rgba(251,113,133,.35); background: rgba(251,113,133,.08);"><?php echo e($err); ?></div><?php endif; ?>

      <form method="post" style="margin-top:14px;">
        <input type="hidden" name="csrf" value="<?php echo e(csrf_token()); ?>">
        <label class="small">Membership code</label>
        <input class="input" name="code" placeholder="E.g. LAISS-ABCD-1234" style="text-transform:uppercase;" required>
        <div style="display:flex; gap:10px; margin-top:12px;">
          <a class="btn secondary" href="<?php echo e($BASE); ?>/dashboard.php">Back</a>
          <button class="btn" type="submit">Redeem →</button>
        </div>
      </form>

      <div class="divider"></div>
      <div class="small"><b>Admin note:</b> Admin can create codes in the Admin panel.</div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/partials/footer.php'; ?>
