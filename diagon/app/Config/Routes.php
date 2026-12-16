<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Halaman::beranda');
$routes->get('login', 'Auth::login');
$routes->post('login', 'Auth::masuk');
$routes->get('daftar', 'Auth::daftar');
$routes->post('daftar', 'Auth::simpan');
$routes->post('keluar', 'Auth::keluar');

$routes->get('booking', 'Halaman::booking');
$routes->get('kendaraan', 'Halaman::kendaraan');
$routes->get('riwayat', 'Halaman::riwayat');
$routes->get('antrean', 'Halaman::antrean');
$routes->get('walkin', 'Halaman::walkin');
$routes->get('stok', 'Halaman::stok');
$routes->get('pembayaran', 'Halaman::pembayaran');
$routes->get('pembayaran/qris', 'Halaman::qris');
$routes->get('pembayaran/bukti/(:num)', 'Halaman::bukti/$1');
$routes->get('master', 'Halaman::master');
$routes->get('notifikasi', 'Halaman::notifikasi');
$routes->get('notifikasi/(:num)', 'Halaman::buka/$1');
$routes->get('laporan/excel', 'Halaman::exportExcel');
$routes->get('laporan', 'Halaman::laporan');
$routes->get('dashboard/jadwal-mekanik', 'Halaman::jadwalMekanikJson');
$routes->get('servis/(:num)', 'Halaman::servis/$1');

$routes->post('aksi/(:segment)', 'Aksi::umum/$1');
$routes->post('servis/(:num)/(:segment)', 'Aksi::servis/$1/$2');
