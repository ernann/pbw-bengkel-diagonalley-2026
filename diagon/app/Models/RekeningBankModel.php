<?php

namespace App\Models;

use CodeIgniter\Model;

class RekeningBankModel extends Model
{
    protected $table = 'rekening_bank';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'nama_bank',
        'nomor_rekening',
        'nama_pemilik',
        'is_active',
    ];

    public function activeAccounts(): array
    {
        return $this->where('is_active', 1)
            ->orderBy('nama_bank')
            ->orderBy('nomor_rekening')
            ->findAll();
    }

    public function allAccounts(): array
    {
        return $this->orderBy('nama_bank')
            ->orderBy('nomor_rekening')
            ->findAll();
    }

    public function findAccount(int $id): ?array
    {
        return $this->find($id);
    }

    public function accountExists(int $id): bool
    {
        return $this->where('id', $id)->countAllResults() > 0;
    }

    public function activeAccountExists(int $id): bool
    {
        return $this->where('id', $id)
            ->where('is_active', 1)
            ->countAllResults() > 0;
    }

    public function duplicateExists(string $bank, string $number, int $id): bool
    {
        return $this->where('nama_bank', $bank)
            ->where('nomor_rekening', $number)
            ->where('id <>', $id)
            ->countAllResults() > 0;
    }

    public function hasPaymentHistory(int $id): bool
    {
        return $this->db->table('pembayaran')
            ->where('rekening_bank_id', $id)
            ->countAllResults() > 0;
    }

    public function saveAccount(?int $id, array $data, bool $preserveDetails): bool
    {
        if ($id === null) {
            return (bool) $this->insert($data, false);
        }

        if ($preserveDetails) {
            return $this->update($id, ['is_active' => $data['is_active']]);
        }

        return $this->update($id, $data);
    }

    public function removeOrDeactivate(int $id, bool $hasHistory): bool
    {
        if ($hasHistory) {
            return $this->update($id, ['is_active' => 0]);
        }

        return $this->delete($id);
    }
}
