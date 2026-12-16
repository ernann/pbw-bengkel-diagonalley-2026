<?php

namespace App\Models;

use CodeIgniter\Model;

class InvoiceModel extends Model
{
    protected $table = 'invoice';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'servis_id',
        'total',
        'total_dibayar',
        'status_bayar',
        'metode_dipilih',
        'dibuat_oleh',
        'dibuat_oleh_nama_snapshot',
    ];

    public function totalsByService(): array
    {
        return $this->select('servis_id, total, total_dibayar, status_bayar')
            ->findAll();
    }

    public function totalsByServiceForReport(): array
    {
        return $this->select('servis_id, total')
            ->findAll();
    }

    public function paidByService(): array
    {
        return $this->select('servis_id, total_dibayar')
            ->findAll();
    }

    public function detailsForService(int $serviceId): ?array
    {
        return $this->db->query(
            'SELECT i.*, k.no_struk, k.terbit_at
            FROM invoice i LEFT JOIN struk k ON k.invoice_id=i.id
            WHERE i.servis_id=?',
            [$serviceId]
        )->getRowArray() ?: null;
    }

    public function findForUpdate(int $serviceId, bool $unpaidOnly = false): ?array
    {
        $sql = 'SELECT * FROM invoice WHERE servis_id=?';
        if ($unpaidOnly) {
            $sql .= " AND status_bayar<>'Paid'";
        }
        $sql .= ' FOR UPDATE';

        return $this->db->query($sql, [$serviceId])->getRowArray() ?: null;
    }

    public function existsForService(int $serviceId): bool
    {
        return $this->where('servis_id', $serviceId)->countAllResults() > 0;
    }

    public function createForService(int $serviceId, float $total, string $paymentStatus, int $userId): int
    {
        return (int) $this->insert([
            'servis_id' => $serviceId,
            'total' => $total,
            'status_bayar' => $paymentStatus,
            'dibuat_oleh' => $userId,
        ]);
    }

    public function setPaymentMethod(int $invoiceId, string $method): bool
    {
        return $this->update($invoiceId, ['metode_dipilih' => $method]);
    }

    public function unpaidSummary(): ?array
    {
        return $this->db->query(
            "SELECT COUNT(*) AS n, COALESCE(SUM(total-total_dibayar),0) AS jml
            FROM invoice WHERE status_bayar<>'Paid'"
        )->getRowArray() ?: null;
    }

    public function transactionsBetween(string $start, string $end): array
    {
        return $this->db->query(
            "SELECT i.id, i.created_at AS tanggal, COALESCE(s.pelanggan_nama_snapshot,u.nama,s.nama_walkin) AS pelanggan,
                CONCAT(k.merek_model,' · ',k.plat_nomor) AS kendaraan, k.plat_nomor,
                COALESCE(s.mekanik_nama_snapshot,m.nama,'-') AS mekanik, i.total AS total_tagihan,
                i.total_dibayar AS total_dibayar, i.status_bayar,
                COALESCE(mp.metode,'-') AS metode
            FROM invoice i
            JOIN servis s ON s.id=i.servis_id
            JOIN kendaraan k ON k.id=s.kendaraan_id
            LEFT JOIN users u ON u.id=s.pelanggan_id
            LEFT JOIN users m ON m.id=s.mekanik_id
            LEFT JOIN (
                SELECT invoice_id,GROUP_CONCAT(DISTINCT metode ORDER BY metode SEPARATOR ', ') AS metode
                FROM pembayaran WHERE status_verifikasi='Dikonfirmasi' AND dibatalkan_at IS NULL
                GROUP BY invoice_id
            ) mp ON mp.invoice_id=i.id
            WHERE i.created_at>=? AND i.created_at<?
            ORDER BY i.created_at,i.id",
            [$start, $end]
        )->getResultArray();
    }
}
