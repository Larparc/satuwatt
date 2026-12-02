/* Papan menu: pergantian otomatis produk/kategori. Pengaturan durasi ada di config.php (PAPAN_*). */
(function () {
  const root = document.getElementById('board'), dataEl = document.getElementById('boardData');
  if (!root || !dataEl) return;
  const $ = id => document.getElementById(id);
  const pages = JSON.parse(dataEl.textContent), PER = (parseFloat(root.dataset.per) || 4) * 1000;
  const RM = matchMedia('(prefers-reduced-motion: reduce)').matches || !!window.SW_LITE;
  let pi = 0, ii = 0, paused = false, timer = null, startedAt = 0, left = PER;

  // jam
  const clk = $('boardClock');
  const fmt = new Intl.DateTimeFormat('id-ID', { weekday: 'long', hour: '2-digit', minute: '2-digit', hour12: false, timeZone: 'Asia/Pontianak' });
  const tick = () => { clk.textContent = fmt.format(new Date()).replace(':', '.') + ' WIB'; }; tick(); setInterval(tick, 15000);

  const esc = s => String(s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));

  function drawList() {
    const pg = pages[pi];
    $('plIcon').innerHTML = pg.ikon;
    $('plTitle').textContent = pg.nama;
    $('plCount').textContent = pg.dari > 1 ? 'Halaman ' + pg.no + ' dari ' + pg.dari : pg.items.length + ' menu';
    $('plRows').innerHTML = pg.items.map((it, k) =>
      '<li class="' + (it.ok ? '' : 'off') + '" data-i="' + k + '" style="--k:' + k + '"><span class="th">' + it.img + '</span>' +
      '<span class="nm"><b>' + esc(it.n) + '</b><em>' + (it.ok ? esc(it.d) : 'Sedang habis') + '</em></span><i class="dots"></i><strong>' + esc(it.h) + '</strong></li>').join('');
    root.style.setProperty('--hue', pg.hue);
    $('spotSeg').innerHTML = pg.items.map(() => '<i></i>').join('');
    document.querySelectorAll('#boardCats button').forEach(b => b.classList.toggle('on', +b.dataset.cat === pg.cat));
    const on = document.querySelector('#boardCats button.on'); if (on && on.scrollIntoView) on.scrollIntoView({ inline: 'center', block: 'nearest', behavior: RM ? 'auto' : 'smooth' });
  }
  function drawSpot(first) {
    const it = pages[pi].items[ii], s = $('spot');
    const apply = () => {
      $('spotPic').innerHTML = it.img; $('spotName').textContent = it.n; $('spotDesc').textContent = it.d || ' ';
      $('spotPrice').textContent = it.h; $('spotTag').textContent = pages[pi].nama; s.classList.toggle('off', !it.ok);
      s.classList.remove('swap'); void s.offsetWidth; s.classList.add('in');
    };
    document.querySelectorAll('#plRows li').forEach((li, k) => li.classList.toggle('now', k === ii));
    if (first || RM) { apply(); return; }
    s.classList.remove('in'); s.classList.add('swap'); setTimeout(apply, 260);
  }
  function bar() {
    const b = $('boardBar').firstElementChild; b.style.animation = 'none'; void b.offsetWidth;
    b.style.animation = 'boardFill ' + (left / 1000) + 's linear forwards'; b.style.animationPlayState = paused ? 'paused' : 'running';
    document.querySelectorAll('#spotSeg i').forEach((s, k) => {
      s.className = k < ii ? 'seen' : '';
      const f = s.firstElementChild; if (f) f.remove();
      if (k === ii) { const e = document.createElement('b'); e.style.animation = 'boardFill ' + (left / 1000) + 's linear forwards'; e.style.animationPlayState = paused ? 'paused' : 'running'; s.appendChild(e); }
    });
  }
  function schedule() { clearTimeout(timer); startedAt = Date.now(); bar(); if (!paused) timer = setTimeout(() => step(1), left); }
  function show(newPage) {
    left = PER;
    if (newPage && !RM) {
      const pl = $('plist'); pl.classList.add('out'); clearTimeout(timer);
      setTimeout(() => { drawList(); pl.classList.remove('out'); drawSpot(false); schedule(); }, 320);
      return;
    }
    if (newPage) drawList(); drawSpot(false); schedule();
  }
  function step(d) {
    ii += d;
    if (ii >= pages[pi].items.length) { pi = (pi + 1) % pages.length; ii = 0; return show(true); }
    if (ii < 0) { pi = (pi - 1 + pages.length) % pages.length; ii = pages[pi].items.length - 1; return show(true); }
    show(false);
  }
  function setPaused(p) {
    if (p === paused) return; paused = p; document.body.classList.toggle('paused', p);
    if (p) { left = Math.max(300, left - (Date.now() - startedAt)); clearTimeout(timer); } else schedule();
    $('boardBar').firstElementChild.style.animationPlayState = p ? 'paused' : 'running';
    document.querySelectorAll('#spotSeg b').forEach(b => b.style.animationPlayState = p ? 'paused' : 'running');
  }

  document.getElementById('plRows').addEventListener('click', e => { const li = e.target.closest('li'); if (li) { ii = +li.dataset.i; show(false); } });
  document.getElementById('boardCats').addEventListener('click', e => { const b = e.target.closest('button'); if (!b) return; const k = pages.findIndex(p => p.cat === +b.dataset.cat); if (k >= 0) { pi = k; ii = 0; show(true); } });
  $('cPrev').onclick = () => step(-1); $('cNext').onclick = () => step(1); $('cPlay').onclick = () => setPaused(!paused);
  const full = () => document.fullscreenElement ? document.exitFullscreen() : document.documentElement.requestFullscreen && document.documentElement.requestFullscreen();
  $('cFull').onclick = full;
  document.addEventListener('keydown', e => {
    if (e.key === ' ') { e.preventDefault(); setPaused(!paused); }
    else if (e.key === 'ArrowRight') step(1); else if (e.key === 'ArrowLeft') step(-1);
    else if (e.key.toLowerCase() === 'f') full();
  });
  $('spot').addEventListener('click', () => setPaused(!paused));

  // geser (swipe) di sorotan untuk ganti produk
  let sx = null;
  $('spot').addEventListener('pointerdown', e => { sx = e.clientX; });
  $('spot').addEventListener('pointerup', e => { if (sx === null) return; const d = e.clientX - sx; sx = null; if (Math.abs(d) > 60) { step(d < 0 ? 1 : -1); e.preventDefault(); } });
  // efek miring halus mengikuti kursor (hanya mouse)
  if (!RM && matchMedia('(hover: hover) and (pointer: fine)').matches) {
    const sp = $('spot'); let q = false, mx = 0, my = 0;
    sp.addEventListener('pointermove', e => { const r = sp.getBoundingClientRect(); mx = (e.clientX - r.left) / r.width - .5; my = (e.clientY - r.top) / r.height - .5; if (!q) { q = true; requestAnimationFrame(() => { q = false; sp.style.setProperty('--mx', mx.toFixed(3)); sp.style.setProperty('--my', my.toFixed(3)); }); } });
    sp.addEventListener('pointerleave', () => { sp.style.setProperty('--mx', 0); sp.style.setProperty('--my', 0); });
  }

  // kontrol & kursor tersembunyi saat tidak dipakai
  let idle; const wake = () => { document.body.classList.remove('calm'); clearTimeout(idle); idle = setTimeout(() => document.body.classList.add('calm'), 3500); };
  ['pointermove', 'keydown', 'pointerdown'].forEach(ev => addEventListener(ev, wake, { passive: true })); wake();
  document.addEventListener('visibilitychange', () => { if (document.hidden) setPaused(true); else if (!document.body.classList.contains('manual')) setPaused(false); });

  // muat ulang berkala supaya perubahan Data Menu ikut tampil
  const mins = parseInt(root.dataset.reload, 10); if (mins > 0) setTimeout(() => location.reload(), mins * 60000);

  drawList(); drawSpot(true); schedule();
})();
