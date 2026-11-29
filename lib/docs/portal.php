<h1>The Portal add-on</h1>
<p class="dc-lead">Give your staff and your clients their own private place to sign in, right from your website. <?= h(portal_price_text()) ?> per website, for paid plans.</p>
<h2>What your people get</h2>
<table>
<tr><th>Staff portal</th><th>Client portal</th></tr>
<tr><td>Team directory and a button to their work email</td><td>A private page with a way to contact you</td></tr>
<tr><td>Announcements, schedules and to-dos <em>(coming soon)</em></td><td>Documents and invoices to download <em>(coming soon)</em></td></tr>
<tr><td>Shared files <em>(coming soon)</em></td><td>Messages with your business <em>(coming soon)</em></td></tr>
</table>
<p>Up to <?= (int) portal_settings()['max_staff'] ?> staff and <?= (int) portal_settings()['max_clients'] ?> clients per website. New tools are added at no extra cost.</p>
<h2>Add the Portal to a website</h2>
<?= d_steps([
  'On <span class="ui">My sites</span>, open the website\'s <span class="ui">⋯</span> menu and choose <span class="ui">Portal</span> (or use the editor\'s <span class="ui">⋯</span> menu).',
  'Click <span class="ui">Add the Portal for ' . h(portal_price_text()) . '</span> and pay with Stripe.',
  'You\'re brought back to the Portal page, ready to invite people.',
]) ?>
<p>A <strong>Portal sign in</strong> button appears in the corner of your published website. You can also ask the AI to add a "Portal" link to your menu; the address is on the Portal page (<span class="ui">Copy link</span>).</p>
<h2>Seeing it yourself</h2>
<p>Click <span class="ui">Open your portal</span> on the Portal page. While you're signed in to Rowan Copy, you see your portal as the owner; your staff see the same page.</p>
<h2>Cancel</h2>
<p>At the bottom of the Portal page, click <span class="ui">Cancel the Portal</span>. Everyone keeps access until the end of the month you've paid for. Changed your mind? Click <span class="ui">Keep my Portal</span> before then.</p>
<p>Next: <?= d_link('portal-people', 'invite staff and clients') ?>.</p>
