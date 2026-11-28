/**
 * Tombol mata untuk melihat/menyembunyikan isi kata sandi.
 * Otomatis dipasang ke setiap <input type="password"> di halaman;
 * tambahkan atribut data-no-toggle pada input yang tidak ingin diberi tombol.
 */
(function () {
    function enhance(input) {
        if (input.hasAttribute('data-no-toggle') || input.dataset.toggleReady) return;
        input.dataset.toggleReady = '1';

        // Tombol diposisikan di sisi kanan dalam input. Bila induknya sudah "relative" dan hanya
        // berisi input itu (mis. login: ikon gembok + input), pakai induknya agar ikon kiri
        // tidak tertutup; selain itu bungkus input dengan div relative.
        var wrap = input.parentNode;
        var reuse = getComputedStyle(wrap).position !== 'static' &&
            wrap.querySelectorAll('input, select, textarea').length === 1;
        if (!reuse) {
            wrap = document.createElement('div');
            wrap.style.position = 'relative';
            input.parentNode.insertBefore(wrap, input);
            wrap.appendChild(input);
        }
        input.style.paddingRight = '2.75rem';

        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'password-toggle';
        btn.setAttribute('aria-label', 'Tampilkan kata sandi');
        btn.setAttribute('aria-pressed', 'false');
        btn.title = 'Tampilkan kata sandi';
        btn.innerHTML = '<i class="fas fa-eye"></i>';
        wrap.appendChild(btn);

        function set(show) {
            input.type = show ? 'text' : 'password';
            btn.innerHTML = show ? '<i class="fas fa-eye-slash"></i>' : '<i class="fas fa-eye"></i>';
            btn.setAttribute('aria-pressed', show ? 'true' : 'false');
            btn.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
            btn.title = btn.getAttribute('aria-label');
        }

        btn.addEventListener('click', function () {
            // Pertahankan posisi kursor saat jenis input berubah.
            var start = input.selectionStart, end = input.selectionEnd;
            set(input.type === 'password');
            input.focus();
            try { input.setSelectionRange(start, end); } catch (e) { /* abaikan */ }
        });

        // Kembalikan ke tersembunyi sebelum form dikirim agar password manager tetap mengenalinya.
        if (input.form) {
            input.form.addEventListener('submit', function () { set(false); });
        }
    }

    var style = document.createElement('style');
    style.textContent =
        '.password-toggle{position:absolute;top:0;right:0;height:100%;width:2.75rem;display:flex;align-items:center;justify-content:center;color:#9ca3af;background:transparent;border:0;border-radius:0 .5rem .5rem 0;cursor:pointer}' +
        '.password-toggle:hover{color:#1e3a5f}' +
        '.password-toggle:focus-visible{outline:2px solid #1e3a5f;outline-offset:-2px}' +
        'input::-ms-reveal,input::-ms-clear{display:none}'; // sembunyikan tombol mata bawaan Edge agar tidak dobel
    document.head.appendChild(style);

    function init() {
        Array.prototype.forEach.call(document.querySelectorAll('input[type="password"]'), enhance);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
