<?php

namespace App\Models;

use CodeIgniter\Model;

class QcServisModel extends Model
{
    protected $table = 'qc_servis';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'servis_id',
        'pemeriksa_id',
        'pemeriksa_nama_snapshot',
        'jenis',
        'checklist',
        'hasil',
        'catatan',
    ];

    public function forService(int $serviceId): array
    {
        return $this->db->query(
            'SELECT q.*, COALESCE(q.pemeriksa_nama_snapshot, u.nama) AS nama
            FROM qc_servis q LEFT JOIN users u ON u.id=q.pemeriksa_id
            WHERE q.servis_id=? ORDER BY q.id',
            [$serviceId]
        )->getResultArray();
    }

    public function recordMechanic(int $serviceId, int $userId, string $checklist, string $result, ?string $note): int
    {
        return (int) $this->insert([
            'servis_id' => $serviceId,
            'pemeriksa_id' => $userId,
            'jenis' => 'Mekanik',
            'checklist' => $checklist,
            'hasil' => $result,
            'catatan' => $note,
        ]);
    }

    public function recordAdmin(int $serviceId, int $userId, string $result, ?string $note): int
    {
        return (int) $this->insert([
            'servis_id' => $serviceId,
            'pemeriksa_id' => $userId,
            'jenis' => 'Admin',
            'hasil' => $result,
            'catatan' => $note,
        ]);
    }
}
