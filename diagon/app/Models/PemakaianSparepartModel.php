<?php

namespace App\Models;

use CodeIgniter\Model;

class PemakaianSparepartModel extends Model
{
    protected $table = 'pemakaian_sparepart';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'servis_id',
        'rekomendasi_id',
        'sparepart_id',
        'jumlah',
        'harga_satuan',
        'dicatat_oleh',
        'dicatat_oleh_nama_snapshot',
        'sparepart_kode_snapshot',
        'sparepart_nama_snapshot',
    ];

    public function forService(int $serviceId): array
    {
        return $this->db->query(
            'SELECT p.*, COALESCE(p.sparepart_nama_snapshot, sp.nama) AS nama
            FROM pemakaian_sparepart p LEFT JOIN sparepart sp ON sp.id=p.sparepart_id
            WHERE p.servis_id=? ORDER BY p.id',
            [$serviceId]
        )->getResultArray();
    }

    public function record(int $serviceId, int $recommendationId, int $partId, int $quantity, $unitPrice, int $userId): int
    {
        return (int) $this->insert([
            'servis_id' => $serviceId,
            'rekomendasi_id' => $recommendationId,
            'sparepart_id' => $partId,
            'jumlah' => $quantity,
            'harga_satuan' => $unitPrice,
            'dicatat_oleh' => $userId,
        ]);
    }
}
