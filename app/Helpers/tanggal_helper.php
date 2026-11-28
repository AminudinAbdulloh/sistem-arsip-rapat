<?php

if (! function_exists('hari_indonesia')) {
    /**
     * Nama hari dalam bahasa Indonesia dari sebuah tanggal/waktu.
     * Contoh: hari_indonesia('2026-11-30 09:00:00') → 'Senin'.
     */
    function hari_indonesia(?string $tanggal): string
    {
        if ($tanggal === null || $tanggal === '' || ($ts = strtotime($tanggal)) === false) {
            return '';
        }

        $hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

        return $hari[(int) date('w', $ts)];
    }
}

if (! function_exists('rapat_selesai')) {
    /**
     * Rapat dianggap selesai begitu tanggal & jam rapat sudah lewat
     * (zona waktu mengikuti Config\App::$appTimezone).
     */
    function rapat_selesai(?string $waktu): bool
    {
        if ($waktu === null || $waktu === '' || ($ts = strtotime($waktu)) === false) {
            return false;
        }

        return $ts <= time();
    }
}
