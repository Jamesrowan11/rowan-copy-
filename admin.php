<?php
// Staff overview. Employees can help customers (reset links, confirm emails);
// plans, AI limits, suspensions and takedowns are admin-only.
require __DIR__ . '/lib/bootstrap.php';
require __DIR__ . '/lib/layout.php';

$user = require_staff();
$isAdmin = is_admin($user);
const ADMIN_ONLY_ACTIONS = ['suspend', 'unsuspend', 'set_limit', 'set_plan', 'takedown', 'restore_site', 'delete_user', 'delete_spam', 'link_external', 'unlink_external', 'badge_off', 'badge_on', 'old_sub_done'];

$resetLink = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $pdo = db();
    $uid = (int) ($_POST['user_id'] ?? 0);
    $sid = (int) ($_POST['site_id'] ?? 0);
    $action = (string) ($_POST['action'] ?? '');
    if (!$isAdmin && in_array($action, ADMIN_ONLY_ACTIONS, true)) {
        http_response_code(403);
        exit('Admins only.');
    }
    // Employees can't act on staff accounts (a reset link for an admin would hand over admin access).
    if (!$isAdmin && $uid) {
        $t = $pdo->prepare('SELECT email, role FROM users WHERE id = ?');
        $t->execute([$uid]);
        if (($target = $t->fetch()) && user_role($target) !== 'customer') {
            http_response_code(403);
            exit('Only admins can manage team accounts.');
        }
    }
    switch ($action) {
        case 'link_external':
            $email = strtolower(trim((string) ($_POST['email'] ?? '')));
            $siteName = mb_substr(trim((string) ($_POST['site_name'] ?? '')), 0, 80);
            $url = strtolower(trim((string) ($_POST['url'] ?? '')));
            $url = preg_match('#^https?://#', $url) ? $url : 'https://' . $url;
            $host = preg_replace("/^www\\./", "", (string) parse_url($url, PHP_URL_HOST));
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $siteName === '' || !preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/', $host)) {
                flash('Enter the customer\'s email, a name for the website, and its address (like rowanheatingandair.com).', 'err');
                break;
            }
            $url = 'https://' . preg_replace('/^www\./', '', $host);
            $dupe = $pdo->prepare('SELECT 1 FROM sites WHERE external_url = ?');
            $dupe->execute([$url]);
            if ($dupe->fetchColumn()) {
                flash("$host is already linked to an account.", 'err');
                break;
            }
            $t = $pdo->prepare('SELECT id, name FROM users WHERE email = ?');
            $t->execute([$email]);
            $owner = $t->fetch();
            $newAccount = false;
            if (!$owner) {
                $ownerName = mb_substr(trim((string) ($_POST['owner_name'] ?? '')), 0, 100) ?: strtok($email, '@');
                $pdo->prepare('INSERT INTO users (email, name, password_hash, email_verified_at) VALUES (?, ?, ?, CURRENT_TIMESTAMP)')
                    ->execute([$email, $ownerName, password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT)]);
                $owner = ['id' => (int) $pdo->lastInsertId(), 'name' => $ownerName];
                $newAccount = true;
            }
            $pdo->prepare('INSERT INTO sites (user_id, name, slug, brief, external_url) VALUES (?, ?, ?, ?, ?)')
                ->execute([$owner['id'], $siteName, unique_slug($siteName), '', $url]);
            if ($newAccount) {
                send_email($email, 'Your Rowan Copy account',
                    "Hi {$owner['name']},\n\nWe've set up a Rowan Copy account for you, where you can see $siteName ($host), its visitors, and everything else we manage for you.\n\n"
                    . "Choose your password here (the link works for 7 days):\n" . base_url('reset.php?token=' . create_token((int) $owner['id'], 'reset', 7 * 86400)) . "\n\nThen sign in any time at " . base_url('login.php') . " with $email.\n\n- Rowan Copy\n");
            }
            flash("$host now shows in $email's account" . ($newAccount ? ' (new account; we emailed them a link to set a password)' : '') . '. Add the visit counter to the site to see its visitors.');
            break;
        case 'unlink_external':
            $pdo->prepare('DELETE FROM sites WHERE id = ? AND external_url IS NOT NULL')->execute([$sid]);
            flash('Outside website removed from the account.');
            break;
        case 'delete_user':
            $t = $pdo->prepare('SELECT email, role FROM users WHERE id = ?');
            $t->execute([$uid]);
            $target = $t->fetch();
            if (!$target) {
                break;
            }
            if ($uid === (int) $user['id'] || user_role($target) === 'admin') {
                flash('Admins (including you) can\'t be deleted here. Change their role on the Team page first.', 'err');
                break;
            }
            if (strtolower(trim((string) ($_POST['confirm_email'] ?? ''))) !== strtolower($target['email'])) {
                flash('To delete an account, type its email address exactly.', 'err');
                break;
            }
            delete_user_account($uid);
            flash($target['email'] . ' was deleted, with its websites, messages and email accounts. Any subscriptions were cancelled.');
            break;
        case 'old_sub_done':
            $pdo->prepare('UPDATE stripe_old_ids SET handled = 1 WHERE id = ?')->execute([(int) ($_POST['old_id'] ?? 0)]);
            flash('Marked as handled.');
            break;
        case 'delete_spam':
            $n = 0;
            foreach (likely_spam_accounts() as $sp) {
                delete_user_account((int) $sp['id']);
                $n++;
            }
            flash($n ? "Deleted $n likely spam account" . ($n === 1 ? '' : 's') . '.' : 'No likely spam accounts to delete.');
            break;
        case 'suspend':
            if ($uid === (int) $user['id']) {
                flash('You can\'t suspend yourself.', 'err');
                break;
            }
            $pdo->prepare('UPDATE users SET suspended = 1 WHERE id = ?')->execute([$uid]);
            bump_session_version($uid);
            sync_user_hosting($uid);
            flash('Customer suspended. They are logged out and their sites are offline.');
            break;
        case 'unsuspend':
            $pdo->prepare('UPDATE users SET suspended = 0 WHERE id = ?')->execute([$uid]);
            sync_user_hosting($uid);
            flash('Customer restored.');
            break;
        case 'set_limit':
            $raw = trim((string) ($_POST['limit'] ?? ''));
            $pdo->prepare('UPDATE users SET ai_limit_override = ? WHERE id = ?')
                ->execute([$raw === '' ? null : max(0, (int) $raw), $uid]);
            flash($raw === '' ? 'AI limit set back to the default.' : 'AI limit updated.');
            break;
        case 'set_plan':
            $plan = (string) ($_POST['plan'] ?? 'free');
            if (isset(plans()[$plan])) {
                $pdo->prepare('UPDATE users SET plan = ?, plan_source = ? WHERE id = ?')
                    ->execute([$plan, $plan === 'free' ? 'free' : 'manual', $uid]);
                sync_user_hosting($uid); // the "Made with Rowan Copy" badge depends on the plan
                flash('Plan set to ' . plans()[$plan]['name'] . '. Stripe won\'t charge for a plan you set here.');
            }
            break;
        case 'verify':
            $pdo->prepare('UPDATE users SET email_verified_at = CURRENT_TIMESTAMP WHERE id = ?')->execute([$uid]);
            flash('Email marked as confirmed.');
            break;
        case 'reset_link':
            $resetLink = password_reset_link($uid);
            break;
        case 'badge_off':
        case 'badge_on':
            $pdo->prepare('UPDATE sites SET hide_badge = ? WHERE id = ?')->execute([$action === 'badge_off' ? 1 : 0, $sid]);
            sync_site_hosting($sid); // republish on its own domain
            flash($action === 'badge_off' ? 'Badge removed from that site.' : 'Badge shown on that site again (if their plan shows it).');
            break;
        case 'takedown':
            $pdo->prepare('UPDATE sites SET taken_down = 1 WHERE id = ?')->execute([$sid]);
            sync_site_hosting($sid);
            flash('Site taken down.');
            break;
        case 'restore_site':
            $pdo->prepare('UPDATE sites SET taken_down = 0 WHERE id = ?')->execute([$sid]);
            sync_site_hosting($sid);
            flash('Site restored.');
            break;
    }
    if (!$resetLink) {
        redirect('admin.php');
    }
}

$month = "strftime('%Y-%m-01 00:00:00','now')";
$totals = db()->query(
    "SELECT
       (SELECT COUNT(*) FROM users) AS users,
       (SELECT COUNT(*) FROM sites) AS sites,
       (SELECT COUNT(*) FROM sites WHERE published_version_id IS NOT NULL AND taken_down = 0) AS live,
       (SELECT COUNT(*) FROM ai_usage WHERE created_at >= $month) AS gens,
       (SELECT COALESCE(SUM(input_tokens),0) FROM ai_usage WHERE created_at >= $month) AS tin,
       (SELECT COALESCE(SUM(output_tokens),0) FROM ai_usage WHERE created_at >= $month) AS tout,
       (SELECT COALESCE(SUM(views),0) FROM page_views WHERE day >= date('now','-29 days')) AS views"
)->fetch();

$rows = db()->query(
    "SELECT u.id, u.name, u.email, u.role, u.created_at, u.suspended, u.email_verified_at, u.ai_limit_override, u.plan, u.plan_source, u.subscription_status,
       (SELECT COUNT(*) FROM sites s WHERE s.user_id = u.id) AS sites,
       (SELECT COUNT(*) FROM ai_usage a WHERE a.user_id = u.id AND a.status = 'ok' AND a.created_at >= $month) AS gens
     FROM users u ORDER BY u.id DESC LIMIT 500"
)->fetchAll();

$sites = db()->query(
    "SELECT s.id, s.name, s.slug, s.custom_domain, s.published_version_id, s.taken_down, s.hide_badge, s.updated_at, u.email,
       (SELECT COALESCE(SUM(views),0) FROM page_views p WHERE p.site_id = s.id AND p.day >= date('now','-29 days')) AS views
     FROM sites s JOIN users u ON u.id = s.user_id ORDER BY s.updated_at DESC LIMIT 500"
)->fetchAll();

$domains = array_filter($sites, fn ($s) => $s['custom_domain']);

function admin_button(string $action, string $label, array $fields, string $confirm = ''): string
{
    $html = '<form method="post"' . ($confirm ? ' onsubmit="return confirm(\'' . h($confirm) . '\')"' : '') . '>' . csrf_field()
        . '<input type="hidden" name="action" value="' . h($action) . '">';
    foreach ($fields as $k => $v) {
        $html .= '<input type="hidden" name="' . h($k) . '" value="' . h((string) $v) . '">';
    }
    return $html . '<button class="btn btn-ghost btn-sm">' . h($label) . '</button></form>';
}

$referralRows = db()->query("SELECT r.status, r.reward_cents, r.created_at, a.email AS referrer, b.email AS friend
    FROM referrals r JOIN users a ON a.id = r.referrer_id JOIN users b ON b.id = r.referred_id ORDER BY r.id DESC LIMIT 100")->fetchAll();

$newInquiries = (int) db()->query("SELECT COUNT(*) FROM inquiries WHERE status = 'new'")->fetchColumn();

page_header('Admin');
?>
<div class="page">
  <div class="page-head">
    <h1><?= $isAdmin ? 'Admin' : 'Staff' ?></h1>
    <div class="row-actions">
      <a class="btn btn-ghost btn-sm" href="<?= h(base_url('admin-inquiries.php')) ?>">Quote requests<?= $newInquiries ? ' <span class="badge badge-msg">' . $newInquiries . ' new</span>' : '' ?></a>
      <a class="btn btn-ghost btn-sm" href="<?= h(base_url('admin-hosting.php')) ?>">Hosting (Plesk)</a>
      <a class="btn btn-ghost btn-sm" href="<?= h(base_url('admin-domains.php')) ?>">Domains</a>
      <?php if ($isAdmin): ?><a class="btn btn-ghost btn-sm" href="<?= h(base_url('admin-team.php')) ?>">Team</a>
      <a class="btn btn-ghost btn-sm" href="<?= h(base_url('admin-email.php')) ?>">Email</a>
      <a class="btn btn-ghost btn-sm" href="<?= h(base_url('admin-integrations.php')) ?>">Integrations</a>
      <a class="btn btn-ghost btn-sm" href="<?= h(base_url('admin-mailboxes.php')) ?>">Customer mailboxes</a><?php endif; ?>
    </div>
  </div>
  <?php if ($resetLink): ?>
    <div class="card">
      <h2>Password reset link</h2>
      <p class="muted small">Send this to the customer. It works once, for 1 hour.</p>
      <div class="reset-link"><?= h($resetLink) ?></div>
    </div>
  <?php endif; ?>
  <?php if (!mail_enabled()): ?>
    <div class="notice">Email is off, so password resets, confirmations and form alerts aren't sent.<?php if ($isAdmin): ?> <a href="<?= h(base_url('admin-email.php')) ?>">Set up email</a>.<?php endif; ?></div>
  <?php endif; ?>

  <div class="stats">
    <div class="card"><strong><?= (int) $totals['users'] ?></strong><span>customers</span></div>
    <div class="card"><strong><?= (int) $totals['sites'] ?></strong><span>sites (<?= (int) $totals['live'] ?> live)</span></div>
    <div class="card"><strong><?= (int) $totals['gens'] ?></strong><span>AI runs this month</span></div>
    <div class="card"><strong><?= number_format(($totals['tin'] + $totals['tout']) / 1e6, 2) ?>M</strong><span>tokens this month (<?= number_format($totals['tin'] / 1e6, 2) ?>M in / <?= number_format($totals['tout'] / 1e6, 2) ?>M out)</span></div>
    <div class="card"><strong><?= number_format((int) $totals['views']) ?></strong><span>site visits, last 30 days</span></div>
  </div>
  <p class="muted small">Check exact charges in your Claude Console billing page.</p>

  <?php if ($domains): ?>
    <h2>Custom domains</h2>
    <p class="muted small">Connect them (or check their status) on the <a href="<?= h(base_url('admin-domains.php')) ?>">Domains</a> page.</p>
    <div class="table-wrap"><table>
      <tr><th>Domain</th><th>Site</th><th>Owner</th></tr>
      <?php foreach ($domains as $s): ?>
        <tr><td><?= h($s['custom_domain']) ?></td><td><?= h($s['name']) ?></td><td><?= h($s['email']) ?></td></tr>
      <?php endforeach; ?>
    </table></div>
  <?php endif; ?>

  <?php if ($isAdmin && ($spamAccounts = likely_spam_accounts())): ?>
    <div class="notice">
      <span><strong><?= count($spamAccounts) ?> likely spam account<?= count($spamAccounts) === 1 ? '' : 's' ?></strong>: email never confirmed, no websites, never paid, older than 2 days.
        <details><summary class="link small">Show them</summary><span class="small"><?= h(implode(', ', array_map(fn ($a) => $a['email'], array_slice($spamAccounts, 0, 100)))) ?><?= count($spamAccounts) > 100 ? '…' : '' ?></span></details></span>
      <?= admin_button('delete_spam', 'Delete them', [], 'Delete ' . count($spamAccounts) . ' likely spam accounts? This cannot be undone.') ?>
    </div>
  <?php endif; ?>
  <?php if ($isAdmin && ($oldSubs = stripe_old_subscriptions())): ?>
  <div class="card">
    <h2>Still billed in your old Stripe account</h2>
    <p class="muted small">You switched Rowan Copy to a new Stripe account. These subscriptions are still in the old one, so they keep charging there, and changes made there (a cancellation, a failed payment) no longer reach Rowan Copy. For each one, either cancel it in the old Stripe Dashboard and ask the customer to subscribe again on their Billing page, or leave it running and manage it by hand. Click Done once you've dealt with it.</p>
    <div class="table-wrap"><table>
      <tr><th>Customer</th><th>What</th><th>Old subscription</th><th></th></tr>
      <?php foreach ($oldSubs as $o): ?>
        <tr><td><?= h((string) $o['email']) ?></td><td><?= h((string) $o['what']) ?></td><td><code><?= h($o['value']) ?></code></td>
          <td><?= admin_button('old_sub_done', 'Done', ['old_id' => $o['id']]) ?></td></tr>
      <?php endforeach; ?>
    </table></div>
  </div>
  <?php endif; ?>
  <?php if ($isAdmin): $externals = db()->query('SELECT s.id, s.name, s.external_url, u.email FROM sites s JOIN users u ON u.id = s.user_id WHERE s.external_url IS NOT NULL ORDER BY s.id')->fetchAll(); ?>
  <div class="card">
    <h2>Outside websites</h2>
    <p class="muted small">Custom-built websites hosted elsewhere (like rowanheatingandair.com). They show in the customer's My sites with visitor stats, but can't be edited with the builder. If the email has no account yet, one is created and they're emailed a link to set a password.</p>
    <?php foreach ($externals as $x): $xh = preg_replace('#^https://#', '', $x['external_url']); ?>
      <p class="small"><strong><?= h($x['name']) ?></strong> · <?= h($xh) ?> · <?= h($x['email']) ?>
        <?= admin_button('unlink_external', 'Remove', ['site_id' => $x['id']], 'Remove this outside website from the account?') ?><br>
        <span class="muted">Visit counter for its pages: <code class="wrap">&lt;img src="<?= h(base_url('v.php?d=' . $xh)) ?>" alt="" width="1" height="1" style="position:absolute;opacity:0" referrerpolicy="origin"&gt;</code></span></p>
    <?php endforeach; ?>
    <form method="post" class="form-2"><?= csrf_field() ?><input type="hidden" name="action" value="link_external">
      <label>Customer email <input type="email" name="email" required placeholder="theresarowan777@gmail.com"></label>
      <label>Their name (only for a new account) <input name="owner_name" maxlength="100"></label>
      <label>Website name <input name="site_name" required maxlength="80" placeholder="Rowan Heating &amp; Air"></label>
      <label>Website address <input name="url" required placeholder="rowanheatingandair.com"></label>
      <button class="btn btn-sm">Link website</button>
    </form>
  </div>
  <?php endif; ?>

  <h2>Customers</h2>
  <div class="table-wrap"><table>
    <tr><th>Name</th><th>Email</th><th>Plan</th><th>Joined</th><th>Sites</th><th>AI runs / limit</th><th>Actions</th></tr>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= h($r['name']) ?><?= $r['suspended'] ? ' <span class="badge badge-down">Suspended</span>' : '' ?><?= user_role($r) !== 'customer' ? ' <span class="badge">' . h(ucfirst(user_role($r))) . '</span>' : '' ?></td>
        <td><?= h($r['email']) ?><?= $r['email_verified_at'] ? '' : ' <span class="badge">unconfirmed</span>' ?></td>
        <td>
          <?php if (!$isAdmin): ?><?= h(user_plan($r)['name']) ?><?php else: ?>
          <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="set_plan"><input type="hidden" name="user_id" value="<?= (int) $r['id'] ?>">
            <select name="plan" onchange="this.form.submit()" title="Set the plan by hand (no Stripe charge)">
              <?php foreach (plans() as $k => $pl): ?><option value="<?= h($k) ?>" <?= plan_key($r) === $k ? 'selected' : '' ?>><?= h($pl['name']) ?></option><?php endforeach; ?>
            </select></form>
          <?php endif; ?>
          <span class="muted small"><?= h($r['plan_source'] === 'stripe' ? 'Stripe · ' . $r['subscription_status'] : ($r['plan_source'] === 'manual' ? 'set by you' : '')) ?></span>
        </td>
        <td><?= h(substr($r['created_at'], 0, 10)) ?></td>
        <td><?= (int) $r['sites'] ?></td>
        <td><?= (int) $r['gens'] ?> / <?= ai_limit($r) ?></td>
        <td class="admin-actions">
          <?php $canManage = $isAdmin || user_role($r) === 'customer'; ?>
          <?php if ($isAdmin): ?>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="set_limit"><input type="hidden" name="user_id" value="<?= (int) $r['id'] ?>">
            <input name="limit" type="number" min="0" placeholder="limit" value="<?= h($r['ai_limit_override'] === null ? '' : (string) $r['ai_limit_override']) ?>" title="Monthly AI limit (blank = default)"><button class="btn btn-ghost btn-sm">Set</button></form>
          <?php endif; ?>
          <?php if ($canManage): ?>
          <?= admin_button('reset_link', 'Reset link', ['user_id' => $r['id']]) ?>
          <?php if (!$r['email_verified_at']): ?><?= admin_button('verify', 'Confirm email', ['user_id' => $r['id']]) ?><?php endif; ?>
          <?php endif; ?>
          <?php if ($isAdmin): ?>
          <?= $r['suspended']
              ? admin_button('unsuspend', 'Unsuspend', ['user_id' => $r['id']])
              : admin_button('suspend', 'Suspend', ['user_id' => $r['id']], 'Suspend this customer? Their sites go offline.') ?>
          <?php if ((int) $r['id'] !== (int) $user['id'] && user_role($r) !== 'admin'): ?>
            <details class="del-user"><summary class="btn btn-ghost btn-sm btn-danger-text">Delete</summary>
              <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="delete_user"><input type="hidden" name="user_id" value="<?= (int) $r['id'] ?>">
                <label class="small">Type <strong><?= h($r['email']) ?></strong> to delete this account, its websites, messages and email accounts, and cancel its subscriptions. This can't be undone.
                  <input name="confirm_email" autocomplete="off" required></label>
                <button class="btn btn-danger btn-sm">Delete forever</button></form>
            </details>
          <?php endif; ?>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </table></div>

  <h2>Sites</h2>
  <div class="table-wrap"><table>
    <tr><th>Site</th><th>Owner</th><th>Status</th><th>Visits (30d)</th><th>Updated</th><th>Actions</th></tr>
    <?php foreach ($sites as $s): ?>
      <tr>
        <td><?= $s['published_version_id'] ? '<a href="' . h(site_url($s['slug'])) . '" target="_blank" rel="noopener">' . h($s['name']) . '</a>' : h($s['name']) ?>
          <?= $s['custom_domain'] ? '<br><span class="muted small">' . h($s['custom_domain']) . '</span>' : '' ?></td>
        <td><?= h($s['email']) ?></td>
        <td><?= $s['taken_down'] ? 'Taken down' : ($s['published_version_id'] ? 'Live' : 'Draft') ?></td>
        <td><?= number_format((int) $s['views']) ?></td>
        <td><?= h(substr($s['updated_at'], 0, 16)) ?></td>
        <td class="admin-actions"><?= !$isAdmin ? '' : ($s['taken_down']
            ? admin_button('restore_site', 'Restore', ['site_id' => $s['id']])
            : admin_button('takedown', 'Take down', ['site_id' => $s['id']], 'Take this site offline? The owner can\'t republish it until you restore it.'))
          . (!$isAdmin ? '' : (!empty($s['hide_badge']) ? admin_button('badge_on', 'Show badge', ['site_id' => $s['id']]) : admin_button('badge_off', 'Hide badge', ['site_id' => $s['id']]))) ?></td>
      </tr>
    <?php endforeach; ?>
  </table></div>

  <h2>Referrals</h2>
  <?php if (!$referralRows): ?>
    <p class="muted small">No referrals yet. Customers find their link under "Refer a friend".</p>
  <?php else: ?>
    <div class="table-wrap"><table>
      <tr><th>Referred by</th><th>Friend</th><th>Joined</th><th>Status</th></tr>
      <?php foreach ($referralRows as $r): ?>
        <tr><td><?= h($r['referrer']) ?></td><td><?= h($r['friend']) ?></td><td><?= h(substr($r['created_at'], 0, 10)) ?></td>
          <td><?= $r['status'] === 'rewarded' ? 'Rewarded $' . number_format($r['reward_cents'] / 100, 2) : ($r['status'] === 'capped' ? 'Over yearly limit' : 'Signed up') ?></td></tr>
      <?php endforeach; ?>
    </table></div>
  <?php endif; ?>
</div>
<?php page_footer();
