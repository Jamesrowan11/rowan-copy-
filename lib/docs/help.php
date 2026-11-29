<h1>Troubleshooting and help</h1>
<p class="dc-lead">Quick fixes for the most common problems.</p>
<h2>My website doesn't show on my domain</h2>
<ul>
  <li>Check the two A records in <?= d_link('domains-connect', 'Connect a domain') ?> and remove any other A or AAAA records for <code>@</code> and <code>www</code>.</li>
  <li>DNS changes can take up to a day. Click <span class="ui">Check my DNS</span> again later.</li>
  <li>Make sure the site is published: the card on <span class="ui">My sites</span> should say <strong>Live</strong>.</li>
</ul>
<h2>My changes aren't showing</h2>
<p>Click <span class="ui">Publish</span>. Changes stay as a draft until you do. If they still don't show, refresh the page in your browser (on a phone, close and reopen the tab).</p>
<h2>The AI didn't do what I asked</h2>
<p>Ask again more specifically, one change at a time, or undo it in <span class="ui">History</span>. See <?= d_link('edit', 'Change your website with AI') ?> for tips.</p>
<h2>I've used all my AI edits this month</h2>
<p>Your allowance resets on the 1st. For more right away, upgrade on <span class="ui">Billing</span>. Small text changes can also be made by hand with <?= d_link('code', 'Edit code') ?> on paid plans.</p>
<h2>Email isn't arriving</h2>
<ul>
  <li>On the <span class="ui">Email</span> page, all four tags (Verified, Receiving, SPF, DKIM) should be green. Click <span class="ui">Check DNS now</span>.</li>
  <li>Remove MX records from your old email provider.</li>
  <li>Check the spam folder of the person you emailed.</li>
</ul>
<h2>I'm not getting Rowan Copy emails</h2>
<p>Check your spam folder and add Rowan Copy's address to your contacts.</p>
<h2>Contact us</h2>
<?php $sup = (string) cfg('support_email', ''); ?>
<p>Still stuck? <?= $sup !== '' ? 'Email <a href="mailto:' . h($sup) . '">' . h($sup) . '</a>' : 'Use the ' . d_app('contact', 'contact page') ?><?= function_exists('support_url') && support_url() !== '' ? ', or visit our <a href="' . h(support_url()) . '">help center</a>' : '' ?>. Tell us your website's name and what you were trying to do.</p>
