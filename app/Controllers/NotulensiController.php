<?php

namespace App\Controllers;

use App\Models\NotulensiRapatModel;
use App\Models\UndanganRapatModel;

class NotulensiController extends BaseController
{
    protected NotulensiRapatModel $model;
    protected UndanganRapatModel $undanganModel;

    public function __construct()
    {
        $this->model = new NotulensiRapatModel();
        $this->undanganModel = new UndanganRapatModel();
    }

    public function index(): string
    {
        $status = $this->request->getGet('status');
        $status = in_array($status, NotulensiRapatModel::STATUS, true) ? $status : null;

        return view('Notulensi/index', [
            'title'     => 'Notulensi Rapat - Arsip ITD',
            'notulensi' => $this->model->findAllWithRelations($status),
            'status'    => $status,
        ]);
    }

    public function create(): string|\CodeIgniter\HTTP\RedirectResponse
    {
        // Ambil semua undangan yang belum memiliki notulensi
        $existingNotulensi  = $this->model->findAll();
        $excludeUndanganIds = array_column($existingNotulensi, 'undangan_id');

        if (!empty($excludeUndanganIds)) {
            $undangan = $this->undanganModel
                ->whereNotIn('id', $excludeUndanganIds)
                ->findAll();
        } else {
            $undangan = $this->undanganModel->findAll();
        }

        if (empty($undangan)) {
            return redirect()->to('/notulensi')->with('error', 'Tidak ada undangan rapat yang tersedia. Semua undangan sudah memiliki notulensi.');
        }

        return view('Notulensi/create', [
            'title'    => 'Tambah Notulensi Rapat',
            'undangan' => $undangan,
        ]);
    }

    public function store(): \CodeIgniter\HTTP\RedirectResponse
    {
        $undanganId = (int)($this->request->getPost('undangan_id') ?? 0);
        $deskripsi  = trim($this->request->getPost('deskripsi_rapat') ?? '');
        $catatan    = trim($this->request->getPost('catatan') ?? '');

        if (!$undanganId || empty($deskripsi)) {
            return redirect()->to('/notulensi/create')->with('error', 'Field yang wajib diisi belum lengkap.');
        }

        // Validasi undangan ada
        $undangan = $this->undanganModel->find($undanganId);
        if (!$undangan) {
            return redirect()->to('/notulensi/create')->with('error', 'Undangan tidak ditemukan.');
        }

        // Validasi: satu undangan hanya boleh memiliki satu notulensi
        $existingNotulensi = $this->model->where('undangan_id', $undanganId)->first();
        if ($existingNotulensi) {
            return redirect()->to('/notulensi/create')->with('error', 'Undangan rapat ini sudah memiliki notulensi. Silakan pilih undangan lain.');
        }

        // Handle upload multiple dokumentasi
        [$uploadedFiles, $gagal] = $this->uploadFotos();
        $dokumentasiJson = !empty($uploadedFiles) ? json_encode($uploadedFiles) : null;

        $this->model->insert([
            'undangan_id'     => $undanganId,
            'deskripsi_rapat' => $deskripsi,
            'catatan'         => $catatan,
            'dokumentasi'     => $dokumentasiJson,
            'created_by'      => session()->get('user')['id'],
        ]);

        return $this->redirectSetelahUpload('Notulensi rapat berhasil ditambahkan.', $uploadedFiles, $gagal);
    }

    public function edit(int $id): string|\CodeIgniter\HTTP\RedirectResponse
    {
        $notulensi = $this->model->findByIdWithRelations($id);
        if (!$notulensi) {
            return redirect()->to('/notulensi')->with('error', 'Notulensi tidak ditemukan.');
        }

        $undangan = $this->undanganModel->findAll();
        return view('Notulensi/edit', [
            'title'     => 'Edit Notulensi Rapat',
            'notulensi' => $notulensi,
            'undangan'  => $undangan,
        ]);
    }

    public function update(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $notulensi = $this->model->find($id);
        if (!$notulensi) {
            return redirect()->to('/notulensi')->with('error', 'Notulensi tidak ditemukan.');
        }

        $undanganId = (int)($this->request->getPost('undangan_id') ?? 0);
        $deskripsi  = trim($this->request->getPost('deskripsi_rapat') ?? '');
        $catatan    = trim($this->request->getPost('catatan') ?? '');

        if (!$undanganId || empty($deskripsi)) {
            return redirect()->to('/notulensi/' . $id . '/edit')->with('error', 'Field yang wajib diisi belum lengkap.');
        }

        // Decode foto yang sudah ada
        $existingFotos = $this->decodeFotos($notulensi['dokumentasi']);

        // Hapus foto yang diminta dihapus oleh user — hanya foto milik notulensi ini.
        $deleteFotos = (array) ($this->request->getPost('hapus_foto') ?? []);
        foreach ($deleteFotos as $namaFile) {
            if (!is_string($namaFile) || !in_array($namaFile, $existingFotos, true)) {
                continue;
            }
            $this->hapusFileFoto($namaFile);
            $existingFotos = array_values(array_filter($existingFotos, fn($f) => $f !== $namaFile));
        }

        // Upload foto-foto baru dan gabungkan
        [$uploadedFiles, $gagal] = $this->uploadFotos();
        $existingFotos = array_merge($existingFotos, $uploadedFiles);

        $dokumentasiJson = !empty($existingFotos) ? json_encode(array_values($existingFotos)) : null;

        // Isi berubah, sehingga perlu diverifikasi ulang oleh Kaprodi.
        $this->model->update($id, array_merge([
            'undangan_id'     => $undanganId,
            'deskripsi_rapat' => $deskripsi,
            'catatan'         => $catatan,
            'dokumentasi'     => $dokumentasiJson,
        ], $this->model->resetVerifikasiFields()));

        return $this->redirectSetelahUpload('Notulensi rapat berhasil diperbarui.', $uploadedFiles, $gagal);
    }

    public function verifikasi(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        if (!$this->model->find($id)) {
            return redirect()->to('/notulensi')->with('error', 'Notulensi tidak ditemukan.');
        }

        $aksi    = $this->request->getPost('aksi');
        $catatan = trim($this->request->getPost('catatan') ?? '');
        $back    = '/notulensi/' . $id . '/show';

        if ($aksi === 'setujui') {
            $status  = 'terverifikasi';
            $pesan   = 'Notulensi berhasil diverifikasi.';
        } elseif ($aksi === 'tolak') {
            if ($catatan === '') {
                return redirect()->to($back)->with('error', 'Alasan penolakan wajib diisi.');
            }
            $status  = 'ditolak';
            $pesan   = 'Notulensi ditolak dan dikembalikan ke Sekretaris.';
        } else {
            return redirect()->to($back)->with('error', 'Aksi verifikasi tidak valid.');
        }

        $this->model->setVerifikasi($id, $status, (int) session()->get('user')['id'], $catatan);

        return redirect()->to($back)->with('success', $pesan);
    }

    public function delete(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $notulensi = $this->model->find($id);
        if ($notulensi && $notulensi['dokumentasi']) {
            $fotos = $this->decodeFotos($notulensi['dokumentasi']);
            foreach ($fotos as $namaFile) {
                $this->hapusFileFoto($namaFile);
            }
        }

        $this->model->delete($id);
        return redirect()->to('/notulensi')->with('success', 'Notulensi rapat berhasil dihapus.');
    }

    public function show(int $id): string|\CodeIgniter\HTTP\RedirectResponse
    {
        $notulensi = $this->model->findByIdWithRelations($id);
        if (!$notulensi) {
            return redirect()->to('/notulensi')->with('error', 'Notulensi tidak ditemukan.');
        }

        return view('Notulensi/show', [
            'title'     => 'Detail Notulensi Rapat',
            'notulensi' => $notulensi,
        ]);
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /**
     * Unggah semua foto dari input `dokumentasi[]`.
     *
     * @return array{0: list<string>, 1: list<string>} [nama file tersimpan, nama asli yang gagal]
     */
    private function uploadFotos(): array
    {
        $tersimpan = [];
        $gagal     = [];

        foreach ($this->request->getFileMultiple('dokumentasi') ?? [] as $file) {
            if (!$file || $file->getError() === UPLOAD_ERR_NO_FILE || $file->hasMoved()) {
                continue;
            }

            $filename = $file->isValid() ? $this->uploadFoto($file) : null;
            if ($filename) {
                $tersimpan[] = $filename;
            } else {
                $gagal[] = $file->getClientName();
            }
        }

        return [$tersimpan, $gagal];
    }

    /** Redirect ke daftar notulensi, dengan peringatan bila ada foto yang gagal diunggah. */
    private function redirectSetelahUpload(string $pesan, array $tersimpan, array $gagal): \CodeIgniter\HTTP\RedirectResponse
    {
        if (!empty($tersimpan)) {
            $pesan .= ' ' . count($tersimpan) . ' foto diunggah.';
        }

        $redirect = redirect()->to('/notulensi')->with('success', $pesan);
        if (!empty($gagal)) {
            $redirect->with('error', count($gagal) . ' foto gagal diunggah (bukan JPG/PNG/GIF/WEBP atau melebihi batas ukuran): ' . esc(implode(', ', $gagal)));
        }

        return $redirect;
    }

    /** Hapus berkas foto dokumentasi; nama dibatasi ke folder uploads/dokumentasi. */
    private function hapusFileFoto(string $namaFile): void
    {
        $path = FCPATH . 'uploads/dokumentasi/' . basename($namaFile);
        if (is_file($path)) {
            unlink($path);
        }
    }

    private function uploadFoto($file): ?string
    {
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!in_array($file->getMimeType(), $allowedTypes)) {
            return null;
        }

        $ext        = $file->getExtension();
        $filename   = uniqid('dok_') . '.' . $ext;
        $uploadPath = FCPATH . 'uploads/dokumentasi/';

        if ($file->move($uploadPath, $filename)) {
            return $filename;
        }

        return null;
    }

    private function decodeFotos(?string $dokumentasi): array
    {
        if (empty($dokumentasi)) {
            return [];
        }

        $decoded = json_decode($dokumentasi, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return $decoded;
        }

        return [$dokumentasi];
    }
}
