<?php
// ============================================================================
// ROWAN COPY: DOMAIN ORDERS AND CONNECTIONS
//  - Customers buy domains (Name.com, billed yearly through Stripe).
//  - After payment the domain is registered, pointed at this server, created
//    in Plesk (website + email) and connected to the customer's site.
//  - Each renewal payment renews the domain at Name.com for another year.
//  - Customers who already own a domain can connect it with one click once
//    their DNS points here (a Plesk domain alias).
// ============================================================================

declare(strict_types=1);

function domain_order(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM domain_orders WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function user_domain_orders(int $userId): array
{
    $stmt = db()->prepare("SELECT d.*, s.name AS site_name FROM domain_orders d LEFT JOIN sites s ON s.id = d.site_id
        WHERE d.user_id = ? AND d.status NOT IN ('pending') ORDER BY d.id DESC");
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

function set_order(int $id, array $fields): void
{
    $sets = implode(', ', array_map(fn ($k) => "$k = ?", array_keys($fields)));
    db()->prepare("UPDATE domain_orders SET $sets, updated_at = CURRENT_TIMESTAMP WHERE id = ?")
        ->execute([...array_values($fields), $id]);
}

/** Start Stripe Checkout for a yearly domain subscription. Returns the Checkout URL. */
function start_domain_checkout(array $user, string $domain, ?int $siteId, array $contact): string
{
    // Re-check price and availability on the server; never trust the page.
    $result = registrar_check([$domain])[0] ?? null;
    if (!$result || !$result['available'] || $result['domain'] !== $domain) {
        throw new RegistrarError("$domain isn't available any more. Try another name.");
    }
    $s = registrar_settings();
    db()->prepare("INSERT INTO domain_orders (user_id, domain, site_id, wholesale, price_cents, contact, status)
                   VALUES (?, ?, ?, ?, ?, ?, 'pending')")
        ->execute([$user['id'], $domain, $siteId, max($result['wholesale'], $result['renewal']), $result['price_cents'],
            json_encode($contact)]);
    $orderId = (int) db()->lastInsertId();

    $product = ['name' => 'Domain: ' . $domain, 'description' => 'Registration and yearly renewal, managed by Rowan Copy'];
    if ($s['tax_code'] !== '') {
        $product['tax_code'] = $s['tax_code'];
    }
    $params = [
        'mode' => 'subscription',
        'customer' => stripe_customer_id($user),
        'client_reference_id' => (string) $user['id'],
        'line_items' => [[
            'quantity' => 1,
            'price_data' => [
                'currency' => $s['currency'],
                'unit_amount' => $result['price_cents'],
                'recurring' => ['interval' => 'year'],
                'product_data' => $product,
            ],
        ]],
        'metadata' => ['rc_kind' => 'domain', 'domain_order_id' => (string) $orderId],
        'subscription_data' => ['metadata' => ['rc_kind' => 'domain', 'domain_order_id' => (string) $orderId, 'domain' => $domain]],
        'success_url' => base_url('domains.php?paid=' . $orderId . '&session={CHECKOUT_SESSION_ID}'),
        'cancel_url' => base_url('domains.php?q=' . rawurlencode($domain)),
    ];
    // Without a tax code, Stripe's Managed Payments can't take this sale, so it's handled as a normal payment.
    if ($s['tax_code'] === '') {
        $params['managed_payments'] = ['enabled' => false];
    }
    $session = stripe()->checkout->sessions->create($params);
    set_order($orderId, ['stripe_session_id' => $session->id]);
    return (string) $session->url;
}

/**
 * The customer paid: register, point DNS, create in Plesk, connect to their site.
 * Safe to call more than once (from the webhook and from the success page).
 */
function fulfill_domain_order(int $orderId, ?string $subscriptionId = null): void
{
    if ($subscriptionId) {
        db()->prepare("UPDATE domain_orders SET stripe_subscription_id = ? WHERE id = ? AND stripe_subscription_id IS NULL")
            ->execute([$subscriptionId, $orderId]);
    }
    // Only one request gets to register the domain.
    $claim = db()->prepare("UPDATE domain_orders SET status = 'registering', updated_at = CURRENT_TIMESTAMP
        WHERE id = ? AND status IN ('pending', 'paid')");
    $claim->execute([$orderId]);
    if ($claim->rowCount() === 0) {
        return;
    }
    $order = domain_order($orderId);
    $stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$order['user_id']]);
    $user = $stmt->fetch();

    try {
        $registered = registrar_register($order['domain'], (array) json_decode($order['contact'], true), (float) $order['wholesale']);
        $expires = isset($registered['expireDate']) ? gmdate('Y-m-d H:i:s', strtotime((string) $registered['expireDate'])) : gmdate('Y-m-d H:i:s', strtotime('+1 year'));
        set_order($orderId, ['status' => 'registered', 'expires_at' => $expires, 'error' => null]);
    } catch (Throwable $e) {
        set_order($orderId, ['status' => 'failed', 'error' => $e->getMessage()]);
        notify_domain_problem($order, $user, $e->getMessage(), true);
        return;
    }
    // Registered. The rest is setup; a failure here is retried from Admin.
    finish_domain_setup($orderId);
}

/** DNS, Plesk and site connection for a registered domain. Re-runnable. */
function finish_domain_setup(int $orderId): void
{
    $order = domain_order($orderId);
    if (!$order || !in_array($order['status'], ['registered', 'setup_failed', 'active'], true)) {
        return;
    }
    $stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$order['user_id']]);
    $user = $stmt->fetch();
    $domain = $order['domain'];
    try {
        registrar_point_to_server($domain);
        // On Plesk this also lets the customer manage the domain's email accounts in their portal.
        hosting()->addDomain($domain, (int) $user['id'], true);
        // Show their website on it.
        if ($order['site_id']) {
            db()->prepare('UPDATE sites SET custom_domain = ?, domain_connected_at = CURRENT_TIMESTAMP WHERE id = ? AND user_id = ?')
                ->execute([$domain, $order['site_id'], $user['id']]);
            if ($err = sync_site_hosting((int) $order['site_id'])) {
                throw new HostingError($err);
            }
        }
        set_order($orderId, ['status' => 'active', 'error' => null]);
        send_email($user['email'], "$domain is yours",
            "Hi {$user['name']},\n\nYour new domain $domain is registered and being set up. Over the next hour or so it will start showing your website"
            . ($order['site_id'] ? '' : ' (connect it to a website from the editor\'s Settings)') . ", with a secure https certificate shortly after.\n\n"
            . (hosting()->offersEmail() ? "You can create email addresses like you@$domain from your portal: " . base_url('dashboard.php') . "\n\n" : '')
            . 'It renews automatically every year; you can turn that off any time on the Domains page: ' . base_url('domains.php') . "\n\n- Rowan Copy\n");
    } catch (Throwable $e) {
        set_order($orderId, ['status' => 'setup_failed', 'error' => $e->getMessage()]);
        notify_domain_problem($order, $user, $e->getMessage(), false);
    }
}

/**
 * Staff registered the domain by hand (e.g. the API account had no funds):
 * mark the order done without registering it again or touching its DNS, and
 * show the customer's chosen website on it.
 */
function mark_order_registered_by_hand(int $orderId, string $expires): void
{
    $order = domain_order($orderId);
    if (!$order || !in_array($order['status'], ['failed', 'pending', 'paid', 'registering'], true)) {
        throw new RuntimeException('Only orders that failed or are stuck can be marked as registered by hand.');
    }
    $t = strtotime($expires . ' 12:00 UTC');
    if (!$t || $t < time()) {
        throw new RuntimeException('Enter the domain\'s expiry date (from Name.com).');
    }
    set_order($orderId, ['status' => 'active', 'expires_at' => gmdate('Y-m-d H:i:s', $t), 'error' => null]);
    if ($order['site_id']) {
        $taken = db()->prepare('SELECT id FROM sites WHERE custom_domain = ? AND id != ?');
        $taken->execute([$order['domain'], $order['site_id']]);
        if (!$taken->fetchColumn()) {
            db()->prepare('UPDATE sites SET custom_domain = ?, domain_connected_at = COALESCE(domain_connected_at, CURRENT_TIMESTAMP) WHERE id = ? AND user_id = ?')
                ->execute([$order['domain'], $order['site_id'], $order['user_id']]);
            sync_site_hosting((int) $order['site_id']);
        }
    }
}

/**
 * Show a different website on a domain bought through Rowan Copy (or none).
 * The domain is taken off whichever site had it; the chosen site (one of the
 * same customer's) gets it and is republished. A site that had another domain
 * of its own loses that one. Returns a message for the person.
 */
function switch_domain_site(int $orderId, ?int $siteId): string
{
    $order = domain_order($orderId);
    if (!$order) {
        throw new RuntimeException('Domain not found.');
    }
    $domain = (string) $order['domain'];
    $target = null;
    if ($siteId) {
        $stmt = db()->prepare('SELECT * FROM sites WHERE id = ? AND user_id = ?');
        $stmt->execute([$siteId, $order['user_id']]);
        $target = $stmt->fetch() ?: null;
        if (!$target) {
            throw new RuntimeException('Pick one of the customer\'s own websites.');
        }
    }
    // Take the domain off any other site that has it.
    $stmt = db()->prepare('SELECT * FROM sites WHERE custom_domain IN (?, ?)');
    $stmt->execute([$domain, 'www.' . $domain]);
    foreach ($stmt->fetchAll() as $old) {
        if ($target && (int) $old['id'] === (int) $target['id']) {
            continue;
        }
        disconnect_custom_domain($old);
        db()->prepare('UPDATE sites SET custom_domain = NULL WHERE id = ?')->execute([$old['id']]);
    }
    set_order($orderId, ['site_id' => $target ? (int) $target['id'] : null]);
    if (!$target) {
        return "$domain no longer shows a website.";
    }
    // The chosen site may have had a different domain; that one is released.
    if ((string) $target['custom_domain'] !== '' && site_host((string) $target['custom_domain']) !== $domain) {
        disconnect_custom_domain($target);
    }
    $live = in_array($order['status'], ['active', 'registered', 'setup_failed'], true);
    db()->prepare('UPDATE sites SET custom_domain = ?, domain_connected_at = ' . ($live ? 'CURRENT_TIMESTAMP' : 'NULL') . ' WHERE id = ?')
        ->execute([$domain, $target['id']]);
    if (!$live) {
        return "$domain will show {$target['name']} once it's registered.";
    }
    $err = sync_site_hosting((int) $target['id']);
    if ($err) {
        throw new RuntimeException("$domain was switched to {$target['name']}, but publishing it hit a problem: $err");
    }
    return $target['published_version_id']
        ? "$domain now shows {$target['name']}. Give it a minute or two."
        : "$domain is now set to {$target['name']}, which isn't published yet. Publish it to put it live.";
}

function notify_domain_problem(array $order, ?array $user, string $reason, bool $registrationFailed): void
{
    $admins = array_filter(array_merge((array) cfg('admin_emails', []), [(string) cfg('contact_email', '')]));
    foreach (array_unique($admins) as $to) {
        send_email($to, ($registrationFailed ? 'Domain registration failed: ' : 'Domain setup needs attention: ') . $order['domain'],
            "Order #{$order['id']} for {$order['domain']} (customer " . ($user['email'] ?? '?') . ").\n\nReason: $reason\n\n"
            . ($registrationFailed
                ? "The customer has paid but the domain was NOT registered. Retry from Admin → Domains, or refund them in Stripe and cancel the subscription.\n"
                : "The domain IS registered. Fix the issue, then click Retry setup on Admin → Domains.\n")
            . base_url('admin-domains.php') . "\n");
    }
    if ($user && $registrationFailed) {
        send_email($user['email'], "We're finishing your order for {$order['domain']}",
            "Hi {$user['name']},\n\nThanks for your order. We hit a snag registering {$order['domain']} and our team has been notified. "
            . "We'll sort it out or refund you in full, and get back to you within one business day.\n\n- Rowan Copy\n");
    }
}

/** A renewal payment went through: renew the domain for another year. */
function renew_domain_for_subscription(string $subscriptionId): void
{
    $stmt = db()->prepare("SELECT * FROM domain_orders WHERE stripe_subscription_id = ? AND status IN ('active', 'registered', 'setup_failed')");
    $stmt->execute([$subscriptionId]);
    $order = $stmt->fetch();
    if (!$order) {
        return;
    }
    $check = registrar_check([$order['domain']]);
    $limit = max((float) $order['wholesale'], (float) ($check[0]['renewal'] ?? 0)) + 0.01;
    $limit = min($limit, (float) $order['wholesale'] * 1.5); // don't renew at a surprise price
    try {
        $json = registrar_renew($order['domain'], $limit);
        $exp = $json['domain']['expireDate'] ?? null;
        set_order((int) $order['id'], ['expires_at' => $exp ? gmdate('Y-m-d H:i:s', strtotime((string) $exp)) : gmdate('Y-m-d H:i:s', strtotime(($order['expires_at'] ?: 'now') . ' +1 year')), 'error' => null]);
    } catch (Throwable $e) {
        set_order((int) $order['id'], ['error' => 'Renewal failed: ' . $e->getMessage()]);
        $stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$order['user_id']]);
        notify_domain_problem($order, $stmt->fetch() ?: null, 'The customer paid for renewal but Name.com renewal failed: ' . $e->getMessage(), false);
    }
}

/** Keep the order in step with its Stripe subscription (auto-renew on/off, cancelled). */
function sync_domain_subscription(\Stripe\Subscription $sub): void
{
    $orderId = (int) ($sub->metadata['domain_order_id'] ?? 0);
    if (!$orderId) {
        return;
    }
    db()->prepare('UPDATE domain_orders SET stripe_subscription_id = COALESCE(stripe_subscription_id, ?), autorenew = ? WHERE id = ?')
        ->execute([$sub->id, $sub->cancel_at_period_end || $sub->status === 'canceled' ? 0 : 1, $orderId]);
    if ($sub->status === 'canceled') {
        db()->prepare("UPDATE domain_orders SET status = 'expiring' WHERE id = ? AND status IN ('active', 'registered')")->execute([$orderId]);
    }
}

// ---------------------------------------------------------------------------
// Customers' own domains (bought elsewhere): connect with one click
// ---------------------------------------------------------------------------

/**
 * Check DNS and create the Plesk alias for a site's custom domain.
 * @return array{ok:bool, message:string}
 */
function connect_custom_domain(array $site): array
{
    $domain = (string) $site['custom_domain'];
    if ($domain === '') {
        return ['ok' => false, 'message' => 'Add a domain first.'];
    }
    $domain = site_host($domain);
    $ip = hosting()->targetIp();
    $dns = domain_points_here($domain);
    if (!$dns['ok']) {
        if ($dns['root_v6']) {
            return ['ok' => false, 'message' => "$domain has an AAAA (IPv6) record pointing to " . implode(', ', $dns['root_v6'])
                . '. Delete the AAAA records for @ and www, otherwise some visitors and the security certificate would go to the wrong place.'];
        }
        $now = $dns['root'] ? 'It currently points to ' . implode(', ', $dns['root']) . '.' : 'It doesn\'t point anywhere yet.';
        return ['ok' => false, 'message' => "$domain doesn't point to us yet. $now Set an A record for @ and for www to $ip, "
            . 'and delete any other A records for them. DNS changes can take up to a few hours.'];
    }
    // Domains bought through Rowan Copy were already added when they were set up.
    if (!domain_was_bought($domain)) {
        hosting()->addDomain($domain, (int) $site['user_id'], false);
    }
    db()->prepare('UPDATE sites SET domain_connected_at = CURRENT_TIMESTAMP WHERE id = ?')->execute([$site['id']]);
    if ($err = sync_site_hosting((int) $site['id'])) {
        return ['ok' => false, 'message' => "Your DNS is set up correctly, but $err"];
    }
    $www = $dns['www_ok'] ? '' : " Tip: also point www.$domain to $ip so the www address works too.";
    return ['ok' => true, 'message' => "$domain is connected. The secure (https) certificate is created on the first visit.$www"];
}

function disconnect_custom_domain(array $site): void
{
    $domain = (string) $site['custom_domain'];
    if ($domain !== '' && $site['domain_connected_at']) {
        try {
            hosting()->removeDomain(site_host($domain), domain_was_bought($domain));
        } catch (Throwable $e) {
            error_log('Rowan Copy: could not disconnect ' . $domain . ': ' . $e->getMessage());
        }
    }
    db()->prepare('UPDATE sites SET domain_connected_at = NULL WHERE id = ?')->execute([$site['id']]);
}
