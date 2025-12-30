<?php
require_once __DIR__ . '/config.php';
$page_title = "Home — " . APP_NAME;
require_once __DIR__ . '/partials/header.php';
?>
<div class="hero">
  <div class="container">
    <div class="hero-grid">
      <div class="card pad">
        <span class="pill">Arabic & Islamic studies · structured lessons</span>
        <h1 class="h1">Learn Arabic with a clear, guided path.</h1>
        <p class="sub">Short lessons. Clear goals. Practice that sticks. Start free — then unlock members-only Islamic studies when you're ready.</p>

        <div class="hero-actions">
          <a class="btn" href="<?php echo e($BASE); ?>/start.php?slug=arabic-foundations">Start free course →</a>
          <a class="btn secondary" href="<?php echo e($BASE); ?>/courses.php">Browse courses</a>
          <a class="btn secondary" href="#pricing">Membership</a>
          <?php if (!$u): ?><a class="btn secondary" href="<?php echo e($BASE); ?>/signup.php">Create account</a><?php endif; ?>
        </div>

        <div class="hero-trust" aria-label="Highlights">
          <div class="trust-item">✓ Self‑paced</div>
          <div class="trust-item">✓ Mobile‑first</div>
          <div class="trust-item">✓ RTL‑ready</div>
          <div class="trust-item">✓ Progress saved</div>
        </div>

        <div class="grid-3" style="margin-top:18px;">
          <div class="stat"><b>Short lessons</b><span>Watch, practice, quiz, continue.</span></div>
          <div class="stat"><b>Saved progress</b><span>Resume where you stopped.</span></div>
          <div class="stat"><b>Members access</b><span>Unlock Islamic studies tracks.</span></div>
        </div>

        <div class="notice" style="margin-top:18px;">
          <b>How access works:</b> Free courses are open to everyone. Member courses unlock via redeem code (cheap) or admin. Payments can be added later.
        </div>
      </div>

      <div class="card pad">
        <div class="kicker">Your next step</div>
        <h2 class="h2" style="margin-top:8px;">Continue learning</h2>
        <p class="muted" style="margin-top:0;">Keep lessons short and consistent — your progress is saved automatically.</p>

        <div class="card pad hero-mini" style="box-shadow:none; margin-top:12px;">
          <div style="display:flex; justify-content:space-between; align-items:center;">
            <div>
              <div style="font-weight:800;">Try a sample lesson</div>
              <div class="small">Arabic Foundations · Unit 1</div>
            </div>
            <a class="btn" href="<?php echo e($BASE); ?>/start.php?slug=arabic-foundations">Open</a>
          </div>
          <div style="margin-top:12px;">
            <div class="small">Lesson flow</div>
            <div class="progressbar" style="margin-top:8px;"><div style="width:28%"></div></div>
          </div>
        </div>

        <div class="grid-2" style="margin-top:12px;">
          <div class="feature"><h3>Clear steps</h3><p>You always know what to do next.</p></div>
          <div class="feature"><h3>Quick checks</h3><p>Short quizzes keep you consistent.</p></div>
        </div>

        <div class="hero-cta" style="margin-top:14px;">
          <?php if ($u): ?>
            <a class="btn secondary" href="<?php echo e($BASE); ?>/dashboard.php" style="width:100%; justify-content:center;">Go to dashboard</a>
          <?php else: ?>
            <a class="btn secondary" href="<?php echo e($BASE); ?>/login.php" style="width:100%; justify-content:center;">Log in to save progress</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="section" id="features">
  <div class="container">
    <div class="kicker">Features</div>
    <h2 class="h2">Arabic now, Islamic studies next — in one place</h2>
    <p class="muted" style="max-width:780px;">Arabic, Tajweed, Quran vocabulary, Seerah, and practical fiqh — lesson + quiz flow.</p>
    <div class="grid-3" style="margin-top:16px;">
      <div class="feature"><h3>Mobile-first</h3><p>Designed to work well on phones and tablets.</p></div>
      <div class="feature"><h3>RTL-ready</h3><p>Toggle Arabic direction when you want.</p></div>
      <div class="feature"><h3>Saved progress</h3><p>Completion + resume are stored per account.</p></div>
      <div class="feature"><h3>Members access</h3><p>Lock courses to membership with one setting.</p></div>
      <div class="feature"><h3>Admin panel</h3><p>Create courses, units, lessons, and manage memberships.</p></div>
      <div class="feature"><h3>Lightweight</h3><p>Runs on cheap hosting (PHP + MySQL).</p></div>
    </div>
  </div>
</div>

<div class="section" id="pricing">
  <div class="container">
    <div class="kicker">Membership</div>
    <h2 class="h2">One plan — unlock member courses</h2>
    <p class="muted" style="max-width:780px;">In this MVP, membership is activated by redeem code (fast + cheap). You can add automatic Stripe later.</p>

    <div class="course-grid" style="margin-top:16px;">
      <div class="course">
        <div class="top">
          <div><h3>Free account</h3><div class="small">Try the platform</div></div>
          <span class="badge free">€0</span>
        </div>
        <p>Access free courses and track your progress.</p>
        <div class="meta"><span>Progress</span><span>Free lessons</span><span>Dashboard</span></div>
        <div class="actions">
          <a class="btn secondary" href="<?php echo e($BASE); ?>/courses.php">Browse</a>
          <a class="btn" href="<?php echo e($BASE); ?>/signup.php">Create account</a>
        </div>
      </div>

      <div class="course">
        <div class="top">
          <div><h3>All-access membership</h3><div class="small">Monthly access</div></div>
          <span class="badge paid">Members</span>
        </div>
        <p>Unlock Tajweed, Quran vocabulary, Seerah, and more.</p>
        <div class="meta"><span>All courses</span><span>Quizzes</span><span>Saved progress</span></div>
        <div class="actions">
          <a class="btn secondary" href="<?php echo e($BASE); ?>/redeem.php">Redeem code</a>
          <a class="btn" href="<?php echo e($BASE); ?>/signup.php">Start</a>
        </div>
      </div>

      <div class="course">
        <div class="top">
          <div><h3>Family access</h3><div class="small">Optional later</div></div>
          <span class="badge paid">Later</span>
        </div>
        <p>Add family seats, kids tracks, and certificates later.</p>
        <div class="meta"><span>Seats</span><span>Kids tracks</span><span>Certificates</span></div>
        <div class="actions">
          <a class="btn secondary" href="#faq">Info</a>
          <a class="btn" href="<?php echo e($BASE); ?>/courses.php">Explore</a>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="section" id="faq">
  <div class="container">
    <div class="kicker">FAQ</div>
    <h2 class="h2">Common questions</h2>
    <div class="split" style="margin-top:16px;">
      <div class="feature"><h3>How do I become a member?</h3><p>Redeem a membership code or contact support. Codes can be sold via simple checkout links.</p></div>
      <div class="feature"><h3>Can I study on my phone?</h3><p>Yes. This design is mobile-first. Headphones help for Tajweed.</p></div>
      <div class="feature"><h3>Is Arabic mode available?</h3><p>Yes, toggle RTL. You can translate the UI later.</p></div>
      <div class="feature"><h3>Does it save progress?</h3><p>Yes. Lesson completion is stored per user.</p></div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
