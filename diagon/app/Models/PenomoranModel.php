<?php

namespace App\Models;

use CodeIgniter\Model;

class PenomoranModel extends Model
{
    protected $table = 'penomoran';
    protected $primaryKey = 'jenis';
    protected $returnType = 'array';
    protected $allowedFields = ['jenis', 'tahun', 'terakhir'];

    public function nextNumber(string $type, int $year): int
    {
        if ($this->db->DBDriver === 'SQLite3') {
            $this->db->query(
                'INSERT INTO penomoran (jenis, tahun, terakhir) VALUES (?,?,1)
                ON CONFLICT(jenis, tahun) DO UPDATE SET terakhir=terakhir+1',
                [$type, $year]
            );

            return (int) $this->db->query(
                'SELECT terakhir AS n FROM penomoran WHERE jenis=? AND tahun=?',
                [$type, $year]
            )->getRowArray()['n'];
        }

        $this->db->query(
            'INSERT INTO penomoran (jenis, tahun, terakhir)
            VALUES (?,?,LAST_INSERT_ID(1))
            ON DUPLICATE KEY UPDATE terakhir = LAST_INSERT_ID(terakhir + 1)',
            [$type, $year]
        );

        return (int) $this->db->query('SELECT LAST_INSERT_ID() AS n')->getRowArray()['n'];
    }
}
