<h1>Invite staff and clients</h1>
<p class="dc-lead">People get an email invite, choose a password, and can then sign in to your portal from any device.</p>
<h2>Invite someone</h2>
<?= d_steps([
  'Open your website\'s <span class="ui">Portal</span> page.',
  'Click <span class="ui">Invite staff</span> or <span class="ui">Invite a client</span>.',
  'Enter their name and email, then click <span class="ui">Send invite</span>.',
  'They get an email with a link to set their password. The link works for 7 days.',
]) ?>
<p>The list shows <strong>Invite sent</strong> until they join, then when they last signed in.</p>
<h2>Resend or remove</h2>
<p>Click <span class="ui">⋯</span> next to a person:</p>
<ul>
  <li><span class="ui">Send the invite again</span>: a fresh 7-day link (the old one stops working).</li>
  <li><span class="ui">Remove access</span>: they're signed out right away and can't sign in again.</li>
</ul>
<h2>For your staff and clients</h2>
<ul>
  <li>Sign in from the <strong>Portal sign in</strong> button on your website, or the link you share.</li>
  <li>Forgot their password? <span class="ui">Forgot your password?</span> on the sign-in page emails them a link.</li>
  <li>They can change their name and password under <span class="ui">My account</span>.</li>
</ul>
<?= d_tip('<p>Portal accounts are separate from Rowan Copy accounts. Your staff and clients never see your Rowan Copy dashboard or billing.</p>', 'note') ?>
