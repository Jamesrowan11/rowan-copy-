<?php $sfx = function_exists('zoho_region_suffix') ? zoho_region_suffix() : 'zoho.com'; ?>
<h1>Read your email anywhere</h1>
<p class="dc-lead">Use your email in a web browser, the free Zoho Mail app, or any email app you like.</p>
<h2>In a browser</h2>
<p>Go to <a href="https://mail.<?= h($sfx) ?>" target="_blank" rel="noopener">mail.<?= h($sfx) ?></a> and sign in with your full email address and password.</p>
<h2>On your phone</h2>
<p>Install <strong>Zoho Mail</strong> from the App Store or Google Play and sign in with your full email address and password. This is the easiest option and includes notifications.</p>
<h2>Outlook, Apple Mail, Gmail app and others</h2>
<p>First sign in at mail.<?= h($sfx) ?> once and turn on <strong>IMAP access</strong> (Settings → Mail Accounts → IMAP Access). Then add an account in your app with:</p>
<table>
<tr><th>Setting</th><th>Value</th></tr>
<tr><td>Username</td><td>Your full email address</td></tr>
<tr><td>Incoming (IMAP)</td><td><code>imap.<?= h($sfx) ?></code>, port 993, SSL</td></tr>
<tr><td>Outgoing (SMTP)</td><td><code>smtp.<?= h($sfx) ?></code>, port 465 (SSL) or 587 (TLS), sign-in required</td></tr>
</table>
<?= d_tip('<p>If your app refuses your password and you\'ve turned on two-step sign-in in Zoho, create an <em>app-specific password</em> in Zoho\'s account settings and use that instead.</p>') ?>
