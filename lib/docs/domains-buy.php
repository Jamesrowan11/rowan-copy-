<h1>Buy a domain</h1>
<p class="dc-lead">A domain is your website's address, like <code>mariasbakery.com</code>. When you buy one through Rowan Copy, we register it, connect it to your website, and set up its email records for you.</p>
<?= d_tip('<p>Buying a domain is included with paid plans. See ' . d_link('billing', 'Plans and billing') . '.</p>', 'note') ?>
<h2>Find and buy a domain</h2>
<?= d_steps([
  'Click <span class="ui">Domains</span> in the sidebar.',
  'Type the name you want (for example <em>mariasbakery</em>) and click <span class="ui">Search</span>. You\'ll see which endings (.com, .net, …) are available and the yearly price.',
  'Click <span class="ui">Buy</span> next to the one you want.',
  'Fill in the owner\'s contact details. Domain registries require them; we keep them private where the ending allows it.',
  'Under <span class="ui">Show this website on it</span>, pick which of your websites the domain should show (or connect it later).',
  'Click <span class="ui">Continue to payment</span> and pay with your card.',
]) ?>
<p>Your new domain shows on the <span class="ui">Domains</span> page as <strong>Setting up…</strong>, then <strong>Connected</strong>. It usually takes a few minutes, occasionally up to an hour, before the domain opens your website everywhere.</p>
<h2>What the price includes</h2>
<ul>
  <li>Registration for one year, renewing yearly at the same price unless you turn off auto-renew.</li>
  <li>DNS set up and connection to your website, with a free security certificate (the padlock, https).</li>
  <li>Email records ready for when you <?= d_link('email-setup', 'set up email') ?>.</li>
  <li>WHOIS privacy where the domain ending allows it.</li>
</ul>
<p>Next: <?= d_link('domains-manage', 'manage your domains') ?>.</p>
