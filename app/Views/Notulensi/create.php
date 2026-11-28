<?= $this->extend('Layouts/main') ?>

<?= $this->section('content') ?>
<div class="max-w-2xl mx-auto">
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-6">Tambah Notulensi Rapat</h3>

        <form action="<?= base_url() ?>notulensi/store" method="POST" enctype="multipart/form-data" class="space-y-5">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Undangan Rapat <span class="text-red-500">*</span></label>
                <select name="undangan_id" required class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-[#1e3a5f] outline-none">
                    <option value="">Pilih Undangan</option>
                    <?php foreach ($undangan as $u): ?>
                        <option value="<?= $u['id'] ?>"><?= date('d/m/Y', strtotime($u['waktu'])) ?> - <?= esc($u['acara']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Deskripsi Rapat <span class="text-red-500">*</span></label>
                <textarea name="deskripsi_rapat" required rows="4" placeholder="Masukkan deskripsi/isi rapat"
                    class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-[#1e3a5f] outline-none"></textarea>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Catatan</label>
                <textarea name="catatan" rows="3" placeholder="Catatan tambahan (opsional)"
                    class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-[#1e3a5f] outline-none"></textarea>
            </div>

            <!-- Dokumentasi Foto (Multiple) -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    <i class="fas fa-camera mr-1"></i>Dokumentasi (Foto)
                </label>
                <?= $this->include('Notulensi/_foto_input') ?>
            </div>

            <div class="flex gap-3 pt-4">
                <a href="<?= base_url() ?>notulensi" class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                    Batal
                </a>
                <button type="submit" class="px-4 py-2 bg-[#1e3a5f] text-white rounded-lg hover:bg-[#2d5f8f] transition-colors">
                    <i class="fas fa-save mr-2"></i>Simpan
                </button>
            </div>
        </form>
    </div>
</div>

<?= $this->endSection() ?>
