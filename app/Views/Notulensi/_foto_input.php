<?php
/**
 * Input dokumentasi foto (banyak sekaligus) untuk form tambah & edit notulensi.
 * Foto bisa dipilih beberapa kali / di-drag ke kotak; pilihan baru DITAMBAHKAN ke
 * pilihan sebelumnya (bukan menggantikan), dan tiap foto bisa dibatalkan satu per satu.
 *
 * Batas mengikuti php.ini: max_file_uploads & post_max_size.
 */
$maxFiles = (int) ini_get('max_file_uploads') ?: 20;
$toBytes  = static function (string $v): int {
    $n = (int) $v;
    return match (strtolower(substr(trim($v), -1))) {
        'g' => $n * 1024 ** 3, 'm' => $n * 1024 ** 2, 'k' => $n * 1024, default => $n,
    };
};
$maxBytes = min($toBytes((string) ini_get('post_max_size')), $toBytes((string) ini_get('upload_max_filesize'))) ?: 8 * 1024 ** 2;
?>
<label for="fotoInput" id="dropLabel"
    class="flex flex-col items-center justify-center border-2 border-dashed border-gray-300 rounded-xl p-6 cursor-pointer hover:border-[#1e3a5f] hover:bg-blue-50 transition-all duration-200">
    <i class="fas fa-cloud-upload-alt text-3xl text-gray-400 mb-2"></i>
    <p class="text-sm text-gray-500">Klik untuk pilih foto, atau tarik &amp; lepas foto ke sini</p>
    <p class="text-xs text-gray-400 mt-1">JPG, PNG, GIF, WEBP &bull; Bisa pilih banyak sekaligus, maksimal <?= $maxFiles ?> foto (total <?= round($maxBytes / 1024 ** 2) ?> MB) per simpan</p>
</label>
<input type="file" id="fotoInput" name="dokumentasi[]" accept="image/jpeg,image/png,image/gif,image/webp" multiple class="sr-only">

<div id="previewGrid" class="grid grid-cols-3 gap-3 mt-3"></div>
<div class="flex items-center justify-between mt-2">
    <p id="fotoCount" class="text-xs text-gray-500"></p>
    <button type="button" id="fotoClear" class="hidden text-xs text-red-600 hover:text-red-800">
        <i class="fas fa-times mr-1"></i>Batalkan semua foto baru
    </button>
</div>
<p id="fotoError" class="hidden text-xs text-red-600 mt-1"></p>

<style>
    #dropLabel.drag-over, #dropLabel.has-files { border-color: #1e3a5f; background-color: #eff6ff; }
    .preview-item { position: relative; aspect-ratio: 1; border-radius: 0.5rem; overflow: hidden; background: #f3f4f6; }
    .preview-item img { width: 100%; height: 100%; object-fit: cover; }
    .preview-item .badge { position: absolute; bottom: 4px; left: 4px; max-width: calc(100% - 8px); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; background: rgba(0,0,0,0.55); color: #fff; font-size: 10px; border-radius: 4px; padding: 1px 5px; }
    .preview-item .remove { position: absolute; top: 4px; right: 4px; width: 22px; height: 22px; border-radius: 9999px; background: rgba(255,255,255,0.95); color: #dc2626; font-size: 12px; box-shadow: 0 1px 2px rgba(0,0,0,0.25); }
    .preview-item .remove:hover { background: #fee2e2; }
</style>

<script>
(function () {
    var MAX_FILES = <?= $maxFiles ?>;
    var MAX_BYTES = <?= $maxBytes ?>;
    var TYPES     = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

    var input   = document.getElementById('fotoInput');
    var label   = document.getElementById('dropLabel');
    var grid    = document.getElementById('previewGrid');
    var countEl = document.getElementById('fotoCount');
    var errorEl = document.getElementById('fotoError');
    var clear   = document.getElementById('fotoClear');
    var form    = input.form;
    var files   = []; // daftar foto baru yang akan diunggah

    function mb(bytes) {
        return bytes < 1048576
            ? Math.max(1, Math.round(bytes / 1024)) + ' KB'
            : (bytes / 1048576).toFixed(1).replace('.', ',') + ' MB';
    }
    function totalBytes() { return files.reduce(function (s, f) { return s + f.size; }, 0); }
    function key(f) { return f.name + '|' + f.size + '|' + f.lastModified; }

    function showError(msgs) {
        errorEl.innerHTML = msgs.join('<br>');
        errorEl.classList.toggle('hidden', msgs.length === 0);
    }

    // Salin daftar `files` ke <input> agar ikut terkirim saat form disubmit.
    function syncInput() {
        var dt = new DataTransfer();
        files.forEach(function (f) { dt.items.add(f); });
        input.files = dt.files;
    }

    function render() {
        grid.innerHTML = '';
        files.forEach(function (file, i) {
            var item = document.createElement('div');
            item.className = 'preview-item';

            var img = document.createElement('img');
            img.alt = file.name;
            img.src = URL.createObjectURL(file);
            img.onload = function () { URL.revokeObjectURL(img.src); };

            var badge = document.createElement('span');
            badge.className = 'badge';
            badge.textContent = (i + 1) + '. ' + file.name;

            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'remove';
            btn.title = 'Batalkan foto ini';
            btn.innerHTML = '<i class="fas fa-times"></i>';
            btn.addEventListener('click', function () {
                files.splice(i, 1);
                showError([]);
                update();
            });

            item.append(img, badge, btn);
            grid.appendChild(item);
        });

        label.classList.toggle('has-files', files.length > 0);
        clear.classList.toggle('hidden', files.length === 0);
        countEl.textContent = files.length
            ? files.length + ' foto baru dipilih (' + mb(totalBytes()) + ')'
            : '';
    }

    function update() { syncInput(); render(); }

    function add(list) {
        var errors = [];
        var known  = files.map(key);
        Array.prototype.forEach.call(list, function (f) {
            if (TYPES.indexOf(f.type) === -1) {
                errors.push('"' + f.name + '" dilewati: bukan foto JPG/PNG/GIF/WEBP.');
            } else if (known.indexOf(key(f)) !== -1) {
                // foto yang sama sudah dipilih — abaikan diam-diam
            } else if (files.length >= MAX_FILES) {
                errors.push('"' + f.name + '" dilewati: maksimal ' + MAX_FILES + ' foto per simpan.');
            } else if (totalBytes() + f.size > MAX_BYTES) {
                errors.push('"' + f.name + '" dilewati: total ukuran foto melebihi ' + mb(MAX_BYTES) + '.');
            } else {
                files.push(f);
                known.push(key(f));
            }
        });
        showError(errors);
        update();
    }

    input.addEventListener('change', function () {
        var picked = Array.prototype.slice.call(input.files);
        add(picked); // add() memanggil syncInput(), jadi pilihan lama tetap ada
    });

    clear.addEventListener('click', function () {
        files = [];
        showError([]);
        update();
    });

    ['dragenter', 'dragover'].forEach(function (ev) {
        label.addEventListener(ev, function (e) { e.preventDefault(); label.classList.add('drag-over'); });
    });
    ['dragleave', 'drop'].forEach(function (ev) {
        label.addEventListener(ev, function (e) { e.preventDefault(); label.classList.remove('drag-over'); });
    });
    label.addEventListener('drop', function (e) { add(e.dataTransfer.files); });

    // Pastikan isi <input> sama dengan daftar yang terlihat saat disubmit.
    if (form) form.addEventListener('submit', syncInput);
})();
</script>
