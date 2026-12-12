# Rowan Copy

An AI website builder for small businesses. Customers create an account, describe their business in plain English, and Claude designs their website. They refine it by asking for changes ("make the header darker", "add a pricing section"), upload their own photos, publish with one click, roll back any change, and read messages from their site's contact form.

Built with plain PHP and SQLite, so it runs on ordinary cPanel / GoDaddy shared hosting. No separate database server is needed.

## The public website (built with Lovable)

The marketing site (Home, Services, Work, About, Pricing, Contact) is designed in Lovable, with scroll-driven animation, and served from your own server as plain HTML files:

- `lovable-site/` is the site's source code, copied from the Lovable project.
- `site/` is the built site that visitors see. It's committed to Git, so the web server never needs Node.js.
- `.htaccess` serves `site/` for `/`, `/services`, `/work`, `/about`, `/pricing` and `/contact`. If `site/` is missing, the built-in PHP pages below are used instead.
- The site's Contact form posts to `api/inquiry.php` (saved to **Admin → Quote requests** and emailed), and Pricing reads live plans from `api/plans.php`.

**Changing the design:** edit it in Lovable, then rebuild on any computer with Node.js 20+ (copy the changed files from Lovable into `lovable-site/` first):
```bash
./build-site.sh
```
Commit `lovable-site/` and `site/`, then pull on the server as usual.

### Built-in PHP pages (fallback)

`index.php` (Home), `services.php`, `work.php`, `about.php`, `pricing.php` and `contact.php` are the Rowan Copy studio website, brought over from the old Node.js site: copywriting services, website plans, and a **Get a quote** form. Quote requests are saved and emailed to `contact_email`, the person gets a confirmation email, and staff work through them on **Admin → Quote requests**.

- Company details (name, tagline, owner, location, contact email) are in `config.php`.
- The copywriting services menu and prices are in `lib/marketing.php`.
- The Work page case studies are placeholders marked with [brackets] in `work.php`. Replace them with real samples.

## Referral program

Every customer has a link under **Refer a friend** (`rowancopy.com/r/CODE`).

- A friend who signs up through it (within 30 days of clicking) gets a **free trial on their first paid plan** (`friend_trial_days`, default 30).
- When that friend makes their **first real payment**, the customer who referred them gets **one month of their plan as credit** on their Stripe balance (Starter's price if they're on Free). Stripe applies it to their next bills automatically, and both people get an email.
- Limits: one reward per friend, `max_rewards_per_year` per customer (default 12), no self-referrals, and only brand-new accounts count.
- Rewards are triggered by Stripe's `invoice.paid` event, so make sure it's selected on your webhook destination.
- **Admin** shows every referral and its status. Settings are under `'referrals'` in `config.php`; set `'enabled' => false` to turn the program off.

## Search engines

- `rowancopy.com/sitemap.xml` lists the public pages; `rowancopy.com/robots.txt` points to it and keeps search engines out of private portal pages.
- In **Google Search Console**, add `rowancopy.com` as a Domain property, verify it with the TXT record Google gives you (DigitalOcean → **Networking → Domains** → rowancopy.com → add a TXT record), then submit `sitemap.xml` under **Sitemaps**.

## Team: admins and employees

Add staff on **Admin → Team**. Each person gets an email invitation to set their password, and you can create their `@rowancopy.com` email account in Zoho Mail at the same time (Zoho Mail must be connected on **Admin → Integrations**).

| | Admin | Employee |
|---|---|---|
| See customers, sites and quote requests | ✓ | ✓ |
| Send customers password reset links, confirm emails | ✓ | ✓ (customers only, never staff) |
| Set plans and AI limits, suspend customers, take down sites | ✓ | |
| Link outside websites to customers, hide the badge, delete accounts | ✓ | |
| Add, change or remove team members | ✓ | |

Emails in `admin_emails` in `config.php` are owner accounts: always admins, and they can't be removed from the Team page, so you can never lock yourself out. Removing someone from the team logs them out immediately; they keep a normal customer account.

## What customers can do

| Feature | Where |
|---|---|
| Sign up, log in, change password or email, delete account | `register.php`, `login.php`, `account.php` |
| Forgot-password emails with one-hour, single-use reset links | `forgot.php`, `reset.php` |
| Email confirmation (required before publishing, when email is set up) | `verify.php` |
| Create up to 10 websites by describing them | `dashboard.php` |
| Chat-style AI editing with a live preview (desktop and phone views) | `editor.php` |
| Publish / take offline; drafts don't affect the live site until published | Editor → Publish |
| Full version history with one-click restore | Editor → History |
| Upload logo and photos for the AI to use | Editor → Images |
| Change the site name and web address | Editor → Settings |
| Connect their own domain (e.g. `mybakery.com`) | Editor → Settings |
| Download the site as an HTML file, duplicate a site, edit the code by hand | Editor → Settings → Tools |
| Visitor counts (today / 7 days / 30 days), no cookies | Editor → Visitors |
| Contact-form inbox with email alerts, mark unread, spreadsheet (CSV) download | `inbox.php` |
| Paid email accounts on their own domain (Zoho Mail): add the domain, buy Mail Lite / Mail Premium accounts, change passwords, delete, webmail and phone settings | `email.php` |
| Portal add-on: a login area on their website for staff and clients | `site-portal.php` |
| Subscribe to a plan, update card, see invoices, switch or cancel (Stripe) | `billing.php` |

Published sites live at `https://your-domain/s/<site-name>`.

As the owner, you get `admin.php`. It shows all customers, sites, visits and this month's AI token usage, and lets you:
- suspend or restore a customer (their sites go offline while suspended)
- take down or restore a single site
- raise or lower one customer's monthly AI limit
- mark an email as confirmed
- create a password reset link to send to a customer by hand
- see which custom domains you still need to connect

Starter **Terms of Service** and **Privacy Policy** pages are at `terms.php` and `privacy.php`. They are templates: fill in the bracketed parts and have a lawyer review them before launch.

## Hosting (DigitalOcean + Caddy)

Rowan Copy runs on DigitalOcean: the builder droplet runs this app at rowancopy.com, and customer
sites with their own domain are published as files and served by Caddy on the web droplets, with
free HTTPS certificates made automatically. Setup scripts, Caddy configs and the DNS records for
Zoho email are in [infra/README.md](infra/README.md). (Plesk is no longer used. An old
`'provider' => 'plesk'` line in config.php is treated the same as `'files'`.)

- Outgoing email (password resets, alerts) goes through ZeptoMail when the `ZEPTOMAIL_TOKEN` secret
  is set (Admin → Email), and through the server's own mail system otherwise.
- The config file lives outside the app folder at `/etc/rowancopy/config.php` (`RC_CONFIG`).
- Tests: `php tests/<name>_test.php` (they use temporary files only).

## Stripe (plans and payments)

1. **Products:** in the Stripe Dashboard → **Product catalog**, create a product for each paid plan (Starter, Business, Pro). Give each one **two recurring prices**: monthly ($15 / $30 / $69) and yearly ($150 / $300 / $690). Copy each price's ID (`price_...`) into `'plans'` in `config.php`: monthly into `stripe_price`, yearly into `stripe_price_yearly`. Plan names, displayed prices, limits (AI edits, sites, email accounts, DNS) and feature lists are all set there. The Billing page shows a Monthly/Yearly switch whenever at least one yearly price is filled in.
2. **API key:** Developers → API keys → copy the **Secret key** into `'stripe' => ['secret_key' => ...]`. Start with your **test mode** key (`sk_test_...`) and test card `4242 4242 4242 4242`, then switch to the live key.
3. **Webhook:** Developers → Webhooks → **Add endpoint** `https://rowancopy.com/stripe-webhook.php` with these events:
   `checkout.session.completed`, `customer.subscription.created`, `customer.subscription.updated`, `customer.subscription.deleted`, `invoice.paid`, `invoice.payment_failed`.
   Copy its **Signing secret** (`whsec_...`) into `'webhook_secret'`.
4. **Customer portal:** Settings → Billing → **Customer portal**: turn it on, allow customers to update payment methods, view invoices and cancel, and allow switching plans with all three products and both of their prices added, so customers can upgrade, downgrade, or move between monthly and yearly.

**Shortcut for steps 1 and 3:** put the secret key in `config.php`, then run
`sudo -u www-data RC_CONFIG=/etc/rowancopy/config.php php cli/stripe-setup.php`. It creates the plan products and prices (from each plan's `price` / `price_yearly`) and the webhook, and prints the price IDs and signing secret to paste into `config.php`. Running it again is safe.

**Moving to a new Stripe account:** put the new account's secret key in `config.php`, run `cli/stripe-setup.php`, and paste what it prints. The first time the site talks to the new account it sets aside every customer and subscription ID from the old account (they don't exist in the new one), so customers get a fresh Stripe customer on their next purchase. Their plans stay as they are. Subscriptions still running in the old account keep charging there and are listed on **Admin → Still billed in your old Stripe account**: cancel each in the old Dashboard and have the customer subscribe again, or keep managing it by hand. A new key for the same account changes nothing.

How it works:
- Customers pick a plan on **Billing** and pay on Stripe's secure checkout page. Their plan switches on as soon as they return.
- Customers switch plans (up, down, monthly ↔ yearly) and cancel right on the **Billing** page. The price difference is charged or credited immediately, and a switch only happens if that payment succeeds. Cancelling keeps the plan until the end of the paid period.
- Renewals, plan changes, failed payments and cancellations come in through the webhook. A failed payment emails the customer and shows a warning in their dashboard. When a subscription ends, they move back to Free; their sites stay online, but they can't add sites beyond the Free limit.
- On **Admin → Customers**, you can set any customer's plan by hand (for customers you bill some other way). Stripe never charges for a plan you set there.
- Every existing account starts on the **Free** plan, so set your current customers' plans on the Admin page after updating.

## Domains: Connect button and selling domains (Name.com)

**Connect a domain the customer already owns.** In the site editor's **Settings**, the customer enters their domain and clicks **Connect**. The portal checks that the domain's DNS points at the load balancer (`hosting` → `lb_ip`, or `server_ip`), then publishes their site on it. The HTTPS certificate is made automatically on the first visit. If the DNS isn't right yet, they're told exactly which A record to add. Staff can see and connect or disconnect these on **Admin → Domains**.

**Sell domains in the portal.** Customers search on **Domains**, pay yearly through Stripe (Name.com's price + your markup), and the portal then:
1. registers the domain at Name.com in the customer's name,
2. points it at your servers (A records for the domain and www),
3. publishes the customer's site on it and links it to the customer. Email on the domain is a separate purchase on the **Email** page (see "Reselling Zoho Mail" below), and its DNS records are added automatically,
4. renews it at Name.com each year when the Stripe renewal invoice is paid. If the customer turns off auto-renew, it simply expires at the end of the year.

Setup:
1. Create a [Name.com](https://www.name.com) account, then go to **Account → Settings → Security → API Token** and create a token. You get a **sandbox** (test) token and a **production** token.
2. In `config.php`, fill in `'namecom'` (see `config.sample.php`): `username`, `token`, and `api_base`. Start with the sandbox (`https://api.dev.name.com/core/v1`) and the sandbox token.
3. Open **Admin → Domains → Test connection**. It shows a test .com price and what customers would pay.
4. Buy a test domain in the sandbox with Stripe test mode. When it works, switch to `https://api.name.com/core/v1` with the production token, and **add funds to your Name.com account**, because registrations are paid from that balance.
5. Make sure `hosting` → `lb_ip` (or `server_ip`) and `mail_domain` are set, and that the Stripe webhook includes `invoice.paid` (it's in the list above).

Domain sales skip Stripe Managed Payments unless you set a `tax_code` under `'namecom'`. Ask your accountant whether domains need sales tax in Maryland.

If a registration fails after payment, the customer sees a message, you get an email, and an admin can click **Retry registration** on **Admin → Domains** (or refund the payment in Stripe).

## Reselling Zoho Mail (customer email accounts)

You buy Zoho Mail accounts wholesale and sell them to customers, billed monthly through Stripe.
Every account lives in **your** Zoho Mail organization (the one rowancopy.com's email uses); each
customer's domain is added to it as an extra domain. Customers never see Zoho's billing.

**What customers pay** is set in `config.php` under `'mail_tiers'` (defaults: **Mail Lite $3/month**,
10 GB; **Mail Premium $7/month**, 50 GB). Plans include no email accounts; every account is paid,
on top of the plan. The pricing page and Billing page show the price automatically. Change the
`cents` there to change the price for accounts bought afterwards.

**One-time setup**
1. In Zoho Mail, use (or buy) a paid organization with **Mail Lite** and **Mail Premium** licenses.
   Zoho bills you per user; buy a few spare licenses of each so new accounts can be assigned right away.
2. On **Admin → Integrations**, connect Zoho (signed in as a Zoho Mail **admin**) with the scope list
   shown there, which includes Zoho Mail. The Zoho Mail card should say **Connected** with your
   organization ID.
3. Make sure Stripe is set up (above), since email accounts are billed through it.

**What happens when a customer buys email**
1. On **Email**, the customer adds their domain. Rowan Copy adds it to your Zoho organization.
   - Bought through Rowan Copy: the MX, SPF, verification and DKIM records are added automatically.
   - Domain elsewhere: they're shown the exact records to add at their domain company.
2. When the domain shows **Verified**, they create accounts, choosing Lite or Premium. The first one
   asks for a card; each account then appears on one monthly Stripe subscription (quantity per kind).
3. Rowan Copy creates the mailbox in Zoho right away.
4. **Your job:** open **Admin → Customer mailboxes**. Every account whose Zoho plan doesn't match what the
   customer pays is listed. In Zoho Mail **Admin Console → Users**, open that user and assign the
   matching license (Mail Lite or Mail Premium), then click **Done**. Do the same when a
   customer switches an account between Lite and Premium.
5. When a customer deletes an account, it's removed from Zoho and from their bill. Lower your Zoho
   license count at renewal if you have too many spare.

**Keep a margin.** Check Zoho's current per-user prices (monthly vs. yearly billing differ) and keep
yours above them, plus Stripe's fee (about 2.9% + 30¢ per charge, spread across all of a customer's
accounts on one invoice).

**Older free accounts.** Accounts made before email was billed are listed on **Admin → Email
accounts** too. Pick a start date (at least 7 days out) to begin billing them; customers are emailed
first, and nothing is charged before that date.

**Alternative: Zoho's partner program.** Zoho also has an official reseller program (Zoho Partners),
where each customer gets their own Zoho organization and you get a partner discount. Rowan Copy
doesn't use it: one organization is simpler and lets the portal create accounts instantly. Consider
it if you grow large enough that the discount matters, or a customer wants their own Zoho admin.

## Setup on cPanel

1. **Create a subdomain or domain** for the app (for example `rowancopy.com` or `app.rowancopy.com`) and note its document root folder.
2. **Upload this repository** into that folder (cPanel → Git Version Control can clone it directly).
3. **Install the PHP libraries.** In cPanel → Terminal, `cd` into the folder and run:
   ```bash
   composer install --no-dev --optimize-autoloader
   ```
4. **Create your config:**
   ```bash
   cp config.sample.php config.php
   ```
   Edit `config.php` and set:
   - `base_url` to your app's address, such as `https://rowancopy.com`
   - `anthropic_api_key` to your Claude API key
   - `admin_emails` to your own email, so you can open `admin.php`
5. **PHP version:** in cPanel → MultiPHP Manager, choose **PHP 8.1 or newer**. Make sure the `pdo_sqlite`, `curl` and `mbstring` extensions are on (cPanel → Select PHP Version → Extensions).
6. **Turn on SSL** (cPanel → SSL/TLS Status → Run AutoSSL), then uncomment the "Force HTTPS" lines in `.htaccess`.
7. Visit your domain, create an account, and build a test site.

The database is created automatically on first visit in `data_dir`. By default that's a `rowancopy_data` folder one level above the app, outside the public web folder. Back that folder up along with `uploads/`.

## Costs and limits

Every design or edit is one Claude API call. To protect your API bill:

- Each plan in `config.php` sets how many designs and edits a customer can run per month (`ai_limit`) and how many sites they can have (`max_sites`). You can override the AI limit for one customer on the Admin page.
- Each customer can make at most 3 AI requests per minute.
- `effort` (`low` / `medium` / `high`) trades design quality for speed and cost. `medium` is a good default.
- `admin.php` shows total tokens used this month. Your exact charges are on the Claude Console billing page. Set a monthly spend limit there too.

## Security notes

- Customer websites are served with a `Content-Security-Policy: sandbox` header and previewed in a sandboxed iframe. Any script on a customer page runs in an isolated origin and cannot read Rowan Copy cookies or act as a logged-in user.
- Passwords are hashed with PHP's `password_hash`. All forms use CSRF tokens, and login and sign-up are rate limited.
- Uploads must be real JPG, PNG, GIF or WebP images (checked by content). They get random file names and are stored in `uploads/`, where `.htaccess` blocks any script from running.
- `config.php`, `lib/`, `vendor/` and dotfiles are blocked from the web by `.htaccess`, and `config.php` is git-ignored.

## Not built yet (good next steps)

- Multi-page sites (each site is currently one page with sections)
- Domain transfers from other registrars
- Two-factor login
