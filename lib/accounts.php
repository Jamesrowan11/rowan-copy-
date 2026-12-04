<?php
// ============================================================================
// ROWAN COPY: deleting accounts (by the customer, or by an admin) and
// spotting spam sign-ups.
// ============================================================================

declare(strict_types=1);

/**
 * Permanently delete an account: its websites go offline, images and messages
 * are deleted, paid subscriptions stop (with credit for unused time), and its
 * Zoho mailboxes are removed. Problems with outside services are logged, not
 * thrown, so the account is always deleted.
 */
function delete_user_account(int $userId): void
{
    $stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    if (!$user) {
        return;
    }
    $sites = db()->prepare('SELECT * FROM sites WHERE user_id = ?');
    $sites->execute([$userId]);
    foreach ($sites->fetchAll() as $s) {
        try {
            remove_site_hosting($s);
        } catch (Throwable $e) {
            error_log("Rowan Copy: take site {$s['id']} offline on account delete: " . $e->getMessage());
        }
        array_map('unlink', glob(uploads_dir((int) $s['id']) . '/*') ?: []);
        @rmdir(uploads_dir((int) $s['id']));
    }
    if (stripe_enabled()) {
        $subs = [];
        if ($user['stripe_subscription_id'] && in_array($user['subscription_status'], ['active', 'trialing', 'past_due'], true)) {
            $subs[] = (string) $user['stripe_subscription_id'];
        }
        $portals = db()->prepare("SELECT portal_subscription_id FROM sites WHERE user_id = ? AND portal_status IN ('active', 'trialing', 'past_due')");
        $portals->execute([$userId]);
        $subs = array_merge($subs, array_map('strval', $portals->fetchAll(PDO::FETCH_COLUMN)));
        try {
            if ($mailSub = mail_subscription($user)) {
                $subs[] = (string) $mailSub->id;
            }
        } catch (Throwable $e) {
            error_log('Rowan Copy: find email subscription on account delete: ' . $e->getMessage());
        }
        foreach (array_unique(array_filter($subs)) as $subId) {
            try {
                stripe()->subscriptions->cancel($subId, ['prorate' => true, 'invoice_now' => true]);
            } catch (Throwable $e) {
                error_log("Rowan Copy: cancel $subId on account delete: " . $e->getMessage());
            }
        }
        // Domains they bought stop renewing; they stay registered until they expire.
        $domains = db()->prepare("SELECT stripe_subscription_id FROM domain_orders WHERE user_id = ? AND stripe_subscription_id IS NOT NULL");
        $domains->execute([$userId]);
        foreach ($domains->fetchAll(PDO::FETCH_COLUMN) as $subId) {
            try {
                stripe()->subscriptions->update((string) $subId, ['cancel_at_period_end' => true]);
            } catch (Throwable $e) {
                error_log("Rowan Copy: stop domain renewal $subId on account delete: " . $e->getMessage());
            }
        }
    }
    try {
        mail_cleanup_user($userId); // their Zoho mailboxes and domains
    } catch (Throwable $e) {
        error_log('Rowan Copy: Zoho cleanup on account delete: ' . $e->getMessage());
    }
    db()->prepare('DELETE FROM users WHERE id = ?')->execute([$userId]);
}

/**
 * Accounts that look like spam sign-ups: email never confirmed, no websites,
 * never paid, customer role, and older than $days days.
 */
function likely_spam_accounts(int $days = 2): array
{
    $stmt = db()->prepare("SELECT u.id, u.name, u.email, u.created_at FROM users u
        WHERE u.email_verified_at IS NULL AND u.role = 'customer' AND u.plan = 'free'
          AND (u.stripe_customer_id IS NULL OR u.stripe_customer_id = '')
          AND u.created_at < datetime('now', ?)
          AND NOT EXISTS (SELECT 1 FROM sites s WHERE s.user_id = u.id)
        ORDER BY u.created_at");
    $stmt->execute(['-' . $days . ' days']);
    return $stmt->fetchAll();
}
