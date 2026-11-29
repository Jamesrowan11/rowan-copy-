<h1>Account settings</h1>
<p class="dc-lead">Click <span class="ui">Settings</span> in the sidebar to change your details.</p>
<table>
<tr><th>Section</th><th>What you can do</th></tr>
<tr><td class="ui">Profile</td><td>Change your name, then click <span class="ui">Save profile</span>.</td></tr>
<tr><td class="ui">Email address</td><td>Enter a new email and your password. We send a confirmation link to the new address.</td></tr>
<tr><td class="ui">Password</td><td>Enter your current and new password. Your other devices are signed out.</td></tr>
<tr><td class="ui">AI usage this month</td><td>How many AI designs and edits you've used. Resets on the 1st.</td></tr>
</table>
<h2>Delete your account</h2>
<?= d_tip('<p>Deleting your account permanently removes all of your websites, images, messages, email accounts and portals. Websites go offline right away. This can\'t be undone.</p>', 'warn') ?>
<?= d_steps([
  'Cancel any domains you don\'t want renewed, and download anything you want to keep.',
  'In <span class="ui">Settings</span>, click <span class="ui">Delete my account</span>.',
  'Type <strong>DELETE</strong>, enter your password, and click <span class="ui">Delete forever</span>.',
]) ?>
<p>Paid add-ons (email accounts and portals) stop billing when your account is deleted, with credit for unused time.</p>
