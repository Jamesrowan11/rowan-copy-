<h1>Create your account</h1>
<p class="dc-lead">Signing up is free and takes under a minute. You only pay when you choose a paid plan or add-on.</p>
<h2>Sign up</h2>
<?= d_steps([
  'Go to ' . d_app('register.php', 'Create account') . '.',
  'Enter your name, email address and a password (at least 8 characters).',
  'Click <span class="ui">Create account</span>. You\'re signed in and taken to your dashboard.',
  'Check your inbox for an email from Rowan Copy and click the link in it to confirm your address.',
]) ?>
<?= d_tip('<p>Don\'t see the confirmation email? Check your spam or promotions folder. You can ask for a new one from the notice at the top of your dashboard.</p>') ?>
<h2>Sign in</h2>
<p>Go to <?= d_app('login.php', 'Sign in') ?>, enter your email and password. After several wrong tries, sign-in pauses for 15 minutes to protect your account.</p>
<h2>Forgot your password?</h2>
<?= d_steps([
  'On the sign-in page, click <span class="ui">Forgot your password?</span>.',
  'Enter your email. We send you a link to choose a new password.',
  'Open the link, choose a new password, and you\'re in.',
]) ?>
<p>Want to change your name, email or password later? See <?= d_link('account-settings', 'Account settings') ?>.</p>
