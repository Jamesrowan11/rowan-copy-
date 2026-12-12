<h1>Edit on the page</h1>
<p class="dc-lead">Change your website by clicking right on it, like in Wix or GoDaddy: type over any text, swap photos, fix links, and move, copy or delete whole sections. It's included on every plan and doesn't use your AI edits.</p>
<h2>Start editing</h2>
<?= d_steps([
  'Open your website in the editor.',
  'Above the preview, click <span class="ui">Edit on the page</span>. An orange bar shows you\'re editing.',
]) ?>
<h2>Change text</h2>
<?= d_steps([
  'Click any heading, paragraph, button or list item. It gets an orange outline.',
  'Type your changes. Use <span class="ui">B</span> and <span class="ui">I</span> for bold and italic, and <span class="ui">A−</span> / <span class="ui">A+</span> to make the text smaller or bigger.',
  'Click <span class="ui">Done</span>, press <kbd>Esc</kbd>, or click somewhere else.',
]) ?>
<?= d_tip('<p>Pasting text from Word or a web page pastes plain text, so it matches your site\'s style.</p>') ?>
<h2>Links and buttons</h2>
<p>Click the link or button text, then <span class="ui">Change link</span> (or <span class="ui">Add link</span>). Type a web address (<code>example.com</code>), an email address, a phone number, or <code>#contact</code> to jump to a part of the page. <span class="ui">Remove link</span> turns it back into plain text.</p>
<h2>Swap a photo</h2>
<?= d_steps([
  'Click the photo.',
  'Pick one of your uploaded photos, or click <span class="ui">Upload a new photo</span>.',
  'Describe the photo in a few words (this helps Google and people using screen readers).',
  'Click <span class="ui">Use this photo</span>. Or <span class="ui">Remove photo</span> to take it off the page.',
]) ?>
<h2>Make a photo bigger or smaller</h2>
<ul>
  <li><strong>Drag:</strong> hover over the photo and drag the round orange handle at its bottom-right corner.</li>
  <li><strong>Exact size:</strong> click the photo and move the <span class="ui">Size</span> slider (for example 50% to fill half the space), then <span class="ui">Use this photo</span>.</li>
</ul>
<h2>Move, copy or delete sections</h2>
<p>Hover over (or tap) any part of the page. A dark toolbar appears on that section:</p>
<table>
<tr><th>Button</th><th>What it does</th></tr>
<tr><td class="ui">↑ ↓</td><td>Move the section up or down the page.</td></tr>
<tr><td class="ui">Space − / Space +</td><td>Less or more room above and below the section.</td></tr>
<tr><td class="ui">Copy</td><td>Make a copy right below it, then change the copy's text.</td></tr>
<tr><td class="ui">Delete</td><td>Remove the whole section.</td></tr>
<tr><td class="ui">Ask AI</td><td>Opens the AI box with that section named, for bigger changes like a new layout.</td></tr>
</table>
<h2>Undo, save and publish</h2>
<ul>
  <li><span class="ui">Undo</span> steps back one change at a time.</li>
  <li><span class="ui">Save changes</span> saves a new draft (it appears in <span class="ui">History</span>, so you can always go back).</li>
  <li><span class="ui">Cancel</span> throws away the changes since you started editing.</li>
  <li>Then click <span class="ui">Publish</span> to put it live. See <?= d_link('publish', 'Publish, unpublish and history') ?>.</li>
</ul>
<?= d_tip('<p>While you edit, your page\'s animations and scripts are paused so everything stays still. They work again as soon as you save.</p>', 'note') ?>
