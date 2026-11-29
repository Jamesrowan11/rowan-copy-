<?php $rs = referral_settings(); ?>
<h1>Refer a friend</h1>
<p class="dc-lead">Share your link. Your friend's first <?= (int) $rs['friend_trial_days'] ?> days on any paid plan are free, and when they become a paying customer you get a month of your plan free.</p>
<?= d_steps([
  'Click <span class="ui">Refer a friend</span> in the sidebar.',
  'Click <span class="ui">Copy link</span>, or use <span class="ui">Email</span>, <span class="ui">Text</span>, Facebook or LinkedIn to share it.',
  'Your friend signs up through your link and picks a paid plan.',
  'After their first payment, a month of your plan is added as credit to your next bill.',
]) ?>
<p>The page shows how many friends signed up, how many became customers, and the credit you've earned.</p>
<?= d_tip('<p>Credit goes on your Rowan Copy bill and can\'t be paid out as cash. Up to ' . (int) $rs['max_rewards_per_year'] . ' rewards a year. Your friend has to be new to Rowan Copy.</p>', 'note') ?>
