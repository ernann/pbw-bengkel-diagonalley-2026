<?php

namespace App\Models;

use CodeIgniter\Model;

class NotificationModel extends Model
{
    protected $table = 'notifikasi';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'user_id',
        'user_nama_snapshot',
        'servis_id',
        'judul',
        'pesan',
        'is_read',
    ];

    public function unreadCountForUser(int $userId): int
    {
        return (int) $this->builder()
            ->where('user_id', $userId)
            ->where('is_read', 0)
            ->countAllResults();
    }

    public function findForUser(int $notificationId, int $userId): ?array
    {
        return $this->builder()
            ->where('id', $notificationId)
            ->where('user_id', $userId)
            ->get()
            ->getRowArray() ?: null;
    }

    public function allForUserWithService(int $userId): array
    {
        return $this->db->query(
            'SELECT n.*, s.no_wo FROM notifikasi n
            LEFT JOIN servis s ON s.id=n.servis_id
            WHERE n.user_id=? ORDER BY n.id DESC LIMIT 60',
            [$userId]
        )->getResultArray();
    }

    public function markAsReadForUser(int $notificationId, int $userId): bool
    {
        return $this->builder()
            ->where('id', $notificationId)
            ->where('user_id', $userId)
            ->update(['is_read' => 1]);
    }

    public function createNotification(int $userId, ?int $serviceId, string $title, string $message): bool
    {
        return (bool) $this->insert([
            'user_id' => $userId,
            'servis_id' => $serviceId,
            'judul' => $title,
            'pesan' => $message,
        ], false);
    }
}
