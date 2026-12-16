<?php

namespace App\Models;

use CodeIgniter\Model;

class KendaraanModel extends Model
{
    protected $table = 'kendaraan';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'user_id',
        'pemilik_nama_snapshot',
        'plat_nomor',
        'merek_model',
    ];

    public function forUser(int $userId): array
    {
        return $this->where('user_id', $userId)
            ->orderBy('plat_nomor')
            ->findAll();
    }

    public function allWithOwner(): array
    {
        return $this->db->query(
            'SELECT k.*, COALESCE(k.pemilik_nama_snapshot, u.nama) AS nama_pelanggan
            FROM kendaraan k LEFT JOIN users u ON u.id=k.user_id ORDER BY k.plat_nomor'
        )->getResultArray();
    }

    public function findByPlate(string $plate): ?array
    {
        return $this->where('plat_nomor', $plate)->first();
    }

    public function findOwned(int $id, int $userId): ?array
    {
        return $this->where('id', $id)
            ->where('user_id', $userId)
            ->first();
    }

    public function findOwner(int $id): ?array
    {
        return $this->select('id, user_id')->find($id);
    }

    public function plateExistsExcept(string $plate, int $id): bool
    {
        return $this->where('plat_nomor', $plate)
            ->where('id <>', $id)
            ->countAllResults() > 0;
    }

    public function saveVehicle(?int $id, ?int $userId, string $plate, string $make): bool
    {
        $data = ['user_id' => $userId, 'plat_nomor' => $plate, 'merek_model' => $make];

        return $id ? $this->update($id, $data) : (bool) $this->insert($data, false);
    }

    public function findForOwner(int $id, ?int $userId): ?array
    {
        $builder = $this->select('id')->where('id', $id);
        if ($userId !== null) {
            $builder->where('user_id', $userId);
        }

        return $builder->first();
    }

    public function hasServiceHistory(int $id): bool
    {
        return $this->db->table('servis')
            ->where('kendaraan_id', $id)
            ->countAllResults() > 0;
    }

    public function deleteVehicle(int $id): bool
    {
        return $this->delete($id);
    }
}
