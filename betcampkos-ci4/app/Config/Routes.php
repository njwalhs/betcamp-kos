<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// Splash, Auth & Public Catalog
$routes->get('/', 'AuthController::splash');
$routes->get('login', 'AuthController::loginForm');
$routes->post('login', 'AuthController::attemptLogin');
$routes->post('login/demo', 'AuthController::demoLogin');
$routes->get('logout', 'AuthController::logout');

$routes->get('katalog', 'CatalogController::index');
$routes->get('katalog/kamar/(:num)', 'CatalogController::detail/$1');

// Shared Printable Digital Receipt (Tenant owner or Admin)
$routes->get('kuitansi/(:num)', 'AdminController::receipt/$1', ['filter' => 'auth']);

// Pusat Notifikasi & Penanda Sudah Dibaca
$routes->get('notifikasi/baca', 'NotificationController::openAndMark', ['filter' => 'auth']);
$routes->post('notifikasi/tandai', 'NotificationController::markRead', ['filter' => 'auth']);
$routes->post('notifikasi/baca-semua', 'NotificationController::markAllRead', ['filter' => 'auth']);

// Portal Penghuni (Tenant)
$routes->group('penghuni', ['filter' => 'auth:tenant'], static function ($routes) {
    $routes->get('/', 'TenantController::home');
    $routes->get('tagihan', 'TenantController::bills');
    $routes->get('tagihan/(:num)', 'TenantController::billDetail/$1');
    $routes->post('tagihan/(:num)/upload-bukti', 'TenantController::uploadTransferProof/$1');
    $routes->get('lapor', 'TenantController::reports');
    $routes->post('lapor', 'TenantController::submitReport');
    $routes->get('katalog', 'TenantController::catalog');
    $routes->get('izin-tamu', 'TenantController::guestPermits');
    $routes->post('izin-tamu', 'TenantController::submitGuestPermit');
    $routes->post('izin-tamu/(:num)/batal', 'TenantController::cancelGuestPermit/$1');
    $routes->get('lainnya', 'TenantController::more');
    $routes->get('info-kos', 'TenantController::infoKost');
    $routes->get('profil', 'TenantController::profile');
    $routes->post('profil', 'TenantController::updateProfile');
    $routes->get('notifikasi', 'NotificationController::index');
});

// Portal Pengelola (Admin)
$routes->group('pengelola', ['filter' => 'auth:admin'], static function ($routes) {
    $routes->get('/', 'AdminController::home');

    // Rooms & Tenants & Leases
    $routes->get('kamar', 'AdminController::rooms');
    $routes->get('kamar/tambah', 'AdminController::roomForm');
    $routes->get('kamar/(:num)', 'AdminController::roomForm/$1');
    $routes->post('kamar/simpan', 'AdminController::saveRoom');
    $routes->post('kamar/(:num)/tempatkan', 'AdminController::assignTenant/$1');
    $routes->post('kamar/(:num)/kosongkan', 'AdminController::vacateRoom/$1');

    $routes->get('penghuni/tambah', 'AdminController::tenantForm');
    $routes->get('penghuni/(:num)/edit', 'AdminController::tenantForm/$1');
    $routes->post('penghuni/simpan', 'AdminController::saveTenant');

    $routes->get('sewa/(:num)', 'AdminController::leaseManage/$1');
    $routes->post('sewa/(:num)/perpanjang', 'AdminController::extendLease/$1');
    $routes->post('sewa/(:num)/koreksi', 'AdminController::correctLease/$1');

    // Financial & Verification
    $routes->get('tagihan', 'AdminController::bills');
    $routes->get('tagihan/rekap-csv', 'AdminController::exportRecapCsv');
    $routes->get('tagihan/(:num)', 'AdminController::billDetail/$1');
    $routes->post('tagihan/(:num)/bayar-tunai', 'AdminController::recordCashPayment/$1');
    $routes->get('pembayaran/(:num)/periksa', 'AdminController::verifyPaymentView/$1');
    $routes->post('pembayaran/(:num)/konfirmasi', 'AdminController::confirmPayment/$1');
    $routes->post('pembayaran/(:num)/tolak', 'AdminController::rejectPayment/$1');

    // Operational: Complaints, Permits, Announcements, Settings
    $routes->get('keluhan', 'AdminController::reports');
    $routes->post('keluhan/(:num)/status', 'AdminController::updateReportStatus/$1');
    $routes->post('izin-tamu/(:num)/review', 'AdminController::reviewGuestPermit/$1');

    $routes->get('lainnya', 'AdminController::more');
    $routes->get('pengumuman', 'AdminController::announcements');
    $routes->post('pengumuman', 'AdminController::createAnnouncement');
    $routes->post('pengumuman/(:num)/hapus', 'AdminController::deleteAnnouncement/$1');
    $routes->get('aturan', 'AdminController::rulesSettings');
    $routes->get('rincian-biaya', 'AdminController::feeSettings');
    $routes->post('pengaturan', 'AdminController::updateSettings');
    $routes->get('profil', 'AdminController::profile');
    $routes->post('profil', 'AdminController::updateProfile');
    $routes->get('notifikasi', 'NotificationController::index');
});
