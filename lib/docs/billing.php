<h1>Plans and billing</h1>
<p class="dc-lead">Start free, upgrade when you need more. Payments are handled securely by Stripe; Rowan Copy never sees your card number.</p>
<h2>Plans</h2>
<table>
<tr><th>Plan</th><th>Price</th><th>What's included</th></tr>
<?php foreach (plans() as $k => $p): ?>
<tr><td><strong><?= h($p['name']) ?></strong></td><td><?= h((string) ($p['price'] ?? '')) ?><?= !empty($p['price_yearly']) ? '<br><small>or ' . h($p['price_yearly']) . '</small>' : '' ?></td>
<td><?= h(implode(' · ', plan_features((string) $k, (array) $p))) ?></td></tr>
<?php endforeach; ?>
</table>
<p><strong>Add-ons</strong>, billed separately each month: email accounts (<?= h(mail_tier_price('lite')) ?> Lite, <?= h(mail_tier_price('premium')) ?> Premium, see <?= d_link('email-accounts', 'Email accounts') ?>), the <?= d_link('portal', 'Portal') ?> (<?= h(portal_price_text()) ?> per website), and domains (yearly).</p>
<h2>Upgrade or switch plans</h2>
<?= d_steps([
  'Click <span class="ui">Billing</span> in the sidebar.',
  'Choose <span class="ui">Monthly</span> or <span class="ui">Yearly</span> at the top of the plans (yearly gets you 2 months free).',
  'Click <span class="ui">Upgrade to …</span> or <span class="ui">Switch to …</span> on the plan you want and confirm.',
]) ?>
<p>The first time, you'll enter your card with Stripe. After that, switching charges or credits the difference for the rest of your billing period right away.</p>
<h2>Update your card or see invoices</h2>
<p>On <span class="ui">Billing</span>, click <span class="ui">Card and invoices</span>. Stripe's secure page lets you change your card, download invoices and receipts for your plan and add-ons, and update your billing address.</p>
<h2>Cancel</h2>
<p>On <span class="ui">Billing</span>, click <span class="ui">Cancel plan</span> on the Free plan card. Your plan stays active until the end of the period you've paid for, then you move to Free. Your websites stay online. Changed your mind? Click <span class="ui">Keep my plan</span> before then.</p>
<?= d_tip('<p>If a payment fails, we email you and Stripe tries again over the next few days. Update your card under <span class="ui">Card and invoices</span> to keep your plan.</p>', 'note') ?>
