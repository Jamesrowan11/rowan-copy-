<?php
// ============================================================================
// ROWAN COPY DOCS: the instruction manual at docs.rowancopy.com (and
// rowancopy.com/docs.php). Each page is lib/docs/<slug>.php; prices and limits
// come from the live settings, so the manual never goes stale.
// ============================================================================

declare(strict_types=1);

/** slug => [group, title, one-line summary] in reading order. */
function docs_pages(): array
{
    return [
        'start' => ['Getting started', 'Welcome to Rowan Copy', 'What Rowan Copy does and how this manual is organized.'],
        'account' => ['Getting started', 'Create your account', 'Sign up, confirm your email, and sign in.'],
        'dashboard' => ['Getting started', 'Your dashboard', 'A tour of My sites, the sidebar and the search box.'],
        'build' => ['Websites', 'Build a new website', 'Describe your business and get a website in about a minute.'],
        'edit' => ['Websites', 'Change your website with AI', 'Ask for changes in plain words and preview them on any screen size.'],
        'visual' => ['Websites', 'Edit on the page', 'Change text, photos, sizes and sections; add widgets, styles, animations and a theme.'],
        'images' => ['Websites', 'Add your photos', 'Upload images and put them on your site.'],
        'publish' => ['Websites', 'Publish, unpublish and history', 'Put changes live, take a site offline, and undo anything.'],
        'settings' => ['Websites', 'Site settings and tools', 'Name, web address, duplicate, download and delete.'],
        'code' => ['Websites', 'Edit your website\'s code', 'Change the HTML by hand on paid plans, safely.'],
        'visitors' => ['Websites', 'Visitors and stats', 'See how many people visit your site.'],
        'inbox' => ['Websites', 'Form messages (Inbox)', 'Read, answer and export what visitors send you.'],
        'domains-buy' => ['Domains', 'Buy a domain', 'Search for a name and buy it, with setup included.'],
        'domains-connect' => ['Domains', 'Connect a domain you already own', 'Point a domain from another company at your site.'],
        'domains-manage' => ['Domains', 'Manage your domains', 'Auto-renew and what happens at renewal time.'],
        'email-setup' => ['Email', 'Set up email on your domain', 'Get you@yourbusiness.com working.'],
        'email-accounts' => ['Email', 'Email accounts and prices', 'Create accounts, pick Lite or Premium, change passwords.'],
        'email-read' => ['Email', 'Read your email anywhere', 'Webmail, phone apps and Outlook/Apple Mail settings.'],
        'portal' => ['Portal add-on', 'The Portal add-on', 'A private sign-in area for your staff and clients.'],
        'portal-people' => ['Portal add-on', 'Invite staff and clients', 'Send invites, resend, and remove access.'],
        'billing' => ['Billing', 'Plans and billing', 'Pick a plan, switch, go yearly, update your card, cancel.'],
        'referrals' => ['Billing', 'Refer a friend', 'Give a free month, get a free month.'],
        'account-settings' => ['Your account', 'Account settings', 'Name, email, password and deleting your account.'],
        'help' => ['Your account', 'Troubleshooting and help', 'Fixes for common problems, and how to reach us.'],
    ];
}

/** Address of a docs page on whichever host is showing the manual. */
function docs_url(string $slug = 'start', string $anchor = ''): string
{
    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    $base = str_starts_with($host, 'docs.') ? '/' . ($slug === 'start' ? '' : $slug) : base_url('docs.php' . ($slug === 'start' ? '' : '?p=' . rawurlencode($slug)));
    return $base . ($anchor !== '' ? '#' . $anchor : '');
}

/**
 * Link to a page of the manual from anywhere in Rowan Copy. Uses docs.<domain>
 * once that address has served a page (so links never point at a host that isn't
 * set up yet); otherwise rowancopy.com/docs.php. config.php 'docs_url' overrides.
 */
function help_url(string $slug = 'start'): string
{
    $docs = (string) cfg('docs_url', '');
    if ($docs === '' && kv_get('docs_host') !== '') {
        $docs = 'https://' . kv_get('docs_host');
    }
    return $docs !== '' ? rtrim($docs, '/') . '/' . ($slug === 'start' ? '' : $slug) : base_url('docs.php' . ($slug === 'start' ? '' : '?p=' . rawurlencode($slug)));
}

/** Small helpers the pages use. */
function d_link(string $slug, string $text, string $anchor = ''): string
{
    return '<a href="' . h(docs_url($slug, $anchor)) . '">' . h($text) . '</a>';
}
function d_app(string $path, string $text): string
{
    return '<a href="' . h(base_url($path)) . '">' . h($text) . '</a>';
}
function d_tip(string $html, string $kind = 'tip'): string
{
    $label = ['tip' => 'Tip', 'note' => 'Good to know', 'warn' => 'Careful'][$kind] ?? 'Tip';
    return '<div class="dc-callout dc-' . h($kind) . '"><strong>' . $label . '</strong><div>' . $html . '</div></div>';
}
function d_steps(array $steps): string
{
    return '<ol class="dc-steps">' . implode('', array_map(fn ($s) => '<li>' . $s . '</li>', $steps)) . '</ol>';
}
function d_app_name(): string
{
    return (string) cfg('app_name', 'Rowan Copy');
}
