<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table = 'users';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'nama',
        'username',
        'email',
        'no_hp',
        'password',
        'role',
        'is_active',
    ];

    public function activeCredentialsForUsername(string $username): ?array
    {
        return $this->builder()
            ->select('id, password')
            ->where('username', $username)
            ->where('is_active', 1)
            ->get()
            ->getRowArray() ?: null;
    }

    public function activeProfile(int $id): ?array
    {
        return $this->builder()
            ->select('id, nama, username, role')
            ->where('id', $id)
            ->where('is_active', 1)
            ->get()
            ->getRowArray() ?: null;
    }

    public function mechanicsWithActiveWorkload(): array
    {
        return $this->db->query(
            "SELECT u.id, u.nama, (SELECT COUNT(*) FROM servis s WHERE s.mekanik_id=u.id
                AND s.status IN ('Assigned','Inspection','Estimation','In Progress','Waiting for Parts')) AS aktif
            FROM users u WHERE u.role='mekanik' AND u.is_active=1 ORDER BY u.nama"
        )->getResultArray();
    }

    public function activeMechanics(): array
    {
        return $this->select('id, nama')
            ->where('role', 'mekanik')
            ->where('is_active', 1)
            ->orderBy('nama')
            ->findAll();
    }

    public function activeAdminIds(): array
    {
        return $this->select('id')
            ->where('role', 'admin')
            ->where('is_active', 1)
            ->findAll();
    }

    public function countActiveMechanics(): int
    {
        return $this->where('role', 'mekanik')
            ->where('is_active', 1)
            ->countAllResults();
    }

    public function isActiveMechanic(int $id): bool
    {
        return $this->where('id', $id)
            ->where('role', 'mekanik')
            ->where('is_active', 1)
            ->countAllResults() > 0;
    }

    public function allForMaster(): array
    {
        return $this->select('id, nama, username, email, no_hp, role, is_active')
            ->orderBy('role')
            ->orderBy('nama')
            ->findAll();
    }

    public function customersForMaster(): array
    {
        return $this->select('id, nama')
            ->where('role', 'pelanggan')
            ->orderBy('nama')
            ->findAll();
    }

    public function usernameOrEmailExists(string $username, string $email): bool
    {
        return $this->builder()
            ->groupStart()
                ->where('username', $username)
                ->orWhere('email', $email)
            ->groupEnd()
            ->countAllResults() > 0;
    }

    public function createAccount(array $data): bool
    {
        return $this->insert($data, false);
    }

    public function customerExists(int $id): bool
    {
        return $this->where('id', $id)
            ->where('role', 'pelanggan')
            ->countAllResults() > 0;
    }

    public function identityExistsExcept(string $username, string $email, int $id): bool
    {
        return $this->groupStart()
            ->where('username', $username)
            ->orWhere('email', $email)
            ->groupEnd()
            ->where('id <>', $id)
            ->countAllResults() > 0;
    }

    public function findStatus(int $id): ?array
    {
        return $this->select('id, is_active, role')->find($id);
    }

    public function countActiveAdminsExcept(int $id): int
    {
        return $this->where('role', 'admin')
            ->where('is_active', 1)
            ->where('id <>', $id)
            ->countAllResults();
    }

    public function updateAccount(int $id, array $data): bool
    {
        return $this->update($id, $data);
    }

    public function accountForDeletion(int $id): ?array
    {
        return $this->select('id, nama, role, is_active')->find($id);
    }

    public function deleteWithSnapshots(int $id, string $name): bool
    {
        $updates = [
            ['UPDATE kendaraan SET pemilik_nama_snapshot=COALESCE(pemilik_nama_snapshot, ?) WHERE user_id=?', [$name, $id]],
            ['UPDATE servis SET pelanggan_nama_snapshot=COALESCE(pelanggan_nama_snapshot, ?) WHERE pelanggan_id=?', [$name, $id]],
            ['UPDATE servis SET mekanik_nama_snapshot=COALESCE(mekanik_nama_snapshot, ?) WHERE mekanik_id=?', [$name, $id]],
            ['UPDATE rekomendasi_servis SET diputuskan_oleh_nama_snapshot=COALESCE(diputuskan_oleh_nama_snapshot, ?) WHERE diputuskan_oleh=?', [$name, $id]],
            ['UPDATE pemakaian_sparepart SET dicatat_oleh_nama_snapshot=COALESCE(dicatat_oleh_nama_snapshot, ?) WHERE dicatat_oleh=?', [$name, $id]],
            ['UPDATE stok_log SET pelaku_nama_snapshot=COALESCE(pelaku_nama_snapshot, ?) WHERE user_id=?', [$name, $id]],
            ['UPDATE qc_servis SET pemeriksa_nama_snapshot=COALESCE(pemeriksa_nama_snapshot, ?) WHERE pemeriksa_id=?', [$name, $id]],
            ['UPDATE invoice SET dibuat_oleh_nama_snapshot=COALESCE(dibuat_oleh_nama_snapshot, ?) WHERE dibuat_oleh=?', [$name, $id]],
            ['UPDATE pembayaran SET dikonfirmasi_oleh_nama_snapshot=COALESCE(dikonfirmasi_oleh_nama_snapshot, ?) WHERE dikonfirmasi_oleh=?', [$name, $id]],
            ['UPDATE pembayaran SET diverifikasi_oleh_nama_snapshot=COALESCE(diverifikasi_oleh_nama_snapshot, ?) WHERE diverifikasi_oleh=?', [$name, $id]],
            ['UPDATE pembayaran SET dibatalkan_oleh_nama_snapshot=COALESCE(dibatalkan_oleh_nama_snapshot, ?) WHERE dibatalkan_oleh=?', [$name, $id]],
            ['UPDATE riwayat_status SET user_nama_snapshot=COALESCE(user_nama_snapshot, ?) WHERE user_id=?', [$name, $id]],
            ['UPDATE notifikasi SET user_nama_snapshot=COALESCE(user_nama_snapshot, ?) WHERE user_id=?', [$name, $id]],
        ];
        foreach ($updates as [$sql, $parameters]) {
            $this->db->query($sql, $parameters);
        }

        return $this->delete($id);
    }
}
