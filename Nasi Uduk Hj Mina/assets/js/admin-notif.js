/* Notifikasi admin: lencana angka, suara dering, dan popup layar penuh (seperti orderan masuk di aplikasi ojol)
   saat ada pesanan online baru. Popup + dering terus berulang selama masih ada pesanan online yang belum
   dilihat admin dan berhenti otomatis setelah admin menekan "Lihat Pesanan" (menu Pesanan dibuka).
   Pengecekan otomatis ke admin/notif.php tiap ±10 detik. */
(function () {
  'use strict';
  var cfg = window.ADMIN_NOTIF_CFG || {};
  var URL_POLL = cfg.url || 'notif.php';
  var INTERVAL = parseInt(cfg.interval, 10) || 10000;
  var KEY_ORDER = 'nasduk_nb_order', KEY_SOUND = 'nasduk_nb_sound';
  var RING_MS = 3000;      // jeda pengulangan suara selama pesanan baru belum dilihat
  var ringTimer = null;
  var unseen = 0;
  var mem = {};
  var ctx = null;
  var timer = null;
  var baseTitle = document.title;

  function lsGet(k) { try { return window.localStorage.getItem(k); } catch (e) { return Object.prototype.hasOwnProperty.call(mem, k) ? mem[k] : null; } }
  function lsSet(k, v) { try { window.localStorage.setItem(k, String(v)); } catch (e) { mem[k] = String(v); } }
  function soundOn() { return lsGet(KEY_SOUND) !== 'off'; }

  /* ---------- Suara (Web Audio, tanpa file audio) ---------- */
  function unlock() {
    var AC = window.AudioContext || window.webkitAudioContext;
    if (!AC) return;
    if (!ctx) { try { ctx = new AC(); } catch (e) { ctx = null; return; } }
    if (ctx.state === 'suspended') {
      ctx.resume().then(function () { if (ctx.state === 'running') { hideHint(); paintAlertHint(); } }).catch(function () {});
    } else if (ctx.state === 'running') { hideHint(); paintAlertHint(); }
  }
  ['click', 'keydown', 'touchstart'].forEach(function (ev) { document.addEventListener(ev, unlock, { passive: true }); });

  function play() {
    var t = ctx.currentTime;
    try { if (navigator.vibrate) navigator.vibrate([300, 120, 300]); } catch (e) {}
    [[880, 0], [1318.5, 0.16], [880, 0.5], [1318.5, 0.66], [880, 1.0], [1318.5, 1.16]].forEach(function (n) {
      var o = ctx.createOscillator(), g = ctx.createGain();
      o.type = 'sine';
      o.frequency.value = n[0];
      g.gain.setValueAtTime(0.0001, t + n[1]);
      g.gain.exponentialRampToValueAtTime(0.6, t + n[1] + 0.02);
      g.gain.exponentialRampToValueAtTime(0.0001, t + n[1] + 0.45);
      o.connect(g); g.connect(ctx.destination);
      o.start(t + n[1]); o.stop(t + n[1] + 0.5);
    });
  }
  function beep() {
    if (!soundOn()) return;
    if (!ctx) unlock();
    if (!ctx) return;
    if (ctx.state === 'running') { play(); return; }
    // Browser belum mengizinkan suara (belum ada klik pada halaman ini): coba aktifkan, lalu beri petunjuk.
    showHint();
    var waited = true;
    setTimeout(function () { waited = false; }, 1500);
    ctx.resume().then(function () {
      if (ctx.state === 'running') { hideHint(); if (waited) play(); }
    }).catch(function () {});
  }

  /* ---------- Banner (toast) ---------- */
  function box() {
    var b = document.getElementById('nbToast');
    if (!b) { b = document.createElement('div'); b.id = 'nbToast'; document.body.appendChild(b); }
    return b;
  }
  function toast(icon, text, href) {
    var item = document.createElement('div');
    item.className = 'nbtoast-item';
    var ic = document.createElement('span'); ic.className = 'nbtoast-ico'; ic.textContent = icon;
    var tx = document.createElement('span'); tx.className = 'nbtoast-txt'; tx.textContent = text;
    var a = document.createElement('a'); a.className = 'nbtoast-link'; a.href = href; a.textContent = 'Lihat';
    var x = document.createElement('button'); x.type = 'button'; x.className = 'nbtoast-x'; x.setAttribute('aria-label', 'Tutup'); x.textContent = '×';
    x.addEventListener('click', function () { if (item.parentNode) item.parentNode.removeChild(item); });
    item.appendChild(ic); item.appendChild(tx); item.appendChild(a); item.appendChild(x);
    box().appendChild(item);
    setTimeout(function () { if (item.parentNode) item.parentNode.removeChild(item); }, 15000);
  }
  function showHint() {
    if (document.getElementById('nbHint')) return;
    var h = document.createElement('div');
    h.id = 'nbHint'; h.className = 'nbtoast-item nbtoast-hint';
    h.textContent = '🔔 Klik di mana saja pada halaman ini agar suara notifikasi aktif.';
    box().appendChild(h);
  }
  function hideHint() { var h = document.getElementById('nbHint'); if (h && h.parentNode) h.parentNode.removeChild(h); }

  /* ---------- Popup pesanan masuk (layar penuh, tidak bisa ditutup sebelum dilihat) ---------- */
  function alertBox() {
    var o = document.getElementById('nbAlert');
    if (o) return o;
    o = document.createElement('div');
    o.id = 'nbAlert'; o.className = 'nbalert'; o.setAttribute('role', 'alertdialog'); o.setAttribute('aria-live', 'assertive');
    var c = document.createElement('div'); c.className = 'nbalert-card';
    var bell = document.createElement('div'); bell.className = 'nbalert-bell'; bell.textContent = '🛎';
    var h = document.createElement('h2'); h.id = 'nbAlertTitle'; h.textContent = 'Pesanan Online Baru!';
    var cnt = document.createElement('p'); cnt.id = 'nbAlertCount'; cnt.className = 'nbalert-count';
    var inf = document.createElement('div'); inf.id = 'nbAlertInfo'; inf.className = 'nbalert-info';
    var btn = document.createElement('a'); btn.className = 'nbalert-btn'; btn.href = 'index.php?page=pesanan&jenis=online'; btn.textContent = 'Lihat Pesanan';
    var hint = document.createElement('p'); hint.id = 'nbAlertHint'; hint.className = 'nbalert-hint'; hint.textContent = '🔔 Ketuk layar ini agar suara dering aktif.'; hint.hidden = true;
    c.appendChild(bell); c.appendChild(h); c.appendChild(cnt); c.appendChild(inf); c.appendChild(btn); c.appendChild(hint);
    o.appendChild(c); document.body.appendChild(o);
    return o;
  }
  function showAlert(d) {
    var n = parseInt(d.pesanan_baru, 10) || 0;
    var o = alertBox();
    document.getElementById('nbAlertCount').textContent = n > 1 ? n + ' pesanan menunggu dilihat' : '1 pesanan menunggu dilihat';
    var inf = document.getElementById('nbAlertInfo');
    while (inf.firstChild) inf.removeChild(inf.firstChild);
    var t = d.terbaru;
    if (t) {
      [['No. Pesanan', t.no], ['Pelanggan', t.nama], ['Total', t.total]].forEach(function (r) {
        var row = document.createElement('div'); row.className = 'nbalert-row';
        var k = document.createElement('span'); k.textContent = r[0];
        var v = document.createElement('b'); v.textContent = r[1];
        row.appendChild(k); row.appendChild(v); inf.appendChild(row);
      });
    }
    o.hidden = false;
    document.body.classList.add('nbalert-open');
  }
  function hideAlert() {
    var o = document.getElementById('nbAlert');
    if (o) o.hidden = true;
    document.body.classList.remove('nbalert-open');
  }
  function paintAlertHint() {
    var h = document.getElementById('nbAlertHint');
    if (h) h.hidden = !(soundOn() && (!ctx || ctx.state !== 'running'));
  }

  /* ---------- Lencana ---------- */
  function render(d) {
    var els = document.querySelectorAll('[data-nb]');
    for (var i = 0; i < els.length; i++) {
      var el = els[i], key = el.getAttribute('data-nb');
      var allowed = !!d.can_pesanan;
      var n = allowed ? (parseInt(d[key], 10) || 0) : 0;
      var num = el.querySelector('b');
      if (num) { num.textContent = String(n); }
      else { el.textContent = n + (el.getAttribute('data-suffix') || ''); }
      el.hidden = n < 1;
    }
    var total = d.can_pesanan ? (parseInt(d.pesanan_baru, 10) || 0) + (parseInt(d.bukti_menunggu, 10) || 0) : 0;
    document.title = total > 0 ? '(' + total + ') ' + baseTitle : baseTitle;
  }

  /* ---------- Suara berulang sampai pesanan baru dilihat admin ---------- */
  function stopRing() { if (ringTimer) { clearInterval(ringTimer); ringTimer = null; } }
  function syncRing(n) {
    unseen = n;
    if (n > 0 && soundOn()) {
      if (!ringTimer) {
        beep();
        ringTimer = setInterval(function () {
          if (unseen > 0 && soundOn()) beep(); else stopRing();
        }, RING_MS);
      }
    } else {
      stopRing();
    }
  }

  /* ---------- Deteksi pesanan baru ---------- */
  function handle(d) {
    render(d);
    var newOrder = false, s, cur;
    if (d.can_pesanan) {
      cur = parseInt(d.max_order_id, 10) || 0; s = lsGet(KEY_ORDER);
      if (s === null) { lsSet(KEY_ORDER, cur); }
      else if (cur > (parseInt(s, 10) || 0)) { newOrder = true; lsSet(KEY_ORDER, cur); }
    }
    if (newOrder) {
      var n = parseInt(d.pesanan_baru, 10) || 0;
      toast('🛎', n > 0 ? n + ' pesanan online baru masuk' : 'Pesanan online baru masuk', 'index.php?page=pesanan&jenis=online');
    }
    var cntNew = d.can_pesanan ? (parseInt(d.pesanan_baru, 10) || 0) : 0;
    if (cntNew > 0) { showAlert(d); } else { hideAlert(); }
    syncRing(cntNew);
    paintAlertHint();
  }

  function stop() { if (timer) { clearInterval(timer); timer = null; } }
  function poll() {
    if (!window.fetch) return;
    fetch(URL_POLL, { credentials: 'same-origin', cache: 'no-store', headers: { 'Accept': 'application/json' } })
      .then(function (r) {
        if (r.status === 401 || r.status === 403) { stop(); return null; }
        return r.json();
      })
      .then(function (d) { if (d && d.ok) handle(d); })
      .catch(function () { /* koneksi terputus: coba lagi pada putaran berikutnya */ });
  }

  /* ---------- Tombol suara ---------- */
  function paintSound() {
    var b = document.getElementById('nbSound');
    if (!b) return;
    var on = soundOn();
    b.textContent = on ? '🔊' : '🔇';
    b.setAttribute('aria-pressed', on ? 'true' : 'false');
    b.title = on ? 'Suara notifikasi aktif (klik untuk mematikan)' : 'Suara notifikasi mati (klik untuk mengaktifkan)';
  }
  var sb = document.getElementById('nbSound');
  if (sb) {
    sb.addEventListener('click', function () {
      var turnOn = !soundOn();
      lsSet(KEY_SOUND, turnOn ? 'on' : 'off');
      paintSound();
      if (turnOn) { unlock(); setTimeout(function () { if (unseen > 0) syncRing(unseen); else beep(); }, 120); }
      else { hideHint(); stopRing(); }
    });
  }
  paintSound();

  /* ---------- Mulai ---------- */
  if (soundOn()) unlock();   // berhasil otomatis bila pengguna sudah pernah berinteraksi dengan situs ini
  if (cfg.data) handle(cfg.data);
  timer = setInterval(poll, INTERVAL);
})();
