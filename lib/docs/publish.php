<h1>Publish, unpublish and history</h1>
<p class="dc-lead">Publishing puts your latest draft live for everyone. History keeps every version, so you can always go back.</p>
<h2>Publish</h2>
<p>Click <span class="ui">Publish</span> at the top right of the editor (or on the website's card on <span class="ui">My sites</span>). Your site is live straight away at its web address and on your own domain if you've connected one.</p>
<h2>Take a site offline</h2>
<p>In the editor, open the <span class="ui">⋯</span> menu at the top and choose <span class="ui">Take offline</span>. Visitors see a "This website isn't available" page until you publish again. Your draft is kept.</p>
<h2>Undo changes (History)</h2>
<?= d_steps([
  'In the editor, open the <span class="ui">History</span> tab. Every change is listed, newest first, with what you asked for.',
  'Click <span class="ui">Restore</span> on the version you want back.',
  'Check the preview, then click <span class="ui">Publish</span> to make it live.',
]) ?>
<?= d_tip('<p>Restoring doesn\'t delete anything: it adds the old version as your newest draft, so you can undo the restore too.</p>', 'note') ?>
