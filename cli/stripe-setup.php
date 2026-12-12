<?php
// ============================================================================
// Sets up a (new) Stripe account for Rowan Copy, using the secret key already in
// config.php. Safe to run more than once: it finds what it made before.
//   1. Creates a product per paid plan, with a monthly and a yearly price taken
//      from the plan's 'price' and 'price_yearly' in config.php ($15/month etc.).
//   2. Creates the webhook endpoint <base_url>/stripe-webhook.php with the events
//      Rowan Copy needs, and prints its signing secret (shown only once by Stripe).
// It then prints the lines to paste into config.php. It changes nothing on disk.
//   sudo -u www-data RC_CONFIG=/etc/rowancopy/config.php php cli/stripe-setup.php
// ============================================================================
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../lib/bootstrap.php';

if (!stripe_enabled()) {
    fwrite(STDERR, "Put the new account's secret key in config.php first ('stripe' => ['secret_key' => ...]).\n");
    exit(1);
}
$stripe = stripe();
$account = $stripe->accounts->retrieve();
$name = (string) ($account->settings->dashboard->display_name ?? $account->business_profile->name ?? '');
$key = (string) cfg('stripe')['secret_key'];
echo 'Stripe account: ' . $account->id . ($name !== '' ? " ($name)" : '') . (str_starts_with($key, 'sk_test_') ? ' [TEST MODE]' : ' [LIVE]') . "\n\n";

/** "$15/month" -> 1500; '' when there's no number. */
function cents_from(string $label): int
{
    return preg_match('/(\d+(?:\.\d{1,2})?)/', str_replace(',', '', $label), $m) ? (int) round((float) $m[1] * 100) : 0;
}

$lines = [];
foreach (plans() as $planKey => $plan) {
    $month = cents_from((string) ($plan['price'] ?? ''));
    $year = cents_from((string) ($plan['price_yearly'] ?? ''));
    if ($planKey === 'free' || $month <= 0) {
        continue;
    }
    $product = null;
    $ids = ['month' => '', 'year' => ''];
    foreach (['month' => $month, 'year' => $year] as $interval => $cents) {
        if ($cents <= 0) {
            continue;
        }
        $lookup = "rc_plan_{$planKey}_{$interval}_{$cents}";
        $found = $stripe->prices->all(['lookup_keys' => [$lookup], 'active' => true, 'limit' => 1]);
        if (!empty($found->data[0])) {
            $ids[$interval] = (string) $found->data[0]->id;
            $product = $product ?? (string) $found->data[0]->product;
            continue;
        }
        if ($product === null) {
            $product = (string) $stripe->products->create([
                'name' => 'Rowan Copy ' . $plan['name'],
                'metadata' => ['rc_kind' => 'plan', 'rc_plan' => $planKey],
            ])->id;
        }
        $ids[$interval] = (string) $stripe->prices->create([
            'product' => $product,
            'currency' => 'usd',
            'unit_amount' => $cents,
            'recurring' => ['interval' => $interval],
            'lookup_key' => $lookup,
            'metadata' => ['rc_kind' => 'plan', 'rc_plan' => $planKey],
        ])->id;
    }
    printf("%-9s %s  monthly %s  yearly %s\n", $plan['name'], $product, $ids['month'], $ids['year'] ?: '(none)');
    $lines[] = "  $planKey:  'stripe_price' => '{$ids['month']}', 'stripe_price_yearly' => '{$ids['year']}',";
}

$url = base_url('stripe-webhook.php');
$events = ['checkout.session.completed', 'customer.subscription.created', 'customer.subscription.updated',
    'customer.subscription.deleted', 'invoice.paid', 'invoice.payment_failed'];
$secret = '';
$existing = null;
foreach ($stripe->webhookEndpoints->all(['limit' => 100])->autoPagingIterator() as $we) {
    if ($we->url === $url) {
        $existing = $we;
        break;
    }
}
if ($existing) {
    $stripe->webhookEndpoints->update($existing->id, ['enabled_events' => $events, 'disabled' => false]);
    echo "\nWebhook $url already exists ({$existing->id}); its events are up to date.\n"
        . "Stripe only shows its signing secret once. If you don't have it, open it in the Stripe Dashboard\n"
        . "(Developers -> Webhooks) and click Reveal next to Signing secret.\n";
} else {
    $we = $stripe->webhookEndpoints->create(['url' => $url, 'enabled_events' => $events, 'description' => 'Rowan Copy']);
    $secret = (string) $we->secret;
    echo "\nCreated webhook $url ({$we->id}).\n";
}

echo "\n---- Put these in /etc/rowancopy/config.php ----\n";
echo "In 'plans', set each plan's two price IDs:\n" . implode("\n", $lines) . "\n";
if ($secret !== '') {
    echo "In 'stripe', set:  'webhook_secret' => '$secret',\n";
}
echo "\nThen in the Stripe Dashboard: Settings -> Billing -> Customer portal: turn it on and add the plans above\n"
    . "so customers can switch and cancel. Old customers' IDs are set aside automatically the first time the\n"
    . "site talks to the new account; see Admin -> 'Still billed in your old Stripe account'.\n";
