<?php

namespace App\Models;

use CodeIgniter\Model;

class KonfigurasiPembayaranModel extends Model
{
    protected $table = 'konfigurasi_pembayaran';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'qris_file',
        'nama_bank',
        'nomor_rekening',
        'nama_pemilik',
    ];

    public function getConfiguration(): array
    {
        return $this->find(1) ?? [];
    }

    public function updateQris(?string $file): bool
    {
        return $this->update(1, ['qris_file' => $file]);
    }
}
