<h1>Build a new website</h1>
<p class="dc-lead">Tell Rowan Copy about your business and it designs a complete website for you, usually in under a minute.</p>
<?= d_steps([
  'On <span class="ui">My sites</span>, click <span class="ui">Build a new website</span>.',
  '<strong>Name:</strong> type your business name, then click <span class="ui">Next</span>.',
  '<strong>About:</strong> describe your business and the website you want: what you do, who it\'s for, where you are, and what pages or sections you need. Tap the suggestions (like <span class="ui">+ Services &amp; prices</span> or <span class="ui">+ Contact form</span>) to add them. Then click <span class="ui">Next</span>.',
  '<strong>Style:</strong> pick a look (Warm &amp; friendly, Modern &amp; minimal, Bold &amp; colorful, or Classic &amp; elegant).',
  'Click <span class="ui">Build my website</span>. When it\'s ready, the editor opens with your new site.',
]) ?>
<?= d_tip('<p>Prefer to design it yourself? After typing the name, click <span class="ui">Start with a blank page</span>. You get a starter page with a menu, a welcome banner, an about section, three boxes and a contact form, and the editor opens so you can change everything with ' . d_link('visual', 'Edit on the page') . '. No AI edits are used.</p>', 'note') ?>
<?= d_tip('<p>The more detail you give, the better the first design. Include your phone number, address, opening hours, services and prices if you want them on the site. You can always change everything later.</p>') ?>
<h2>What counts toward your monthly AI allowance</h2>
<p>Each new website and each change you ask the AI for uses one "AI design or edit". Your allowance resets on the 1st of every month.</p>
<table><tr><th>Plan</th><th>AI designs and edits a month</th><th>Websites</th></tr>
<?php foreach (plans() as $k => $p): ?><tr><td><?= h($p['name']) ?></td><td><?= (int) ($p['ai_limit'] ?? 0) ?></td><td><?= (int) ($p['max_sites'] ?? 1) ?></td></tr><?php endforeach; ?>
</table>
<p>Next: <?= d_link('edit', 'change your website with AI') ?>.</p>
