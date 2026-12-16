<?php

namespace App\Models;

use CodeIgniter\Model;

class ServisModel extends Model
{
    protected $table = 'servis';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'no_wo',
        'pelanggan_id',
        'pelanggan_nama_snapshot',
        'nama_walkin',
        'no_hp_walkin',
        'kendaraan_id',
        'mekanik_id',
        'mekanik_nama_snapshot',
        'jenis_kedatangan',
        'prioritas',
        'keluhan',
        'tgl_booking',
        'slot_id',
        'status',
        'alasan_penolakan',
        'diagnosis',
        'estimasi_final',
        'catatan_revisi',
    ];

    public function activeForAdmin(): array
    {
        return $this->serviceRows(
            "s.status NOT IN ('Completed','Cancelled')",
            [],
            "(s.prioritas='Urgent') DESC, s.id"
        );
    }

    public function waitingForAdmin(): array
    {
        return $this->serviceRows("s.status='Waiting'", [], 's.created_at DESC, s.id DESC');
    }

    public function forMechanic(int $userId): array
    {
        return $this->serviceRows('s.mekanik_id=?', [$userId]);
    }

    public function forCustomer(int $userId): array
    {
        return $this->serviceRows('s.pelanggan_id=?', [$userId]);
    }

    public function historyFor(string $role, int $userId): array
    {
        $column = $role === 'mekanik' ? 's.mekanik_id' : 's.pelanggan_id';

        return $this->serviceRows(
            "$column=? AND s.status IN ('Completed','Cancelled')",
            [$userId]
        );
    }

    public function queue(bool $activeOnly, string $search): array
    {
        $where = $activeOnly ? "s.status NOT IN ('Completed','Cancelled')" : '1=1';
        $parameters = [];
        if ($search !== '') {
            $where .= " AND (s.no_wo LIKE ? OR REPLACE(k.plat_nomor,' ','') LIKE ?)";
            $parameters = ["%$search%", '%' . str_replace(' ', '', $search) . '%'];
        }

        return $this->serviceRows(
            $where,
            $parameters,
            "(s.status IN ('Completed','Cancelled')), (s.prioritas='Urgent') DESC, s.id"
        );
    }

    public function readyForPickup(): array
    {
        return $this->serviceRows("s.status='Ready for Pickup'");
    }

    public function findDetailed(int $id): ?array
    {
        return $this->serviceRows('s.id=?', [$id])[0] ?? null;
    }

    public function findForUpdate(int $id): ?array
    {
        return $this->db->query(
            'SELECT * FROM servis WHERE id=? FOR UPDATE',
            [$id]
        )->getRowArray() ?: null;
    }

    public function createOnlineBooking(array $data): int
    {
        return (int) $this->insert($data);
    }

    public function createWalkIn(array $data): int
    {
        return (int) $this->insert($data);
    }

    public function scheduleForDate(string $date): array
    {
        return $this->db->query(
            "SELECT s.id,s.no_wo,s.mekanik_id,s.pelanggan_id,s.nama_walkin,
                COALESCE(s.pelanggan_nama_snapshot,u.nama,s.nama_walkin,'-') AS pelanggan,
                s.kendaraan_id,s.jenis_kedatangan,s.tgl_booking,s.slot_id,s.status,
                CONCAT(k.merek_model,' · ',k.plat_nomor) AS kendaraan,k.plat_nomor
            FROM servis s
            JOIN kendaraan k ON k.id=s.kendaraan_id
            LEFT JOIN users u ON u.id=s.pelanggan_id
            WHERE s.mekanik_id IS NOT NULL
                AND s.status NOT IN ('Cancelled','Completed','Ready for Pickup')
                AND s.tgl_booking=?",
            [$date]
        )->getResultArray();
    }

    public function conflictingAssignment(int $serviceId, int $mechanicId, string $date, int $slotId): ?array
    {
        return $this->db->query(
            "SELECT s.id,s.no_wo FROM servis s
            WHERE s.id<>? AND s.mekanik_id=? AND s.tgl_booking=? AND s.slot_id=?
                AND s.status NOT IN ('Cancelled','Completed','Ready for Pickup')
            LIMIT 1",
            [$serviceId, $mechanicId, $date, $slotId]
        )->getRowArray() ?: null;
    }

    public function assign(int $id, int $mechanicId, string $priority, ?string $date, ?int $slotId): bool
    {
        return $this->update($id, [
            'mekanik_id' => $mechanicId,
            'prioritas' => $priority,
            'tgl_booking' => $date,
            'slot_id' => $slotId,
        ]);
    }

    public function cancel(int $id, string $reason): bool
    {
        return $this->update($id, ['status' => 'Cancelled', 'alasan_penolakan' => $reason]);
    }

    public function setDiagnosis(int $id, string $diagnosis): bool
    {
        return $this->update($id, ['diagnosis' => $diagnosis]);
    }

    public function setFinalized(int $id): bool
    {
        return $this->update($id, ['estimasi_final' => 1]);
    }

    public function setRevisionNote(int $id, ?string $note): bool
    {
        return $this->update($id, ['catatan_revisi' => $note]);
    }

    public function setActiveRevisionNote(int $id, string $note): bool
    {
        return $this->setRevisionNote($id, $note);
    }

    public function waitingForParts(): array
    {
        return $this->select('id, no_wo, mekanik_id')
            ->where('status', 'Waiting for Parts')
            ->orderBy("(prioritas='Urgent')", 'DESC', false)
            ->orderBy('created_at')
            ->findAll();
    }

    public function createdBetween(string $start, string $end): array
    {
        return $this->serviceRows('s.created_at>=? AND s.created_at<?', [$start, $end]);
    }

    public function bookingSummaryBetween(string $start, string $end): ?array
    {
        return $this->db->query(
            "SELECT COUNT(*) AS servis,
                SUM(CASE WHEN jenis_kedatangan='Online' THEN 1 ELSE 0 END) AS booking,
                SUM(CASE WHEN jenis_kedatangan='Online' AND status='Waiting' THEN 1 ELSE 0 END) AS menunggu,
                SUM(CASE WHEN jenis_kedatangan='Online' AND status NOT IN ('Waiting','Cancelled') THEN 1 ELSE 0 END) AS disetujui,
                SUM(CASE WHEN jenis_kedatangan='Online' AND status='Completed' THEN 1 ELSE 0 END) AS selesai,
                SUM(CASE WHEN jenis_kedatangan='Online' AND status='Cancelled' THEN 1 ELSE 0 END) AS dibatalkan,
                COUNT(DISTINCT pelanggan_id) AS pelanggan
            FROM servis WHERE created_at>=? AND created_at<?",
            [$start, $end]
        )->getRowArray() ?: null;
    }

    public function onlineBookingsBetween(string $start, string $end): array
    {
        return $this->db->query(
            "SELECT s.id,s.created_at AS dibuat,s.tgl_booking AS tanggal_booking,
                COALESCE(s.pelanggan_nama_snapshot,u.nama,s.nama_walkin,'-') AS pelanggan,
                CONCAT(k.merek_model,' · ',k.plat_nomor) AS kendaraan,k.plat_nomor,s.keluhan,
                sj.jam,COALESCE(s.mekanik_nama_snapshot,m.nama,'-') AS mekanik,s.status
            FROM servis s
            JOIN kendaraan k ON k.id=s.kendaraan_id
            LEFT JOIN users u ON u.id=s.pelanggan_id
            LEFT JOIN users m ON m.id=s.mekanik_id
            LEFT JOIN slot_jam sj ON sj.id=s.slot_id
            WHERE s.jenis_kedatangan='Online' AND s.created_at>=? AND s.created_at<?
            ORDER BY s.created_at,s.id",
            [$start, $end]
        )->getResultArray();
    }

    public function activeCountForSlot(string $date, int $slotId): int
    {
        return $this->where('tgl_booking', $date)
            ->where('slot_id', $slotId)
            ->where('status <>', 'Cancelled')
            ->countAllResults();
    }

    private function serviceRows(string $where, array $parameters = [], string $order = 's.id DESC'): array
    {
        $sql = "SELECT s.*, k.plat_nomor, k.merek_model,
            COALESCE(s.pelanggan_nama_snapshot, u.nama, s.nama_walkin) AS pelanggan,
            COALESCE(s.mekanik_nama_snapshot, m.nama) AS mekanik, sj.jam
            FROM servis s JOIN kendaraan k ON k.id=s.kendaraan_id
            LEFT JOIN users u ON u.id=s.pelanggan_id
            LEFT JOIN users m ON m.id=s.mekanik_id
            LEFT JOIN slot_jam sj ON sj.id=s.slot_id
            WHERE $where ORDER BY $order";

        return $this->db->query($sql, $parameters)->getResultArray();
    }
}
