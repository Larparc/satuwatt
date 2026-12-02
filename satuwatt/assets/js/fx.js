/* ==========================================================
   FX — animasi & interaksi global SatuWATT
   scroll-reveal · progres scroll · parallax · tilt 3D · ripple · count-up
   · transisi halaman · fly-to-cart · confetti
   ========================================================== */
(function () {
  const RM = matchMedia('(prefers-reduced-motion: reduce)').matches || !!window.SW_LITE;
  const FINE = matchMedia('(hover: hover) and (pointer: fine)').matches;
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
  const FX = window.FX = {};
  const root = document.documentElement;

  // ---------------- Progres scroll + parallax ----------------
  const bar = document.createElement('div'); bar.id = 'scrollbar'; document.body.appendChild(bar);
  const pxEls = new Set();
  let ticking = false;

  function frame() {
    ticking = false;
    const y = window.scrollY, vh = window.innerHeight;
    const max = root.scrollHeight - vh;
    bar.style.transform = 'scaleX(' + (max > 0 ? Math.min(1, y / max) : 0) + ')';
    root.style.setProperty('--sy', y);
    document.body.classList.toggle('scrolled', y > 24);
    if (!RM) {
      pxEls.forEach(el => {
        const r = el.parentElement.getBoundingClientRect();
        const f = parseFloat(el.dataset.parallax) || .15;
        el.style.translate = '0 ' + ((r.top + r.height / 2 - vh / 2) * -f).toFixed(1) + 'px';
      });
    }
    $$('[data-progress]').forEach(el => {   // garis progres yang terisi mengikuti scroll
      const r = el.getBoundingClientRect();
      const p = Math.max(0, Math.min(1, (vh * .62 - r.top) / r.height));
      el.style.setProperty('--p', p.toFixed(3));
    });
  }
  function onScroll() { if (!ticking) { ticking = true; requestAnimationFrame(frame); } }
  addEventListener('scroll', onScroll, { passive: true });
  addEventListener('resize', onScroll);

  const pxObs = 'IntersectionObserver' in window ? new IntersectionObserver(es => es.forEach(e => e.isIntersecting ? pxEls.add(e.target) : pxEls.delete(e.target)), { rootMargin: '20% 0px' }) : null;
  $$('[data-parallax]').forEach(el => pxObs ? pxObs.observe(el) : null);

  // ---------------- Muncul saat scroll ----------------
  const AUTO = ['.panel', '.stat', '.product', '.cart-item', '.cart-layout > aside', '.alert', '.timeline', '.tabs', '.empty',
    '.member-opt', '.detail-grid > section', '.detail-grid > div', '.success .box', '.page-title', '.auth-card', '.userbox'];
  const seen = new Map();
  $$(AUTO.join(',')).forEach(el => {
    if (el.closest('.modal-back') || el.classList.contains('reveal')) return;
    el.classList.add('reveal');
    const p = el.parentElement, n = seen.get(p) || 0;
    el.style.setProperty('--i', Math.min(n, 10)); seen.set(p, n + 1);
  });
  $$('.reveal:not([style*="--i"])').forEach(el => {   // reveal manual: urutan antar saudara
    const sibs = Array.from(el.parentElement.children).filter(c => c.classList.contains('reveal'));
    el.style.setProperty('--i', Math.min(sibs.indexOf(el), 10));
  });
  $$('.tbl tbody tr').forEach((tr, i) => tr.style.setProperty('--r', Math.min(i, 16)));

  if ('IntersectionObserver' in window && !RM) {
    const io = new IntersectionObserver(es => es.forEach(e => {
      if (e.isIntersecting && (e.intersectionRatio >= .12 || e.intersectionRect.height > 90)) { e.target.classList.add('in'); io.unobserve(e.target); }  // elemen sangat tinggi tak pernah mencapai 12% → pakai tinggi piksel
    }), { threshold: [0, .04, .12], rootMargin: '0px 0px -5% 0px' });
    $$('.reveal').forEach(el => io.observe(el));
    FX.observe = el => io.observe(el);
  } else {
    $$('.reveal').forEach(el => el.classList.add('in'));
    FX.observe = el => el.classList.add('in');
  }

  // ulang animasi (mis. saat ganti tab kategori)
  FX.replay = function (container) {
    if (RM || !container) return;
    const kids = Array.from(container.children);
    kids.forEach((c, i) => { c.classList.remove('in'); c.style.setProperty('--i', Math.min(i, 12)); });
    void container.offsetWidth;
    requestAnimationFrame(() => kids.forEach(c => c.classList.add('in')));
  };
  document.addEventListener('click', e => {
    const t = e.target.closest('.cat-tab,[data-replay]');
    if (!t) return;
    setTimeout(() => FX.replay($('.cat-section:not(.hidden)') || $(t.dataset.replay || 'null')), 20);
  });

  // ---------------- Ripple ----------------
  const RIP = '.btn,.cat-tab,.tab,.member-opt,.type-card,.chip,.product,.pay div,.opt span';
  document.addEventListener('pointerdown', e => {
    if (RM) return;
    const t = e.target.closest(RIP); if (!t || t.disabled) return;
    const r = t.getBoundingClientRect(), d = Math.max(r.width, r.height) * 2;
    const s = document.createElement('span'); s.className = 'ripple';
    s.style.cssText = 'width:' + d + 'px;height:' + d + 'px;left:' + (e.clientX - r.left - d / 2) + 'px;top:' + (e.clientY - r.top - d / 2) + 'px';
    t.appendChild(s); setTimeout(() => s.remove(), 700);
  });

  // ---------------- Tilt 3D + kilau (pointer halus saja) ----------------
  if (FINE && !RM) {
    const TILT = '[data-tilt],.product:not(.habis),.type-card,.stat';
    let cur = null;
    const reset = el => { if (!el) return; el.removeAttribute('data-tilting'); el.style.transform = ''; };
    let tq = null, tr = 0;   // pointermove digabung per frame (rAF) supaya ringan
    document.addEventListener('pointermove', ev => { if (ev.pointerType === 'touch') return; tq = ev; if (!tr) tr = requestAnimationFrame(() => { tr = 0; tiltMove(tq); }); }, { passive: true });
    function tiltMove(e) {
      const el = e.target.closest ? e.target.closest(TILT) : null;
      if (el !== cur) { reset(cur); cur = el; }
      if (!el) return;
      if (!el.querySelector(':scope > .glare')) { const g = document.createElement('span'); g.className = 'glare'; el.appendChild(g); }
      const r = el.getBoundingClientRect(), x = (e.clientX - r.left) / r.width, y = (e.clientY - r.top) / r.height;
      const max = el.dataset.tilt ? parseFloat(el.dataset.tilt) : 7;
      el.setAttribute('data-tilting', '');
      el.style.setProperty('--mx', (x * 100) + '%'); el.style.setProperty('--my', (y * 100) + '%');
      el.style.transform = 'perspective(900px) rotateX(' + ((.5 - y) * max).toFixed(2) + 'deg) rotateY(' + ((x - .5) * max).toFixed(2) + 'deg) translateY(-4px)';

    }
    document.addEventListener('pointerleave', () => { reset(cur); cur = null; }, true);

    // tombol magnetis
    $$('[data-magnetic]').forEach(el => {
      el.addEventListener('pointermove', e => {
        const r = el.getBoundingClientRect();
        el.style.translate = ((e.clientX - r.left - r.width / 2) * .22).toFixed(1) + 'px ' + ((e.clientY - r.top - r.height / 2) * .3).toFixed(1) + 'px';
      });
      el.addEventListener('pointerleave', () => { el.style.translate = ''; });
    });

    // parallax mengikuti kursor
    $$('[data-mouse-parallax]').forEach(box => {
      const layers = $$('[data-depth]', box);
      addEventListener('pointermove', e => {
        const x = (e.clientX / innerWidth - .5), y = (e.clientY / innerHeight - .5);
        layers.forEach(l => { const d = parseFloat(l.dataset.depth) || 10; l.style.translate = (x * d).toFixed(1) + 'px ' + (y * d).toFixed(1) + 'px'; });
      });
    });
  }

  // ---------------- Hitung naik (count-up) ----------------
  function parseNum(txt) {
    const m = txt.trim().match(/^(Rp\s)?(\d{1,3}(?:\.\d{3})*|\d+)$/);
    return m ? { pre: m[1] || '', n: parseInt(m[2].replace(/\./g, ''), 10) } : null;
  }
  function fmt(n, pre) { return pre + Math.round(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.'); }
  function countUp(el) {
    const raw = el.dataset.count !== undefined && el.dataset.count !== '' ? { pre: el.dataset.prefix || '', n: parseFloat(el.dataset.count) } : parseNum(el.textContent);
    if (!raw || RM) return;
    const suf = el.dataset.suffix || '', dur = 1400, t0 = performance.now();
    (function tick(t) {
      const k = Math.min(1, (t - t0) / dur), e = 1 - Math.pow(1 - k, 4);
      el.textContent = fmt(raw.n * e, raw.pre) + suf;
      if (k < 1) requestAnimationFrame(tick);
    })(t0);
  }
  const cEls = $$('[data-count], .stat .val');
  if ('IntersectionObserver' in window) {
    const co = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) { countUp(e.target); co.unobserve(e.target); } }), { threshold: .6 });
    cEls.forEach(el => { if (el.dataset.count !== undefined || parseNum(el.textContent)) co.observe(el); });
  }

  // (transisi pindah halaman kini ditangani assets/js/feedback.js: bilah progres + loading pintar)

  // ---------------- Efek kecil ----------------
  FX.pop = el => { if (!el) return; el.classList.remove('pop'); void el.offsetWidth; el.classList.add('pop'); };
  FX.bump = el => { if (!el || RM) return; el.classList.remove('bump'); void el.offsetWidth; el.classList.add('bump'); setTimeout(() => el.classList.remove('bump'), 600); };

  // produk terbang ke keranjang
  FX.fly = function (fromEl, toEl, html) {
    if (RM || !fromEl || !toEl) return;
    const a = fromEl.getBoundingClientRect(), b = toEl.getBoundingClientRect(), s = 64;
    const f = document.createElement('div'); f.className = 'fly'; f.style.cssText = 'width:' + s + 'px;height:' + s + 'px;left:' + (a.left + a.width / 2 - s / 2) + 'px;top:' + (a.top + a.height / 2 - s / 2) + 'px';
    f.innerHTML = html || ''; document.body.appendChild(f);
    const dx = b.left + b.width / 2 - (a.left + a.width / 2), dy = b.top + b.height / 2 - (a.top + a.height / 2);
    const an = f.animate([
      { transform: 'translate(0,0) scale(1)', opacity: 1 },
      { transform: 'translate(' + dx * .5 + 'px,' + (dy * .5 - 120) + 'px) scale(.8)', opacity: 1, offset: .55 },
      { transform: 'translate(' + dx + 'px,' + dy + 'px) scale(.2)', opacity: .4 }
    ], { duration: 850, easing: 'cubic-bezier(.5,0,.3,1)' });
    an.onfinish = () => f.remove();
  };

  // confetti biru-putih
  FX.confetti = function () {
    if (RM) return;
    const c = document.createElement('canvas'); c.className = 'confetti'; document.body.appendChild(c);
    const ctx = c.getContext('2d'), dpr = Math.min(2, devicePixelRatio || 1);
    const W = c.width = innerWidth * dpr, H = c.height = innerHeight * dpr;
    const cols = ['#ffffff', '#8aa0f0', '#4a63d4', '#f0b94d', '#ffe4ad', '#283a82'];
    const ps = Array.from({ length: 150 }, () => ({
      x: W / 2 + (Math.random() - .5) * W * .2, y: H * .38, vx: (Math.random() - .5) * 16 * dpr, vy: (-Math.random() * 15 - 5) * dpr,
      w: (6 + Math.random() * 7) * dpr, h: (3 + Math.random() * 5) * dpr, r: Math.random() * 6, vr: (Math.random() - .5) * .35, col: cols[(Math.random() * cols.length) | 0]
    }));
    const t0 = performance.now();
    (function loop(t) {
      const el = t - t0; ctx.clearRect(0, 0, W, H);
      ps.forEach(p => { p.vy += .32 * dpr; p.vx *= .992; p.x += p.vx; p.y += p.vy; p.r += p.vr;
        ctx.save(); ctx.globalAlpha = Math.max(0, 1 - el / 4200); ctx.translate(p.x, p.y); ctx.rotate(p.r); ctx.fillStyle = p.col; ctx.fillRect(-p.w / 2, -p.h / 2, p.w, p.h); ctx.restore(); });
      if (el < 4200) requestAnimationFrame(loop); else c.remove();
    })(t0);
  };
  if ($('.success')) setTimeout(FX.confetti, 450);

  // angka stepper & keranjang berdenyut saat berubah
  new MutationObserver(ms => ms.forEach(m => { if (m.target.nodeType === 1 || m.target.parentElement) FX.pop((m.target.parentElement || m.target).closest('#cbCount,#pmQty,#cbTotal')); }))
    .observe(document.body, { characterData: true, childList: true, subtree: true });

  frame();
})();
