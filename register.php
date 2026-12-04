<?php
require __DIR__ . '/lib/bootstrap.php';
require __DIR__ . '/lib/layout.php';

if (current_user()) {
    redirect('dashboard.php');
}

$error = '';
$name = $email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $name = post_str('name', 100);
    $email = strtolower(post_str('email', 200));
    $password = (string) ($_POST['password'] ?? '');

    $spam = spam_check('register');
    if (!cfg('allow_signups', true)) {
        $error = 'Sign-ups are closed right now.';
    } elseif (!throttle('register:' . client_ip(), 5, 3600)) {
        $error = 'Too many sign-ups from your network. Please try again later.';
    } elseif ($spam === 'old') {
        $error = 'This page was open for a long time. Please try again.';
    } elseif ($spam !== 'ok' || spam_name($name)) {
        error_log('Rowan Copy: sign-up blocked (' . ($spam !== 'ok' ? $spam : 'name') . ') ip=' . client_ip());
        $error = 'Something went wrong. Please wait a moment and try again.';
    } elseif (spam_email($email)) {
        $error = 'Please use your regular email address. Temporary inboxes can\'t be used.';
    } elseif (!throttle('register-all', (int) cfg('max_signups_per_hour', 40), 3600)) {
        error_log('Rowan Copy: site-wide sign-up cap reached');
        $error = 'Lots of people are signing up right now. Please try again in a little while.';
    } elseif ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter your name and a valid email address.';
    } elseif (empty($_POST['agree'])) {
        $error = 'Please agree to the Terms of Service and Privacy Policy.';
    } elseif (strlen($password) < 8) {
        $error = 'Your password needs at least 8 characters.';
    } else {
        $stmt = db()->prepare('SELECT 1 FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetchColumn()) {
            $error = 'An account with that email already exists. Try logging in.';
        } else {
            db()->prepare('INSERT INTO users (email, name, password_hash) VALUES (?, ?, ?)')
                ->execute([$email, $name, password_hash($password, PASSWORD_DEFAULT)]);
            $newId = (int) db()->lastInsertId();
            log_in($newId);
            record_referral($newId, $email, incoming_referral_code());
            crm_queue_lead(crm_lead_record($name, $email, 'Created a Rowan Copy account (website builder sign-up) on ' . gmdate('Y-m-d') . '.'));
            if (verification_required()) {
                send_verification_email(['id' => $newId, 'name' => $name, 'email' => $email]);
                flash('Welcome to Rowan Copy! We sent a confirmation link to ' . $email . '. Let\'s build your first website.');
            } else {
                flash('Welcome to Rowan Copy! Let\'s build your first website.');
            }
            redirect('dashboard.php');
        }
    }
}

$refCode = incoming_referral_code();
$referrer = $refCode !== '' && referrals_enabled() ? referrer_by_code($refCode) : null;

page_header('Create your account', 'auth');
?>
<div class="card auth-card">
  <h1>Create your account</h1>
  <p class="muted">Free to start. No credit card needed.</p>
  <?php if ($referrer): ?>
    <p class="notice small">🎁 <?= h(strtok($referrer['name'], ' ')) ?> invited you: your first <?= (int) referral_settings()['friend_trial_days'] ?> days on any paid plan are free.</p>
  <?php endif; ?>
  <?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?><?= spam_fields('register') ?>
    <?php if ($referrer): ?><input type="hidden" name="ref" value="<?= h($refCode) ?>"><?php endif; ?>
    <label>Your name <input name="name" required maxlength="100" value="<?= h($name) ?>" autocomplete="name"></label>
    <label>Email <input type="email" name="email" required maxlength="200" value="<?= h($email) ?>" autocomplete="email"></label>
    <label>Password <input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
    <label class="check"><input type="checkbox" name="agree" value="1" required> <span>I agree to the <a href="<?= h(base_url('terms.php')) ?>" target="_blank">Terms of Service</a> and <a href="<?= h(base_url('privacy.php')) ?>" target="_blank">Privacy Policy</a></span></label>
    <button class="btn btn-block">Create account</button>
  </form>
  <p class="muted small">Already have an account? <a href="<?= h(base_url('login.php')) ?>">Log in</a></p>
</div>
<?php page_footer();
