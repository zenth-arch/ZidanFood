/**
 * Perilaku UI Toko Makanan:
 * 1. Menampilkan pesan flash (Flasher) sebagai toast.
 * 2. Mengganti confirm() bawaan browser dengan modal Bootstrap.
 * Semua form yang punya atribut data-konfirmasi akan memakai modal ini.
 */
(function () {
    'use strict';

    var adaBootstrap = typeof window.bootstrap !== 'undefined';

    /* ---------- Toast ---------- */
    function jalankanToast() {
        if (!adaBootstrap || !window.bootstrap.Toast) {
            return;
        }

        document.querySelectorAll('[data-tm-toast]').forEach(function (el) {
            var bungkus = el.closest('.tm-toast-wrap');
            var toast = window.bootstrap.Toast.getOrCreateInstance(el);

            el.addEventListener('hidden.bs.toast', function () {
                el.remove();

                if (bungkus && bungkus.querySelectorAll('.toast').length === 0) {
                    bungkus.remove();
                }
            });

            toast.show();
        });
    }

    /* ---------- Modal konfirmasi ---------- */
    var modalEl = document.getElementById('tmKonfirmasi');
    var modal = null;
    var formAktif = null;
    var tombolAktif = null;

    function siapkanModal() {
        if (!modalEl || !adaBootstrap || !window.bootstrap.Modal) {
            return false;
        }

        if (!modal) {
            modal = window.bootstrap.Modal.getOrCreateInstance(modalEl);
            modalEl.querySelector('[data-tm-ok]').addEventListener('click', lanjutkan);
            modalEl.addEventListener('hidden.bs.modal', function () {
                formAktif = null;
                tombolAktif = null;
            });
        }

        return true;
    }

    function tebakTipe(action) {
        return /(hapus|kosong|batal|tolak)/i.test(action || '') ? 'danger' : 'primary';
    }

    function ikon(tipe) {
        if (tipe === 'danger') {
            return '<svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" fill="currentColor"'
                + ' viewBox="0 0 16 16" aria-hidden="true"><path d="M8.982 1.566a1.13 1.13 0 0 0-1.96 0L.165 13.233'
                + 'c-.457.778.091 1.767.98 1.767h13.71c.89 0 1.438-.99.98-1.767zM8 5c.535 0 .954.462.9.995'
                + 'l-.35 3.507a.552.552 0 0 1-1.1 0L7.1 5.995A.905.905 0 0 1 8 5m.002 6a1 1 0 1 1 0 2 1 1 0 0 1 0-2"/></svg>';
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" fill="currentColor"'
            + ' viewBox="0 0 16 16" aria-hidden="true"><path d="M8 16A8 8 0 1 0 8 0a8 8 0 0 0 0 16m.93-9.412'
            + '-1 4.705c-.07.34.029.533.304.533.193 0 .468-.057.72-.176l-.06.279c-.407.176-.75.242-1.055.242'
            + '-.52 0-.78-.242-.78-.65 0-.088.014-.176.043-.264l.884-4.154c.029-.147.043-.25.043-.323'
            + ' 0-.176-.087-.264-.26-.264-.072 0-.187.014-.344.043l.058-.28c.375-.117.72-.176 1.032-.176'
            + '.476 0 .684.235.684.617 0 .074-.014.162-.069.348M8 4.5a.906.906 0 0 1 .93.906c0 .521-.416.937'
            + '-.93.937a.935.935 0 0 1-.937-.937c0-.52.416-.906.937-.906"/></svg>';
    }

    function bukaModal(form, tombol) {
        formAktif = form;
        tombolAktif = tombol || form.querySelector('[type="submit"]');

        var tipe = form.dataset.konfirmasiTipe || tebakTipe(form.getAttribute('action'));
        var judul = form.dataset.konfirmasiJudul || 'Konfirmasi';
        var aksi = form.dataset.konfirmasiAksi || (tipe === 'danger' ? 'Ya, hapus' : 'Ya, lanjutkan');

        var ikonEl = modalEl.querySelector('[data-tm-icon]');
        var judulEl = modalEl.querySelector('[data-tm-judul]');
        var pesanEl = modalEl.querySelector('[data-tm-pesan]');
        var okEl = modalEl.querySelector('[data-tm-ok]');

        ikonEl.className = 'tm-modal-icon tm-modal-icon-' + tipe;
        ikonEl.innerHTML = ikon(tipe);
        judulEl.textContent = judul;
        pesanEl.textContent = form.dataset.konfirmasi || 'Lanjutkan tindakan ini?';

        okEl.className = 'btn flex-fill ' + (tipe === 'danger' ? 'btn-danger' : 'btn-brand');
        okEl.textContent = aksi;

        modal.show();
    }

    function tampilkanProses(tombol) {
        if (!tombol) {
            return;
        }

        tombol.disabled = true;
        tombol.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status"'
            + ' aria-hidden="true"></span>Memproses...';
    }

    function lanjutkan() {
        if (!formAktif) {
            return;
        }

        var form = formAktif;
        var tombol = tombolAktif;

        modal.hide();

        form.dataset.tmLanjut = '1';
        tampilkanProses(tombol);

        if (typeof form.requestSubmit === 'function') {
            form.requestSubmit();
        } else {
            form.submit();
        }
    }

    document.addEventListener('submit', function (ev) {
        var form = ev.target;

        if (!form || !form.matches || !form.matches('form[data-konfirmasi]')) {
            return;
        }

        // Loloskan pengiriman kedua yang dipicu tombol "Ya" di modal.
        if (form.dataset.tmLanjut === '1') {
            form.dataset.tmLanjut = '';
            return;
        }

        if (!siapkanModal()) {
            // Tanpa JavaScript/Bootstrap: tetap pakai dialog bawaan browser.
            if (!window.confirm(form.dataset.konfirmasi || 'Lanjutkan tindakan ini?')) {
                ev.preventDefault();
            }
            return;
        }

        ev.preventDefault();
        bukaModal(form, ev.submitter || null);
    });

    /* ---------- Mulai ---------- */
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', jalankanToast);
    } else {
        jalankanToast();
    }
})();
