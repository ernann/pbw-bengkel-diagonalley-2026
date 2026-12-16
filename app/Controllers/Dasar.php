<?php

namespace App\Controllers;

use App\Libraries\Bengkel;
use CodeIgniter\Controller;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/** Dasar semua controller: koneksi DB, sesi, hak akses, dan token CSRF. */
class Dasar extends Controller
{
    protected $db;
    protected ?array $user = null;
    protected Bengkel $bengkel;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        require_once APPPATH . 'Libraries/fungsi.php';
        date_default_timezone_set('Asia/Jakarta');
        $this->db = \Config\Database::connect();
        $this->db->query("SET time_zone = '+07:00'");
        $uid = session('uid');
        if ($uid) {
            // Dibaca ulang tiap permintaan agar akun yang dinonaktifkan langsung keluar.
            $this->user = $this->db->query('SELECT id, nama, username, role FROM users WHERE id=? AND is_active=1', [$uid])->getRowArray() ?: null;
        }
        if (! session('tok')) {
            session()->set('tok', bin2hex(random_bytes(16)));
        }
        $this->bengkel = new Bengkel($this->db, $this->user ?? []);
    }

    protected function tokenSah(): bool
    {
        return hash_equals((string) session('tok'), (string) $this->request->getPost('_tok'));
    }

    /** Kembalikan redirect bila belum login; 404 bila role tidak sesuai. */
    protected function cek(string ...$role)
    {
        if (! $this->user) {
            return redirect()->to(site_url('login'));
        }
        if ($role && ! in_array($this->user['role'], $role, true)) {
            throw PageNotFoundException::forPageNotFound();
        }

        return null;
    }

    protected function tampil(string $view, array $data = []): string
    {
        $data['user'] = $this->user;
        $data['halaman'] ??= $view;
        $data['belumDibaca'] = (int) $this->db->query('SELECT COUNT(*) AS n FROM notifikasi WHERE user_id=? AND is_read=0', [$this->user['id']])->getRowArray()['n'];

        return view('layout/atas', $data) . view($view, $data) . view('layout/bawah', $data);
    }
}
