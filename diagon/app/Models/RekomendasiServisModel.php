<?php

namespace App\Models;

use CodeIgniter\Model;

class RekomendasiServisModel extends Model
{
    protected $table = 'rekomendasi_servis';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'servis_id',
        'temuan',
        'tindakan',
        'urgensi',
        'sparepart_id',
        'sparepart_kode_snapshot',
        'sparepart_nama_snapshot',
        'jumlah',
        'jasa_id',
        'jasa_nama_snapshot',
        'harga_jasa',
        'harga_sparepart',
        'is_tambahan',
        'dikirim_at',
        'keputusan',
        'penjelasan_admin',
        'diputuskan_at',
        'diputuskan_oleh',
        'diputuskan_oleh_nama_snapshot',
        'sudah_dikerjakan',
    ];

    public function acceptedWorkBetween(string $start, string $end): array
    {
        return $this->db->query(
            "SELECT COALESCE(r.jasa_nama_snapshot, j.nama, r.tindakan) AS nama, COUNT(*) AS n
            FROM rekomendasi_servis r JOIN servis s ON s.id=r.servis_id
            LEFT JOIN jasa j ON j.id=r.jasa_id
            WHERE r.keputusan='Setuju' AND s.created_at>=? AND s.created_at<?
            GROUP BY COALESCE(r.jasa_nama_snapshot, j.nama, r.tindakan) ORDER BY n DESC",
            [$start, $end]
        )->getResultArray();
    }

    public function createRecommendation(array $data): int
    {
        return (int) $this->insert($data);
    }

    public function itemsForService(int $serviceId): array
    {
        return $this->db->query(
            'SELECT r.*, COALESCE(r.sparepart_nama_snapshot, sp.nama) AS sparepart, sp.harga_jual, sp.stok,
                COALESCE(r.jasa_nama_snapshot, j.nama) AS jasa
            FROM rekomendasi_servis r
            LEFT JOIN sparepart sp ON sp.id=r.sparepart_id
            LEFT JOIN jasa j ON j.id=r.jasa_id
            WHERE r.servis_id=? ORDER BY r.id',
            [$serviceId]
        )->getResultArray();
    }

    public function sendEstimate(int $id, array $data): void
    {
        $this->db->query(
            'UPDATE rekomendasi_servis SET
                jasa_id=?, jasa_nama_snapshot=?, harga_jasa=?,
                sparepart_id=?, sparepart_kode_snapshot=?, sparepart_nama_snapshot=?,
                jumlah=?, harga_sparepart=?, dikirim_at=CURRENT_TIMESTAMP
            WHERE id=?',
            [
                $data['jasa_id'],
                $data['jasa_nama_snapshot'],
                $data['harga_jasa'],
                $data['sparepart_id'],
                $data['sparepart_kode_snapshot'],
                $data['sparepart_nama_snapshot'],
                $data['jumlah'],
                $data['harga_sparepart'],
                $id,
            ]
        );
    }

    public function updateDecision(int $id, string $decision, int $userId): bool
    {
        $this->db->query(
            'UPDATE rekomendasi_servis
            SET keputusan=?, diputuskan_at=CURRENT_TIMESTAMP, diputuskan_oleh=?
            WHERE id=?',
            [$decision, $userId, $id]
        );

        return $this->db->affectedRows() > 0;
    }

    public function isAwaitingQuestionAnswer(int $itemId, int $serviceId): bool
    {
        return $this->where('id', $itemId)
            ->where('servis_id', $serviceId)
            ->where('keputusan', 'Tanya')
            ->countAllResults() > 0;
    }

    public function answerQuestion(int $itemId, string $explanation): bool
    {
        $this->db->query(
            'UPDATE rekomendasi_servis SET penjelasan_admin=?, keputusan=NULL, diputuskan_at=NULL WHERE id=?',
            [$explanation, $itemId]
        );

        return $this->db->affectedRows() > 0;
    }

    public function shortagesForService(int $serviceId): array
    {
        return $this->db->query(
            "SELECT sp.id, sp.nama, sp.stok, SUM(r.jumlah) AS butuh
            FROM rekomendasi_servis r JOIN sparepart sp ON sp.id=r.sparepart_id
            WHERE r.servis_id=? AND r.keputusan='Setuju' AND r.sudah_dikerjakan=0
            GROUP BY sp.id, sp.nama, sp.stok HAVING SUM(r.jumlah) > sp.stok",
            [$serviceId]
        )->getResultArray();
    }

    public function markDone(int $id): bool
    {
        return $this->update($id, ['sudah_dikerjakan' => 1]);
    }
}
