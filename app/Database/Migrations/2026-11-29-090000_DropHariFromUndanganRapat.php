<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Kolom `hari` dihapus: hari kini diturunkan dari `waktu` lewat helper hari_indonesia().
 */
class DropHariFromUndanganRapat extends Migration
{
    public function up()
    {
        if ($this->db->fieldExists('hari', 'undangan_rapat')) {
            $this->forge->dropColumn('undangan_rapat', 'hari');
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('hari', 'undangan_rapat')) {
            return;
        }

        $this->forge->addColumn('undangan_rapat', [
            'hari' => [
                'type'  => "ENUM('Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu')",
                'null'  => true,
                'after' => 'id',
            ],
        ]);

        // Isi kembali dari kolom waktu (DAYOFWEEK: 1 = Minggu ... 7 = Sabtu).
        $table = $this->db->prefixTable('undangan_rapat');
        $this->db->query("UPDATE {$table} SET hari = ELT(DAYOFWEEK(waktu), 'Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu')");
    }
}
