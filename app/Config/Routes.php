<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

$routes->get('/', static fn () => redirect()->to('/dashboard'));

$routes->get('login', 'Auth::login');
$routes->post('login', 'Auth::attempt');
$routes->post('logout', 'Auth::logout');

$routes->get('dashboard', 'Dashboard::index', ['filter' => 'auth']);

// Nasabah: CRUD
$routes->get('nasabah', 'Nasabah::index', ['filter' => 'auth']);
$routes->get('nasabah/tambah', 'Nasabah::create', ['filter' => 'auth']);
$routes->post('nasabah', 'Nasabah::store', ['filter' => 'auth']);
$routes->get('nasabah/(:num)/edit', 'Nasabah::edit/$1', ['filter' => 'auth']);
$routes->post('nasabah/(:num)', 'Nasabah::update/$1', ['filter' => 'auth']);
$routes->post('nasabah/(:num)/hapus', 'Nasabah::delete/$1', ['filter' => 'auth']);

// Jenis sampah: CRUD + riwayat harga (admin saja)
$routes->get('jenis-sampah', 'JenisSampah::index', ['filter' => ['auth', 'admin']]);
$routes->get('jenis-sampah/tambah', 'JenisSampah::create', ['filter' => ['auth', 'admin']]);
$routes->post('jenis-sampah/tambah', 'JenisSampah::store', ['filter' => ['auth', 'admin']]);
$routes->get('jenis-sampah/(:num)/edit', 'JenisSampah::edit/$1', ['filter' => ['auth', 'admin']]);
$routes->post('jenis-sampah/(:num)', 'JenisSampah::update/$1', ['filter' => ['auth', 'admin']]);
$routes->post('jenis-sampah/(:num)/hapus', 'JenisSampah::delete/$1', ['filter' => ['auth', 'admin']]);

// Setoran: input multi-baris + detail
$routes->get('setoran', 'Setoran::index', ['filter' => 'auth']);
$routes->get('setoran/tambah', 'Setoran::create', ['filter' => 'auth']);
$routes->post('setoran', 'Setoran::store', ['filter' => 'auth']);
$routes->get('setoran/(:num)', 'Setoran::show/$1', ['filter' => 'auth']);

// Penarikan dengan validasi saldo
$routes->get('penarikan', 'Penarikan::index', ['filter' => 'auth']);
$routes->get('penarikan/tambah', 'Penarikan::create', ['filter' => 'auth']);
$routes->post('penarikan', 'Penarikan::store', ['filter' => 'auth']);

// Rekap/laporan
$routes->get('rekap', 'Rekap::index', ['filter' => 'auth']);

// Pengguna: admin saja
$routes->get('pengguna', 'Pengguna::index', ['filter' => ['auth', 'admin']]);
$routes->get('pengguna/tambah', 'Pengguna::create', ['filter' => ['auth', 'admin']]);
$routes->post('pengguna/tambah', 'Pengguna::store', ['filter' => ['auth', 'admin']]);
$routes->get('pengguna/(:num)/edit', 'Pengguna::edit/$1', ['filter' => ['auth', 'admin']]);
$routes->post('pengguna/(:num)', 'Pengguna::update/$1', ['filter' => ['auth', 'admin']]);
$routes->post('pengguna/(:num)/hapus', 'Pengguna::delete/$1', ['filter' => ['auth', 'admin']]);

// API JSON: login tanpa token, sisanya Bearer token
$routes->post('api/login', 'Api\Auth::login');

$routes->group('api', ['filter' => 'apiauth'], static function ($routes) {
    $routes->get('nasabah', 'Api\Nasabah::index');
    $routes->post('nasabah', 'Api\Nasabah::store');
    $routes->get('jenis-sampah', 'Api\JenisSampah::index');
    $routes->post('setoran', 'Api\Setoran::store');
    $routes->post('penarikan', 'Api\Penarikan::store');
    $routes->get('rekap', 'Api\Rekap::index');
});