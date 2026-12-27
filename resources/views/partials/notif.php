<div class="nt" id="nt">
  <button type="button" class="nt-btn" id="ntBtn" aria-label="Notifikasi" aria-expanded="false">
    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/></svg>
    <span class="nt-badge" id="ntBadge" hidden>0</span>
  </button>
  <div class="nt-panel" id="ntPanel" hidden>
    <div class="nt-kepala">Notifikasi perubahan harga</div>
    <div class="nt-isi" id="ntIsi"><p class="nt-kosong">Memuat...</p></div>
  </div>
</div>
<script>window.NOTIF = { list: "<?= route('notif.index') ?>", baca: "<?= route('notif.baca') ?>" };</script>
<script src="<?= asset('js/notif.js') ?>" defer></script>