/* Panel karyawan: cek pesanan baru berkala + toggle ketersediaan menu. */
(function () {
  // ---- Polling pesanan ----
  if (typeof window.ORDER_SIG !== 'undefined') {
    let sig = window.ORDER_SIG;
    setInterval(async () => {
      if (document.hidden || document.querySelector('.modal-back.open')) return;
      try {
        const r = await fetch(SW.base + '/admin/api-pesanan.php', { headers: { Accept: 'application/json' } });
        const j = await r.json();
        if (j.ok && j.sig !== sig) {
          SW.toast('Ada perubahan pesanan — memuat ulang…', 'info');
          setTimeout(() => location.reload(), 900);
        }
      } catch (_) { /* abaikan, coba lagi nanti */ }
    }, SW.pollMs || 8000);
  }

  // ---- Toggle ketersediaan produk ----
  document.querySelectorAll('input[data-toggle-tersedia]').forEach(cb => cb.addEventListener('change', async () => {
    const r = await SW.post(SW.base + '/admin/menu.php', { aksi: 'tersedia', id: cb.dataset.toggleTersedia, nilai: cb.checked ? 1 : 0 });
    if (!r.ok) { cb.checked = !cb.checked; SW.toast(r.pesan || 'Gagal mengubah status.', 'error'); return; }
    SW.toast(r.pesan, 'ok');
    const lbl = cb.closest('tr').querySelector('.tersedia-lbl'); if (lbl) lbl.textContent = cb.checked ? 'Tersedia' : 'Habis';
  }));
})();
