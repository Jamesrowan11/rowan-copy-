<?php
// Tests moving Rowan Copy to a new Stripe account (stripe_account_guard in lib/billing.php).
// Run: php tests/stripe_switch_test.php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$tmp = sys_get_temp_dir() . '/rc-stripeswitch-test-' . bin2hex(random_bytes(4));
mkdir($tmp, 0700, true);
$port = random_int(20000, 40000);
$server = proc_open(['php', '-S', "127.0.0.1:$port", __DIR__ . '/fake_stripe.php'], [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes, null, ['FAKE_STRIPE_DIR' => $tmp] + getenv());
usleep(500000);

$failed = 0;
function check(string $name, bool $ok): void
{
    global $failed;
    echo ($ok ? 'ok   ' : 'FAIL ') . $name . "\n";
    $failed += $ok ? 0 : 1;
}
/** Runs PHP in a fresh process with the given secret key (each request reads config anew). */
function run(string $tmp, int $port, string $key, string $code): string
{
    file_put_contents("$tmp/config.php", '<?php return ' . var_export(['base_url' => 'https://rowancopy.test', 'data_dir' => "$tmp/data",
        'stripe' => ['secret_key' => $key, 'api_base' => "http://127.0.0.1:$port"],
        'plans' => ['free' => ['name' => 'Free'], 'starter' => ['name' => 'Starter']]], true) . ';');
    $script = "$tmp/run.php";
    file_put_contents($script, '<?php require ' . var_export(__DIR__ . '/../lib/bootstrap.php', true) . ";\n" . $code);
    return (string) shell_exec('RC_CONFIG=' . escapeshellarg("$tmp/config.php") . ' php ' . escapeshellarg($script) . ' 2>/dev/null');
}

// Old account: a customer with a plan subscription and a cached mail price.
run($tmp, $port, 'sk_test_old', <<<'PHP'
stripe(); // the site has already been talking to the old account
db()->exec("INSERT INTO users (email, name, password_hash, plan, plan_source, stripe_customer_id, stripe_subscription_id, subscription_status)
    VALUES ('pat@example.com', 'Pat', 'x', 'starter', 'stripe', 'cus_old', 'sub_old', 'active')");
kv_set('stripe_price:rc_mail_lite_300', 'price_old');
PHP);
$out = run($tmp, $port, 'sk_test_old', 'stripe(); echo kv_get("stripe_price:rc_mail_lite_300"), "|", db()->query("SELECT stripe_customer_id FROM users")->fetchColumn();');
check('same key keeps IDs', $out === 'price_old|cus_old');

$out = run($tmp, $port, 'sk_test_old_rotated', 'stripe(); echo kv_get("stripe_price:rc_mail_lite_300"), "|", db()->query("SELECT stripe_customer_id FROM users")->fetchColumn();');
check('a new key for the same account keeps IDs', $out === 'price_old|cus_old');

$out = run($tmp, $port, 'sk_test_new', <<<'PHP'
stripe();
$u = db()->query("SELECT stripe_customer_id, stripe_subscription_id, plan FROM users")->fetch();
echo json_encode(['price' => kv_get('stripe_price:rc_mail_lite_300'), 'user' => $u, 'old' => stripe_old_subscriptions()]);
PHP);
$r = json_decode($out, true);
check('new account clears cached prices', ($r['price'] ?? 'x') === '');
check('new account clears customer and subscription', isset($r['user']) && $r['user']['stripe_customer_id'] === null && $r['user']['stripe_subscription_id'] === null);
check('plan is kept', ($r['user']['plan'] ?? '') === 'starter');
check('old subscription listed for admin', count($r['old'] ?? []) === 1 && $r['old'][0]['value'] === 'sub_old' && $r['old'][0]['email'] === 'pat@example.com');
$out = run($tmp, $port, 'sk_test_new', 'stripe(); echo db()->query("SELECT COUNT(*) FROM stripe_old_ids")->fetchColumn();');
check('runs only once per switch', trim($out) === '2');

// Key swapped before the site ever recorded an account: a saved customer that the new
// account doesn't have means the IDs are old.
exec('rm -rf ' . escapeshellarg("$tmp/data"));
run($tmp, $port, 'sk_test_x', 'db()->exec("INSERT INTO users (email, name, password_hash, stripe_customer_id, stripe_subscription_id) VALUES (\'q@example.com\', \'Q\', \'x\', \'cus_gone\', \'sub_gone\')");');
$out = run($tmp, $port, 'sk_test_other', 'stripe(); echo json_encode(db()->query("SELECT stripe_customer_id FROM users")->fetchColumn());');
check('unrecorded old IDs are detected', trim($out) === 'null');
exec('rm -rf ' . escapeshellarg("$tmp/data"));
run($tmp, $port, 'sk_test_x', 'db()->exec("INSERT INTO users (email, name, password_hash, stripe_customer_id) VALUES (\'r@example.com\', \'R\', \'x\', \'cus_1\')");');
$out = run($tmp, $port, 'sk_test_other2', 'stripe(); echo json_encode(db()->query("SELECT stripe_customer_id FROM users")->fetchColumn());');
check('customers that exist in the account are kept', trim($out) === '"cus_1"');

proc_terminate($server);
exec('rm -rf ' . escapeshellarg($tmp));
echo $failed ? "$failed failed\n" : "all passed\n";
exit($failed ? 1 : 0);
