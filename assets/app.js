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
