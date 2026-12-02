/* ==========================================================
   FX2 — jam, cahaya kursor, tombol kembali ke atas, animasi hero berbasis scroll,
   jeda animasi saat tab tidak aktif / hero di luar layar (hemat CPU & baterai).
   ========================================================== */
(function () {
  const RM = matchMedia('(prefers-reduced-motion: reduce)').matches || !!window.SW_LITE;
  const FINE = matchMedia('(hover: hover) and (pointer: fine)').matches;
  const $ = (s, r = document) => r.querySelector(s);
  const B = document.body;

  // ---------------- Jam header / footer ----------------
  const hc = $('#headClock b'), fc = $('#footClock');
  if (hc || fc) {
    const tz = 'Asia/Pontianak';
    const t = new Intl.DateTimeFormat('id-ID', { hour: '2-digit', minute: '2-digit', hour12: false, timeZone: tz });
    const d = new Intl.DateTimeFormat('id-ID', { weekday: 'short', day: 'numeric', month: 'short', timeZone: tz });
    const tick = () => {
      const n = new Date(), a = d.format(n) + ' • ' + t.format(n).replace(':', '.') + ' WIB';
      if (hc && hc.textContent !== a) hc.textContent = a;
      if (fc && fc.textContent !== a) fc.textContent = a;
    };
    tick(); setInterval(tick, 15000);
  }

  // ---------------- Hemat daya: jeda animasi saat tab tersembunyi ----------------
  document.addEventListener('visibilitychange', () => B.classList.toggle('idle', document.hidden));

  // ---------------- Cahaya mengikuti kursor (lerp, GPU) ----------------
  if (FINE && !RM) {
    const a = document.createElement('div'); a.id = 'aura'; B.appendChild(a);
    let tx = innerWidth / 2, ty = innerHeight / 3, x = tx, y = ty, run = false;
    const loop = () => {
      x += (tx - x) * .12; y += (ty - y) * .12;
      a.style.transform = 'translate3d(' + x.toFixed(1) + 'px,' + y.toFixed(1) + 'px,0)';
      if (Math.abs(tx - x) + Math.abs(ty - y) > .4) requestAnimationFrame(loop); else run = false;
    };
    addEventListener('pointermove', e => { if (e.pointerType === 'touch') return; tx = e.clientX; ty = e.clientY; a.classList.add('on'); if (!run) { run = true; requestAnimationFrame(loop); } }, { passive: true });
    document.addEventListener('pointerleave', () => a.classList.remove('on'));
  }

  // ---------------- Tombol kembali ke atas + cincin progres ----------------
  if (/(landing|admin)/.test(B.className)) {
    const b = document.createElement('button'); b.id = 'toTop'; b.type = 'button'; b.setAttribute('aria-label', 'Kembali ke atas');
    b.innerHTML = '<svg viewBox="0 0 54 54"><circle class="bg" cx="27" cy="27" r="24"/><circle class="fg" cx="27" cy="27" r="24"/></svg><b>↑</b>';
    B.appendChild(b); const fg = b.querySelector('.fg');
    b.addEventListener('click', () => scrollTo({ top: 0, behavior: RM ? 'auto' : 'smooth' }));
    let q = false;
    const upd = () => {
      q = false; const y = scrollY, max = document.documentElement.scrollHeight - innerHeight;
      b.classList.toggle('show', y > 520); fg.style.strokeDashoffset = (150.8 * (1 - (max > 0 ? Math.min(1, y / max) : 0))).toFixed(1);
    };
    addEventListener('scroll', () => { if (!q) { q = true; requestAnimationFrame(upd); } }, { passive: true }); upd();
  }

  // ---------------- Hero landing: animasi berbasis scroll + jeda saat di luar layar ----------------
  const hero = $('.lp-hero');
  if (hero) {
    if ('IntersectionObserver' in window)
      new IntersectionObserver(es => es.forEach(e => hero.classList.toggle('paused', !e.isIntersecting)), { threshold: 0 }).observe(hero);
    if (!RM) {
      let q = false;
      const upd = () => { q = false; const p = Math.max(0, Math.min(1, scrollY / (hero.offsetHeight * .85))); hero.style.setProperty('--hp', p.toFixed(3)); };
      addEventListener('scroll', () => { if (!q) { q = true; requestAnimationFrame(upd); } }, { passive: true }); upd();
    }
  }
})();

// ---------------- Tabel → kartu di HP: salin judul kolom ke tiap sel (data-label) ----------------
document.querySelectorAll('table.tbl').forEach(t => {
  const h = [...t.querySelectorAll('thead th')].map(x => x.textContent.trim());
  t.querySelectorAll('tbody tr').forEach(r => [...r.children].forEach((c, i) => { if (h[i] && !c.hasAttribute('data-label')) { c.setAttribute('data-label', h[i]); const w = document.createElement('div'); w.className = 'cv'; while (c.firstChild) w.appendChild(c.firstChild); c.appendChild(w); } }));
});
