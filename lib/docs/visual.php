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
<h2>Add sections and widgets</h2>
<p>Click <span class="ui">+ Add</span> in the orange bar (or <span class="ui">Add</span> on a section's toolbar to put it right below that section) and pick:</p>
<table>
<tr><th>Block</th><th>What it is</th></tr>
<tr><td>Heading &amp; text, Text &amp; photo, Big welcome banner</td><td>The basics for any page.</td></tr>
<tr><td>Photo gallery, Single photo</td><td>Uses your uploaded photos; click any photo to swap it.</td></tr>
<tr><td>Three boxes, Price list, Customer reviews, Questions &amp; answers, Opening hours</td><td>Ready-made layouts; click any text to change it.</td></tr>
<tr><td>Contact form</td><td>Messages go to your <?= d_link('inbox', 'Inbox') ?> and we email you.</td></tr>
<tr><td>Map</td><td>Type your address; it shows a Google map.</td></tr>
<tr><td>Video</td><td>Paste a YouTube or Vimeo link.</td></tr>
<tr><td>Social buttons, Button, Call to action</td><td>Buttons; use <span class="ui">Change link</span> to say where they go.</td></tr>
<tr><td>Line, Empty space</td><td>To separate sections.</td></tr>
</table>
<h2>Style anything: colors, size, spacing</h2>
<p>Click the text, photo or section, then <span class="ui">Style</span> (on the toolbar, or <span class="ui">Style &amp; animation</span> in the photo box). You can change the text color, background color or background photo, text size, inside space, rounded corners and alignment, and hide it on phones or on computers. <span class="ui">Remove all styling</span> puts it back the way it was.</p>
<h2>Animations</h2>
<p>In <span class="ui">Style</span>, choose an <span class="ui">Animation</span>: fade in, fade in moving up or down, slide in from the left or right, zoom in, flip up, bounce in, or a gentle pulse or float that keeps going (nice on a button). Pick <span class="ui">Start after</span> to stagger several things, and <span class="ui">Preview animation</span> to see it. Visitors see it when they scroll to that part of the page; people who've asked their device for less motion don't.</p>
<h2>Theme: fonts and colors for the whole site</h2>
<p>Click <span class="ui">Theme</span> in the orange bar to pick a heading font and a text font, and the colors for buttons, links, the page background and text, all at once. <span class="ui">Remove theme</span> undoes it.</p>
<h2>Undo, save and publish</h2>
<ul>
  <li><span class="ui">Undo</span> steps back one change at a time.</li>
  <li><span class="ui">Save changes</span> saves a new draft (it appears in <span class="ui">History</span>, so you can always go back).</li>
  <li><span class="ui">Cancel</span> throws away the changes since you started editing.</li>
  <li>Then click <span class="ui">Publish</span> to put it live. See <?= d_link('publish', 'Publish, unpublish and history') ?>.</li>
</ul>
<?= d_tip('<p>Want to build a whole new website yourself? When you create a website, click <span class="ui">Start with a blank page</span> instead of describing your business. You get a simple starter page to build on with these tools, without using the AI.</p>') ?>
<?= d_tip('<p>While you edit, your page\'s animations and scripts are paused so everything stays still. They work again as soon as you save.</p>', 'note') ?>
