<h1>Email accounts and prices</h1>
<p class="dc-lead">Each email account is billed monthly, separately from your website plan. You choose the kind for each account.</p>
<table>
<tr><th>Kind</th><th>Storage</th><th>Price</th></tr>
<?php foreach (mail_tiers() as $k => $t): ?><tr><td><strong><?= h($t['name']) ?></strong></td><td><?= h($t['storage']) ?></td><td><?= h(mail_tier_price($k)) ?> per account</td></tr><?php endforeach; ?>
</table>
<h2>Create an account</h2>
<?= d_steps([
  'On the <span class="ui">Email</span> page, click <span class="ui">Add email account</span> next to your verified domain.',
  'Pick <strong>Mail Lite</strong> or <strong>Mail Premium</strong>.',
  'Type the address (the part before the @), the person\'s name, and a password (at least 10 characters, with letters and numbers).',
  'Click <span class="ui">Create account</span>. The first time, you\'ll add a card with Stripe and come back to finish; after that, new accounts are charged straight away.',
]) ?>
<h2>Change an account</h2>
<p>Click <span class="ui">⋯</span> next to the account to:</p>
<ul>
  <li><strong>Change the password.</strong></li>
  <li><strong>Upgrade to Mail Premium</strong>: the difference for the rest of the month is charged now. Extra storage is usually switched on within one business day.</li>
  <li><strong>Switch to Mail Lite</strong>: you get credit for the rest of the month. Make sure the mailbox uses less than 10 GB first.</li>
  <li><strong>Delete the account</strong>: deletes all of its email permanently and stops billing it, with credit for the rest of the month.</li>
</ul>
<p>Your monthly email total is shown at the top of the Email page. Invoices are under <?= d_link('billing', 'Billing') ?> → <span class="ui">Card and invoices</span>.</p>
