<?php

namespace App\Models;

use CodeIgniter\Model;

class StokLogModel extends Model
{
    protected $table = 'stok_log';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'sparepart_id',
        'sparepart_kode_snapshot',
        'sparepart_nama_snapshot',
        'jenis',
        'jumlah',
        'servis_id',
        'user_id',
        'pelaku_nama_snapshot',
    ];

    public function latestWithNames(int $limit = 20): array
    {
        return $this->db->query(
            'SELECT l.*, COALESCE(l.sparepart_nama_snapshot, sp.nama) AS sparepart, s.no_wo,
                COALESCE(l.pelaku_nama_snapshot, u.nama) AS oleh
            FROM stok_log l LEFT JOIN sparepart sp ON sp.id=l.sparepart_id
            LEFT JOIN servis s ON s.id=l.servis_id LEFT JOIN users u ON u.id=l.user_id
            ORDER BY l.created_at DESC, l.id DESC LIMIT ' . (int) $limit
        )->getResultArray();
    }

    public function betweenWithNames(string $start, string $end): array
    {
        return $this->db->query(
            'SELECT l.*, COALESCE(l.sparepart_nama_snapshot, sp.nama) AS sparepart, s.no_wo,
                COALESCE(l.pelaku_nama_snapshot, u.nama) AS oleh
            FROM stok_log l LEFT JOIN sparepart sp ON sp.id=l.sparepart_id
            LEFT JOIN servis s ON s.id=l.servis_id LEFT JOIN users u ON u.id=l.user_id
            WHERE l.created_at>=? AND l.created_at<? ORDER BY l.created_at DESC',
            [$start, $end]
        )->getResultArray();
    }

    public function stockSummaryBetween(string $start, string $end): array
    {
        return $this->db->query(
            "SELECT sp.nama, sp.stok, sp.stok_minimum,
                COALESCE(SUM(CASE WHEN l.jenis='Masuk' THEN l.jumlah END),0) AS masuk,
                COALESCE(SUM(CASE WHEN l.jenis='Keluar' THEN l.jumlah END),0) AS keluar
            FROM sparepart sp
            LEFT JOIN stok_log l ON l.sparepart_id=sp.id AND l.created_at>=? AND l.created_at<?
            GROUP BY sp.id, sp.nama, sp.stok, sp.stok_minimum ORDER BY sp.nama",
            [$start, $end]
        )->getResultArray();
    }

    public function recordIn(int $partId, int $quantity, int $userId): int
    {
        return (int) $this->insert([
            'sparepart_id' => $partId,
            'jenis' => 'Masuk',
            'jumlah' => $quantity,
            'user_id' => $userId,
        ]);
    }

    public function recordOut(int $partId, int $quantity, int $serviceId, int $userId): int
    {
        return (int) $this->insert([
            'sparepart_id' => $partId,
            'jenis' => 'Keluar',
            'jumlah' => $quantity,
            'servis_id' => $serviceId,
            'user_id' => $userId,
        ]);
    }
}
