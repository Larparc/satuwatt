/* Layar Customer: tab kategori, modal variasi, tambah ke keranjang. */
(function () {
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
  const M = window.MENU; if (!M) return;
  const prods = Object.fromEntries(M.products.map(p => [p.id, p]));
  const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  // ---- Tab kategori ----
  $$('.cat-tab').forEach(t => t.addEventListener('click', () => {
    $$('.cat-tab').forEach(x => x.classList.toggle('active', x === t));
    $$('.cat-section').forEach(s => s.classList.toggle('hidden', s.dataset.cat !== t.dataset.cat));
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }));

  // ---- Modal produk ----
  let cur = null, qty = 1;
  const modal = $('#productModal');

  function calc() {
    let unit = cur.harga;
    $$('#pmGroups input:checked').forEach(i => unit += parseInt(i.dataset.tambah || 0, 10));
    $('#pmTotal').textContent = SW.rupiah(unit * qty);
    $('#pmQty').textContent = qty;
  }

  function openProduct(id) {
    cur = prods[id]; if (!cur || !cur.tersedia) return;
    qty = 1;
    $('#pmName').textContent = cur.nama;
    $('#pmDesc').textContent = cur.deskripsi || '';
    $('#pmBase').textContent = SW.rupiah(cur.harga);
    $('#pmPic').innerHTML = cur.foto;
    $('#pmNote').value = '';
    $('#pmError').classList.add('hidden');
    $('#pmGroups').innerHTML = cur.groups.map(gid => {
      const g = M.groups[gid];
      const type = g.tipe === 'single' ? 'radio' : 'checkbox';
      return `<div class="group" data-g="${g.id}" data-wajib="${g.wajib ? 1 : 0}" data-tipe="${g.tipe}" data-nama="${esc(g.nama)}">
        <h4>${esc(g.nama)} <em class="${g.wajib ? 'req' : ''}">${g.wajib ? 'wajib' : (g.tipe === 'multi' ? 'boleh lebih dari satu' : 'opsional')}</em></h4>
        <div class="opts">${g.opsi.map(o => `<label class="opt"><input type="${type}" name="g${g.id}" value="${o.id}" data-tambah="${o.tambah}" ${o.default ? 'checked' : ''}><span>${esc(o.nama)}${o.tambah ? ` <small>+${SW.rupiah(o.tambah)}</small>` : ''}</span></label>`).join('')}</div></div>`;
    }).join('');
    calc();
    SW.open(modal);
  }

  $$('.product:not(.habis)').forEach(b => b.addEventListener('click', () => openProduct(b.dataset.id)));
  $('#pmGroups').addEventListener('change', calc);
  $('#pmPlus').addEventListener('click', () => { qty = Math.min(20, qty + 1); calc(); });
  $('#pmMinus').addEventListener('click', () => { qty = Math.max(1, qty - 1); calc(); });

  $('#pmAdd').addEventListener('click', async () => {
    const err = $('#pmError'); err.classList.add('hidden');
    const ids = [];
    for (const g of $$('#pmGroups .group')) {
      const chosen = $$('input:checked', g);
      if (g.dataset.wajib === '1' && !chosen.length) { err.textContent = 'Silakan pilih ' + g.dataset.nama + '.'; err.classList.remove('hidden'); g.scrollIntoView({ block: 'center', behavior: 'smooth' }); return; }
      chosen.forEach(i => ids.push(i.value));
    }
    const btn = $('#pmAdd'); btn.disabled = true;
    const r = await SW.post(SW.base + '/api/cart.php', { aksi: 'tambah', product_id: cur.id, qty, catatan: $('#pmNote').value, 'opsi[]': ids });
    btn.disabled = false;
    if (!r.ok) { err.textContent = r.pesan || 'Gagal menambahkan.'; err.classList.remove('hidden'); return; }
    const pic = $('#pmPic'), rect = pic.getBoundingClientRect(), picHtml = pic.innerHTML;
    SW.close(modal);
    updateBar(r);
    SW.toast(cur.nama + ' ditambahkan ke keranjang', 'ok');
    if (window.FX) setTimeout(() => { FX.fly({ getBoundingClientRect: () => rect }, $('#cartbar .count'), picHtml); setTimeout(() => FX.bump($('#cartbar')), 700); }, 80);
  });

  function updateBar(r) {
    $('#cbCount').textContent = r.count;
    $('#cbTotal').textContent = SW.rupiah(r.total);
    $('#cartbar').classList.toggle('hidden', !r.count);
  }
})();
