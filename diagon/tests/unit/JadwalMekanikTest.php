<?php

namespace App\Libraries;

use CodeIgniter\Test\CIUnitTestCase;

final class JadwalMekanikTest extends CIUnitTestCase
{
    public function testJadwalMekanikDibentukDinamisDariDatabase(): void
    {
        $db = \Config\Database::connect('default');
        $jadwal = (new Bengkel($db))->jadwalMekanik(date('Y-m-d'));
        $mekanikAktif = (int) $db->query(
            "SELECT COUNT(*) AS n FROM users WHERE role='mekanik' AND is_active=1"
        )->getRowArray()['n'];

        $this->assertCount($mekanikAktif, $jadwal);
        foreach ($jadwal as $mekanik) {
            $this->assertCount(4, $mekanik['sesi']);
            $this->assertContains($mekanik['nama'], array_column(
                $db->query("SELECT nama FROM users WHERE role='mekanik' AND is_active=1")->getResultArray(),
                'nama'
            ));
            foreach ($mekanik['sesi'] as $sesi) {
                $this->assertContains($sesi['status'], ['Tersedia', 'Terjadwal', 'Sedang Servis']);
            }
        }
    }
}
