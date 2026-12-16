<?php

namespace App\Models;

use CodeIgniter\Model;

class JasaModel extends Model
{
    protected $table = 'jasa';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'nama',
        'harga',
        'is_active',
    ];

    public function activeByName(): array
    {
        return $this->where('is_active', 1)
            ->orderBy('nama')
            ->findAll();
    }

    public function allByName(): array
    {
        return $this->orderBy('nama')->findAll();
    }

    public function exists(int $id): bool
    {
        return $this->where('id', $id)->countAllResults() > 0;
    }

    public function nameExistsExcept(string $name, int $id): bool
    {
        return $this->where('nama', $name)
            ->where('id <>', $id)
            ->countAllResults() > 0;
    }

    public function saveMaster(?int $id, string $name, $price): bool
    {
        $data = ['nama' => $name, 'harga' => $price];

        return $id ? $this->update($id, $data) : (bool) $this->insert($data, false);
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

    public function setActive(int $id, bool $active): bool
    {
        return $this->update($id, ['is_active' => $active ? 1 : 0]);
    }

    public function deleteWithSnapshot(int $id): bool
    {
        $service = $this->find($id);
        $this->db->table('rekomendasi_servis')
            ->where('jasa_id', $id)
            ->where('jasa_nama_snapshot', null)
            ->update(['jasa_nama_snapshot' => $service['nama']]);

        return $this->delete($id);
    }
}
