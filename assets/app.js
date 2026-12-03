(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var csrfMeta = $('meta[name=csrf]');
  var CSRF = csrfMeta ? csrfMeta.content : '';

  // ---- service worker ----
  var swReg = null;
  if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('sw.js').then(function (r) { swReg = r; refreshPushUI(); }).catch(function () {});
  }

  // close the avatar menu when clicking elsewhere
  document.addEventListener('click', function (e) {
    $$('details.menu[open]').forEach(function (d) { if (!d.contains(e.target)) d.removeAttribute('open'); });
  });

  // ---- copy buttons ----
  $$('[data-copy]').forEach(function (b) {
    b.addEventListener('click', function () {
      var inp = $(b.getAttribute('data-copy'));
      inp.select();
      (navigator.clipboard ? navigator.clipboard.writeText(inp.value) : Promise.reject()).catch(function () { document.execCommand('copy'); });
      var t = b.textContent; b.textContent = 'Másolva ✓'; setTimeout(function () { b.textContent = t; }, 1600);
    });
  });

  // ---- list filter ----
  $$('[data-filter]').forEach(function (inp) {
    inp.addEventListener('input', function () {
      var v = inp.value.toLowerCase().trim();
      $$(inp.getAttribute('data-filter')).forEach(function (el) { el.style.display = !v || (el.getAttribute('data-text') || '').indexOf(v) >= 0 ? '' : 'none'; });
    });
  });

  // ---- app frame ----
  var fr = $('#appframe');
  if (fr) {
    var loaded = false;
    fr.addEventListener('load', function () { loaded = true; });
    setTimeout(function () { if (!loaded && $('#frameHelp')) $('#frameHelp').hidden = false; }, 6000);
    var rl = $('[data-reload]');
    if (rl) rl.addEventListener('click', function () { fr.src = fr.src; });
  }

  // ---- user edit: role presets ----
  var roleSel = $('#roleSel');
  if (roleSel && window.ROLE_MAP) {
    var initialRole = roleSel.value;
    roleSel.addEventListener('change', function () {
      var allowed = (window.ROLE_MAP[roleSel.value] || []).map(String);
      $$('.appchk').forEach(function (c) {
        c.checked = allowed.indexOf(c.getAttribute('data-app')) >= 0;
        var n = $('.ovnote[data-app="' + c.getAttribute('data-app') + '"]');
        if (n) n.textContent = 'Szerepkör szerint';
      });
    });
    $$('.appchk').forEach(function (c) {
      c.addEventListener('change', function () {
        var allowed = (window.ROLE_MAP[roleSel.value] || []).map(String);
        var def = allowed.indexOf(c.getAttribute('data-app')) >= 0;
        var n = $('.ovnote[data-app="' + c.getAttribute('data-app') + '"]');
        if (n) n.textContent = c.checked === def ? 'Szerepkör szerint' : 'Egyéni eltérés a szerepkörtől';
      });
    });
  }

  // ---- send preview ----
  var sf = $('#sendForm');
  if (sf) {
    var upd = function () {
      var t = sf.title.value || 'Cím', b = sf.body.value, id = sf.app_id.value;
      var a = (window.APPS_PV || []).filter(function (x) { return String(x.id) === id; })[0];
      $('#pvTitle').textContent = t; $('#pvBody').textContent = b;
      $('#pvApp').textContent = a ? a.name : 'Frakció';
      $('#pvApp').style.color = a ? a.color : '';
      var ic = $('#pvIcon'); ic.style.background = a ? a.color : '#F23D4F';
      if (a) ic.innerHTML = a.svg;
    };
    ['input', 'change'].forEach(function (ev) { sf.addEventListener(ev, upd); });
    upd();
  }

  // ---- install prompt ----
  var deferred = null;
  var standalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone;
  var ios = /iPhone|iPad|iPod/.test(navigator.userAgent);
  var ip = $('#installPrompt');
  window.addEventListener('beforeinstallprompt', function (e) { e.preventDefault(); deferred = e; if (ip && !dismissed('inst')) ip.hidden = false; });
  if (ip && ios && !standalone && !dismissed('inst')) {
    ip.hidden = false;
    $('#installHint').textContent = 'Safari: Megosztás gomb → „Főképernyőhöz adás”.';
    var ib = $('[data-install]', ip); ib.textContent = 'Rendben'; ib.addEventListener('click', function () { dismiss('inst'); ip.hidden = true; });
  } else if (ip) {
    $('[data-install]', ip).addEventListener('click', function () {
      if (!deferred) return;
      deferred.prompt(); deferred.userChoice.then(function () { ip.hidden = true; dismiss('inst'); });
    });
  }
  function dismissed(k) { try { return localStorage.getItem('fr_' + k) === '1'; } catch (e) { return false; } }
  function dismiss(k) { try { localStorage.setItem('fr_' + k, '1'); } catch (e) {} }

  // ---- push ----
  function b64ToU8(s) {
    var p = '='.repeat((4 - s.length % 4) % 4), b = (s + p).replace(/-/g, '+').replace(/_/g, '/');
    var raw = atob(b), out = new Uint8Array(raw.length);
    for (var i = 0; i < raw.length; i++) out[i] = raw.charCodeAt(i);
    return out;
  }
  function post(route, data) {
    return fetch('index.php?r=' + route, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF }, body: JSON.stringify(data || {}) }).then(function (r) { return r.json(); });
  }
  var pushSupported = 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;

  function refreshPushUI() {
    var on = $$('[data-push-on]'), off = $$('[data-push-off]'), test = $$('[data-push-test]');
    var sub = $('#pushSub'), state = $('#pushState'), pp = $('#pushPrompt');
    if (!pushSupported) {
      if (sub) sub.textContent = ios && !standalone ? 'iPhone-on csak a kezdőképernyőre kitett appból működik.' : 'Ez a böngésző nem támogatja a push értesítést.';
      if ($('#iosHint') && ios && !standalone) $('#iosHint').hidden = false;
      return;
    }
    if (!swReg) return;
    swReg.pushManager.getSubscription().then(function (s) {
      var active = !!s && Notification.permission === 'granted';
      on.forEach(function (b) { b.hidden = active; });
      off.forEach(function (b) { b.hidden = !active; });
      test.forEach(function (b) { b.hidden = !active; });
      if (state) state.textContent = active ? 'Push bekapcsolva ezen az eszközön' : 'Push ki van kapcsolva ezen az eszközön';
      if (sub) sub.textContent = Notification.permission === 'denied' ? 'A böngészőben le vannak tiltva az értesítések – a webhely beállításainál engedélyezd.' : (active ? 'Ide is megérkeznek az értesítések.' : 'Kapcsold be, hogy ide is megérkezzenek.');
      if (pp) pp.hidden = active || Notification.permission === 'denied' || dismissed('push');
    });
  }

  function subscribe() {
    if (!swReg) return;
    Notification.requestPermission().then(function (perm) {
      if (perm !== 'granted') { refreshPushUI(); return; }
      return fetch('index.php?r=push_key', { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (k) {
        return swReg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: b64ToU8(k.key) });
      }).then(function (s) { return post('push_subscribe', s.toJSON()); }).then(refreshPushUI);
    }).catch(function (e) { alert('Nem sikerült bekapcsolni: ' + e.message); });
  }
  function unsubscribe() {
    swReg.pushManager.getSubscription().then(function (s) {
      if (!s) return refreshPushUI();
      var ep = s.endpoint;
      return s.unsubscribe().then(function () { return post('push_unsubscribe', { endpoint: ep }); }).then(refreshPushUI);
    });
  }
  $$('[data-push-on]').forEach(function (b) { b.addEventListener('click', subscribe); });
  $$('[data-push-off]').forEach(function (b) { b.addEventListener('click', unsubscribe); });
  $$('[data-push-test]').forEach(function (b) {
    b.addEventListener('click', function () {
      b.disabled = true;
      post('push_test').then(function (r) { b.disabled = false; if (!r.ok) alert('A próbaüzenet nem ment ki (' + r.delivered + '/' + r.devices + ').'); });
    });
  });
  if (!('serviceWorker' in navigator)) refreshPushUI();
})();
