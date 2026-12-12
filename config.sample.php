<?php
// ============================================================================
// ROWAN COPY: CONFIGURATION
// ============================================================================
// Copy this file to config.php and fill in your values.
// config.php is git-ignored so your API key never ends up in the repository.
// ============================================================================

return [
    // Public URL of this app, no trailing slash.
    'base_url' => 'https://rowancopy.com',

    // Your Claude API key from https://platform.claude.com.
    // You can leave this empty and set the ANTHROPIC_API_KEY environment variable instead.
    'anthropic_api_key' => '',

    // Model used to design websites, and how hard it thinks.
    // effort: 'low' | 'medium' | 'high'. Higher means better designs but slower and more expensive.
    'model'  => 'claude-opus-5-5',
    'effort' => 'medium',

    // Where the SQLite database and other private data live.
    // This MUST be outside public_html so nobody can download it.
    // The default is one folder above this app: /home/<account>/rowancopy_data
    'data_dir' => dirname(__DIR__) . '/rowancopy_data',

    // --- Plans -----------------------------------------------------------------
    // What each plan includes. Customers subscribe on the Billing page through Stripe.
    // For each paid plan, create a Product in Stripe (Dashboard -> Product catalog)
    // with TWO recurring prices, one monthly and one yearly, and paste their Price IDs
    // (price_...) below. Leave a yearly ID empty to offer that plan monthly only.
    // Change names, prices and limits to suit you; 'free' must always exist.
    //   ai_limit       AI designs and edits per month
    //   max_sites      websites
    //   edit_code      can edit their website's code by hand (they see a warning first).
    //                  Left out: allowed on every plan except free.
    'plans' => [
        'free' => [
            'name' => 'Free', 'price' => '$0', 'price_yearly' => '$0',
            'stripe_price' => '', 'stripe_price_yearly' => '',
            'ai_limit' => 5, 'max_sites' => 1,
            'custom_domain' => false, 'remove_badge' => false, 'edit_code' => false,
            'features' => ['1 website', '5 AI designs or edits a month', 'Free rowancopy.com web address',
                'Contact-form inbox and visitor stats', 'Email support'],
        ],
        'starter' => [
            'name' => 'Starter', 'price' => '$15/month', 'price_yearly' => '$150/year',
            'stripe_price' => '', 'stripe_price_yearly' => '',
            'ai_limit' => 30, 'max_sites' => 1,
            'custom_domain' => true, 'remove_badge' => true,
            'edit_code' => true,
            'features' => ['1 website', '30 AI designs or edits a month', 'Use your own domain', 'No Rowan Copy badge',
                'Edit your website\'s code', 'Email support'],
        ],
        'business' => [
            'name' => 'Business', 'price' => '$30/month', 'price_yearly' => '$300/year',
            'stripe_price' => '', 'stripe_price_yearly' => '',
            'ai_limit' => 75, 'max_sites' => 3,
            'custom_domain' => true, 'remove_badge' => true,
            'features' => ['3 websites', '75 AI designs or edits a month', 'Use your own domain', 'No Rowan Copy badge',
                'Edit your website\'s code',
                'Priority support'],
            'edit_code' => true,
        ],
        'pro' => [
            'name' => 'Pro', 'price' => '$69/month', 'price_yearly' => '$690/year',
            'stripe_price' => '', 'stripe_price_yearly' => '',
            'ai_limit' => 200, 'max_sites' => 10,
            'custom_domain' => true, 'remove_badge' => true,
            'features' => ['10 websites', '200 AI designs or edits a month', 'Use your own domain', 'No Rowan Copy badge',
                'Edit your website\'s code',
                'Priority support and a monthly check-in'],
            'edit_code' => true,
        ],
    ],

    // --- Referral program -------------------------------------------------------
    // Friends who sign up through a customer's link (rowancopy.com/r/CODE) get a free
    // trial on their first paid plan. When they make their first real payment, the
    // customer who referred them gets one month of their plan as credit on their bill.
    'referrals' => [
        'enabled' => true,
        'friend_trial_days' => 30,
        'max_rewards_per_year' => 12,
    ],

    // --- Domain sales (Name.com reseller account) --------------------------------
    // Name.com → Account → API settings: create an API token. Start with the
    // sandbox (api.dev.name.com, uses your sandbox username and token, nothing is
    // really registered); switch api_base to https://api.name.com/core/v1 and use
    // your production token to sell real domains.
    'namecom' => [
        'username' => '',
        'token' => '',
        'api_base' => 'https://api.dev.name.com/core/v1',
        'markup' => 5.00,           // added to Name.com's yearly price (rounded up to .99)
        'tlds' => ['com', 'net', 'org', 'co', 'us'],
        // Stripe product tax code for domain sales. Leave empty to sell domains as
        // regular (not Managed Payments) charges; ask your accountant about tax.
        'tax_code' => '',
    ],

    // --- Email accounts (Zoho Mail, resold) ------------------------------------
    // Customers buy email accounts on their domain on the Email page, and every
    // account is billed monthly through Stripe on top of their plan (plans include
    // none). Each one is a mailbox in YOUR Zoho Mail organization; see the README
    // section "Reselling Zoho Mail". You can change the names, storage text and
    // prices here; leave this out to use the defaults shown. Prices are in cents.
    // A new price only applies to accounts bought after the change.
    'mail_tiers' => [
        'lite'    => ['name' => 'Mail Lite',    'storage' => '10 GB', 'cents' => 300], // $3/month (Zoho Mail Lite)
        'premium' => ['name' => 'Mail Premium', 'storage' => '50 GB', 'cents' => 700], // $7/month (Zoho Mail Premium)
    ],

    // --- Portal add-on -----------------------------------------------------------
    // A login area on a customer's website for their staff and clients, billed
    // monthly per website through Stripe. Leave this out to use these defaults.
    'portal' => [
        'cents'       => 1500, // $15/month per website
        'max_staff'   => 10,
        'max_clients' => 200,
    ],

    // --- Stripe ----------------------------------------------------------------
    // Dashboard -> Developers -> API keys: the Secret key (sk_live_... or sk_test_...).
    // Webhook secret (whsec_...): Dashboard -> Developers -> Webhooks -> add endpoint
    // https://rowancopy.com/stripe-webhook.php (see the README for which events).
    'stripe' => [
        'secret_key' => '',
        'webhook_secret' => '',
    ],

    // Set to false to close sign-ups (existing customers can still log in).
    'allow_signups' => true,

    // --- Email -----------------------------------------------------------------
    // The address Rowan Copy sends from: password resets, email confirmations and
    // new-message alerts. Use an address on your own domain (e.g. noreply@rowancopy.com).
    // Leave empty to turn all email off. The MAIL_FROM environment variable overrides it.
    // Email goes through ZeptoMail when the ZEPTOMAIL_TOKEN environment variable is set
    // (never put the token in this file), otherwise through the server's own mail system.
    'mail_from' => '',

    // Require customers to confirm their email before they can publish a site.
    // (Only applies when mail_from is set.)
    'require_email_verification' => true,

    // --- Your business --------------------------------------------------------
    // Shown on the public website (Home, About, Contact, footer).
    'company_name'  => 'Rowan Copy',
    'tagline'       => 'Clean copy for small businesses',
    'owner_name'    => 'Landen Rowan',
    'location'      => 'Howard County, Maryland',
    // Where quote requests from the Contact page are emailed, and the public contact address.
    'contact_email' => 'landen@rowancopy.com',
    // Domain for team email accounts created on Admin -> Team (defaults to base_url's domain).
    'mail_domain'   => 'rowancopy.com',
    'support_email' => 'support@rowancopy.com',

    // Show a small "Made with Rowan Copy" link in the corner of published sites.
    'show_badge' => true,

    // Your server's public IP address. Shown to customers connecting their own domain.
    'server_ip' => '',

    // Where customer sites with their own domain are hosted: DigitalOcean + Caddy.
    // Sites are published as files to sites_root, and customers point their domain
    // at lb_ip (or server_ip when there's no load balancer). See infra/README.md.
    'hosting' => [
        'provider'      => 'files',
        'sites_root'    => '/srv/sites',
        'releases_root' => '/srv/releases',
        'lb_ip'         => '', // the DigitalOcean load balancer's IP
    ],

    // Owner accounts: always admins, and can never be removed from the team.
    // Add other admins and employees on Admin -> Team instead of here.
    'admin_emails' => [
        // 'you@example.com',
    ],
];
