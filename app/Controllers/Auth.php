<?php

namespace App\Controllers;

use App\Libraries\Gagal;

class Auth extends Dasar
{
    public function login()
    {
        return $this->user ? redirect()->to(site_url('/')) : view('auth/login');
    }

    public function masuk()
    {
        $u = strtolower(trim((string) $this->request->getPost('username')));
        $row = $this->db->query('SELECT id, password FROM users WHERE username=? AND is_active=1', [$u])->getRowArray();
        if (! $this->tokenSah() || ! $row || ! password_verify((string) $this->request->getPost('password'), $row['password'])) {
            return redirect()->to(site_url('login'))->withInput()->with('galat', 'Username atau password salah.');
        }
        session()->regenerate();
        session()->set('uid', $row['id']);

        return redirect()->to(site_url('/'));
    }

    public function daftar()
    {
        return $this->user ? redirect()->to(site_url('/')) : view('auth/daftar');
    }

    public function simpan()
    {
        try {
            if (! $this->tokenSah()) {
                throw new Gagal('Sesi formulir kedaluwarsa, coba lagi.');
            }
            $this->bengkel->daftar((array) $this->request->getPost());
        } catch (Gagal $e) {
            return redirect()->to(site_url('daftar'))->withInput()->with('galat', $e->getMessage());
        }

        return redirect()->to(site_url('login'))->with('ok', 'Registrasi berhasil. Silakan masuk.');
    }

    public function keluar()
    {
        if ($this->tokenSah()) {
            session()->destroy();
        }

        return redirect()->to(site_url('login'));
    }
}
