<?php // Butuh $waktu (waktu rapat). Status rapat diturunkan dari waktu (lihat rapat_selesai()). ?>
<?php if (rapat_selesai($waktu)): ?>
    <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">Selesai</span>
<?php else: ?>
    <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">Terjadwal</span>
<?php endif; ?>
