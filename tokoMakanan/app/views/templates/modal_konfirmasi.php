<?php
/**
 * Modal konfirmasi generik. Dipakai oleh public/js/app.js untuk semua form
 * yang memiliki atribut data-konfirmasi.
 */
?>
<div class="modal fade" id="tmKonfirmasi" tabindex="-1" aria-labelledby="tmKonfirmasiJudul" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content tm-modal">
            <div class="modal-body text-center px-4 pt-4 pb-2">
                <div class="tm-modal-icon" data-tm-icon aria-hidden="true"></div>
                <h2 class="h5 fw-bold mt-3 mb-2" id="tmKonfirmasiJudul" data-tm-judul>Konfirmasi</h2>
                <p class="text-muted mb-0" data-tm-pesan>Lanjutkan tindakan ini?</p>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-3">
                <button type="button" class="btn btn-light flex-fill" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-danger flex-fill" data-tm-ok>Ya, lanjutkan</button>
            </div>
        </div>
    </div>
</div>
