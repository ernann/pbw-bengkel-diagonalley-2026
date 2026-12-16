<?php

namespace App\Models;

use CodeIgniter\Model;

class SparepartModel extends Model
{
    protected $table = 'sparepart';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'kode',
        'nama',
        'harga_jual',
        'stok_awal',
        'stok',
        'stok_minimum',
        'is_active',
    ];

    public function lowStockActive(): array
    {
        return $this->select('nama, stok')
            ->where('is_active', 1)
            ->where('stok <= stok_minimum', null, false)
            ->findAll();
    }

    public function activeCatalog(): array
    {
        return $this->where('is_active', 1)
            ->orderBy('nama')
            ->findAll();
    }

    public function allForMaster(): array
    {
        return $this->orderBy('kode')->findAll();
    }

    public function stockSummary(): array
    {
        return $this->db->query(
            'SELECT v.*, sp.is_active FROM v_stok_sparepart v
            JOIN sparepart sp ON sp.id=v.id ORDER BY v.kode'
        )->getResultArray();
    }

    public function exists(int $id): bool
    {
        return $this->where('id', $id)->countAllResults() > 0;
    }

    public function codeExistsExcept(string $code, int $id): bool
    {
        return $this->where('kode', $code)
            ->where('id <>', $id)
            ->countAllResults() > 0;
    }

    public function saveMaster(?int $id, string $code, string $name, $price, int $minimum, ?int $initialStock = null): bool
    {
        if ($id) {
            return $this->update($id, [
                'kode' => $code,
                'nama' => $name,
                'harga_jual' => $price,
                'stok_minimum' => $minimum,
            ]);
        }

        return (bool) $this->insert([
            'kode' => $code,
            'nama' => $name,
            'harga_jual' => $price,
            'stok_awal' => $initialStock,
            'stok' => $initialStock,
            'stok_minimum' => $minimum,
        ], false);
    }

    public function findStatus(int $id): ?array
    {
        return $this->select('id, is_active')->find($id);
    }

    public function findActive(int $id): ?array
    {
        return $this->where('id', $id)
            ->where('is_active', 1)
            ->first();
    }

    public function lockStock(int $id): ?array
    {
        return $this->db->query(
            'SELECT nama, stok FROM sparepart WHERE id=? FOR UPDATE',
            [$id]
        )->getRowArray() ?: null;
    }

    public function setActive(int $id, bool $active): bool
    {
        return $this->update($id, ['is_active' => $active ? 1 : 0]);
    }

    public function deleteWithSnapshots(int $id): bool
    {
        $part = $this->find($id);
        foreach (['rekomendasi_servis', 'pemakaian_sparepart', 'stok_log'] as $table) {
            $builder = $this->db->table($table)->where('sparepart_id', $id);
            $builder->where('sparepart_kode_snapshot', null)
                ->update(['sparepart_kode_snapshot' => $part['kode']]);
            $builder = $this->db->table($table)->where('sparepart_id', $id);
            $builder->where('sparepart_nama_snapshot', null)
                ->update(['sparepart_nama_snapshot' => $part['nama']]);
        }

        foreach (['rekomendasi_servis', 'pemakaian_sparepart', 'stok_log', 'invoice_item'] as $table) {
            $this->db->table($table)
                ->where('sparepart_id', $id)
                ->update(['sparepart_id' => null]);
        }

        return $this->delete($id);
    }
}
