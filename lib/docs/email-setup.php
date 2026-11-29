<h1>Set up email on your domain</h1>
<p class="dc-lead">Get professional email like <code>hello@yourbusiness.com</code>. Email accounts are run on Zoho Mail and managed from your Rowan Copy dashboard.</p>
<h2>1. Add your domain</h2>
<?= d_steps([
  'Click <span class="ui">Email</span> in the sidebar.',
  'Under <span class="ui">Set up email on your domain</span>, type your domain and click <span class="ui">Set up email</span>.',
]) ?>
<h2>2. DNS records</h2>
<p><strong>Bought your domain through Rowan Copy?</strong> We add the records for you; skip to step 3.</p>
<p><strong>Domain somewhere else?</strong> Open <span class="ui">DNS records to add</span> on the Email page and add each record shown (a verification TXT record, three MX records, an SPF TXT record, and later a DKIM record) at your domain company.</p>
<?= d_tip('<p>Remove MX records from your old email provider, or email will keep going there. If you already have an SPF record (starts with <code>v=spf1</code>), merge them into one instead of adding a second.</p>', 'warn') ?>
<h2>3. Verify</h2>
<p>Click <span class="ui">Check DNS now</span>. When the domain shows <strong>Verified</strong> and <strong>Receiving</strong>, you can create email accounts. DNS changes can take up to an hour.</p>
<p>The tags mean: <strong>Verified</strong> (you own the domain), <strong>Receiving</strong> (MX records are right), <strong>SPF</strong> and <strong>DKIM</strong> (your email isn't marked as spam). Aim for all four green.</p>
<p>Next: <?= d_link('email-accounts', 'create email accounts') ?>.</p>
