// Extra tools for "Edit on the page": Add (sections and widgets), Style (colors,
// size, spacing, animation for anything picked) and Theme (fonts and colors for
// the whole site). Works on the editing frame through window.RCVisual.
(function () {
  'use strict';
  var V = window.RCVisual, RC = window.RC;
  var $ = function (s) { return document.querySelector(s); };
  if (!V || !$('#vis-add')) return;
  function toast(m, t) { if (window.rcToast) window.rcToast(m, t); else alert(m); }
  function esc(s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }

  // ------------------------------------------------------------------ building blocks
  var kitCss = null;
  function ensureKit() {
    var doc = V.doc();
    if (!doc || doc.getElementById('rcw-style')) return Promise.resolve();
    var p = kitCss ? Promise.resolve(kitCss) : fetch(RC.urls.widgetsCss, { credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (t) { kitCss = t.replace(/\/\*[\s\S]*?\*\//g, '').trim(); return kitCss; });
    return p.then(function (css) {
      if (doc.getElementById('rcw-style')) return;
      var st = doc.createElement('style'); st.id = 'rcw-style'; st.textContent = css;
      var edit = doc.querySelector('style[data-rc-edit]');
      doc.head.insertBefore(st, edit || null);
    });
  }
  function ph(label, w, h) {
    return 'data:image/svg+xml;utf8,' + encodeURIComponent('<svg xmlns="http://www.w3.org/2000/svg" width="' + (w || 800) + '" height="' + (h || 600) + '"><rect width="100%" height="100%" fill="#e8edf4"/><text x="50%" y="50%" font-family="sans-serif" font-size="30" fill="#8595ad" text-anchor="middle" dominant-baseline="middle">' + label + '</text></svg>');
  }
  function photo(i, label) {
    var im = (V.images() || [])[i];
    return '<img class="rcw-img" src="' + esc(im ? im.url : ph(label || 'Click to add a photo')) + '" alt="' + esc(im ? (im.label || '') : 'Add your photo') + '">';
  }
  function mapUrl(q) { return 'https://www.google.com/maps?q=' + encodeURIComponent(q) + '&output=embed'; }
  function videoUrl(u) {
    var m = /(?:youtu\.be\/|youtube\.com\/(?:watch\?v=|embed\/|shorts\/))([\w-]{6,20})/.exec(u);
    if (m) return 'https://www.youtube-nocookie.com/embed/' + m[1];
    m = /vimeo\.com\/(?:video\/)?(\d{5,12})/.exec(u);
    if (m) return 'https://player.vimeo.com/video/' + m[1];
    return null;
  }

  var BLOCKS = [
    { k: 'text', n: 'Heading & text', d: 'A title with a paragraph.', h: function () { return '<section class="rcw" data-rc-anim="fade-up"><div class="rcw-in"><h2>Your heading</h2><p>Write something here. Click to change this text.</p></div></section>'; } },
    { k: 'textphoto', n: 'Text & photo', d: 'Words on one side, a photo on the other.', h: function () { return '<section class="rcw" data-rc-anim="fade-up"><div class="rcw-in rcw-2col"><div><h2>Tell your story</h2><p>Describe what you do, how you do it, and why it matters to your customers.</p><a class="rcw-btn" href="#contact">Learn more</a></div>' + photo(0) + '</div></section>'; } },
    { k: 'hero', n: 'Big welcome banner', d: 'A large headline with a button.', h: function () { return '<section class="rcw rcw-hero" data-rc-anim="fade-up"><div class="rcw-in"><h1>A big, bold headline</h1><p>One sentence that tells visitors why they’re in the right place.</p><a class="rcw-btn" href="#contact">Get started</a></div></section>'; } },
    { k: 'gallery', n: 'Photo gallery', d: 'A grid of photos.', h: function () { var g = ''; for (var i = 0; i < 6; i++) g += photo(i, 'Photo ' + (i + 1)); return '<section class="rcw" data-rc-anim="fade-in"><div class="rcw-in"><h2 class="rcw-center">Gallery</h2><div class="rcw-grid rcw-gallery">' + g + '</div></div></section>'; } },
    { k: 'features', n: 'Three boxes', d: 'Services, features or reasons to choose you.', h: function () { var c = ''; ['First', 'Second', 'Third'].forEach(function (t, i) { c += '<div class="rcw-card" data-rc-anim="fade-up" data-rc-delay="' + (i * 150) + '"><h3>' + t + ' thing</h3><p>A short description. Click to change it.</p></div>'; }); return '<section class="rcw"><div class="rcw-in"><h2 class="rcw-center">What we offer</h2><div class="rcw-grid">' + c + '</div></div></section>'; } },
    { k: 'prices', n: 'Price list', d: 'Items or services with prices.', h: function () { return '<section class="rcw" data-rc-anim="fade-up"><div class="rcw-in"><h2 class="rcw-center">Prices</h2><ul class="rcw-prices"><li><span>First item</span><strong>$10</strong></li><li><span>Second item</span><strong>$20</strong></li><li><span>Third item</span><strong>$30</strong></li></ul></div></section>'; } },
    { k: 'reviews', n: 'Customer reviews', d: 'Three quotes from happy customers.', h: function () { var c = ''; for (var i = 0; i < 3; i++) c += '<blockquote class="rcw-card rcw-quote" data-rc-anim="fade-up" data-rc-delay="' + (i * 150) + '">“What a customer said about you. Click to change it.”<cite>— Customer name</cite></blockquote>'; return '<section class="rcw"><div class="rcw-in"><h2 class="rcw-center">What customers say</h2><div class="rcw-grid">' + c + '</div></div></section>'; } },
    { k: 'faq', n: 'Questions & answers', d: 'Answers that open when clicked.', h: function () { var q = ''; for (var i = 1; i <= 3; i++) q += '<details><summary>Question ' + i + '?</summary><p>The answer. Click to change it.</p></details>'; return '<section class="rcw" data-rc-anim="fade-up"><div class="rcw-in"><h2 class="rcw-center">Questions</h2><div class="rcw-faq">' + q + '</div></div></section>'; } },
    { k: 'contact', n: 'Contact form', d: 'Messages go to your Inbox.', h: function () { return '<section class="rcw" data-rc-anim="fade-up"><div class="rcw-in"><h2 class="rcw-center">Contact us</h2><p class="rcw-center rcw-muted">We’ll get back to you soon.</p><form class="rcw-form" action="{{FORM_ACTION}}" method="post"><input name="name" placeholder="Your name" required><input name="email" type="email" placeholder="Your email" required><input name="phone" placeholder="Phone (optional)"><textarea name="message" rows="5" placeholder="Your message" required></textarea><input type="text" name="_hp" tabindex="-1" autocomplete="off" style="display:none"><button class="rcw-btn" type="submit">Send message</button></form></div></section>'; } },
    { k: 'hours', n: 'Opening hours', d: 'Your days and times.', h: function () { var r = ''; ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'].forEach(function (d, i) { r += '<tr><td>' + d + '</td><td>' + (i < 5 ? '9:00 am – 5:00 pm' : i === 5 ? '10:00 am – 2:00 pm' : 'Closed') + '</td></tr>'; }); return '<section class="rcw" data-rc-anim="fade-up"><div class="rcw-in"><h2 class="rcw-center">Opening hours</h2><table class="rcw-hours">' + r + '</table></div></section>'; } },
    { k: 'map', n: 'Map', d: 'Show where you are (Google Maps).', ask: 'Your address (as you’d type it into Google Maps)', h: function (a) { return '<section class="rcw" data-rc-anim="fade-up"><div class="rcw-in"><h2 class="rcw-center">Find us</h2><p class="rcw-center">' + esc(a) + '</p><div class="rcw-embed"><iframe src="' + esc(mapUrl(a)) + '" loading="lazy" title="Map" referrerpolicy="no-referrer-when-downgrade"></iframe></div></div></section>'; } },
    { k: 'video', n: 'Video', d: 'A YouTube or Vimeo video.', ask: 'Paste the YouTube or Vimeo link', check: videoUrl, h: function (u) { return '<section class="rcw" data-rc-anim="fade-up"><div class="rcw-in"><div class="rcw-embed"><iframe src="' + esc(videoUrl(u)) + '" loading="lazy" title="Video" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen" allowfullscreen></iframe></div></div></section>'; } },
    { k: 'social', n: 'Social buttons', d: 'Links to Facebook, Instagram and more.', h: function () { var s = ''; ['Facebook', 'Instagram', 'Google reviews', 'Call us'].forEach(function (t) { s += '<a class="rcw-btn rcw-btn-ghost" href="' + (t === 'Call us' ? 'tel:' : 'https://') + '">' + t + '</a>'; }); return '<section class="rcw rcw-center" data-rc-anim="fade-up"><div class="rcw-in"><h2>Follow us</h2><div class="rcw-social">' + s + '</div><p class="rcw-muted" style="margin-top:12px">Click each button, then Change link, to add your address.</p></div></section>'; } },
    { k: 'cta', n: 'Call to action', d: 'A colored band with a button.', h: function () { return '<section class="rcw rcw-band rcw-center" data-rc-anim="zoom-in"><div class="rcw-in"><h2>Ready to get started?</h2><p>Tell visitors the one thing you want them to do next.</p><a class="rcw-btn" href="#contact" data-rc-anim="pulse">Contact us today</a></div></section>'; } },
    { k: 'button', n: 'Button', d: 'A single button, centered.', h: function () { return '<section class="rcw rcw-center" style="padding-top:16px;padding-bottom:16px"><a class="rcw-btn" href="#contact">Click me</a></section>'; } },
    { k: 'photo', n: 'Single photo', d: 'One wide photo.', h: function () { return '<section class="rcw" data-rc-anim="zoom-in"><div class="rcw-in">' + photo(0) + '</div></section>'; } },
    { k: 'divider', n: 'Line', d: 'A thin line between sections.', h: function () { return '<div class="rcw rcw-divider"><hr></div>'; } },
    { k: 'spacer', n: 'Empty space', d: 'Extra room between sections.', h: function () { return '<div class="rcw rcw-spacer"></div>'; } },
  ];

  // ------------------------------------------------------------------ Add
  var addDlg = $('#vis-add-dlg'), pending = null;
  function renderBlocks() {
    var g = $('#vis-add-grid'); g.innerHTML = '';
    BLOCKS.forEach(function (b) {
      var btn = document.createElement('button');
      btn.type = 'button'; btn.className = 'vis-add-card';
      btn.innerHTML = '<strong>' + esc(b.n) + '</strong><span>' + esc(b.d) + '</span>';
      btn.addEventListener('click', function () { choose(b); });
      g.appendChild(btn);
    });
  }
  function openAdd() {
    if (!V.doc()) return;
    V.finishText();
    $('#vis-add-where').textContent = V.section() ? 'It goes right below the section you picked.' : 'It goes at the end of the page, before the footer.';
    $('#vis-ask').hidden = true; $('#vis-add-grid').hidden = false;
    renderBlocks();
    addDlg.showModal();
  }
  function choose(b) {
    if (b.ask) {
      pending = b;
      $('#vis-add-grid').hidden = true; $('#vis-ask').hidden = false;
      $('#vis-ask-label').textContent = b.ask; $('#vis-ask-input').value = ''; $('#vis-ask-input').focus();
      return;
    }
    insert(b.h());
  }
  $('#vis-ask-back').addEventListener('click', function () { $('#vis-ask').hidden = true; $('#vis-add-grid').hidden = false; pending = null; });
  $('#vis-add-form').addEventListener('submit', function (e) {
    e.preventDefault();
    if (!pending) return;
    var v = $('#vis-ask-input').value.trim();
    if (!v) { toast('Please fill this in.', 'err'); return; }
    if (pending.check && !pending.check(v)) { toast('That doesn’t look like a YouTube or Vimeo link.', 'err'); return; }
    insert(pending.h(v));
    pending = null;
  });
  function insert(html) {
    var doc = V.doc();
    ensureKit().then(function () {
      V.snapshot();
      var wrap = doc.createElement('div'); wrap.innerHTML = html;
      var node = wrap.firstElementChild;
      var sec = V.section();
      if (sec && sec.parentNode) sec.parentNode.insertBefore(node, sec.nextSibling);
      else {
        var main = doc.querySelector('main') || doc.body;
        var foot = main === doc.body ? doc.body.querySelector(':scope > footer') : null;
        main.insertBefore(node, foot);
      }
      addDlg.close();
      V.select(node); V.pick(node);
      node.scrollIntoView({ block: 'center' });
      playPreview(node);
      V.changed();
      toast('Added. Click anything in it to change it.');
    }).catch(function () { toast('Couldn’t add that. Please try again.', 'err'); });
  }
  $('#vis-add').addEventListener('click', openAdd);
  $('#vis-section').addEventListener('click', function (e) {
    var b = e.target.closest('[data-sec]');
    if (!b) return;
    if (b.dataset.sec === 'add') openAdd();
    if (b.dataset.sec === 'style') { V.pick(V.section()); openStyle(); }
  });

  // ------------------------------------------------------------------ animation preview in the editor
  var PREVIEW_CSS = '@keyframes rcpv-fade-in{from{opacity:0}}@keyframes rcpv-fade-up{from{opacity:0;transform:translateY(40px)}}@keyframes rcpv-fade-down{from{opacity:0;transform:translateY(-40px)}}'
    + '@keyframes rcpv-slide-left{from{opacity:0;transform:translateX(-60px)}}@keyframes rcpv-slide-right{from{opacity:0;transform:translateX(60px)}}@keyframes rcpv-zoom-in{from{opacity:0;transform:scale(.85)}}'
    + '@keyframes rcpv-flip-up{from{opacity:0;transform:perspective(800px) rotateX(25deg)}}@keyframes rcpv-bounce-in{0%{opacity:0;transform:scale(.6)}60%{opacity:1;transform:scale(1.06)}80%{transform:scale(.97)}}'
    + '@keyframes rcpv-pulse{50%{transform:scale(1.05)}}@keyframes rcpv-float{50%{transform:translateY(-10px)}}'
    + '[data-rc-pv]{animation-duration:.9s!important;animation-timing-function:cubic-bezier(.2,.7,.2,1)!important;animation-fill-mode:both!important}';
  function playPreview(node) {
    var doc = V.doc();
    if (!doc) return;
    if (!doc.getElementById('rc-pv-style')) { var st = doc.createElement('style'); st.id = 'rc-pv-style'; st.setAttribute('data-rc-edit', ''); st.textContent = PREVIEW_CSS; doc.head.appendChild(st); }
    var list = [node].concat(Array.prototype.slice.call(node.querySelectorAll('[data-rc-anim]')));
    list.forEach(function (n) {
      var a = n.getAttribute('data-rc-anim');
      if (!a) return;
      var delay = parseInt(n.getAttribute('data-rc-delay') || '0', 10);
      var orig = n.getAttribute('style');
      n.setAttribute('data-rc-pv', '');
      n.style.setProperty('animation-name', 'rcpv-' + a, 'important');
      n.style.setProperty('animation-delay', delay + 'ms', 'important');
      n.style.setProperty('animation-iteration-count', a === 'pulse' || a === 'float' ? '3' : '1', 'important');
      setTimeout(function () {
        n.removeAttribute('data-rc-pv');
        if (orig === null) n.removeAttribute('style'); else n.setAttribute('style', orig);
      }, delay + (a === 'pulse' || a === 'float' ? 2800 : 1100));
    });
  }

  // ------------------------------------------------------------------ Style
  var stDlg = $('#vis-style-dlg'), stEl = null, stAlign = '';
  function hex(c) {
    var m = /rgba?\((\d+),\s*(\d+),\s*(\d+)/.exec(c || '');
    if (!m) return '#000000';
    return '#' + [m[1], m[2], m[3]].map(function (x) { return ('0' + (+x).toString(16)).slice(-2); }).join('');
  }
  function describe(el) {
    var t = el.tagName;
    if (t === 'IMG') return 'Photo';
    if (/^H[1-6]$/.test(t)) return 'Heading';
    if (t === 'A' || t === 'BUTTON') return 'Button or link';
    if (t === 'P' || t === 'LI' || t === 'SPAN') return 'Text';
    return 'Section';
  }
  function openStyle(el) {
    stEl = el || V.target();
    if (!stEl) { toast('First click the thing you want to style.', 'err'); return; }
    V.finishText();
    var cs = V.win().getComputedStyle(stEl);
    $('#vis-style-what').textContent = describe(stEl);
    $('#st-color').value = hex(cs.color); $('#st-color-keep').checked = !stEl.style.color;
    var bgc = cs.backgroundColor;
    $('#st-bg').value = /rgba\(0, 0, 0, 0\)|transparent/.test(bgc) ? '#ffffff' : hex(bgc); $('#st-bg-keep').checked = !stEl.style.backgroundColor;
    $('#st-size').value = Math.round(parseFloat(cs.fontSize) || 16); $('#st-size').dataset.touched = '';
    var pad = Math.round(parseFloat(cs.paddingTop) || 0); $('#st-pad').value = pad; $('#st-pad').dataset.touched = '';
    $('#st-radius').value = Math.round(parseFloat(cs.borderTopLeftRadius) || 0); $('#st-radius').dataset.touched = '';
    stAlign = '';
    setAlignButtons();
    var isSection = describe(stEl) === 'Section';
    $('#st-bgimg-row').hidden = !isSection;
    var sel = $('#st-bgimg'); sel.innerHTML = '<option value="">None</option>';
    (V.images() || []).forEach(function (im) { var o = document.createElement('option'); o.value = im.url; o.textContent = im.label || im.url.split('/').pop(); sel.appendChild(o); });
    var cur = /url\(["']?([^"')]+)/.exec(stEl.style.backgroundImage || ''); sel.value = cur ? cur[1] : '';
    if (cur && sel.value !== cur[1]) { var o2 = document.createElement('option'); o2.value = cur[1]; o2.textContent = 'Current photo'; sel.appendChild(o2); sel.value = cur[1]; }
    $('#st-anim').value = stEl.getAttribute('data-rc-anim') || '';
    $('#st-delay').value = stEl.getAttribute('data-rc-delay') || '0';
    $('#st-hide-phone').checked = stEl.classList.contains('rc-hide-phone');
    $('#st-hide-computer').checked = stEl.classList.contains('rc-hide-computer');
    outputs();
    stDlg.showModal();
  }
  function outputs() {
    $('#st-size-out').textContent = $('#st-size').value + ' px';
    $('#st-pad-out').textContent = $('#st-pad').value + ' px';
    $('#st-radius-out').textContent = $('#st-radius').value + ' px';
  }
  ['#st-size', '#st-pad', '#st-radius'].forEach(function (id) { $(id).addEventListener('input', function () { this.dataset.touched = '1'; outputs(); }); });
  ['#st-color', '#st-bg'].forEach(function (id) { $(id).addEventListener('input', function () { $(id + '-keep').checked = false; }); });
  function setAlignButtons() {
    document.querySelectorAll('#st-align button').forEach(function (b) { if (b.dataset.v === stAlign) b.setAttribute('aria-current', 'true'); else b.removeAttribute('aria-current'); });
  }
  $('#st-align').addEventListener('click', function (e) { var b = e.target.closest('button'); if (!b) return; stAlign = b.dataset.v; setAlignButtons(); });
  $('#st-preview').addEventListener('click', function () {
    if (!stEl || !$('#st-anim').value) { toast('Pick an animation first.', 'err'); return; }
    var a = stEl.getAttribute('data-rc-anim'), d = stEl.getAttribute('data-rc-delay');
    stEl.setAttribute('data-rc-anim', $('#st-anim').value); stEl.setAttribute('data-rc-delay', $('#st-delay').value);
    stDlg.close();
    stEl.scrollIntoView({ block: 'center' });
    playPreview(stEl);
    setTimeout(function () {
      if (a === null) stEl.removeAttribute('data-rc-anim'); else stEl.setAttribute('data-rc-anim', a);
      if (d === null) stEl.removeAttribute('data-rc-delay'); else stEl.setAttribute('data-rc-delay', d);
      stDlg.showModal();
    }, 1600 + (+$('#st-delay').value));
  });
  $('#vis-style-form').addEventListener('submit', function (e) {
    e.preventDefault();
    var el = stEl;
    ensureKit().then(function () {
      V.snapshot();
      if (!$('#st-color-keep').checked) el.style.color = $('#st-color').value;
      if (!$('#st-bg-keep').checked) el.style.backgroundColor = $('#st-bg').value;
      if ($('#st-size').dataset.touched) el.style.fontSize = $('#st-size').value + 'px';
      if ($('#st-pad').dataset.touched) { el.style.paddingTop = el.style.paddingBottom = $('#st-pad').value + 'px'; }
      if ($('#st-radius').dataset.touched) { el.style.borderRadius = $('#st-radius').value + 'px'; el.style.overflow = el.tagName === 'IMG' ? '' : 'hidden'; }
      if (stAlign) el.style.textAlign = stAlign;
      if (!$('#st-bgimg-row').hidden) {
        var img = $('#st-bgimg').value;
        if (img) { el.style.backgroundImage = 'url("' + img + '")'; el.style.backgroundSize = 'cover'; el.style.backgroundPosition = 'center'; }
        else { el.style.backgroundImage = ''; el.style.backgroundSize = ''; el.style.backgroundPosition = ''; }
      }
      var an = $('#st-anim').value;
      if (an) { el.setAttribute('data-rc-anim', an); if (+$('#st-delay').value) el.setAttribute('data-rc-delay', $('#st-delay').value); else el.removeAttribute('data-rc-delay'); }
      else { el.removeAttribute('data-rc-anim'); el.removeAttribute('data-rc-delay'); }
      el.classList.toggle('rc-hide-phone', $('#st-hide-phone').checked);
      el.classList.toggle('rc-hide-computer', $('#st-hide-computer').checked);
      if (!el.getAttribute('class')) el.removeAttribute('class');
      if (!el.getAttribute('style')) el.removeAttribute('style');
      stDlg.close();
      if (an) playPreview(el);
      V.changed();
    });
  });
  $('#st-reset').addEventListener('click', function () {
    if (!stEl) return;
    V.snapshot();
    stEl.removeAttribute('style'); stEl.removeAttribute('data-rc-anim'); stEl.removeAttribute('data-rc-delay');
    stEl.classList.remove('rc-hide-phone', 'rc-hide-computer');
    stDlg.close(); V.changed();
  });
  $('#vis-text').addEventListener('click', function (e) { var b = e.target.closest('[data-txt="style"]'); if (b) openStyle(V.target()); });
  $('#vis-img-style').addEventListener('click', function () { var img = V.imageEl(); $('#vis-img-dlg').close(); if (img) { V.pick(img); openStyle(img); } });

  // ------------------------------------------------------------------ Theme
  var FONTS = [['', 'Keep the current font'], ['system-ui', 'System (clean)'], ['Inter', 'Inter'], ['Roboto', 'Roboto'], ['Open Sans', 'Open Sans'], ['Lato', 'Lato'], ['Montserrat', 'Montserrat'], ['Poppins', 'Poppins'], ['Nunito', 'Nunito'], ['Raleway', 'Raleway'], ['Oswald', 'Oswald'],
    ['Playfair Display', 'Playfair Display (elegant)'], ['Merriweather', 'Merriweather'], ['Lora', 'Lora'], ['Fraunces', 'Fraunces'], ['DM Serif Display', 'DM Serif Display'], ['Georgia', 'Georgia (classic)'], ['Pacifico', 'Pacifico (handwritten)']];
  var SYSTEM = { 'system-ui': 'system-ui,-apple-system,"Segoe UI",Roboto,sans-serif', 'Georgia': 'Georgia,"Times New Roman",serif' };
  function fillFonts(sel) { sel.innerHTML = ''; FONTS.forEach(function (f) { var o = document.createElement('option'); o.value = f[0]; o.textContent = f[1]; sel.appendChild(o); }); }
  fillFonts($('#th-head')); fillFonts($('#th-body'));
  var thDlg = $('#vis-theme-dlg');
  function themeData() {
    var st = V.doc() && V.doc().getElementById('rc-theme');
    try { return st ? JSON.parse(st.getAttribute('data-rc-theme') || '{}') : {}; } catch (e) { return {}; }
  }
  $('#vis-theme').addEventListener('click', function () {
    if (!V.doc()) return;
    V.finishText();
    var t = themeData();
    $('#th-head').value = t.head || ''; $('#th-body').value = t.body || '';
    $('#th-accent').value = t.accent || '#e08a3c'; $('#th-accent-ink').value = t.accentInk || '#ffffff';
    [['link', '#1d4ed8'], ['bg', '#ffffff'], ['text', '#14233f']].forEach(function (p) { $('#th-' + p[0]).value = t[p[0]] || p[1]; $('#th-' + p[0] + '-keep').checked = !t[p[0]]; });
    $('#th-all-buttons').checked = !!t.allButtons;
    thDlg.showModal();
  });
  ['link', 'bg', 'text'].forEach(function (k) { $('#th-' + k).addEventListener('input', function () { $('#th-' + k + '-keep').checked = false; }); });
  function fam(f) { return SYSTEM[f] || ('"' + f + '",' + (/Playfair|Merriweather|Lora|Fraunces|DM Serif/.test(f) ? 'Georgia,serif' : /Pacifico/.test(f) ? 'cursive' : 'system-ui,sans-serif')); }
  $('#vis-theme-form').addEventListener('submit', function (e) {
    e.preventDefault();
    var doc = V.doc();
    var t = { head: $('#th-head').value, body: $('#th-body').value, accent: $('#th-accent').value, accentInk: $('#th-accent-ink').value, allButtons: $('#th-all-buttons').checked };
    ['link', 'bg', 'text'].forEach(function (k) { if (!$('#th-' + k + '-keep').checked) t[k] = $('#th-' + k).value; });
    var css = ':root{--rcw-accent:' + t.accent + ';--rcw-accent-ink:' + t.accentInk + '}';
    if (t.body) css += 'body,p,li,td,input,textarea,button{font-family:' + fam(t.body) + '!important}';
    if (t.head) css += 'h1,h2,h3,h4,h5,h6{font-family:' + fam(t.head) + '!important}';
    if (t.bg) css += 'body{background:' + t.bg + '!important}';
    if (t.text) css += 'body{color:' + t.text + '!important}';
    if (t.link) css += 'a:not([class*="btn"]):not([class*="button"]){color:' + t.link + '!important}';
    css += '.rcw-btn,.rcw-band{background:' + t.accent + '!important;color:' + t.accentInk + '!important}.rcw-btn-ghost{background:transparent!important;color:inherit!important}';
    if (t.allButtons) css += 'button,[class*="btn"],[class*="button"],input[type=submit]{background:' + t.accent + '!important;color:' + t.accentInk + '!important;border-color:' + t.accent + '!important}';
    V.snapshot();
    var st = doc.getElementById('rc-theme');
    if (!st) { st = doc.createElement('style'); st.id = 'rc-theme'; doc.head.insertBefore(st, doc.querySelector('style[data-rc-edit]')); }
    st.setAttribute('data-rc-theme', JSON.stringify(t));
    st.textContent = css;
    var fonts = [t.head, t.body].filter(function (f) { return f && !SYSTEM[f]; });
    var link = doc.getElementById('rc-theme-fonts');
    if (fonts.length) {
      if (!link) { link = doc.createElement('link'); link.id = 'rc-theme-fonts'; link.rel = 'stylesheet'; doc.head.insertBefore(link, st); }
      link.href = 'https://fonts.googleapis.com/css2?' + fonts.filter(function (f, i) { return fonts.indexOf(f) === i; }).map(function (f) { return 'family=' + encodeURIComponent(f).replace(/%20/g, '+') + ':wght@400;600;700'; }).join('&') + '&display=swap';
    } else if (link) link.remove();
    thDlg.close();
    V.changed();
    toast('Theme applied to the whole site.');
  });
  $('#th-reset').addEventListener('click', function () {
    var doc = V.doc(); if (!doc) return;
    V.snapshot();
    ['rc-theme', 'rc-theme-fonts'].forEach(function (id) { var n = doc.getElementById(id); if (n) n.remove(); });
    thDlg.close(); V.changed();
  });
})();
