<?php

namespace App\Models;

use CodeIgniter\Model;

class RiwayatStatusModel extends Model
{
    protected $table = 'riwayat_status';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'servis_id',
        'status',
        'user_id',
        'user_nama_snapshot',
    ];

    public function forService(int $serviceId): array
    {
        return $this->db->query(
            'SELECT r.*, COALESCE(r.user_nama_snapshot, u.nama) AS nama
            FROM riwayat_status r LEFT JOIN users u ON u.id=r.user_id
            WHERE r.servis_id=? ORDER BY r.created_at, r.id',
            [$serviceId]
        )->getResultArray();
    }

    public function addEntry(int $serviceId, string $status, int $userId): bool
    {
        return (bool) $this->insert([
            'servis_id' => $serviceId,
            'status' => $status,
            'user_id' => $userId,
        ], false);
    }

    public function serviceTimestampsBetween(string $start, string $end): array
    {
        return $this->db->query(
            "SELECT r.servis_id, r.status, r.created_at FROM riwayat_status r
            JOIN servis s ON s.id=r.servis_id
            WHERE r.status IN ('Assigned','Ready for Pickup') AND s.created_at>=? AND s.created_at<?
            ORDER BY r.id",
            [$start, $end]
        )->getResultArray();
    }
}
