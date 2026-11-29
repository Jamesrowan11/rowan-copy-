<h1>Site settings and tools</h1>
<p class="dc-lead">In the editor, the <span class="ui">Settings</span> tab holds your site's name, web address, domain, and tools.</p>
<h2>Name and web address</h2>
<p>Change the <span class="ui">Site name</span> or the <span class="ui">Web address</span> (the part after <code><?= h(preg_replace('#^https?://#', '', base_url('s/'))) ?></code>), then click <span class="ui">Save settings</span>. Changing the web address breaks old links to the previous one, so do it before you share your site.</p>
<p><span class="ui">About your business</span> is what the AI reads when it makes a fresh design. Keep it up to date.</p>
<h2>Your own domain</h2>
<p>See <?= d_link('domains-connect', 'Connect a domain you already own') ?> or <?= d_link('domains-buy', 'Buy a domain') ?>.</p>
<h2>Tools</h2>
<table>
<tr><th>Tool</th><th>What it does</th></tr>
<tr><td class="ui">Download HTML</td><td>Saves your site's page to your computer. Handy as a backup or to host it elsewhere.</td></tr>
<tr><td class="ui">Duplicate site</td><td>Makes a copy you can experiment with. Counts toward your plan's number of websites.</td></tr>
<tr><td class="ui">Edit code</td><td>Change the HTML by hand (Starter and up). See <?= d_link('code', 'Edit your website\'s code') ?>.</td></tr>
</table>
<h2>Delete a website</h2>
<p>At the bottom of <span class="ui">Settings</span>, in the <span class="ui">Danger zone</span>, click <span class="ui">Delete this website</span> and confirm. The site goes offline and its images, messages and history are deleted. This can't be undone, so <span class="ui">Download HTML</span> first if you might want it back.</p>
