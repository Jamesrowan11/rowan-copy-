<?php $ip = ''; try { $ip = hosting()->targetIp(); } catch (Throwable $e) {} ?>
<h1>Connect a domain you already own</h1>
<p class="dc-lead">Already have a domain at GoDaddy, Namecheap, Squarespace or another company? Keep it there and point it at your Rowan Copy website.</p>
<?= d_tip('<p>Using your own domain is included with paid plans.</p>', 'note') ?>
<h2>1. Tell Rowan Copy the domain</h2>
<?= d_steps([
  'Open your website in the editor and go to the <span class="ui">Settings</span> tab.',
  'Under <span class="ui">Use your own domain</span>, type your domain (like <code>mybakery.com</code>) and click <span class="ui">Save</span>.',
]) ?>
<h2>2. Change two DNS records at your domain company</h2>
<p>Sign in where you bought the domain and open its <strong>DNS settings</strong> (sometimes called <em>DNS management</em> or <em>Advanced DNS</em>). Add or edit these two records:</p>
<table>
<tr><th>Type</th><th>Host / Name</th><th>Points to / Value</th></tr>
<tr><td>A</td><td><code>@</code></td><td><code><?= h($ip ?: 'the address shown in your Settings tab') ?></code></td></tr>
<tr><td>A</td><td><code>www</code></td><td><code><?= h($ip ?: 'the same address') ?></code></td></tr>
</table>
<p>Then <strong>delete any other A or AAAA records</strong> for <code>@</code> and <code>www</code>. Leave MX and TXT records alone: those are for email.</p>
<?= d_tip('<p>Some companies call the host <code>@</code> "blank" or show your domain name instead. A <code>www</code> CNAME record pointing to your domain also works instead of the second A record.</p>') ?>
<h2>3. Check</h2>
<p>Back in <span class="ui">Settings</span>, click <span class="ui">Check my DNS</span>. DNS changes usually work within an hour but can take up to a day to reach everyone. Your site starts showing on the domain, with https, as soon as the check passes.</p>
<h2>Moving email too?</h2>
<p>If you want email on this domain through Rowan Copy, see <?= d_link('email-setup', 'Set up email on your domain') ?>. It shows the extra records to add.</p>
