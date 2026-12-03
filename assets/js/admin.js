/* Panel karyawan: cek pesanan baru berkala + toggle ketersediaan menu. */
(function () {
  // ---- Polling pesanan ----
  if (typeof window.ORDER_SIG !== 'undefined') {
    let sig = window.ORDER_SIG, menunggu = window.ORDER_MENUNGGU || 0;
    setInterval(async () => {
      if (document.hidden || document.querySelector('.modal-back.open')) return;
      try {
        const r = await fetch(SW.base + '/admin/api-pesanan.php', { headers: { Accept: 'application/json' } });
        const j = await r.json();
        if (j.ok && j.sig !== sig) {
          const baru = (j.menunggu || 0) > menunggu; menunggu = j.menunggu || 0;
          SW.toast(baru ? 'Pesanan Baru Masuk!' : 'Ada perubahan pesanan — memuat ulang…', baru ? 'ok' : 'info');
          setTimeout(() => location.reload(), baru ? 1600 : 900);
        }
      } catch (_) { /* abaikan, coba lagi nanti */ }
    }, SW.pollMs || 8000);
  }

  // ---- Toggle ketersediaan produk ----
  document.querySelectorAll('input[data-toggle-tersedia]').forEach(cb => cb.addEventListener('change', async () => {
    const baru = cb.checked, lama = !baru, nama = (cb.closest('tr').querySelector('td b, td strong') || {}).textContent || 'Produk ini';
    const ya = await SW.confirm(`Ubah status “${nama}” dari ${lama ? 'Tersedia' : 'Tidak Tersedia'} menjadi ${baru ? 'Tersedia' : 'Tidak Tersedia'}?`, { title: 'Ubah status ketersediaan', ok: 'Konfirmasi', cancel: 'Batal' });
    if (!ya) { cb.checked = lama; return; }
    const r = await SW.post(SW.base + '/admin/menu.php', { aksi: 'tersedia', id: cb.dataset.toggleTersedia, nilai: cb.checked ? 1 : 0 });
    if (!r.ok) { cb.checked = !cb.checked; SW.toast(r.pesan || 'Gagal mengubah status.', 'error'); return; }
    SW.toast(r.pesan, 'ok');
    const lbl = cb.closest('tr').querySelector('.tersedia-lbl'); if (lbl) lbl.textContent = cb.checked ? 'Tersedia' : 'Tidak tersedia';
  }));
})();
