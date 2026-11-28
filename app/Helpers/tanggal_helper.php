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
