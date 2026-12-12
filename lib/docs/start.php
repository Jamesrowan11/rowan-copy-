<h1>Welcome to Rowan Copy</h1>
<p class="dc-lead">Rowan Copy builds your business a website with AI, hosts it, and gives you your own domain, email and a private portal for your team and clients. This manual shows you how to do everything, step by step.</p>
<div class="dc-cards">
  <a href="<?= h(docs_url('build')) ?>"><strong>Build a website</strong><span>Describe your business, get a site in a minute.</span></a>
  <a href="<?= h(docs_url('visual')) ?>"><strong>Edit on the page</strong><span>Click any text or photo to change it.</span></a>
  <a href="<?= h(docs_url('domains-buy')) ?>"><strong>Get a domain</strong><span>yourbusiness.com, set up for you.</span></a>
  <a href="<?= h(docs_url('email-setup')) ?>"><strong>Business email</strong><span>you@yourbusiness.com on your phone.</span></a>
  <a href="<?= h(docs_url('portal')) ?>"><strong>Portal add-on</strong><span>Sign-in area for staff and clients.</span></a>
  <a href="<?= h(docs_url('billing')) ?>"><strong>Plans and billing</strong><span>Prices, upgrades and invoices.</span></a>
</div>
<h2>How this manual works</h2>
<p>Pages follow the order you'll usually need them, from creating your account to adding email and the portal. Use the menu on the left, the <strong>Next</strong> button at the bottom of each page, or search: press <kbd>/</kbd> and type what you're looking for.</p>
<?= d_tip('<p>Prices and limits in this manual are always current: they come straight from Rowan Copy\'s live settings.</p>', 'note') ?>
<h2>The short version</h2>
<?= d_steps([
  'Create your free account at ' . d_app('register.php', 'rowancopy.com') . '.',
  'Click <span class="ui">Build a new website</span>, describe your business, and pick a style.',
  'Click <span class="ui">Edit on the page</span> to change text and photos yourself, or ask the AI for bigger changes. Then click <span class="ui">Publish</span>.',
  'Optional: buy or connect your own domain, set up email, and add the Portal.',
]) ?>
