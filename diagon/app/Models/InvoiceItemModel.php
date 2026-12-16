<?php

namespace App\Models;

use CodeIgniter\Model;

class InvoiceItemModel extends Model
{
    protected $table = 'invoice_item';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'invoice_id',
        'tipe',
        'deskripsi',
        'sparepart_id',
        'jumlah',
        'harga_satuan',
    ];

    public function recapBetween(string $type, string $start, string $end): array
    {
        return $this->db->query(
            'SELECT ii.deskripsi AS nama, SUM(ii.jumlah) AS jumlah, SUM(ii.subtotal) AS nilai
            FROM invoice_item ii JOIN invoice i ON i.id=ii.invoice_id
            WHERE ii.tipe=? AND i.created_at>=? AND i.created_at<?
            GROUP BY ii.deskripsi ORDER BY ii.deskripsi',
            [$type, $start, $end]
        )->getResultArray();
    }

    public function forInvoice(int $invoiceId): array
    {
        return $this->where('invoice_id', $invoiceId)
            ->orderBy('id')
            ->findAll();
    }

    public function addItem(int $invoiceId, array $data): int
    {
        return (int) $this->insert([
            'invoice_id' => $invoiceId,
            'tipe' => $data[0],
            'deskripsi' => $data[1],
            'sparepart_id' => $data[2],
            'jumlah' => $data[3],
            'harga_satuan' => $data[4],
        ]);
    }
}
