<?php

namespace App\Controllers;

use App\Models\BeritaAcaraModel;
use App\Models\DaftarHadirModel;
use App\Models\UndanganRapatModel;
use CodeIgniter\HTTP\RedirectResponse;

class BeritaAcaraController extends BaseController
{
    private const PESAN_BELUM_SELESAI = 'Berita acara baru dapat dibuat setelah rapat selesai (waktu rapat sudah lewat).';

    protected BeritaAcaraModel $model;

    public function __construct()
    {
        $this->model = new BeritaAcaraModel();
    }

    public function save(int $undanganId): RedirectResponse
    {
        $undangan = (new UndanganRapatModel())->find($undanganId);
        if (! $undangan) {
            return redirect()->to('/undangan')->with('error', 'Undangan tidak ditemukan.');
        }

        $back = "/undangan/{$undanganId}/kelengkapan";
        if (! rapat_selesai($undangan['waktu'])) {
            return redirect()->to($back)->with('error', self::PESAN_BELUM_SELESAI);
        }
        $data = [
            'nomor'     => trim($this->request->getPost('nomor') ?? ''),
            'uraian'    => trim($this->request->getPost('uraian') ?? ''),
            'keputusan' => trim($this->request->getPost('keputusan') ?? ''),
        ];

        if (! $this->validateData($data, $this->model->rules())) {
            return redirect()->to($back)->with('error', implode(' ', $this->validator->getErrors()));
        }

        $this->model->simpan($undanganId, $data, (int) session()->get('user')['id']);

        return redirect()->to($back)->with('success', 'Berita acara berhasil disimpan.');
    }

    /** Halaman berita acara siap cetak (memakai window.print()). */
    public function cetak(int $undanganId): string|RedirectResponse
    {
        $undangan = (new UndanganRapatModel())->findByIdWithUser($undanganId);
        if (! $undangan) {
            return redirect()->to('/undangan')->with('error', 'Undangan tidak ditemukan.');
        }

        if (! rapat_selesai($undangan['waktu'])) {
            return redirect()->to("/undangan/{$undanganId}/kelengkapan")->with('error', self::PESAN_BELUM_SELESAI);
        }

        $beritaAcara = $this->model->findByUndangan($undanganId);
        if (! $beritaAcara) {
            return redirect()->to("/undangan/{$undanganId}/kelengkapan")->with('error', 'Berita acara belum dibuat.');
        }

        return view('Kelengkapan/cetak_berita_acara', [
            'undangan'    => $undangan,
            'beritaAcara' => $beritaAcara,
            'hadir'       => (new DaftarHadirModel())->findByUndangan($undanganId),
            'pencetak'    => session()->get('user')['nama'] ?? '',
        ]);
    }
}
