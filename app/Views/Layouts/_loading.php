<?php
/**
 * Indikator loading global (dimuat di Layouts/main):
 *  - Form POST (tambah/edit/hapus/simpan): overlay "Menyimpan/Menghapus data..." dan
 *    semua tombol submit di form itu di-disable agar tidak terkirim dua kali.
 *  - Pindah halaman (klik link / form GET): bar tipis di atas layar, muncul hanya
 *    bila halaman berikutnya tidak langsung tampil (> 200 ms).
 *
 * Pengecualian: link/form ber-atribut data-no-loading, target="_blank", atribut download,
 * dan URL unduhan (/download, /cetak) — halaman tidak berganti, jadi loading tidak akan hilang.
 * Teks overlay bisa diganti per form lewat data-loading-text="...".
 */
?>
<div id="pageLoadingBar" aria-hidden="true"></div>

<div id="loadingOverlay" class="hidden fixed inset-0 z-[100] bg-gray-900/40 backdrop-blur-[1px] items-center justify-center" role="alert" aria-live="assertive" aria-busy="true">
    <div class="bg-white rounded-xl shadow-xl px-6 py-5 flex items-center gap-4">
        <span class="loading-spinner" aria-hidden="true"></span>
        <p id="loadingOverlayText" class="text-sm font-medium text-gray-700">Memproses...</p>
    </div>
</div>

<style>
    .loading-spinner { width: 28px; height: 28px; border-radius: 9999px; border: 3px solid #dbeafe; border-top-color: #1e3a5f; animation: loading-spin .8s linear infinite; }
    .loading-spinner-sm { display: inline-block; width: 14px; height: 14px; border-radius: 9999px; border: 2px solid currentColor; border-right-color: transparent; animation: loading-spin .8s linear infinite; vertical-align: -2px; }
    @keyframes loading-spin { to { transform: rotate(360deg); } }
    button[data-loading] { cursor: wait !important; opacity: .7; }
    button:disabled { cursor: not-allowed; }

    #pageLoadingBar { position: fixed; top: 0; left: 0; height: 3px; width: 0; z-index: 110; background: #60a5fa; box-shadow: 0 0 6px rgba(96,165,250,.7); opacity: 0; transition: width 8s cubic-bezier(.1,.6,.2,1), opacity .2s; pointer-events: none; }
    #pageLoadingBar.active { width: 85%; opacity: 1; }
</style>

<script>
(function () {
    var overlay  = document.getElementById('loadingOverlay');
    var textEl   = document.getElementById('loadingOverlayText');
    var bar      = document.getElementById('pageLoadingBar');
    var barTimer = null;

    function isDownloadUrl(url) {
        return /\/(download|cetak)(\/|\?|$)/.test(url);
    }

    function loadingText(form) {
        if (form.dataset.loadingText) return form.dataset.loadingText;
        var action = form.getAttribute('action') || '';
        if (/\/delete(\/|\?|$)/.test(action)) return 'Menghapus data...';
        if (/\/(store|save|update)(\/|\?|$)/.test(action)) return 'Menyimpan data...';
        return 'Memproses...';
    }

    function showOverlay(text) {
        textEl.textContent = text;
        overlay.classList.remove('hidden');
        overlay.classList.add('flex');
    }

    function startBar() {
        clearTimeout(barTimer);
        barTimer = setTimeout(function () { bar.classList.add('active'); }, 200);
    }

    function lockButtons(form, submitter) {
        // Tombol submit yang dipakai (mis. name="aksi" value="tolak") ikut hilang dari
        // data form bila di-disable, jadi nilainya disalin ke input hidden dulu.
        if (submitter && submitter.name) {
            var hidden = document.createElement('input');
            hidden.type  = 'hidden';
            hidden.name  = submitter.name;
            hidden.value = submitter.value;
            hidden.setAttribute('data-loading-copy', '');
            form.appendChild(hidden);
        }

        var buttons = form.querySelectorAll('button[type="submit"], button:not([type]), input[type="submit"]');
        Array.prototype.forEach.call(buttons, function (btn) {
            btn.disabled = true;
            btn.setAttribute('data-loading', '');
        });

        if (submitter && submitter.tagName === 'BUTTON') {
            submitter.setAttribute('data-original-html', submitter.innerHTML);
            var icon = submitter.querySelector('i');
            if (icon) {
                // Tombol berisi teks: ganti ikonnya dengan spinner. Tombol ikon saja: spinner menggantikan ikon.
                icon.outerHTML = '<span class="loading-spinner-sm' + (submitter.textContent.trim() ? ' mr-2' : '') + '"></span>';
            } else {
                submitter.insertAdjacentHTML('afterbegin', '<span class="loading-spinner-sm mr-2"></span>');
            }
        }
    }

    function reset() {
        clearTimeout(barTimer);
        bar.classList.remove('active');
        overlay.classList.add('hidden');
        overlay.classList.remove('flex');
        Array.prototype.forEach.call(document.querySelectorAll('[data-loading]'), function (btn) {
            btn.disabled = false;
            btn.removeAttribute('data-loading');
            if (btn.hasAttribute('data-original-html')) {
                btn.innerHTML = btn.getAttribute('data-original-html');
                btn.removeAttribute('data-original-html');
            }
        });
        Array.prototype.forEach.call(document.querySelectorAll('[data-loading-copy]'), function (el) { el.remove(); });
    }

    // Listener di document (fase bubble) berjalan SETELAH onsubmit="return confirm(...)" dan
    // listener milik form, sehingga form yang dibatalkan (defaultPrevented) diabaikan.
    // Form yang tidak lolos validasi HTML (required, dll.) tidak memicu event submit sama sekali.
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (e.defaultPrevented || form.hasAttribute('data-no-loading') || form.target === '_blank') return;

        var method = (form.getAttribute('method') || 'GET').toUpperCase();
        var action = form.getAttribute('action') || location.href;
        if (isDownloadUrl(action)) return;

        if (method === 'GET') {
            startBar();
            return;
        }

        lockButtons(form, e.submitter || null);
        showOverlay(loadingText(form));
    });

    document.addEventListener('click', function (e) {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        var a = e.target.closest ? e.target.closest('a[href]') : null;
        if (!a || a.hasAttribute('data-no-loading') || a.hasAttribute('download')) return;
        if (a.target && a.target !== '_self') return;

        var href = a.getAttribute('href');
        if (!href || href.charAt(0) === '#' || /^(javascript|mailto|tel):/i.test(href)) return;

        var url = new URL(a.href, location.href);
        if (url.origin !== location.origin || isDownloadUrl(url.pathname)) return;
        if (url.pathname === location.pathname && url.search === location.search && url.hash) return; // lompat ke anchor

        startBar();
    });

    // Kembali lewat tombol Back (halaman dari bfcache): pulihkan tampilan.
    window.addEventListener('pageshow', reset);
})();
</script>
