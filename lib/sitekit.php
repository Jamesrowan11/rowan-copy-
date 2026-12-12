<?php
// ============================================================================
// ROWAN COPY SITE KIT: what "Edit on the page" builds with.
//  - the blank starter page (build a site yourself, no AI)
//  - the animation engine added to pages that use animations
//  - which embedded players (maps, YouTube, Vimeo) a page may contain
// ============================================================================

declare(strict_types=1);

/** The building-block styles, as stored in pages. */
function sitekit_css(): string
{
    $css = (string) preg_replace('~/\*.*?\*/~s', '', (string) file_get_contents(RC_ROOT . '/assets/widgets.css'));
    return '<style id="rcw-style">' . trim($css) . '</style>';
}

/** A simple, good-looking starting page to build on with the editor's tools. */
function blank_site_html(string $name): string
{
    $n = h($name);
    $year = gmdate('Y');
    $html = <<<HTML
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>$n</title>
<style>body{margin:0;font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;color:#14233f;background:#fff}h1,h2,h3{font-family:Georgia,"Times New Roman",serif}</style>
__RCW__
</head>
<body>
<header class="rcw rcw-nav"><div class="rcw-in"><span class="rcw-logo">$n</span><nav><a href="#about">About</a><a href="#services">Services</a><a href="#contact">Contact</a></nav></div></header>
<main>
<section class="rcw rcw-hero" data-rc-anim="fade-up"><div class="rcw-in"><h1>Welcome to $n</h1><p>Say in one sentence what you do and who you do it for. Click this text to change it.</p><a class="rcw-btn" href="#contact">Get in touch</a></div></section>
<section class="rcw" id="about"><div class="rcw-in rcw-2col"><div><h2>About us</h2><p>Tell visitors your story: how you started, what makes you different, and why people choose you.</p><p>Click any text on this page to change it. Use Add to put in new sections like a photo gallery, prices or a map.</p></div><img class="rcw-img" src="data:image/svg+xml;utf8,%3Csvg xmlns='http://www.w3.org/2000/svg' width='800' height='600'%3E%3Crect width='800' height='600' fill='%23e8edf4'/%3E%3Ctext x='400' y='310' font-family='sans-serif' font-size='32' fill='%238595ad' text-anchor='middle'%3EClick to add your photo%3C/text%3E%3C/svg%3E" alt="Add your photo"></div></section>
<section class="rcw" id="services"><div class="rcw-in"><h2 class="rcw-center">What we offer</h2><div class="rcw-grid"><div class="rcw-card"><h3>First service</h3><p>A short description of this service.</p></div><div class="rcw-card"><h3>Second service</h3><p>A short description of this service.</p></div><div class="rcw-card"><h3>Third service</h3><p>A short description of this service.</p></div></div></div></section>
<section class="rcw" id="contact"><div class="rcw-in"><h2 class="rcw-center">Contact us</h2><p class="rcw-center rcw-muted">Send us a message and we'll get back to you.</p><form class="rcw-form" action="{{FORM_ACTION}}" method="post"><input name="name" placeholder="Your name" required><input name="email" type="email" placeholder="Your email" required><textarea name="message" rows="5" placeholder="Your message" required></textarea><input type="text" name="_hp" tabindex="-1" autocomplete="off" style="display:none"><button class="rcw-btn" type="submit">Send message</button></form></div></section>
</main>
<footer class="rcw rcw-footer"><p>© $year $n</p></footer>
</body>
</html>
HTML;
    return str_replace('__RCW__', sitekit_css(), $html);
}

/**
 * The animation engine, added when a page is shown if it uses animations
 * (data-rc-anim="fade-up" and so on). Not stored in the page itself.
 */
function sitekit_anim_runtime(): string
{
    return '<style id="rc-anim">'
        . 'html.rc-js [data-rc-anim]{opacity:0;transition:opacity .8s ease,transform .8s cubic-bezier(.2,.7,.2,1);transition-delay:var(--rc-delay,0ms)}'
        . 'html.rc-js [data-rc-anim="fade-up"]{transform:translateY(40px)}html.rc-js [data-rc-anim="fade-down"]{transform:translateY(-40px)}'
        . 'html.rc-js [data-rc-anim="slide-left"]{transform:translateX(-60px)}html.rc-js [data-rc-anim="slide-right"]{transform:translateX(60px)}'
        . 'html.rc-js [data-rc-anim="zoom-in"]{transform:scale(.85)}html.rc-js [data-rc-anim="flip-up"]{transform:perspective(800px) rotateX(25deg)}'
        . 'html.rc-js [data-rc-anim].rc-in{opacity:1;transform:none}'
        . 'html.rc-js [data-rc-anim="bounce-in"].rc-in{animation:rc-bounce .9s both;animation-delay:var(--rc-delay,0ms)}'
        . 'html.rc-js [data-rc-anim="pulse"],html.rc-js [data-rc-anim="float"]{opacity:1;transform:none}'
        . '[data-rc-anim="pulse"]{animation:rc-pulse 2.2s ease-in-out infinite}[data-rc-anim="float"]{animation:rc-float 3.5s ease-in-out infinite}'
        . '@keyframes rc-bounce{0%{opacity:0;transform:scale(.6)}60%{opacity:1;transform:scale(1.06)}80%{transform:scale(.97)}100%{transform:none}}'
        . '@keyframes rc-pulse{0%,100%{transform:scale(1)}50%{transform:scale(1.05)}}@keyframes rc-float{0%,100%{transform:translateY(0)}50%{transform:translateY(-10px)}}'
        . '@media (prefers-reduced-motion:reduce){html.rc-js [data-rc-anim]{opacity:1!important;transform:none!important;animation:none!important;transition:none!important}}'
        . '</style><script id="rc-anim-js">(function(){var d=document.documentElement;d.classList.add("rc-js");'
        . 'function go(){var els=document.querySelectorAll("[data-rc-anim]");els.forEach(function(e){var ms=parseInt(e.getAttribute("data-rc-delay")||"0",10);if(ms>0)e.style.setProperty("--rc-delay",Math.min(ms,3000)+"ms");});'
        . 'if(!("IntersectionObserver" in window)){els.forEach(function(e){e.classList.add("rc-in")});return;}'
        . 'var io=new IntersectionObserver(function(es){es.forEach(function(x){if(x.isIntersecting){x.target.classList.add("rc-in");io.unobserve(x.target);}})},{threshold:.15});'
        . 'els.forEach(function(e){io.observe(e)});setTimeout(function(){els.forEach(function(e){e.classList.add("rc-in")})},4000);}'
        . 'if(document.readyState==="loading")document.addEventListener("DOMContentLoaded",go);else go();})();</script>';
}

/** Embedded players a page may contain without "Edit code": maps, YouTube and Vimeo. */
function sitekit_allowed_embed(string $iframeTag): bool
{
    if (stripos($iframeTag, 'srcdoc') !== false || !preg_match('/\ssrc\s*=\s*"([^"]+)"/i', $iframeTag, $m)) {
        return false;
    }
    return (bool) preg_match('~^https://(www\.youtube-nocookie\.com/embed/[\w-]+|www\.youtube\.com/embed/[\w-]+|player\.vimeo\.com/video/\d+|www\.google\.com/maps(\?|/embed)|maps\.google\.com/maps\?)[^"<>]*$~i', html_entity_decode($m[1]));
}
