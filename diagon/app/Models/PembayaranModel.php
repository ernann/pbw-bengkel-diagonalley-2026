<?php

namespace App\Models;

use CodeIgniter\Model;

class PembayaranModel extends Model
{
    protected $table = 'pembayaran';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'invoice_id',
        'metode',
        'rekening_bank_id',
        'nominal',
        'dikonfirmasi_oleh',
        'dikonfirmasi_oleh_nama_snapshot',
        'dibayar_at',
        'status_verifikasi',
        'bukti_file',
        'alasan_penolakan',
        'diajukan_at',
        'diverifikasi_at',
        'diverifikasi_oleh',
        'diverifikasi_oleh_nama_snapshot',
        'dibatalkan_at',
        'dibatalkan_oleh',
        'dibatalkan_oleh_nama_snapshot',
        'alasan_batal',
    ];

    public function pendingForAdmin(): array
    {
        return $this->db->query(
            "SELECT p.*, s.id AS servis_id, s.no_wo,
                COALESCE(s.pelanggan_nama_snapshot, u.nama, s.nama_walkin) AS pelanggan
            FROM pembayaran p JOIN invoice i ON i.id=p.invoice_id
            JOIN servis s ON s.id=i.servis_id
            LEFT JOIN users u ON u.id=s.pelanggan_id
            WHERE p.status_verifikasi='Menunggu Verifikasi' AND p.dibatalkan_at IS NULL
            ORDER BY p.diajukan_at, p.id"
        )->getResultArray();
    }

    public function recentWithReceipt(int $limit = 50): array
    {
        return $this->db->query(
            'SELECT p.*, s.id AS servis_id, s.no_wo, k.no_struk
            FROM pembayaran p JOIN invoice i ON i.id=p.invoice_id
            JOIN servis s ON s.id=i.servis_id
            LEFT JOIN struk k ON k.invoice_id=i.id
            ORDER BY p.id DESC LIMIT ' . (int) $limit
        )->getResultArray();
    }

    public function paymentDetailsBetween(string $start, string $end): array
    {
        return $this->db->query(
            "SELECT p.*, k.no_struk, COALESCE(s.pelanggan_nama_snapshot, u.nama, s.nama_walkin) AS pelanggan
            FROM pembayaran p JOIN invoice i ON i.id=p.invoice_id
            JOIN servis s ON s.id=i.servis_id
            LEFT JOIN users u ON u.id=s.pelanggan_id
            LEFT JOIN struk k ON k.invoice_id=i.id
            WHERE p.status_verifikasi='Dikonfirmasi' AND p.dibatalkan_at IS NULL
                AND p.dibayar_at>=? AND p.dibayar_at<? ORDER BY p.dibayar_at",
            [$start, $end]
        )->getResultArray();
    }

    public function fileForServicePayment(int $paymentId, ?int $customerId): ?array
    {
        $sql = 'SELECT p.bukti_file FROM pembayaran p
            JOIN invoice i ON i.id=p.invoice_id
            JOIN servis s ON s.id=i.servis_id WHERE p.id=?';
        $parameters = [$paymentId];
        if ($customerId !== null) {
            $sql .= ' AND s.pelanggan_id=?';
            $parameters[] = $customerId;
        }

        return $this->db->query($sql, $parameters)->getRowArray() ?: null;
    }

    public function forInvoice(int $invoiceId): array
    {
        return $this->db->query(
            'SELECT p.*, r.nama_bank AS rekening_nama_bank,
                r.nomor_rekening AS rekening_nomor, r.nama_pemilik AS rekening_pemilik
            FROM pembayaran p LEFT JOIN rekening_bank r ON r.id=p.rekening_bank_id
            WHERE p.invoice_id=? ORDER BY p.id',
            [$invoiceId]
        )->getResultArray();
    }

    public function hasPendingForInvoice(int $invoiceId, bool $excludeCancelled = false): bool
    {
        $builder = $this->where('invoice_id', $invoiceId)
            ->where('status_verifikasi', 'Menunggu Verifikasi');
        if ($excludeCancelled) {
            $builder->where('dibatalkan_at', null);
        }

        return $builder->countAllResults() > 0;
    }

    public function findForUpdate(int $paymentId, int $invoiceId): ?array
    {
        return $this->db->query(
            'SELECT * FROM pembayaran WHERE id=? AND invoice_id=? FOR UPDATE',
            [$paymentId, $invoiceId]
        )->getRowArray() ?: null;
    }

    public function createPending(int $invoiceId, string $method, ?int $bankId, float $amount, string $proof): int
    {
        return (int) $this->insert([
            'invoice_id' => $invoiceId,
            'metode' => $method,
            'rekening_bank_id' => $bankId,
            'nominal' => $amount,
            'status_verifikasi' => 'Menunggu Verifikasi',
            'bukti_file' => $proof,
        ]);
    }

    public function confirm(int $id, int $userId): void
    {
        $this->db->query(
            "UPDATE pembayaran SET status_verifikasi='Dikonfirmasi',
                dikonfirmasi_oleh=?, diverifikasi_oleh=?, diverifikasi_at=CURRENT_TIMESTAMP,
                dibayar_at=CURRENT_TIMESTAMP WHERE id=?",
            [$userId, $userId, $id]
        );
    }

    public function reject(int $id, int $userId, string $reason): void
    {
        $this->db->query(
            "UPDATE pembayaran SET status_verifikasi='Ditolak', alasan_penolakan=?,
                diverifikasi_oleh=?, diverifikasi_at=CURRENT_TIMESTAMP WHERE id=?",
            [$reason, $userId, $id]
        );
    }

    public function createConfirmed(int $invoiceId, string $method, float $amount, int $userId): int
    {
        return (int) $this->insert([
            'invoice_id' => $invoiceId,
            'metode' => $method,
            'nominal' => $amount,
            'dikonfirmasi_oleh' => $userId,
        ]);
    }

    public function isConfirmedAndActive(int $paymentId, int $invoiceId): bool
    {
        return $this->where('id', $paymentId)
            ->where('invoice_id', $invoiceId)
            ->where('status_verifikasi', 'Dikonfirmasi')
            ->where('dibatalkan_at', null)
            ->countAllResults() > 0;
    }

    public function cancel(int $paymentId, int $userId, string $reason): void
    {
        $this->db->query(
            'UPDATE pembayaran SET dibatalkan_at=CURRENT_TIMESTAMP, dibatalkan_oleh=?,
                alasan_batal=? WHERE id=?',
            [$userId, $reason, $paymentId]
        );
    }

    public function incomeSummaryBetween(string $start, string $end): ?array
    {
        return $this->db->query(
            "SELECT COALESCE(SUM(p.nominal),0) AS total, COUNT(DISTINCT p.invoice_id) AS transaksi
            FROM pembayaran p
            WHERE p.status_verifikasi='Dikonfirmasi' AND p.dibatalkan_at IS NULL
                AND p.dibayar_at>=? AND p.dibayar_at<?",
            [$start, $end]
        )->getRowArray() ?: null;
    }

    public function reportRowsBetween(string $start, string $end): array
    {
        return $this->db->query(
            "SELECT p.id,p.invoice_id,p.dibayar_at,p.metode,p.nominal,
                CASE WHEN p.dibatalkan_at IS NOT NULL THEN 'Dibatalkan' ELSE p.status_verifikasi END AS status
            FROM pembayaran p
            WHERE p.dibayar_at>=? AND p.dibayar_at<?
            ORDER BY p.dibayar_at,p.id",
            [$start, $end]
        )->getResultArray();
    }

    public function incomeByPeriod(string $period, string $start, string $end): array
    {
        $expression = match ($period) {
            'hour' => "DATE_FORMAT(dibayar_at,'%H')",
            'month' => "DATE_FORMAT(dibayar_at,'%Y-%m')",
            default => 'DATE(dibayar_at)',
        };

        return $this->db->query(
            "SELECT $expression AS periode, SUM(nominal) AS pendapatan
            FROM pembayaran
            WHERE status_verifikasi='Dikonfirmasi' AND dibatalkan_at IS NULL
                AND dibayar_at>=? AND dibayar_at<?
            GROUP BY periode ORDER BY periode",
            [$start, $end]
        )->getResultArray();
    }
}
