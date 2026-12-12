// "Edit on the page": click any text to type over it, click a photo to swap it,
// and move, copy or delete whole sections, like Wix or GoDaddy's editor.
// The page is shown in an iframe WITHOUT allow-scripts, so the customer's own
// scripts never run here and this editor can reach into it safely.
(function () {
  'use strict';
  var RC = window.RC;
  var $ = function (s) { return document.querySelector(s); };
  var startBtn = $('#visual-btn');
  if (!RC || !startBtn) return;

  var frameBox = $('#frame'), preview = $('#preview'), vf = $('#visual-frame'), bar = $('#visual-bar');
  var secBar = $('#vis-section'), txtBar = $('#vis-text'), hint = $('#vis-hint');
  var doc = null, rawDoctype = '<!doctype html>', undo = [], dirty = false, active = null, section = null, beforeEdit = '';

  // Things people click to change words.
  var TEXT = 'H1,H2,H3,H4,H5,H6,P,LI,A,BUTTON,BLOCKQUOTE,FIGCAPTION,LABEL,TD,TH,DT,DD,ADDRESS,SPAN,SMALL,STRONG,EM,B,I,Q,CITE,TIME,LEGEND,SUMMARY,CAPTION';
  var BLOCK_TEXT = /^(H[1-6]|P|LI|A|BUTTON|BLOCKQUOTE|FIGCAPTION|LABEL|TD|TH|DT|DD|ADDRESS|LEGEND|SUMMARY|CAPTION)$/;
  var SINGLE_LINE = /^(H[1-6]|A|BUTTON|LABEL|LEGEND|SUMMARY|CAPTION|TH|DT)$/;

  function post(data) {
    var fd = data instanceof FormData ? data : new FormData();
    if (!(data instanceof FormData)) Object.keys(data).forEach(function (k) { fd.append(k, data[k]); });
    fd.append('csrf', RC.csrf);
    fd.append('site_id', RC.siteId);
    return fetch(RC.urls.site, { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.json().catch(function () { return { error: 'Unexpected server response (' + r.status + ').' }; }); });
  }
  function toast(m, t) { if (window.rcToast) window.rcToast(m, t); else alert(m); }
  function setDirty(v) { dirty = v; $('#vis-save').disabled = !v; $('#vis-undo').disabled = !undo.length; bar.classList.toggle('is-dirty', v); }
  function snapshot() { undo.push(doc.body.innerHTML); if (undo.length > 40) undo.shift(); $('#vis-undo').disabled = false; }

  // ---------------------------------------------------------------- open / close
  function open() {
    if (!RC.currentVersionId) { toast('Build your site first, then you can edit it on the page.', 'err'); return; }
    startBtn.disabled = true;
    post({ action: 'get_raw' }).then(function (r) {
      startBtn.disabled = false;
      if (r.error) { toast(r.error, 'err'); return; }
      var m = /^\s*<!doctype[^>]*>/i.exec(r.html);
      rawDoctype = m ? m[0].trim() : '<!doctype html>';
      undo = []; active = null; section = null;
      vf.onload = setup;
      vf.srcdoc = r.html;
      if (window.RCEditor) window.RCEditor.showDraft();
      preview.hidden = true; vf.hidden = false; bar.hidden = false; frameBox.classList.add('is-editing');
      startBtn.hidden = true;
      document.body.classList.add('vis-on');
      setDirty(false);
      if (hint) hint.hidden = false;
    }).catch(function () { startBtn.disabled = false; toast('No connection. Please try again.', 'err'); });
  }

  function close(force) {
    if (!force && dirty && !confirm('Leave without saving your changes?')) return;
    finishText();
    vf.hidden = true; vf.removeAttribute('srcdoc'); doc = null;
    preview.hidden = false; bar.hidden = true; secBar.hidden = true; txtBar.hidden = true; handle.hidden = true; handleImg = null;
    frameBox.classList.remove('is-editing'); startBtn.hidden = false; document.body.classList.remove('vis-on');
    setDirty(false);
  }

  // ---------------------------------------------------------------- set up the page
  function setup() {
    doc = vf.contentDocument;
    if (!doc || !doc.body) { toast('This page couldn’t be opened for editing.', 'err'); close(true); return; }
    var st = doc.createElement('style');
    st.setAttribute('data-rc-edit', '');
    st.textContent = '*{animation:none!important;transition:none!important}html{scroll-behavior:auto!important}'
      + '[data-rc-hover]{outline:2px dashed #e08a3c!important;outline-offset:2px;cursor:text}'
      + 'img[data-rc-hover]{cursor:pointer}'
      + '[contenteditable="true"]{outline:2px solid #e08a3c!important;outline-offset:2px;cursor:text;background:rgba(224,138,60,.06)}'
      + '[data-rc-section]{box-shadow:inset 0 0 0 2px rgba(20,35,63,.35)!important}';
    doc.head.appendChild(st);
    // Content that the page's own scripts would fade in (they don't run here).
    Array.prototype.forEach.call(doc.body.querySelectorAll('*'), function (n) {
      var cs = vf.contentWindow.getComputedStyle(n);
      if ((cs.opacity === '0' || cs.visibility === 'hidden') && cs.display !== 'none') {
        n.setAttribute('data-rc-orig', n.hasAttribute('style') ? n.getAttribute('style') : '__rc_none__');
        n.style.setProperty('opacity', '1', 'important');
        n.style.setProperty('visibility', 'visible', 'important');
        n.style.setProperty('transform', 'none', 'important');
      }
    });
    doc.addEventListener('mouseover', onHover);
    doc.addEventListener('click', onClick, true);
    doc.addEventListener('submit', function (e) { e.preventDefault(); }, true);
    doc.addEventListener('keydown', onKey, true);
    doc.addEventListener('paste', onPaste, true);
    doc.addEventListener('input', function () { setDirty(true); });
    vf.contentWindow.addEventListener('scroll', place, { passive: true });
    window.addEventListener('resize', place);
  }

  // ---------------------------------------------------------------- finding things
  function textTarget(n) {
    for (; n && n !== doc.body && n.nodeType === 1; n = n.parentElement) {
      if (n.closest('[contenteditable="true"]') && n.getAttribute('contenteditable') !== 'true') return n.closest('[contenteditable="true"]');
      if (BLOCK_TEXT.test(n.tagName) && n.textContent.trim() !== '' && !n.querySelector('img,video,iframe,svg,input,select,textarea')) return n;
      if ((n.tagName === 'SPAN' || n.tagName === 'DIV') && n.children.length === 0 && n.textContent.trim() !== '') return n;
    }
    return null;
  }
  function sectionOf(n) {
    for (; n && n.parentElement; n = n.parentElement) {
      var p = n.parentElement;
      if (p === doc.body) return n;
      if ((p.tagName === 'MAIN' || p.getAttribute('role') === 'main') && p.parentElement === doc.body) return n;
    }
    return null;
  }
  function frameRect(node) {
    var r = node.getBoundingClientRect(), f = vf.getBoundingClientRect(), box = frameBox.getBoundingClientRect();
    return { top: r.top + f.top - box.top, left: r.left + f.left - box.left, width: r.width, height: r.height, bottom: r.bottom + f.top - box.top, frameTop: f.top - box.top, frameH: f.height };
  }

  var hovered = null;
  function onHover(e) {
    if (hovered && hovered !== e.target) hovered.removeAttribute('data-rc-hover');
    var t = e.target.tagName === 'IMG' ? e.target : textTarget(e.target);
    hovered = t;
    if (e.target.tagName === 'IMG' && !drag) { handleImg = e.target; placeHandle(); }
    if (t && t.getAttribute('contenteditable') !== 'true') t.setAttribute('data-rc-hover', '');
    var s = sectionOf(e.target);
    if (s && s !== section) selectSection(s);
  }

  function selectSection(s) {
    if (section) section.removeAttribute('data-rc-section');
    section = s;
    if (s && !/^(SCRIPT|STYLE|NOSCRIPT|LINK|META)$/.test(s.tagName)) { s.setAttribute('data-rc-section', ''); secBar.hidden = false; }
    else { secBar.hidden = true; section = null; }
    place();
  }

  function place() {
    if (!doc) return;
    if (!drag) placeHandle();
    if (section && !secBar.hidden) {
      var r = frameRect(section);
      var top = Math.max(r.top, r.frameTop) + 8;
      secBar.style.top = Math.min(top, r.frameTop + r.frameH - 50) + 'px';
      secBar.style.left = (r.left + Math.max(8, r.width - secBar.offsetWidth - 8)) + 'px';
      secBar.querySelector('[data-sec="up"]').disabled = !prevSection(section);
      secBar.querySelector('[data-sec="down"]').disabled = !nextSection(section);
    }
    if (active && !txtBar.hidden) {
      var a = frameRect(active);
      var y = a.top - txtBar.offsetHeight - 8;
      if (y < a.frameTop) y = a.bottom + 8;
      txtBar.style.top = y + 'px';
      txtBar.style.left = Math.max(8, Math.min(a.left, frameBox.clientWidth - txtBar.offsetWidth - 8)) + 'px';
    }
  }
  function sib(n, dir) {
    for (var x = n[dir]; x; x = x[dir]) if (x.nodeType === 1 && !/^(SCRIPT|STYLE|NOSCRIPT|LINK|META)$/.test(x.tagName)) return x;
    return null;
  }
  function prevSection(n) { return sib(n, 'previousElementSibling'); }
  function nextSection(n) { return sib(n, 'nextElementSibling'); }

  // ---------------------------------------------------------------- clicking
  function onClick(e) {
    var t = e.target;
    var link = t.closest && t.closest('a,button,input[type=submit]');
    if (t.closest && t.closest('[contenteditable="true"]')) {
      e.preventDefault(); // keep typing; don't follow links
      return;
    }
    e.preventDefault(); e.stopPropagation();
    if (t.tagName === 'IMG') { finishText(); lastPicked = t; openImage(t); return; }
    var target = textTarget(t);
    if (target) { startText(target); return; }
    if (link) { finishText(); return; }
    var s = sectionOf(t);
    finishText();
    if (s) { selectSection(s); lastPicked = s; }
  }

  function startText(el) {
    if (active === el) return;
    finishText();
    active = el;
    lastPicked = el;
    beforeEdit = el.innerHTML;
    snapshot();
    el.removeAttribute('data-rc-hover');
    el.setAttribute('contenteditable', 'true');
    el.focus();
    var link = el.tagName === 'A' ? el : el.closest('a');
    txtBar.querySelector('[data-txt="link"]').textContent = link ? 'Change link' : 'Add link';
    txtBar.hidden = false;
    place();
  }
  function finishText() {
    if (!active) return;
    active.removeAttribute('contenteditable');
    if (active.innerHTML === beforeEdit) undo.pop(); else setDirty(true);
    active = null; txtBar.hidden = true;
    $('#vis-undo').disabled = !undo.length;
  }

  function onKey(e) {
    if (!active) return;
    if (e.key === 'Escape') { e.preventDefault(); finishText(); return; }
    if (e.key === 'Enter' && (SINGLE_LINE.test(active.tagName) || !e.shiftKey && active.tagName !== 'P' && active.tagName !== 'LI' && active.tagName !== 'BLOCKQUOTE')) {
      e.preventDefault(); finishText();
    }
  }
  function onPaste(e) {
    if (!active) return;
    e.preventDefault();
    var text = (e.clipboardData || window.clipboardData).getData('text/plain');
    doc.execCommand('insertText', false, text);
  }

  // ---------------------------------------------------------------- text toolbar
  txtBar.addEventListener('mousedown', function (e) { e.preventDefault(); }); // keep the selection
  txtBar.addEventListener('click', function (e) {
    var b = e.target.closest('[data-txt]');
    if (!b || !active) return;
    var cmd = b.dataset.txt;
    if (cmd === 'bold' || cmd === 'italic') { doc.execCommand(cmd); setDirty(true); }
    else if (cmd === 'bigger' || cmd === 'smaller') {
      var px = parseFloat(vf.contentWindow.getComputedStyle(active).fontSize) || 16;
      var next = Math.round(cmd === 'bigger' ? Math.min(px * 1.12, 160) : Math.max(px / 1.12, 10));
      active.style.fontSize = next + 'px';
      setDirty(true); place();
    }
    else if (cmd === 'done') finishText();
    else if (cmd === 'link') openLink();
  });

  // ---------------------------------------------------------------- links
  var linkDlg = $('#vis-link-dlg'), linkEl = null, linkSel = null;
  function openLink() {
    var a = active.tagName === 'A' ? active : active.closest('a');
    linkEl = a;
    linkSel = null;
    if (!a) {
      var sel = doc.getSelection();
      if (sel && sel.rangeCount && !sel.isCollapsed) linkSel = sel.getRangeAt(0).cloneRange();
    }
    $('#vis-link-url').value = a ? (a.getAttribute('href') || '') : '';
    $('#vis-link-remove').hidden = !a;
    linkDlg.showModal();
    $('#vis-link-url').focus();
  }
  function safeHref(v) {
    v = v.trim();
    if (v === '') return '';
    if (/^(https?:|mailto:|tel:|#|\/)/i.test(v)) return v;
    if (/^[\w.-]+\.[a-z]{2,}(\/.*)?$/i.test(v)) return 'https://' + v;
    if (/^[^@\s]+@[^@\s]+\.[a-z]{2,}$/i.test(v)) return 'mailto:' + v;
    if (/^[\d\s()+.-]{7,}$/.test(v)) return 'tel:' + v.replace(/[^\d+]/g, '');
    return null;
  }
  $('#vis-link-form').addEventListener('submit', function (e) {
    e.preventDefault();
    var href = safeHref($('#vis-link-url').value);
    if (href === null) { toast('Enter a web address (like example.com), an email address or a phone number.', 'err'); return; }
    if (linkEl) { if (href) linkEl.setAttribute('href', href); }
    else if (href) {
      if (linkSel && active) {
        var a = doc.createElement('a'); a.setAttribute('href', href);
        try { linkSel.surroundContents(a); } catch (x) { a.textContent = linkSel.toString(); linkSel.deleteContents(); linkSel.insertNode(a); }
      } else if (active) {
        var w = doc.createElement('a'); w.setAttribute('href', href);
        while (active.firstChild) w.appendChild(active.firstChild);
        active.appendChild(w);
      }
    }
    setDirty(true);
    linkDlg.close();
  });
  $('#vis-link-remove').addEventListener('click', function () {
    if (linkEl) {
      if (linkEl === active) { linkEl.removeAttribute('href'); }
      else { while (linkEl.firstChild) linkEl.parentNode.insertBefore(linkEl.firstChild, linkEl); linkEl.remove(); }
      setDirty(true);
    }
    linkDlg.close();
  });

  // ---------------------------------------------------------------- photos
  var imgDlg = $('#vis-img-dlg'), imgEl = null, chosen = '';
  function openImage(img) {
    imgEl = img; chosen = '';
    $('#vis-img-current').src = img.getAttribute('src') || '';
    $('#vis-img-alt').value = img.getAttribute('alt') || '';
    var w = img.style.width && /%$/.test(img.style.width) ? parseInt(img.style.width, 10) : 100;
    $('#vis-img-size').value = w;
    $('#vis-img-size').dataset.touched = '';
    sizeLabel();
    renderImageChoices();
    imgDlg.showModal();
  }
  function renderImageChoices() {
    var g = $('#vis-img-grid');
    g.innerHTML = '';
    if (!RC.images.length) {
      var p = document.createElement('p'); p.className = 'muted small'; p.textContent = 'No photos uploaded yet. Upload one below.'; g.appendChild(p);
    }
    RC.images.forEach(function (im) {
      var b = document.createElement('button');
      b.type = 'button'; b.className = 'vis-img-choice' + (chosen === im.url ? ' is-on' : '');
      b.setAttribute('aria-label', 'Use ' + (im.label || 'this photo'));
      var i = document.createElement('img'); i.src = im.url; i.alt = ''; i.loading = 'lazy';
      b.appendChild(i);
      b.addEventListener('click', function () { chosen = im.url; $('#vis-img-current').src = im.url; renderImageChoices(); });
      g.appendChild(b);
    });
  }
  function sizeLabel() {
    var v = $('#vis-img-size').value;
    $('#vis-img-size-out').textContent = v === '100' && !imgEl.style.width ? 'Original' : v + '% of the space';
  }
  $('#vis-img-size').addEventListener('input', function () { this.dataset.touched = '1'; sizeLabel(); });
  $('#vis-img-file').addEventListener('change', function () {
    var f = this.files[0];
    if (!f) return;
    var fd = new FormData(); fd.append('action', 'upload'); fd.append('image', f);
    var label = $('#vis-img-upload-label'); label.textContent = 'Uploading…';
    post(fd).then(function (r) {
      label.textContent = 'Upload a new photo';
      if (r.error) { toast(r.error, 'err'); return; }
      RC.images.push(r.image);
      if (window.RCEditor) window.RCEditor.imagesChanged();
      chosen = r.image.url; $('#vis-img-current').src = chosen; renderImageChoices();
    }).catch(function () { label.textContent = 'Upload a new photo'; toast('Upload failed. Please try again.', 'err'); });
    this.value = '';
  });
  $('#vis-img-form').addEventListener('submit', function (e) {
    e.preventDefault();
    snapshot();
    if (chosen) { imgEl.setAttribute('src', chosen); imgEl.removeAttribute('srcset'); imgEl.removeAttribute('sizes'); }
    imgEl.setAttribute('alt', $('#vis-img-alt').value.trim());
    if ($('#vis-img-size').dataset.touched) setImageWidth(imgEl, $('#vis-img-size').value + '%');
    setDirty(true);
    imgDlg.close();
    place();
  });
  $('#vis-img-remove').addEventListener('click', function () {
    if (!confirm('Remove this photo from the page?')) return;
    snapshot();
    var fig = imgEl.closest('figure, picture');
    (fig && fig.querySelectorAll('img').length === 1 ? fig : imgEl).remove();
    setDirty(true);
    imgDlg.close();
  });
  document.querySelectorAll('[data-close-dlg]').forEach(function (b) { b.addEventListener('click', function () { b.closest('dialog').close(); }); });

  // ---------------------------------------------------------------- resizing photos by dragging
  var handle = $('#vis-img-handle'), handleImg = null, drag = null;
  function setImageWidth(img, w) {
    img.style.width = w;
    img.style.maxWidth = '100%';
    img.style.height = 'auto';
    img.removeAttribute('height');
    img.removeAttribute('width');
  }
  function placeHandle() {
    if (!handleImg || !handleImg.isConnected) { handle.hidden = true; return; }
    var r = frameRect(handleImg);
    if (r.bottom < r.frameTop || r.top > r.frameTop + r.frameH) { handle.hidden = true; return; }
    handle.hidden = false;
    handle.style.top = (Math.min(r.bottom, r.frameTop + r.frameH) - 12) + 'px';
    handle.style.left = (r.left + r.width - 12) + 'px';
  }
  handle.addEventListener('pointerdown', function (e) {
    if (!handleImg) return;
    e.preventDefault();
    handle.setPointerCapture(e.pointerId);
    snapshot();
    drag = { x: e.screenX, w: handleImg.getBoundingClientRect().width, max: (handleImg.parentElement || doc.body).getBoundingClientRect().width || 2000 };
    frameBox.classList.add('is-resizing');
  });
  handle.addEventListener('pointermove', function (e) {
    if (!drag) return;
    var w = Math.round(Math.max(40, Math.min(drag.max, drag.w + (e.screenX - drag.x))));
    setImageWidth(handleImg, w + 'px');
    placeHandle(); place();
  });
  function endDrag() { if (drag) { drag = null; frameBox.classList.remove('is-resizing'); setDirty(true); } }
  handle.addEventListener('pointerup', endDrag);
  handle.addEventListener('pointercancel', endDrag);

  // ---------------------------------------------------------------- sections
  secBar.addEventListener('click', function (e) {
    var b = e.target.closest('[data-sec]');
    if (!b || !section) return;
    var what = b.dataset.sec;
    if (what === 'add' || what === 'style') return; // visual-tools.js
    finishText();
    if (what === 'ai') {
      var label = (section.querySelector('h1,h2,h3') || {}).textContent;
      if (window.RCEditor) window.RCEditor.askAI(label ? 'In the "' + label.trim().slice(0, 60) + '" section, ' : 'In this section, ');
      close(false);
      return;
    }
    snapshot();
    if (what === 'up' && prevSection(section)) section.parentNode.insertBefore(section, prevSection(section));
    else if (what === 'down' && nextSection(section)) section.parentNode.insertBefore(nextSection(section), section);
    else if (what === 'more' || what === 'less') {
      var cs = vf.contentWindow.getComputedStyle(section), step = what === 'more' ? 16 : -16;
      ['paddingTop', 'paddingBottom'].forEach(function (k) {
        section.style[k] = Math.max(0, Math.min(400, Math.round((parseFloat(cs[k]) || 0) + step))) + 'px';
      });
    }
    else if (what === 'copy') { var c = section.cloneNode(true); c.removeAttribute('data-rc-section'); stripIds(c); section.parentNode.insertBefore(c, section.nextSibling); selectSection(c); }
    else if (what === 'delete') {
      if (!confirm('Delete this whole section? You can undo it until you save.')) { undo.pop(); return; }
      var n = nextSection(section) || prevSection(section);
      section.remove(); section = null; secBar.hidden = true;
      if (n) selectSection(n);
    }
    setDirty(true);
    place();
    if (section) section.scrollIntoView({ block: 'nearest' });
  });
  function stripIds(n) {
    if (n.removeAttribute) n.removeAttribute('id');
    Array.prototype.forEach.call(n.querySelectorAll('[id]'), function (x) { x.removeAttribute('id'); });
  }

  // ---------------------------------------------------------------- undo / save
  $('#vis-undo').addEventListener('click', function () {
    finishText();
    if (!undo.length) return;
    doc.body.innerHTML = undo.pop();
    section = null; secBar.hidden = true; handleImg = null; handle.hidden = true;
    setDirty(true);
    if (!undo.length) $('#vis-undo').disabled = true;
  });
  $('#vis-cancel').addEventListener('click', function () { close(false); });

  function cleanHtml() {
    var root = doc.documentElement.cloneNode(true);
    Array.prototype.forEach.call(root.querySelectorAll('[data-rc-edit]'), function (n) { n.remove(); });
    Array.prototype.forEach.call(root.querySelectorAll('[data-rc-orig]'), function (n) {
      var o = n.getAttribute('data-rc-orig');
      if (o === '__rc_none__') n.removeAttribute('style'); else n.setAttribute('style', o);
      n.removeAttribute('data-rc-orig');
    });
    Array.prototype.forEach.call(root.querySelectorAll('[data-rc-hover],[data-rc-section],[contenteditable],[data-rc-pv]'), function (n) {
      n.removeAttribute('data-rc-hover'); n.removeAttribute('data-rc-section'); n.removeAttribute('contenteditable');
      if (n.hasAttribute('data-rc-pv')) { n.removeAttribute('data-rc-pv'); ['animation-name', 'animation-delay', 'animation-iteration-count'].forEach(function (p) { n.style.removeProperty(p); }); if (!n.getAttribute('style')) n.removeAttribute('style'); }
    });
    return rawDoctype + '\n' + root.outerHTML;
  }

  $('#vis-save').addEventListener('click', function () {
    finishText();
    var b = this;
    b.disabled = true; b.textContent = 'Saving…';
    post({ action: 'save_visual', html: cleanHtml(), summary: 'Edited on the page' }).then(function (r) {
      b.textContent = 'Save changes';
      if (r.error) { b.disabled = false; toast(r.error, 'err'); return; }
      if (window.RCEditor) window.RCEditor.afterSave(r);
      close(true);
      toast('Saved as a new draft. Click Publish to put it live.');
    }).catch(function () { b.disabled = false; b.textContent = 'Save changes'; toast('No connection. Your changes are still here; try again.', 'err'); });
  });

  // For the extra tools in visual-tools.js (Add, Style, Theme).
  var lastPicked = null; // the thing Style applies to: text being edited, a photo, or a section
  window.RCVisual = {
    doc: function () { return doc; },
    win: function () { return vf.contentWindow; },
    snapshot: snapshot,
    changed: function () { setDirty(true); place(); },
    section: function () { return section; },
    select: function (n) { selectSection(n); },
    target: function () { return active || (lastPicked && lastPicked.isConnected ? lastPicked : null) || section; },
    pick: function (n) { lastPicked = n; },
    finishText: finishText,
    images: function () { return RC.images; },
    imageEl: function () { return imgEl; },
  };
    startBtn.addEventListener('click', open);
  if (/[?&]visual=1/.test(location.search)) setTimeout(open, 300);
  window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  if (hint) hint.querySelector('button').addEventListener('click', function () { hint.hidden = true; });
})();
