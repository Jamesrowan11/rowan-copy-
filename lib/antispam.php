<?php
// ============================================================================
// ROWAN COPY: keeping bots out of the sign-up form.
//  - A signed, timed token in each form: bots that post instantly, replay an
//    old page, or never load the page fail it.
//  - A hidden "trap" field people never see or fill in.
//  - Content checks: links or email addresses in a name, throwaway email
//    services, and a site-wide cap on sign-ups per hour.
// Bots are told something went wrong, never which check stopped them.
// ============================================================================

declare(strict_types=1);

const SPAM_MIN_SECONDS = 3;          // faster than a person can type
const SPAM_MAX_SECONDS = 6 * 3600;   // page left open too long: ask to reload

function spam_key(): string
{
    $k = kv_get('form_token_key');
    if ($k === '') {
        $k = bin2hex(random_bytes(32));
        kv_set('form_token_key', $k);
    }
    return $k;
}

/** Hidden fields for a protected form: the timed token and the trap. */
function spam_fields(string $form): string
{
    $t = (string) time();
    $sig = hash_hmac('sha256', "$form|$t", spam_key());
    return '<input type="hidden" name="_ft" value="' . h("$t.$sig") . '">'
        . '<div class="hp" aria-hidden="true"><label>Leave this empty <input type="text" name="company_url" tabindex="-1" autocomplete="off"></label></div>';
}

/** 'ok', 'trap', 'fast', 'old' or 'bad' for a submitted protected form. */
function spam_check(string $form): string
{
    if (trim((string) ($_POST['company_url'] ?? '')) !== '') {
        return 'trap';
    }
    $parts = explode('.', (string) ($_POST['_ft'] ?? ''), 2);
    if (count($parts) !== 2 || !ctype_digit($parts[0])
        || !hash_equals(hash_hmac('sha256', "$form|{$parts[0]}", spam_key()), $parts[1])) {
        return 'bad';
    }
    $age = time() - (int) $parts[0];
    if ($age < SPAM_MIN_SECONDS) {
        return 'fast';
    }
    return $age > SPAM_MAX_SECONDS ? 'old' : 'ok';
}

/** Names with links, email addresses or markup are bots advertising something. */
function spam_name(string $name): bool
{
    return (bool) preg_match('~https?:|www\.|\.(com|net|ru|xyz|top|info|biz|click)\b|@|<|>|\[url|t\.me/~i', $name)
        || mb_strlen($name) > 80;
}

/** Throwaway inbox services used for fake sign-ups. config.php 'blocked_email_domains' adds more. */
function spam_email(string $email): bool
{
    $domain = strtolower((string) substr(strrchr($email, '@') ?: '', 1));
    $blocked = array_merge([
        'mailinator.com', 'guerrillamail.com', 'guerrillamail.net', 'sharklasers.com', 'grr.la', '10minutemail.com',
        'temp-mail.org', 'tempmail.com', 'tempmail.net', 'throwawaymail.com', 'yopmail.com', 'getnada.com', 'nada.email',
        'trashmail.com', 'dispostable.com', 'maildrop.cc', 'mintemail.com', 'fakeinbox.com', 'mohmal.com', 'emailondeck.com',
        'tempinbox.com', 'spamgourmet.com', 'mailnesia.com', 'moakt.com', 'tmail.ws', 'tmpmail.org', 'burnermail.io',
    ], array_map('strtolower', (array) cfg('blocked_email_domains', [])));
    return $domain === '' || in_array($domain, $blocked, true);
}
