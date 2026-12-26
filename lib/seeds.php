<?php
// ============================================================================
// ROWAN COPY: one-time setup steps that run on the first web request after a
// deploy (each runs once, remembered in the kv table).
// ============================================================================

declare(strict_types=1);

const SEED_ROWANHVAC = [
    'email' => 'theresarowan777@gmail.com',
    'name' => 'Theresa Rowan',
    'site' => 'Rowan Heating & Air',
    'slug' => 'rowan-heating-air',
    'html' => __DIR__ . '/seeds/rowanheatingandair.html',
];

function run_seeds(): void
{
    if (PHP_SAPI !== 'cli' && kv_get('seed:rowanhvac-nobadge') === '') {
        kv_set('seed:rowanhvac-nobadge', 'done ' . gmdate('c'));
        db()->prepare('UPDATE sites SET hide_badge = 1 WHERE slug = ?')->execute([SEED_ROWANHVAC['slug']]);
    }
    if (PHP_SAPI !== 'cli' && kv_get('seed:rowanhvac') !== '' && kv_get('seed:rowanhvac-v2') === '') {
        kv_set('seed:rowanhvac-v2', 'running ' . gmdate('c')); // one request only
        try {
            kv_set('seed:rowanhvac-v2', seed_rowanhvac_redesign() . ' ' . gmdate('c'));
        } catch (Throwable $e) {
            kv_set('seed:rowanhvac-v2', 'failed ' . gmdate('c') . ': ' . $e->getMessage());
            error_log('Rowan Copy seed rowanhvac-v2: ' . $e->getMessage());
        }
    }
    if (PHP_SAPI !== 'cli' && str_starts_with(kv_get('seed:rowanhvac-v2'), 'done') && kv_get('seed:rowanhvac-hero') === '') {
        kv_set('seed:rowanhvac-hero', 'running ' . gmdate('c')); // one request only
        try {
            kv_set('seed:rowanhvac-hero', seed_rowanhvac_team_photo() . ' ' . gmdate('c'));
        } catch (Throwable $e) {
            kv_set('seed:rowanhvac-hero', 'failed ' . gmdate('c') . ': ' . $e->getMessage());
            error_log('Rowan Copy seed rowanhvac-hero: ' . $e->getMessage());
        }
    }
    if (PHP_SAPI !== 'cli' && str_starts_with(kv_get('seed:rowanhvac-hero'), 'done') && kv_get('seed:rowanhvac-hero-publish') === '') {
        kv_set('seed:rowanhvac-hero-publish', 'running ' . gmdate('c')); // one request only
        try {
            kv_set('seed:rowanhvac-hero-publish', seed_rowanhvac_publish_team_photo() . ' ' . gmdate('c'));
        } catch (Throwable $e) {
            kv_set('seed:rowanhvac-hero-publish', 'failed ' . gmdate('c') . ': ' . $e->getMessage());
            error_log('Rowan Copy seed rowanhvac-hero-publish: ' . $e->getMessage());
        }
    }
    if (PHP_SAPI !== 'cli' && kv_get('seed:rowanhvac') !== '' && kv_get('seed:rowanhvac-area-brands') === '') {
        kv_set('seed:rowanhvac-area-brands', 'running ' . gmdate('c')); // one request only
        try {
            kv_set('seed:rowanhvac-area-brands', seed_rowanhvac_area_brands() . ' ' . gmdate('c'));
        } catch (Throwable $e) {
            kv_set('seed:rowanhvac-area-brands', 'failed ' . gmdate('c') . ': ' . $e->getMessage());
            error_log('Rowan Copy seed rowanhvac-area-brands: ' . $e->getMessage());
        }
    }
    if (PHP_SAPI === 'cli' || kv_get('seed:rowanhvac') !== '') {
        return;
    }
    kv_set('seed:rowanhvac', 'running ' . gmdate('c')); // one request only
    try {
        seed_rowanhvac();
        kv_set('seed:rowanhvac', 'done ' . gmdate('c'));
    } catch (Throwable $e) {
        kv_set('seed:rowanhvac', 'failed ' . gmdate('c') . ': ' . $e->getMessage());
        error_log('Rowan Copy seed rowanhvac: ' . $e->getMessage());
    }
}

/**
 * rowanheatingandair.com's home page becomes an editable Rowan Copy website in
 * Theresa Rowan's account (created if needed). The HVAC site shows whatever she
 * publishes here, at https://rowanheatingandair.com/ (see that repo's src/app/route.ts).
 */
function seed_rowanhvac(): void
{
    $s = SEED_ROWANHVAC;
    $pdo = db();
    $t = $pdo->prepare('SELECT * FROM users WHERE email = ?');
    $t->execute([$s['email']]);
    $user = $t->fetch();
    $new = false;
    if (!$user) {
        $pdo->prepare('INSERT INTO users (email, name, password_hash, email_verified_at) VALUES (?, ?, ?, CURRENT_TIMESTAMP)')
            ->execute([$s['email'], $s['name'], password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT)]);
        $t->execute([$s['email']]);
        $user = $t->fetch();
        $new = true;
    }
    // Replace an "outside website" listing of the same site, if staff added one.
    $pdo->prepare("DELETE FROM sites WHERE user_id = ? AND external_url IN ('https://rowanheatingandair.com', 'https://www.rowanheatingandair.com')")
        ->execute([$user['id']]);
    $taken = $pdo->prepare('SELECT user_id FROM sites WHERE slug = ?');
    $taken->execute([$s['slug']]);
    if (($owner = $taken->fetchColumn()) !== false) {
        if ((int) $owner === (int) $user['id']) {
            return; // already set up
        }
        throw new RuntimeException("The address {$s['slug']} is used by another account.");
    }
    $html = (string) file_get_contents($s['html']);
    $pdo->beginTransaction();
    $pdo->prepare('INSERT INTO sites (user_id, name, slug, brief, hide_badge) VALUES (?, ?, ?, ?, 1)')
        ->execute([$user['id'], $s['site'], $s['slug'], 'Rowan Heating & Air Conditioning, a family-owned HVAC company in Howard County, Maryland, since 1958. Motto: Our family serving yours.']);
    $siteId = (int) $pdo->lastInsertId();
    $pdo->prepare('INSERT INTO versions (site_id, html, instruction) VALUES (?, ?, ?)')
        ->execute([$siteId, $html, 'Copied from rowanheatingandair.com']);
    $vid = (int) $pdo->lastInsertId();
    $pdo->prepare('UPDATE sites SET current_version_id = ?, published_version_id = ? WHERE id = ?')->execute([$vid, $vid, $siteId]);
    $pdo->commit();

    $link = $new
        ? "Choose your password here (the link works for 7 days):\n" . base_url('reset.php?token=' . create_token((int) $user['id'], 'reset', 7 * 86400)) . "\n\nThen sign in"
        : 'Sign in';
    send_email($s['email'], 'Your Rowan Heating & Air website is in your Rowan Copy account',
        "Hi " . strtok((string) $user['name'], ' ') . ",\n\nThe Rowan Heating & Air website (rowanheatingandair.com) is now in your Rowan Copy account, so you can change it yourself.\n\n"
        . "$link at " . base_url('login.php') . " with {$s['email']}, open the website, and click \"Edit on the page\" to change text, photos and more. "
        . "When you click Publish, rowanheatingandair.com updates within about a minute.\n\n"
        . "How-to guides: " . help_url('visual') . "\n\n- Rowan Copy\n");
}

/**
 * The new Rowan Heating & Air design (lib/seeds/rowanheatingandair-v2.html) goes into
 * Theresa's site as an unpublished draft: she sees it in the editor, and the live
 * site keeps the published version until she clicks Publish. Her earlier versions
 * stay in the site's history, so she can go back.
 */
function seed_rowanhvac_redesign(): string
{
    $pdo = db();
    $t = $pdo->prepare('SELECT id FROM sites WHERE slug = ?');
    $t->execute([SEED_ROWANHVAC['slug']]);
    $siteId = $t->fetchColumn();
    if ($siteId === false) {
        return 'skipped (no site)';
    }
    $html = (string) file_get_contents(__DIR__ . '/seeds/rowanheatingandair-v2.html');
    $pdo->beginTransaction();
    $pdo->prepare('INSERT INTO versions (site_id, html, instruction) VALUES (?, ?, ?)')
        ->execute([(int) $siteId, $html, 'New design (draft): click Publish to make it live']);
    $pdo->prepare('UPDATE sites SET current_version_id = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?')
        ->execute([(int) $pdo->lastInsertId(), (int) $siteId]);
    $pdo->commit();
    return 'done';
}

/**
 * Puts the Rowan team photo in the hero of the new-design draft. Only the hero
 * section and the design's style block are swapped, so any other edits Theresa
 * made to the draft are kept. Saved as a new version; the live site is untouched.
 */
function seed_rowanhvac_team_photo(): string
{
    $pdo = db();
    $t = $pdo->prepare('SELECT s.id, v.html FROM sites s JOIN versions v ON v.id = s.current_version_id WHERE s.slug = ?');
    $t->execute([SEED_ROWANHVAC['slug']]);
    $row = $t->fetch();
    if (!$row) {
        return 'skipped (no site)';
    }
    $new = (string) file_get_contents(__DIR__ . '/seeds/rowanheatingandair-v2.html');
    $html = rowanhvac_swap_part((string) $row['html'], $new, '<section class="hero">', '</section>');
    if ($html === null) {
        return 'skipped (draft has no new-design hero)';
    }
    $html = rowanhvac_swap_part($html, $new, "<style>\n:root{--navy:#0f2338", '</style>') ?? $html;
    $pdo->beginTransaction();
    $pdo->prepare('INSERT INTO versions (site_id, html, instruction) VALUES (?, ?, ?)')
        ->execute([(int) $row['id'], $html, 'Team photo on the home page (draft): click Publish to make it live']);
    $pdo->prepare('UPDATE sites SET current_version_id = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?')
        ->execute([(int) $pdo->lastInsertId(), (int) $row['id']]);
    $pdo->commit();
    return 'done';
}

/** Replaces the part of $html from $start to the next $end with the same part of $from. */
function rowanhvac_swap_part(string $html, string $from, string $start, string $end): ?string
{
    $a = strpos($html, $start);
    $b = strpos($from, $start);
    if ($a === false || $b === false) {
        return null;
    }
    $ae = strpos($html, $end, $a);
    $be = strpos($from, $end, $b);
    if ($ae === false || $be === false) {
        return null;
    }
    return substr($html, 0, $a) . substr($from, $b, $be - $b) . substr($html, $ae);
}

/**
 * Publishes the team-photo draft (staff asked for it to go live). Only if the
 * site's current draft is still that version, so nothing else Theresa is working
 * on gets published.
 */
function seed_rowanhvac_publish_team_photo(): string
{
    $pdo = db();
    $t = $pdo->prepare('SELECT s.id, s.current_version_id, v.instruction, v.html FROM sites s JOIN versions v ON v.id = s.current_version_id WHERE s.slug = ?');
    $t->execute([SEED_ROWANHVAC['slug']]);
    $row = $t->fetch();
    if (!$row || !str_starts_with((string) $row['instruction'], 'Team photo on the home page') || !str_contains((string) $row['html'], 'class="team"')) {
        return 'skipped (draft is not the team-photo version)';
    }
    $pdo->prepare('UPDATE sites SET published_version_id = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?')
        ->execute([(int) $row['current_version_id'], (int) $row['id']]);
    $err = sync_site_hosting((int) $row['id']);
    return $err ? 'done (hosting: ' . $err . ')' : 'done';
}

/**
 * Rowan Heating & Air's wording update (requested by staff): they service every
 * brand but install only Bosch and Goodman, and serve mainly Washington, DC, plus
 * all of Howard County and Carroll County. Exact text swaps, so anything else
 * Theresa changed is kept. Applied to the published page (and published), and to
 * her unpublished draft too if she has one.
 */
function rowanhvac_area_brand_swaps(): array
{
    return [
        'HVAC in Highland &amp; Howard County, MD' => 'HVAC in Washington, DC, Howard &amp; Carroll County',
        'Family-owned and operated in Howard County since 1958: honest, dependable heating and cooling for Highland, Fulton, Clarksville, and surrounding Maryland communities.'
            => 'Family-owned since 1958: honest, dependable heating and cooling for Washington, DC, Howard County and Carroll County. We service all makes and install Bosch and Goodman systems.',
        'Reliable heating &amp; cooling for Highland and Howard County. Family-owned since 1958.'
            => 'Reliable heating &amp; cooling for Washington, DC, Howard County and Carroll County. Family-owned since 1958.',
        'Trane · Carrier · WaterFurnace' => 'Service all brands · Install Bosch &amp; Goodman',
        'Trusted by Howard County families' => 'Trusted by DC &amp; Maryland families',
        'Over 65 years of heating &amp; cooling in Highland and Howard County'
            => 'Over 65 years of heating &amp; cooling in Washington, DC, Howard County and Carroll County',
        'Serving Highland &amp; Howard County since 1958' => 'Serving Washington, DC, Howard &amp; Carroll County since 1958',
        'Heating &amp; Cooling Experts in Howard County' => 'Heating &amp; Cooling Experts in DC &amp; Maryland',
        'that has kept Howard County homes comfortable since 1958.'
            => 'that has kept homes comfortable since 1958. Today we serve mainly Washington, DC, plus all of Howard County and Carroll County.',
        'We install and service Trane, Carrier and WaterFurnace systems.'
            => 'We service every make and model, and install Bosch and Goodman systems.',
        'Howard County families trust Rowan' => 'Families across DC, Howard County and Carroll County trust Rowan',
        'a family that has served Howard County for three generations.' => 'a family that has served the area for three generations.',
        'Three generations of honest, dependable service to Howard County families.' => 'Three generations of honest, dependable service to local families.',
        '<h3>Trane, Carrier &amp; WaterFurnace</h3>' => '<h3>All Brands Serviced</h3>',
        'We install and service the brands we trust.' => 'We service every make and model, and install Bosch and Goodman.',
        'we keep Howard County families comfortable.' => 'we keep families in DC, Howard County and Carroll County comfortable.',
        '<span>Highland</span><span>Clarksville</span><span>Fulton</span><span>Dayton</span><span>Maple Lawn</span><span>Howard County</span>'
            => '<span>Washington, DC</span><span>Howard County</span><span>Carroll County</span>',
        '<li>Highland</li><li>Clarksville</li><li>Fulton</li><li>Dayton</li><li>Maple Lawn</li><li>Howard County</li>'
            => '<li>Washington, DC</li><li>Howard County</li><li>Carroll County</li>',
        // Slide-in animations start off to the side; don't let phones scroll sideways.
        '*{box-sizing:border-box}html{scroll-behavior:smooth}' => '*{box-sizing:border-box}html{scroll-behavior:smooth}body{overflow-x:clip}',
    ];
}

/** Returns [new html, number of swaps made]. */
function rowanhvac_apply_area_brands(string $html): array
{
    $n = 0;
    foreach (rowanhvac_area_brand_swaps() as $from => $to) {
        $html = str_replace($from, $to, $html, $count);
        $n += $count;
    }
    return [$html, $n];
}

function seed_rowanhvac_area_brands(): string
{
    $pdo = db();
    $t = $pdo->prepare('SELECT id, current_version_id, published_version_id FROM sites WHERE slug = ?');
    $t->execute([SEED_ROWANHVAC['slug']]);
    $site = $t->fetch();
    if (!$site || !$site['published_version_id']) {
        return 'skipped (no published site)';
    }
    $get = $pdo->prepare('SELECT html FROM versions WHERE id = ?');
    $add = $pdo->prepare('INSERT INTO versions (site_id, html, instruction) VALUES (?, ?, ?)');
    $siteId = (int) $site['id'];
    $pub = (int) $site['published_version_id'];
    $cur = (int) $site['current_version_id'];

    $pdo->beginTransaction();
    $get->execute([$pub]);
    [$html, $n] = rowanhvac_apply_area_brands((string) $get->fetchColumn());
    $add->execute([$siteId, $html, 'Service area and brands updated (DC, Howard and Carroll County; install Bosch and Goodman)']);
    $newPub = (int) $pdo->lastInsertId();
    $newCur = $newPub;
    $draftNote = '';
    if ($cur && $cur !== $pub) {
        $get->execute([$cur]);
        [$draft, $dn] = rowanhvac_apply_area_brands((string) $get->fetchColumn());
        $add->execute([$siteId, $draft, 'Service area and brands updated in your draft (not published)']);
        $newCur = (int) $pdo->lastInsertId();
        $draftNote = ", draft $dn";
    }
    $pdo->prepare('UPDATE sites SET published_version_id = ?, current_version_id = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?')
        ->execute([$newPub, $newCur, $siteId]);
    $pdo->commit();
    $err = sync_site_hosting($siteId);
    return "done ($n swaps$draftNote)" . ($err ? " (hosting: $err)" : '');
}
