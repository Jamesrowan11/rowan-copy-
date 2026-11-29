<?php
// The Rowan Copy manual: docs.rowancopy.com/<page> (see infra/builder/add-docs-site.sh)
// or rowancopy.com/docs.php?p=<page>. Pages live in lib/docs/<slug>.php.
require __DIR__ . '/lib/bootstrap.php';


$pages = docs_pages();
// Served on docs.<our domain>? Remember it, so links across Rowan Copy use that address.
$host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
$appHost = preg_replace('#^www\.#', '', strtolower((string) parse_url(base_url(), PHP_URL_HOST)));
if ($host === 'docs.' . $appHost && kv_get('docs_host') !== $host) {
    kv_set('docs_host', $host);
}
$slug = (string) ($_GET['p'] ?? 'start');
if ($slug === '' ) {
    $slug = 'start';
}
$notFound = !isset($pages[$slug]) || !is_file(__DIR__ . "/lib/docs/$slug.php");
if ($notFound) {
    http_response_code(404);
}

/** One page's HTML. */
function docs_render(string $slug): string
{
    ob_start();
    include __DIR__ . "/lib/docs/$slug.php";
    return (string) ob_get_clean();
}

$body = $notFound ? '<h1>Page not found</h1><p>That page isn\'t in the manual. Try the search box, or start ' . d_link('start', 'at the beginning') . '.</p>' : docs_render($slug);
[$group, $title, $summary] = $pages[$slug] ?? ['', 'Not found', ''];

// Search index: every page's title, summary and text.
$index = [];
foreach ($pages as $s => [$g, $t, $sum]) {
    if (!is_file(__DIR__ . "/lib/docs/$s.php")) continue;
    $text = $s === $slug ? $body : docs_render($s);
    $index[] = ['u' => docs_url($s), 't' => $t, 'g' => $g, 's' => $sum,
        'x' => mb_substr(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($text), ENT_QUOTES)), 0, 4000)];
}
$keys = array_keys($pages);
$pos = array_search($slug, $keys, true);
$prev = $pos !== false && $pos > 0 ? $keys[$pos - 1] : null;
$next = $pos !== false && $pos < count($keys) - 1 ? $keys[$pos + 1] : null;
$me = current_user();

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: public, max-age=300');
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?> · Rowan Copy Docs</title>
<meta name="description" content="<?= h($summary ?: 'How to use Rowan Copy: websites, domains, email, the Portal add-on and billing.') ?>">
<link rel="canonical" href="<?= h('https://docs.' . preg_replace('#^www\.#', '', (string) parse_url(base_url(), PHP_URL_HOST)) . '/' . ($slug === 'start' ? '' : $slug)) ?>">
<link rel="icon" href="<?= h(base_url('favicon.ico')) ?>">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600&family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="<?= h(base_url('assets/docs.css')) ?>">
</head>
<body>
<header class="dc-top">
  <button class="dc-menu" type="button" aria-label="Menu" aria-expanded="false" data-menu>☰</button>
  <a class="dc-brand" href="<?= h(docs_url('start')) ?>"><span class="dc-mark">R</span>Rowan Copy <em>Docs</em></a>
  <div class="dc-search" role="search">
    <input type="search" id="dc-q" placeholder="Search the manual…" aria-label="Search the manual" autocomplete="off">
    <ul id="dc-results" role="listbox" hidden></ul>
  </div>
  <a class="dc-cta" href="<?= h(base_url($me ? 'dashboard.php' : 'login.php')) ?>"><?= $me ? 'My dashboard' : 'Sign in' ?></a>
</header>
<div class="dc-shell">
  <nav class="dc-side" aria-label="Manual">
    <?php $last = ''; foreach ($pages as $s => [$g, $t]): ?>
      <?php if ($g !== $last): $last = $g; ?><div class="dc-group"><?= h($g) ?></div><?php endif; ?>
      <a href="<?= h(docs_url($s)) ?>"<?= $s === $slug ? ' aria-current="page"' : '' ?>><?= h($t) ?></a>
    <?php endforeach; ?>
  </nav>
  <main class="dc-main">
    <?php if (!$notFound): ?><p class="dc-crumb"><?= h($group) ?></p><?php endif; ?>
    <article class="dc-article">
      <?= $body ?>
    </article>
    <nav class="dc-pager" aria-label="Previous and next">
      <?php if ($prev): ?><a class="dc-prev" href="<?= h(docs_url($prev)) ?>"><small>Previous</small><?= h($pages[$prev][1]) ?></a><?php else: ?><span></span><?php endif; ?>
      <?php if ($next): ?><a class="dc-next" href="<?= h(docs_url($next)) ?>"><small>Next</small><?= h($pages[$next][1]) ?></a><?php endif; ?>
    </nav>
    <footer class="dc-foot">Still stuck? <?= d_link('help', 'Get help') ?> · <a href="<?= h(base_url()) ?>">rowancopy.com</a></footer>
  </main>
</div>
<script>window.DC_INDEX = <?= json_encode($index, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;</script>
<script src="<?= h(base_url('assets/docs.js')) ?>" defer></script>
</body>
</html>
