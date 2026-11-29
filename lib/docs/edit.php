<h1>Change your website with AI</h1>
<p class="dc-lead">In the editor, you describe what you want changed in plain words and the AI updates your site. Nothing goes live until you publish.</p>
<h2>Open the editor</h2>
<p>On <span class="ui">My sites</span>, click <span class="ui">Edit</span> on a website. The left side has tabs (<span class="ui">Design</span>, <span class="ui">Images</span>, <span class="ui">History</span>, <span class="ui">Visitors</span>, <span class="ui">Settings</span>); the right side is a live preview.</p>
<h2>Ask for a change</h2>
<?= d_steps([
  'In the <span class="ui">Design</span> tab, type what to change in the box at the bottom, for example: <em>"Make the header dark green and add our phone number to the top."</em>',
  'Press <kbd>Enter</kbd> (or click <span class="ui">Update</span>). Use <kbd>Shift</kbd> + <kbd>Enter</kbd> for a new line.',
  'Wait a few seconds while the AI works. The preview updates when it\'s done.',
  'Happy with it? Click <span class="ui">Publish</span>. Not happy? Ask for another change, or undo it in <span class="ui">History</span>.',
]) ?>
<h3>Tips for good results</h3>
<ul>
  <li>Be specific: "Change the headline to <em>Fresh bread every morning</em>" works better than "make it better".</li>
  <li>One or two changes at a time is easiest to check.</li>
  <li>Use the quick buttons (<span class="ui">More modern</span>, <span class="ui">+ Testimonials</span>, <span class="ui">+ Gallery</span>, <span class="ui">+ Hours</span>, <span class="ui">Colors…</span>) to start a request.</li>
  <li>To use your own photos, upload them first in <span class="ui">Images</span>. See <?= d_link('images', 'Add your photos') ?>.</li>
</ul>
<h2>Preview on a phone or tablet</h2>
<p>Above the preview, choose the computer, tablet or phone icon to see how your site looks on each. Switch between <span class="ui">Draft</span> (your latest changes) and <span class="ui">Live</span> (what visitors see now) with the toggle next to it.</p>
<?= d_tip('<p>Changes are saved as a draft automatically. Visitors keep seeing the last published version until you click <span class="ui">Publish</span>.</p>', 'note') ?>
