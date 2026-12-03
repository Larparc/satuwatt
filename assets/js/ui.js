/* UI bersama: modal, konfirmasi, toast, kirim JSON. */
(function () {
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
  const SW = window.SW = Object.assign(window.SW || {}, {});

  SW.csrf = () => (document.querySelector('meta[name=csrf]') || {}).content || '';

  SW.toast = function (msg, type = 'info') {
    const box = $('#toasts'); if (!box) return;
    const t = document.createElement('div');
    t.className = 'toast ' + type;
    t.textContent = msg;
    box.appendChild(t);
    setTimeout(() => { t.style.transition = '.3s'; t.style.opacity = '0'; setTimeout(() => t.remove(), 300); }, 4200);
  };
  // toast dari server auto-hilang
  $$('#toasts .toast').forEach(t => setTimeout(() => { t.style.transition = '.3s'; t.style.opacity = '0'; setTimeout(() => t.remove(), 300); }, 4800));

  SW.open = id => { const m = typeof id === 'string' ? document.getElementById(id) : id; if (m) { m.classList.add('open'); const f = m.querySelector('input:not([type=hidden]):not([type=radio]):not([type=checkbox]),select,textarea'); if (f && window.innerWidth > 700) setTimeout(() => f.focus(), 50); } };
  SW.close = m => { (m.classList ? m : document.getElementById(m)).classList.remove('open'); };

  document.addEventListener('click', e => {
    const o = e.target.closest('[data-open]');
    if (o) { e.preventDefault(); SW.open(o.dataset.open); return; }
    const c = e.target.closest('[data-close]');
    if (c) { const m = c.closest('.modal-back'); if (m) SW.close(m); return; }
    if (e.target.classList && e.target.classList.contains('modal-back')) SW.close(e.target);
  });
  document.addEventListener('keydown', e => { if (e.key === 'Escape') $$('.modal-back.open').forEach(SW.close); });

  // ---- Konfirmasi kustom ----
  SW.confirm = function (text, opts = {}) {
    return new Promise(res => {
      const m = $('#confirmModal'); if (!m) return res(window.confirm(text));
      $('#confirmText').textContent = text;
      $('#confirmTitle span').textContent = opts.title || 'Konfirmasi';
      const ok = $('#confirmOk');
      ok.textContent = opts.ok || 'Ya';
      const cb = $('#confirmModal [data-close]'); if (cb) cb.textContent = opts.cancel || 'Batal';
      ok.className = 'btn ' + (opts.danger ? 'btn-danger' : 'btn-primary');
      SW.open(m);
      const done = v => { SW.close(m); ok.onclick = null; m.removeEventListener('click', cancel); res(v); };
      const cancel = ev => { if (ev.target.closest('[data-close]') || ev.target === m) done(false); };
      m.addEventListener('click', cancel);
      ok.onclick = () => done(true);
    });
  };
  document.addEventListener('submit', async e => {
    const f = e.target;
    const btn = e.submitter;
    const src = (btn && btn.dataset.confirm) ? btn : (f.dataset.confirm ? f : null);
    if (!src || f.dataset.confirmed) return;
    e.preventDefault();
    const ok = await SW.confirm(src.dataset.confirm, { title: src.dataset.title, ok: src.dataset.ok, cancel: src.dataset.cancel, danger: src.dataset.danger !== undefined });
    if (ok) { f.dataset.confirmed = '1'; if (btn && btn.name) { const h = document.createElement('input'); h.type = 'hidden'; h.name = btn.name; h.value = btn.value; f.appendChild(h); } if (SW.loadStart) SW.loadStart(); f.submit(); }
  });
  document.addEventListener('click', async e => {
    const a = e.target.closest('a[data-confirm]');
    if (!a) return;
    e.preventDefault();
    if (await SW.confirm(a.dataset.confirm, { title: a.dataset.title, ok: a.dataset.ok, cancel: a.dataset.cancel, danger: a.dataset.danger !== undefined })) location.href = a.href;
  });

  // ---- POST JSON ----
  SW.post = async function (url, data) {
    const body = new URLSearchParams();
    Object.entries(data).forEach(([k, v]) => Array.isArray(v) ? v.forEach(x => body.append(k, x)) : body.append(k, v));
    body.append('_csrf', SW.csrf());
    const r = await fetch(url, { method: 'POST', body, headers: { 'X-Requested-With': 'fetch', 'Accept': 'application/json' } });
    let j = {};
    try { j = await r.json(); } catch (_) { j = { ok: false, pesan: 'Terjadi kesalahan pada server.' }; }
    return j;
  };

  SW.rupiah = n => 'Rp ' + Math.round(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');

  // ---- Tombol navigasi (3 garis) ----
  // HP/tablet (<= 960px): sidebar geser masuk + latar gelap. Laptop: sidebar disembunyikan / ditampilkan.
  const mobile = () => matchMedia('(max-width: 960px)').matches;
  const store = { get() { try { return localStorage.getItem('sw-nav') === '0'; } catch (_) { return false; } }, set(v) { try { localStorage.setItem('sw-nav', v ? '0' : '1'); } catch (_) {} } };
  function navMark(on) { const t = $('.menu-toggle'); if (!t) return; t.classList.toggle('on', on); t.setAttribute('aria-expanded', on ? 'true' : 'false'); t.setAttribute('aria-label', on ? 'Tutup menu' : 'Buka menu'); }
  function navClose() { const sb = $('.sidebar'); if (sb) sb.classList.remove('open'); document.body.classList.remove('nav-open'); navMark(false); }
  if (!mobile() && store.get()) document.body.classList.add('nav-collapsed');
  document.addEventListener('click', e => {
    const sb = $('.sidebar'); if (!sb) return;
    if (e.target.closest('.menu-toggle')) {
      e.preventDefault();
      if (mobile()) { const on = !sb.classList.contains('open'); sb.classList.toggle('open', on); document.body.classList.toggle('nav-open', on); navMark(on); }
      else { const c = document.body.classList.toggle('nav-collapsed'); store.set(c); const t = e.target.closest('.menu-toggle'); t.classList.remove('flip'); void t.offsetWidth; t.classList.add('flip'); }
      return;
    }
    if (document.body.classList.contains('nav-open') && (e.target.closest('.nav-backdrop') || e.target.closest('.sidebar a'))) navClose();
  });
  document.addEventListener('keydown', e => { if (e.key === 'Escape') navClose(); });
  addEventListener('resize', () => { if (!mobile()) navClose(); });
  if ($('.sidebar')) { const bd = document.createElement('div'); bd.className = 'nav-backdrop'; document.body.appendChild(bd); }
})();
