(function () {
  'use strict';
  var csrf = document.body.getAttribute('data-csrf') || '';

  // ---------- Toggle helpers (reject boxes) ----------
  document.querySelectorAll('[data-toggle]').forEach(function (b) {
    b.addEventListener('click', function () {
      var el = document.getElementById(b.getAttribute('data-toggle'));
      if (el) { el.hidden = !el.hidden; if (!el.hidden) { var t = el.querySelector('textarea'); if (t) t.focus(); } }
    });
  });

  // ---------- Bulk approve ----------
  var all = document.getElementById('checkall');
  var boxes = document.querySelectorAll('.rowchk');
  var cnt = document.getElementById('selcount');
  function upd() { var n = 0; boxes.forEach(function (c) { if (c.checked) n++; }); if (cnt) cnt.textContent = n + ' kijelölve'; if (all) all.checked = n > 0 && n === boxes.length; }
  if (all) all.addEventListener('change', function () { boxes.forEach(function (c) { c.checked = all.checked; }); upd(); });
  boxes.forEach(function (c) { c.addEventListener('change', upd); });

  // ---------- Live availability check ----------
  function checkAvail(form) {
    var box = form.querySelector('#avail');
    if (!box) return;
    var room = (form.querySelector('[name=room]:checked, select[name=room], [name=room_id]:checked') || {}).value;
    var date = (form.querySelector('[name=date], [name=bdate]') || {}).value;
    var s = (form.querySelector('[name=start], [name=start_time]') || {}).value;
    var e = (form.querySelector('[name=end], [name=end_time]') || {}).value;
    if (!room || !date || !s || !e) { box.hidden = true; return; }
    if (e <= s) { box.hidden = false; box.className = 'avail busy'; box.textContent = 'A befejezésnek a kezdés után kell lennie.'; return; }
    fetch('index.php?r=conflicts&room=' + encodeURIComponent(room) + '&date=' + date + '&start=' + s + '&end=' + e, { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        box.hidden = false;
        if (j.blocked) { box.className = 'avail busy'; box.textContent = 'Erre az időpontra a terem nem foglalható: ' + j.blocked + '.'; }
        else if (j.busy) { box.className = 'avail busy'; box.textContent = 'Ebben az időpontban a terem már foglalt.'; }
        else if (j.pending) { box.className = 'avail pend'; box.textContent = 'Erre az időpontra már van engedélyezésre váró kérelem. Beküldheted, a jóváhagyó dönt.'; }
        else { box.className = 'avail free'; box.textContent = 'Az időpont szabad.'; }
      }).catch(function () { box.hidden = true; });
  }
  ['quick', 'bform'].forEach(function (id) {
    var f = document.getElementById(id);
    if (!f) return;
    f.addEventListener('change', function () { checkAvail(f); });
    checkAvail(f);
  });

  // ---------- Upload drop zone ----------
  var drop = document.getElementById('drop');
  if (drop) {
    var inp = drop.querySelector('input[type=file]');
    ['dragenter', 'dragover'].forEach(function (ev) { drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.add('over'); }); });
    ['dragleave', 'drop'].forEach(function (ev) { drop.addEventListener(ev, function () { drop.classList.remove('over'); }); });
    drop.addEventListener('drop', function (e) { e.preventDefault(); if (e.dataTransfer.files.length) { inp.files = e.dataTransfer.files; drop.querySelector('strong').textContent = e.dataTransfer.files[0].name; } });
    inp.addEventListener('change', function () { if (inp.files.length) drop.querySelector('strong').textContent = inp.files[0].name; });
  }

  // ---------- Push notifications ----------
  var canPush = 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window && window.isSecureContext;
  if ('serviceWorker' in navigator && window.isSecureContext) navigator.serviceWorker.register('sw.js').catch(function () {});

  function b64ToU8(s) {
    var pad = '='.repeat((4 - s.length % 4) % 4);
    var raw = atob((s + pad).replace(/-/g, '+').replace(/_/g, '/'));
    var a = new Uint8Array(raw.length);
    for (var i = 0; i < raw.length; i++) a[i] = raw.charCodeAt(i);
    return a;
  }
  function subscribe() {
    return Notification.requestPermission().then(function (p) {
      if (p !== 'granted') throw new Error('denied');
      return Promise.all([navigator.serviceWorker.ready, fetch('index.php?r=push_key', { credentials: 'same-origin' }).then(function (r) { return r.json(); })]);
    }).then(function (res) {
      return res[0].pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: b64ToU8(res[1].key) });
    }).then(function (sub) {
      var j = sub.toJSON(); j.csrf = csrf;
      return fetch('index.php?r=push_sub', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(j) });
    });
  }
  function unsubscribe() {
    return navigator.serviceWorker.ready.then(function (reg) { return reg.pushManager.getSubscription(); }).then(function (sub) {
      if (!sub) return;
      return fetch('index.php?r=push_unsub', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ endpoint: sub.endpoint, csrf: csrf }) }).then(function () { return sub.unsubscribe(); });
    });
  }

  var banner = document.getElementById('push-banner');
  var state = document.getElementById('push-state');
  var en = document.getElementById('push-enable');
  var dis = document.getElementById('push-disable');

  function refreshState() {
    if (!state) return;
    if (!canPush) { state.textContent = 'Ez a böngésző vagy kapcsolat (HTTPS szükséges) nem támogatja a push értesítést.'; if (en) en.hidden = true; return; }
    navigator.serviceWorker.ready.then(function (reg) { return reg.pushManager.getSubscription(); }).then(function (sub) {
      state.textContent = sub ? 'Ezen az eszközön: bekapcsolva.' : (Notification.permission === 'denied' ? 'Ezen az eszközön: a böngészőben le van tiltva.' : 'Ezen az eszközön: kikapcsolva.');
      if (en) en.hidden = !!sub; if (dis) dis.hidden = !sub;
    });
  }
  if (en) en.addEventListener('click', function () { subscribe().then(function () { location.reload(); }).catch(function () { alert('Nem sikerült bekapcsolni. Engedélyezd az értesítéseket a böngészőben.'); }); });
  if (dis) dis.addEventListener('click', function () { unsubscribe().then(function () { location.reload(); }); });
  refreshState();

  if (banner && canPush && Notification.permission === 'default' && !localStorageGet('push-later')) {
    banner.hidden = false;
    document.getElementById('push-on').addEventListener('click', function () { subscribe().then(function () { banner.hidden = true; }).catch(function () { banner.hidden = true; }); });
    document.getElementById('push-later').addEventListener('click', function () { localStorageSet('push-later', String(Date.now())); banner.hidden = true; });
  }
  function localStorageGet(k) { try { var v = localStorage.getItem(k); return v && Date.now() - Number(v) < 7 * 864e5 ? v : null; } catch (e) { return null; } }
  function localStorageSet(k, v) { try { localStorage.setItem(k, v); } catch (e) {} }
})();

/* ---- Telefonos app (PWA) telepítése ---- */
(function () {
  var standalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
  var ua = navigator.userAgent;
  var isIOS = /iPad|iPhone|iPod/.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
  var isMobile = isIOS || /Android|Mobile/i.test(ua);
  var deferred = null;
  var banner = document.getElementById('install-banner');
  var sheet = document.getElementById('ios-sheet');
  var card = document.getElementById('install-card');
  var state = document.getElementById('install-state');
  function lsGet(k) { try { return localStorage.getItem(k); } catch (e) { return null; } }
  function lsSet(k, v) { try { localStorage.setItem(k, v); } catch (e) {} }
  var snoozed = Number(lsGet('install-later') || 0) > Date.now() - 30 * 864e5;

  function showIOS() { if (sheet) sheet.hidden = false; }
  function install() {
    if (deferred) {
      deferred.prompt();
      deferred.userChoice.then(function (c) { deferred = null; if (c.outcome === 'accepted' && banner) banner.hidden = true; });
    } else if (isIOS) {
      showIOS();
    } else if (state) {
      state.textContent = 'A böngésző menüjében (⋮) válaszd az „Alkalmazás telepítése” vagy „Hozzáadás a kezdőképernyőhöz” lehetőséget.';
    }
  }
  function refresh() {
    if (standalone) {
      if (banner) banner.hidden = true;
      if (card) { var b = card.querySelector('[data-install]'); if (b) b.hidden = true; if (state) state.textContent = 'Telepítve – most az appból használod.'; }
      return;
    }
    var pushBannerShown = document.getElementById('push-banner') && !document.getElementById('push-banner').hidden;
    if (banner && isMobile && !snoozed && !pushBannerShown && (deferred || isIOS)) banner.hidden = false;
  }

  window.addEventListener('beforeinstallprompt', function (e) { e.preventDefault(); deferred = e; refresh(); });
  window.addEventListener('appinstalled', function () { standalone = true; refresh(); });
  document.querySelectorAll('[data-install], #install-on').forEach(function (b) { b.addEventListener('click', install); });
  var later = document.getElementById('install-later');
  if (later) later.addEventListener('click', function () { lsSet('install-later', String(Date.now())); banner.hidden = true; });
  var close = document.getElementById('ios-close');
  if (close) close.addEventListener('click', function () { sheet.hidden = true; });
  if (sheet) sheet.addEventListener('click', function (e) { if (e.target === sheet) sheet.hidden = true; });
  if (standalone) document.documentElement.classList.add('is-app');
  refresh();
})();

/* ---- Beküldés utáni köszönő ablak ---- */
(function () {
  var m = document.getElementById('sent-modal');
  if (!m) return;
  var prev = document.activeElement;
  document.documentElement.classList.add('modal-open');
  function close() { m.classList.add('closing'); document.documentElement.classList.remove('modal-open'); setTimeout(function () { m.remove(); if (prev && prev.focus) prev.focus(); }, 220); }
  m.querySelectorAll('[data-close]').forEach(function (b) { b.addEventListener('click', close); });
  m.addEventListener('click', function (e) { if (e.target === m) close(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && document.body.contains(m)) close(); });
  var f = m.querySelector('[data-close]'); if (f) setTimeout(function () { f.focus(); }, 50);
})();

/* ---- Főoldal: balra húzással archiválás ---- */
(function () {
  var items = document.querySelectorAll('.swipe');
  if (!items.length) return;
  var csrf = document.body.getAttribute('data-csrf');
  var toast = null, toastTimer = null;

  function send(id, undo) {
    var fd = new FormData();
    fd.append('_csrf', csrf); fd.append('id', id); fd.append('ajax', '1'); if (undo) fd.append('undo', '1');
    return fetch('index.php?r=archive', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); });
  }
  function showToast(text, onUndo) {
    if (!toast) { toast = document.createElement('div'); toast.className = 'toast'; toast.setAttribute('role', 'status'); document.body.appendChild(toast); }
    toast.innerHTML = '<span></span><button type="button">Visszavonás</button>';
    toast.firstChild.textContent = text;
    toast.lastChild.onclick = function () { toast.classList.remove('on'); onUndo(); };
    toast.classList.add('on');
    clearTimeout(toastTimer); toastTimer = setTimeout(function () { toast.classList.remove('on'); }, 6000);
  }
  function archive(el) {
    var id = el.getAttribute('data-id'), h = el.offsetHeight;
    el.style.height = h + 'px';
    el.classList.add('gone');
    requestAnimationFrame(function () { el.style.height = '0px'; el.style.marginTop = '-10px'; });
    send(id, false).then(function (j) {
      if (!j.ok) throw 0;
      showToast('Archiválva – a Foglalásaim oldalon megtalálod.', function () {
        send(id, true).then(function () {
          el.classList.remove('gone'); el.style.height = h + 'px'; el.style.marginTop = '';
          var c = el.querySelector('.swipe-card'); if (c) { c.style.transition = ''; c.style.transform = ''; }
          setTimeout(function () { el.style.height = ''; }, 300);
          checkEmpty(el);
        });
      });
      checkEmpty(el);
    }).catch(function () { el.classList.remove('gone'); el.style.height = ''; el.style.marginTop = ''; var c = el.querySelector('.swipe-card'); if (c) c.style.transform = ''; });
  }
  function checkEmpty(el) {
    var sec = el.closest('.tracklist'); if (!sec) return;
    setTimeout(function () {
      var left = sec.querySelectorAll('.swipe:not(.gone), .trackcard:not(.swipe-card)').length;
      sec.hidden = left === 0;
    }, 320);
  }

  items.forEach(function (el) {
    var card = el.querySelector('.swipe-card'); if (!card) return;
    var sx = 0, sy = 0, dx = 0, active = false, locked = null, moved = false, pid = null;
    card.addEventListener('pointerdown', function (e) {
      if (e.button !== 0 || e.target.closest('button, input, textarea, select')) return;
      active = true; locked = null; moved = false; dx = 0; sx = e.clientX; sy = e.clientY; pid = e.pointerId;
      card.style.transition = 'none';
    });
    card.addEventListener('pointermove', function (e) {
      if (!active || e.pointerId !== pid) return;
      var mx = e.clientX - sx, my = e.clientY - sy;
      if (locked === null && (Math.abs(mx) > 8 || Math.abs(my) > 8)) {
        locked = Math.abs(mx) > Math.abs(my) && mx < 0 ? 'x' : 'y';
        if (locked === 'x') { try { card.setPointerCapture(pid); } catch (err) {} el.classList.add('swiping'); }
      }
      if (locked !== 'x') return;
      e.preventDefault();
      moved = true;
      dx = Math.min(0, mx);
      card.style.transform = 'translateX(' + dx + 'px)';
      el.classList.toggle('ready', -dx > Math.min(el.offsetWidth * 0.33, 160));
    });
    function end() {
      if (!active) return;
      active = false; el.classList.remove('swiping');
      card.style.transition = 'transform .25s ease';
      if (locked === 'x' && -dx > Math.min(el.offsetWidth * 0.33, 160)) {
        card.style.transform = 'translateX(-110%)';
        setTimeout(function () { archive(el); }, 180);
      } else {
        card.style.transform = '';
      }
      el.classList.remove('ready');
    }
    card.addEventListener('pointerup', end);
    card.addEventListener('pointercancel', end);
    // Húzás után ne nyíljon meg a link
    card.addEventListener('click', function (e) { if (moved) { e.preventDefault(); e.stopPropagation(); moved = false; } }, true);
    var f = el.querySelector('.arch-form');
    if (f) f.addEventListener('submit', function (e) {
      e.preventDefault();
      card.style.transition = 'transform .25s ease'; card.style.transform = 'translateX(-110%)';
      setTimeout(function () { archive(el); }, 200);
    });
  });
})();

/* ---- Sötét / világos mód ---- */
(function () {
  var root = document.documentElement, mq = window.matchMedia('(prefers-color-scheme: dark)');
  function get() { try { return localStorage.getItem('theme') || 'auto'; } catch (e) { return 'auto'; } }
  function set(t) { try { localStorage.setItem('theme', t); } catch (e) {} apply(); }
  function apply() {
    var t = get(), dark = t === 'dark' || (t === 'auto' && mq.matches);
    root.classList.add('theme-anim'); root.classList.toggle('dark', dark);
    setTimeout(function () { root.classList.remove('theme-anim'); }, 300);
    document.querySelectorAll('input[name=theme]').forEach(function (r) { r.checked = r.value === t; });
    var b = document.getElementById('themebtn'); if (b) b.setAttribute('aria-pressed', dark ? 'true' : 'false');
  }
  var btn = document.getElementById('themebtn');
  if (btn) btn.addEventListener('click', function () { set(root.classList.contains('dark') ? 'light' : 'dark'); });
  document.querySelectorAll('input[name=theme]').forEach(function (r) { r.addEventListener('change', function () { set(r.value); }); });
  if (mq.addEventListener) mq.addEventListener('change', function () { if (get() === 'auto') apply(); });
  apply();
})();
