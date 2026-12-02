/* Feedback seragam: loading pintar + kartu sukses/gagal. */
(function () {
  // ===================== KONFIGURASI (ubah di sini) =====================
  const LOAD_DELAY = 250;     // ms menunggu sebelum layar loading penuh tampil (lebih cepat dari ini = tidak muncul sama sekali)
  const LOAD_MAX   = 8000;    // ms pengaman: loading dimatikan paksa (mis. saat mengunduh file)
  const DONE_MS    = 2400;    // lama kartu sukses tampil
  const ERR_MS     = 3600;    // lama kartu gagal tampil
  // ======================================================================
  const RM = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const SW = window.SW = window.SW || {};
  const $ = (s, r = document) => r.querySelector(s);
  const html = document.documentElement;
  let tFull = null, tMax = null, depth = 0;

  // ---------- loading ----------
  SW.loadStart = function (delay) {
    depth++; const tb = $('#topbar'); if (tb) { tb.classList.remove('end'); void tb.offsetWidth; tb.classList.add('run'); }
    clearTimeout(tFull); tFull = setTimeout(() => html.classList.add('loading'), delay == null ? LOAD_DELAY : delay);
    clearTimeout(tMax); tMax = setTimeout(() => SW.loadEnd(true), LOAD_MAX);
  };
  SW.loadEnd = function (force) {
    depth = force ? 0 : Math.max(0, depth - 1); if (depth) return;
    clearTimeout(tFull); clearTimeout(tMax); html.classList.remove('loading');
    const tb = $('#topbar'); if (tb) { tb.classList.remove('run'); tb.classList.add('end'); setTimeout(() => tb.classList.remove('end'), 500); }
    document.querySelectorAll('.btn.is-loading').forEach(b => b.classList.remove('is-loading'));
  };
  // pemuatan awal halaman: tampil hanya jika benar-benar lama
  if (document.readyState !== 'complete') { SW.loadStart(); addEventListener('load', () => SW.loadEnd(true), { once: true }); }
  addEventListener('pageshow', e => { if (e.persisted) SW.loadEnd(true); });

  // klik tautan internal → bilah progres (+ layar loading bila lambat). Halaman berpindah seketika, tanpa jeda buatan.
  document.addEventListener('click', e => {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    const a = e.target.closest('a[href]'); if (!a) return;
    const h = a.getAttribute('href') || '';
    if (a.target === '_blank' || a.hasAttribute('download') || a.hasAttribute('data-confirm') || a.hasAttribute('data-open') || a.hasAttribute('data-noleave') || /^(#|mailto:|tel:|javascript:)/.test(h) || /[?&]ekspor=/.test(h)) return;
    let u; try { u = new URL(a.href, location.href); } catch (_) { return; }
    if (u.origin !== location.origin || (u.pathname === location.pathname && u.search === location.search)) return;
    setTimeout(() => { if (!e.defaultPrevented) SW.loadStart(); }, 0);
  });
  // kirim form → tombol berputar + bilah progres (cegah klik ganda)
  document.addEventListener('submit', e => {
    setTimeout(() => {
      const f = e.target; if (e.defaultPrevented || f.target === '_blank' || /ekspor/.test(f.getAttribute('action') || '') || f.querySelector('[name=ekspor]')) return;
      const b = e.submitter || f.querySelector('[type=submit]'); if (b && b.classList) b.classList.add('is-loading');
      SW.loadStart();
    }, 0);
  });
  // fetch JSON (mis. tambah ke keranjang): bilah progres; layar penuh hanya bila > 600 ms
  if (SW.post && !SW.post.__wrapped) {
    const orig = SW.post;
    SW.post = async function () { SW.loadStart(600); try { return await orig.apply(this, arguments); } finally { SW.loadEnd(); } };
    SW.post.__wrapped = true;
  }

  // ---------- kartu sukses / gagal ----------
  const ICON = (SW.icons || {});
  const pick = (msg, type) => {
    const m = (msg || '').toLowerCase();
    if (type === 'error') return { t: 'Belum berhasil', i: 'circle-alert' };
    const rules = [[/dihapus|terhapus/, 'Terhapus', 'trash-2'], [/dinonaktif/, 'Dinonaktifkan', 'power'], [/diaktif/, 'Diaktifkan', 'power'],
      [/ditambah|dibuat|didaftar|terdaftar|ditambahkan/, 'Berhasil ditambahkan', 'plus'], [/dikonfirmasi|terkonfirmasi/, 'Terkonfirmasi', 'check'],
      [/selesai/, 'Selesai', 'check'], [/disimpan|diubah|diperbarui|tersimpan|diganti/, 'Tersimpan', 'check'], [/selamat datang|berhasil masuk|login/, 'Selamat datang', 'sparkles'],
      [/keluar|logout/, 'Sampai jumpa', 'log-out'], [/dipesan|pesanan/, 'Pesanan dicatat', 'check']];
    for (const [re, t, i] of rules) if (re.test(m)) return { t, i };
    return { t: 'Berhasil', i: 'check' };
  };
  const queue = []; let showing = false;
  SW.done = function (o) { queue.push(typeof o === 'string' ? { msg: o } : o); if (!showing) next(); };
  function next() {
    const o = queue.shift(); if (!o) { showing = false; return; } showing = true;
    const err = o.type === 'error', p = pick(o.msg, o.type), dur = o.ms || (err ? ERR_MS : DONE_MS);
    const wrap = document.createElement('div'); wrap.className = 'done'; wrap.setAttribute('role', err ? 'alert' : 'status');
    let sparks = ''; if (!RM && !err) for (let k = 0; k < 14; k++) { const a = (k / 14) * Math.PI * 2 + Math.random() * .4, r = 46 + Math.random() * 38; sparks += '<span class="sp" style="--x:' + (Math.cos(a) * r).toFixed(0) + 'px;--y:' + (Math.sin(a) * r).toFixed(0) + 'px"></span>'; }
    wrap.innerHTML = '<div class="done-card ' + (err ? 'error' : '') + '" style="--dur:' + dur + 'ms"><div class="done-ring ' + (err ? 'error' : '') + '"><svg class="rg" viewBox="0 0 88 88"><circle class="rg-bg" cx="44" cy="44" r="38"/><circle class="rg-fg" cx="44" cy="44" r="38"/></svg>' + (ICON[o.icon || p.i] || ICON.check || '') + sparks + '</div><h3></h3><p></p><i class="done-bar"></i></div>';
    wrap.querySelector('h3').textContent = o.title || p.t; wrap.querySelector('p').textContent = o.msg || '';
    document.body.appendChild(wrap);
    let closed = false;
    const close = () => { if (closed) return; closed = true; clearTimeout(tm); document.removeEventListener('keydown', key); wrap.classList.add('out'); setTimeout(() => { wrap.remove(); next(); }, 260); };
    const key = e => { if (e.key === 'Escape' || e.key === 'Enter') close(); };
    const tm = setTimeout(close, dur); wrap.addEventListener('click', close); document.addEventListener('keydown', key);
  }
  // toast dari server: ok/error → kartu seragam, info tetap toast
  document.querySelectorAll('#toasts .toast.ok, #toasts .toast.error').forEach(t => {
    const msg = (t.textContent || '').trim(); t.remove(); if (msg) SW.done({ msg, type: t.classList.contains('error') ? 'error' : 'ok' });
  });
  // toast dari JS dengan tipe ok/error juga memakai kartu yang sama
  if (SW.toast && !SW.toast.__wrapped) {
    const ot = SW.toast;
    SW.toast = function (msg, type) { if (type === 'ok' || type === 'error') return SW.done({ msg, type }); return ot.apply(this, arguments); };
    SW.toast.__wrapped = true;
  }
})();
