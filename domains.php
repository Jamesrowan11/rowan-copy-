<?php
// Search for, buy and manage domains (Name.com, billed yearly through Stripe).
require __DIR__ . '/lib/bootstrap.php';
require __DIR__ . '/lib/layout.php';

$user = require_login();
$errors = [];
$results = [];
$canBuy = plan_feature($user, 'custom_domain');
$ready = registrar_enabled() && stripe_enabled();

/** Turn what was typed into domain names to check: "joes plumbing" -> joesplumbing.com, .net, ... */
function domain_candidates(string $q): array
{
    $q = strtolower(trim($q));
    $q = preg_replace('#^https?://#', '', $q) ?? '';
    $q = preg_replace('/^www\./', '', explode('/', $q)[0]) ?? '';
    $tlds = array_map('strtolower', (array) registrar_settings()['tlds']);
    if (str_contains($q, '.')) {
        [$label, $tld] = explode('.', $q, 2);
        $label = preg_replace('/[^a-z0-9-]/', '', $label) ?? '';
        $names = [$label . '.' . $tld];
        foreach ($tlds as $t) {
            $names[] = $label . '.' . $t;
        }
    } else {
        $label = preg_replace('/[^a-z0-9-]/', '', str_replace(' ', '', $q)) ?? '';
        $names = array_map(fn ($t) => $label . '.' . $t, $tlds);
    }
    $label = trim($label, '-');
    if (strlen($label) < 2 || strlen($label) > 63) {
        return [];
    }
    return array_values(array_unique(array_filter($names, fn ($n) => (bool) normalize_domain($n))));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string) ($_POST['action'] ?? '');
    try {
        if ($action === 'checkout') {
            if (!$canBuy) {
                throw new RegistrarError('Buying a domain needs a paid plan. See Billing to upgrade.');
            }
            if (!throttle('domain-buy:' . $user['id'], 10, 3600)) {
                throw new RegistrarError('Too many attempts. Please wait a bit and try again.');
            }
            $domain = normalize_domain(post_str('domain', 253));
            if ($domain === '') {
                throw new RegistrarError('Invalid domain.');
            }
            $siteId = (int) ($_POST['site_id'] ?? 0) ?: null;
            if ($siteId) {
                owned_site($siteId, $user);
            }
            [$contact, $errors] = validate_registrant($_POST);
            if (!$errors) {
                $url = start_domain_checkout($user, $domain, $siteId, $contact);
                header('Location: ' . $url, true, 303);
                exit;
            }
            $_GET['buy'] = $domain;
        } elseif (in_array($action, ['autorenew_off', 'autorenew_on'], true)) {
            $stmt = db()->prepare("SELECT * FROM domain_orders WHERE id = ? AND user_id = ? AND stripe_subscription_id IS NOT NULL");
            $stmt->execute([(int) ($_POST['order_id'] ?? 0), $user['id']]);
            if ($order = $stmt->fetch()) {
                $off = $action === 'autorenew_off';
                sync_domain_subscription(stripe()->subscriptions->update($order['stripe_subscription_id'], ['cancel_at_period_end' => $off]));
                flash($off ? "{$order['domain']} won't renew. It stays yours until it expires." : "{$order['domain']} will renew automatically each year.");
            }
            redirect('domains.php');
        } elseif ($action === 'switch_site') {
            $own = db()->prepare('SELECT id FROM domain_orders WHERE id = ? AND user_id = ?');
            $own->execute([(int) ($_POST['order_id'] ?? 0), $user['id']]);
            if ($own->fetchColumn()) {
                try {
                    flash(switch_domain_site((int) $_POST['order_id'], (int) ($_POST['site_id'] ?? 0) ?: null));
                } catch (RuntimeException $e) {
                    flash($e->getMessage(), 'err');
                }
            }
            redirect('domains.php');
        }
    } catch (RegistrarError $e) {
        $errors['form'] = $e->getMessage();
        $_GET['buy'] ??= post_str('domain', 253);
    } catch (\Stripe\Exception\ApiErrorException $e) {
        error_log('Rowan Copy Stripe error: ' . $e->getMessage());
        $errors['form'] = 'We couldn\'t start the payment. Please try again in a minute.';
    }
}

// Back from Stripe: set the domain up right away (the webhook does the same; whichever is first wins).
if (isset($_GET['paid'], $_GET['session']) && preg_match('/^cs_[A-Za-z0-9_]+$/', (string) $_GET['session'])) {
    $stmt = db()->prepare('SELECT * FROM domain_orders WHERE id = ? AND user_id = ? AND stripe_session_id = ?');
    $stmt->execute([(int) $_GET['paid'], $user['id'], (string) $_GET['session']]);
    if ($order = $stmt->fetch()) {
        try {
            $session = stripe()->checkout->sessions->retrieve($order['stripe_session_id']);
            if ($session->payment_status === 'paid' || $session->status === 'complete') {
                fulfill_domain_order((int) $order['id'], $session->subscription ? (string) $session->subscription : null);
                $order = domain_order((int) $order['id']);
                flash($order['status'] === 'active' ? "Congratulations, {$order['domain']} is yours! It will be live within the hour."
                    : ($order['status'] === 'failed' ? "Payment received, but we hit a snag registering {$order['domain']}. Our team has been notified and will sort it out or refund you."
                    : "Payment received. We're finishing the setup for {$order['domain']}."), $order['status'] === 'failed' ? 'err' : 'ok');
            }
        } catch (\Stripe\Exception\ApiErrorException $e) {
            error_log('Rowan Copy Stripe error: ' . $e->getMessage());
        }
    }
    redirect('domains.php');
}

$q = trim((string) ($_GET['q'] ?? ''));
if ($q !== '' && $ready) {
    $names = domain_candidates($q);
    if (!$names) {
        $errors['search'] = 'Type a name like joesplumbing or joesplumbing.com.';
    } elseif (!throttle('domain-search:' . $user['id'], 30, 600)) {
        $errors['search'] = 'Too many searches. Please wait a few minutes.';
    } else {
        try {
            $results = registrar_check($names);
            usort($results, fn ($a, $b) => array_search($a['domain'], $names, true) <=> array_search($b['domain'], $names, true));
        } catch (RegistrarError $e) {
            $errors['search'] = 'Domain search isn\'t available right now. Please try again shortly.';
        }
    }
}

$buy = isset($_GET['buy']) ? normalize_domain((string) $_GET['buy']) : '';
$buyQuote = null;
if ($buy !== '' && $ready && $canBuy) {
    try {
        $buyQuote = registrar_check([$buy])[0] ?? null;
    } catch (RegistrarError $e) {
        $errors['form'] = $e->getMessage();
    }
}
$mySites = db()->prepare('SELECT id, name FROM sites WHERE user_id = ? ORDER BY name');
$mySites->execute([$user['id']]);
$mySites = $mySites->fetchAll();
$orders = user_domain_orders((int) $user['id']);
$money = fn (int $cents) => '$' . number_format($cents / 100, 2);
$err = fn ($k) => isset($errors[$k]) ? '<span class="field-error">' . h($errors[$k]) . '</span>' : '';
$nameParts = explode(' ', (string) $user['name'], 2);

$statusTag = function (array $o): string {
    return match ($o['status']) {
        'active' => '<span class="tag tag-ok">' . icon('check') . 'Connected</span>',
        'failed' => '<span class="tag tag-err">Problem: our team is on it</span>',
        'expiring' => '<span class="tag">Won\'t renew</span>',
        default => '<span class="tag tag-accent">Setting up…</span>',
    };
};
page_header('Domains');
?>
<div class="pg">
  <div class="pg-head"><div><h1>Domains</h1><p class="muted">Your website's address on the internet.</p></div></div>
  <?php if (!$ready): ?>
    <div class="notice">Domain sales are coming soon. In the meantime you can connect a domain you already own from your website's Settings.</div>
  <?php else: ?>
    <?php if (registrar_is_sandbox() && is_staff($user)): ?><p class="notice small">Test mode: domains come from Name.com's sandbox and aren't real.</p><?php endif; ?>
    <section class="box hero-box">
      <form method="get" class="dsearch" role="search">
        <label for="dsearch" class="dsearch-label">Find your perfect domain</label>
        <div class="dsearch-row">
          <span class="dsearch-field"><?= icon('search') ?><input id="dsearch" name="q" value="<?= h($q) ?>" placeholder="Try mariasbakery" maxlength="70" required autocomplete="off"></span>
          <button class="btn btn-accent">Search</button>
        </div>
      </form>
      <?= $err('search') ?>

      <?php if ($results): ?>
        <ul class="dresults" aria-live="polite">
          <?php $best = true; foreach ($results as $r): ?>
            <li class="<?= $r['available'] ? '' : 'is-taken' ?>">
              <span class="dname"><?= $r['available'] ? icon('check') : icon('x') ?><span><?= h($r['domain']) ?></span>
                <?php if ($r['available'] && $best): $best = false; ?><span class="tag tag-accent">Best match</span><?php endif; ?></span>
              <?php if ($r['available']): ?>
                <span class="dbuy"><span><strong><?= h($money($r['price_cents'])) ?></strong>/yr</span>
                  <?= $canBuy ? '<a class="btn btn-accent btn-sm" href="' . h(base_url('domains.php?q=' . rawurlencode($q) . '&buy=' . rawurlencode($r['domain']) . '#buy')) . '">Buy</a>'
                    : '<a class="btn btn-ghost btn-sm" href="' . h(base_url('billing.php')) . '">Upgrade to buy</a>' ?></span>
              <?php else: ?>
                <span class="muted small">Taken</span>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
        <p class="muted small">Prices include registration, yearly renewal, DNS setup, and connecting it to your website<?= hosting()->offersEmail() ? ' and email' : '' ?>. Privacy protection is free where the ending allows it.</p>
      <?php endif; ?>
    </section>

    <?php if ($buyQuote && $buyQuote['available']): ?>
      <section class="box checkout" id="buy">
        <div class="checkout-sum">
          <h2>Checkout</h2>
          <div class="sum-row"><span><?= h($buy) ?> · 1 year</span><span><?= h($money($buyQuote['price_cents'])) ?></span></div>
          <div class="sum-row muted"><span>Privacy protection</span><span>Free</span></div>
          <div class="sum-row muted"><span>Renews yearly, cancel any time</span><span></span></div>
          <div class="sum-row sum-total"><span>Total today</span><span><?= h($money($buyQuote['price_cents'])) ?></span></div>
        </div>
        <p class="muted small">Domain registries require the owner's contact details. They're kept private where the domain ending allows it.</p>
        <?php if (isset($errors['form'])): ?><p class="error"><?= h($errors['form']) ?></p><?php endif; ?>
        <form method="post" class="form-2">
          <?= csrf_field() ?><input type="hidden" name="action" value="checkout"><input type="hidden" name="domain" value="<?= h($buy) ?>">
          <label>First name <input name="first_name" required value="<?= h($_POST['first_name'] ?? $nameParts[0]) ?>" autocomplete="given-name"><?= $err('first_name') ?></label>
          <label>Last name <input name="last_name" required value="<?= h($_POST['last_name'] ?? ($nameParts[1] ?? '')) ?>" autocomplete="family-name"><?= $err('last_name') ?></label>
          <label>Business (optional) <input name="company" value="<?= h($_POST['company'] ?? '') ?>" autocomplete="organization"></label>
          <label>Email <input type="email" name="email" required value="<?= h($_POST['email'] ?? $user['email']) ?>" autocomplete="email"><?= $err('email') ?></label>
          <label>Street address <input name="address1" required value="<?= h($_POST['address1'] ?? '') ?>" autocomplete="address-line1"><?= $err('address1') ?></label>
          <label>Apt, suite (optional) <input name="address2" value="<?= h($_POST['address2'] ?? '') ?>" autocomplete="address-line2"></label>
          <label>City <input name="city" required value="<?= h($_POST['city'] ?? '') ?>" autocomplete="address-level2"><?= $err('city') ?></label>
          <label>State <input name="state" maxlength="60" placeholder="MD" value="<?= h($_POST['state'] ?? '') ?>" autocomplete="address-level1"><?= $err('state') ?></label>
          <label>ZIP code <input name="zip" required value="<?= h($_POST['zip'] ?? '') ?>" autocomplete="postal-code"><?= $err('zip') ?></label>
          <label>Country <input name="country" maxlength="2" value="<?= h($_POST['country'] ?? 'US') ?>" autocomplete="country"><?= $err('country') ?></label>
          <label>Phone <input type="tel" name="phone" required placeholder="410-555-1234" value="<?= h($_POST['phone'] ?? '') ?>" autocomplete="tel"><?= $err('phone') ?></label>
          <label>Show this website on it
            <select name="site_id">
              <option value="">Not yet, I'll connect it later</option>
              <?php foreach ($mySites as $s): ?><option value="<?= (int) $s['id'] ?>" <?= count($mySites) === 1 ? 'selected' : '' ?>><?= h($s['name']) ?></option><?php endforeach; ?>
            </select>
          </label>
          <button class="btn btn-lg btn-accent btn-block">Continue to payment</button>
        </form>
      </section>
    <?php elseif ($buy !== '' && $canBuy): ?>
      <p class="error"><?= h($buy) ?> isn't available. Try another name.</p>
    <?php elseif (!$canBuy): ?>
      <p class="notice small">Buying a domain is included with paid plans. <a href="<?= h(base_url('billing.php')) ?>">See plans</a></p>
    <?php endif; ?>
  <?php endif; ?>

  <h2 class="pg-h2">My domains</h2>
  <?php if (!$orders): ?>
    <div class="box empty"><span class="empty-icon"><?= icon('globe') ?></span><h2>No domains yet</h2>
      <p class="muted"><?= $ready ? 'Search above to find one you love.' : 'Domains you buy will show up here.' ?> Already own one? Connect it from your website's Settings.</p></div>
  <?php else: ?>
    <div class="dlist">
      <?php foreach ($orders as $o): ?>
        <section class="box drow">
          <span class="tile"><?= icon('globe') ?></span>
          <div class="drow-main">
            <strong><?= h($o['domain']) ?></strong>
            <div class="tags">
              <?= $statusTag($o) ?>
              <?php if ($o['expires_at']): ?><span class="tag"><?= $o['autorenew'] ? 'Renews' : 'Expires' ?> <?= h(date('M j, Y', strtotime($o['expires_at'] . ' UTC'))) ?></span><?php endif; ?>
            </div>
          </div>
          <?php if ($mySites): ?>
            <form method="post" class="site-pick"><?= csrf_field() ?><input type="hidden" name="action" value="switch_site"><input type="hidden" name="order_id" value="<?= (int) $o['id'] ?>">
              <label class="sr-only" for="pick-<?= (int) $o['id'] ?>">Website shown on <?= h($o['domain']) ?></label>
              <select id="pick-<?= (int) $o['id'] ?>" name="site_id" onchange="this.form.requestSubmit()">
                <option value="">Shows no website</option>
                <?php foreach ($mySites as $ms): ?><option value="<?= (int) $ms['id'] ?>" <?= (int) $o['site_id'] === (int) $ms['id'] ? 'selected' : '' ?>>Shows <?= h($ms['name']) ?></option><?php endforeach; ?>
              </select>
              <noscript><button class="btn btn-ghost btn-sm">Switch</button></noscript>
            </form>
          <?php endif; ?>
          <?php if ($o['stripe_subscription_id'] && in_array($o['status'], ['active', 'registered', 'setup_failed', 'expiring'], true)): ?>
            <form method="post" class="switch-form"<?= $o['autorenew'] ? ' data-confirm="Turn off auto-renew? The domain will expire at the end of its year and could be bought by someone else."' : '' ?>>
              <?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int) $o['id'] ?>">
              <input type="hidden" name="action" value="<?= $o['autorenew'] ? 'autorenew_off' : 'autorenew_on' ?>">
              <button class="switch" role="switch" aria-checked="<?= $o['autorenew'] ? 'true' : 'false' ?>"><span class="switch-label">Auto-renew</span><span class="switch-track" aria-hidden="true"><i></i></span></button>
            </form>
          <?php endif; ?>
        </section>
      <?php endforeach; ?>
    </div>
    <?php if (hosting()->offersEmail()): ?>
    <p class="muted small">Set up email for your domains on the <a class="link-accent" href="<?= h(base_url('email.php')) ?>">Email</a> page.</p>
    <?php endif; ?>
  <?php endif; ?>
</div>
<?php page_footer();
