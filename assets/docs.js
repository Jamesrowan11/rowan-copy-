// Rowan Copy Docs: search box and phone menu.
(function () {
  'use strict';
  var idx = window.DC_INDEX || [], q = document.getElementById('dc-q'), list = document.getElementById('dc-results'), shown = [], active = 0;
  function esc(s) { return s.replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
  function score(p, words) {
    var t = p.t.toLowerCase(), s = (p.s + ' ' + p.g).toLowerCase(), x = p.x.toLowerCase(), n = 0;
    for (var i = 0; i < words.length; i++) {
      var w = words[i], hit = 0;
      if (t.indexOf(w) !== -1) hit += 10;
      if (s.indexOf(w) !== -1) hit += 4;
      if (x.indexOf(w) !== -1) hit += 1;
      if (!hit) return 0;
      n += hit;
    }
    return n;
  }
  function snippet(p, w) {
    var i = p.x.toLowerCase().indexOf(w);
    if (i < 0) return p.s;
    var a = Math.max(0, i - 50);
    return (a ? '…' : '') + p.x.slice(a, i + 90) + '…';
  }
  function render() {
    var words = q.value.toLowerCase().trim().split(/\s+/).filter(Boolean);
    if (!words.length) { list.hidden = true; return; }
    shown = idx.map(function (p) { return [score(p, words), p]; }).filter(function (r) { return r[0] > 0; })
      .sort(function (a, b) { return b[0] - a[0]; }).slice(0, 8).map(function (r) { return r[1]; });
    active = 0;
    list.innerHTML = shown.length ? shown.map(function (p, i) {
      return '<li role="option" aria-selected="' + (i === 0) + '"><a href="' + esc(p.u) + '">' + esc(p.t) + '<small>' + esc(snippet(p, words[0])) + '</small></a></li>';
    }).join('') : '<li class="dc-none">Nothing found. Try other words, or see Troubleshooting and help.</li>';
    list.hidden = false;
  }
  function move(d) {
    var items = list.querySelectorAll('li[role=option]');
    if (!items.length) return;
    items[active].setAttribute('aria-selected', 'false');
    active = (active + d + items.length) % items.length;
    items[active].setAttribute('aria-selected', 'true');
  }
  if (q) {
    q.addEventListener('input', render);
    q.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowDown') { e.preventDefault(); move(1); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); move(-1); }
      else if (e.key === 'Enter' && shown[active]) { location.href = shown[active].u; }
      else if (e.key === 'Escape') { list.hidden = true; q.blur(); }
    });
    document.addEventListener('click', function (e) { if (!e.target.closest('.dc-search')) list.hidden = true; });
    document.addEventListener('keydown', function (e) {
      if (e.key === '/' && document.activeElement !== q && !/input|textarea/i.test(document.activeElement.tagName)) { e.preventDefault(); q.focus(); }
    });
  }
  var menu = document.querySelector('[data-menu]');
  if (menu) menu.addEventListener('click', function () {
    var open = document.body.classList.toggle('dc-open'); menu.setAttribute('aria-expanded', String(open));
  });
})();
