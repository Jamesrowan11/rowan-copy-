<h1>Edit your website's code</h1>
<p class="dc-lead">On Starter and higher plans you can change your website's HTML by hand, for things the AI can't do exactly the way you want.</p>
<?= d_tip('<p>Hand edits can break your page\'s layout. Every save is kept in <span class="ui">History</span>, so you can always restore an earlier version. See also the <a href="' . h(base_url('terms.php#editing-code')) . '">Terms on editing code</a>.</p>', 'warn') ?>
<?= d_steps([
  'In the editor, open <span class="ui">Settings</span> and click <span class="ui">Edit code</span> under Tools.',
  'The first time, read the warning and click to accept it.',
  'Make your changes in the code box, then click <span class="ui">Save</span>. The preview updates.',
  'Click <span class="ui">Publish</span> when you\'re happy.',
]) ?>
<h3>Good to know</h3>
<ul>
  <li>Keep <code>{{FORM_ACTION}}</code> wherever it appears in a form: it's how form messages reach your <?= d_link('inbox', 'Inbox') ?>.</li>
  <li>Scripts on your page run in a protected sandbox: they work for your visitors but can't access your Rowan Copy account.</li>
  <li>You can keep asking the AI for changes after editing by hand. It works from your edited version.</li>
</ul>
