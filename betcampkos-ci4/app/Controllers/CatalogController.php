<?php

namespace App\Controllers;

use App\Models\KostSettingModel;
use App\Models\RoomModel;

class CatalogController extends BaseController
{
    public function index()
    {
        $roomModel = new RoomModel();
        $settings  = (new KostSettingModel())->getSettings();

        $filterStatus = (string) ($this->request->getGet('status') ?? 'available');
        $q            = trim((string) ($this->request->getGet('q') ?? ''));

        $builder = $roomModel->where('is_public', 1);
        if ($filterStatus === 'available') {
            $builder->where('status', 'available');
        }
        $rooms = $builder->orderBy('status', 'ASC')->orderBy('room_number', 'ASC')->findAll();

        if ($q !== '') {
            $needle = mb_strtolower($q);
            $rooms  = array_values(array_filter($rooms, static function ($r) use ($needle) {
                $haystack = mb_strtolower(($r['room_number'] ?? '') . ' ' . ($r['floor'] ?? '') . ' ' . ($r['facilities'] ?? ''));
                return str_contains($haystack, $needle);
            }));
        }

        $allPublic      = $roomModel->where('is_public', 1)->findAll();
        $availableCount = count(array_filter($allPublic, static fn ($r) => ($r['status'] ?? '') === 'available'));

        return view('catalog/public', [
            'pageTitle'      => 'Katalog Kamar',
            'rooms'          => $rooms,
            'availableCount' => $availableCount,
            'totalPublic'    => count($allPublic),
            'filterStatus'   => $filterStatus,
            'searchQuery'    => $q,
            'settings'       => $settings,
            'isTenantShell'  => false,
        ]);
    }

    public function detail($id)
    {
        $roomModel = new RoomModel();
        $room      = $roomModel->find((int) $id);
        $settings  = (new KostSettingModel())->getSettings();

        if (! $room || ((int) $room['is_public'] !== 1 && ! session()->get('isLoggedIn'))) {
            return redirect()->to('/katalog')->with('error', 'Kamar tidak ditemukan atau tidak ditampilkan di katalog publik.');
        }

        $isTenantShell = session()->get('isLoggedIn') && session()->get('role') === 'tenant';
        $isAvailable   = ($room['status'] ?? '') === 'available';

        return view('catalog/room_detail', [
            'pageTitle'     => $room['room_number'] ?? 'Detail Kamar',
            'activeTab'     => 'catalog',
            'headerTitle'   => $room['room_number'],
            'headerKicker'  => ($room['floor'] ?? '') . ' · ' . ($isAvailable ? 'TERSEDIA' : 'TERISI'),
            'backUrl'       => $isTenantShell ? '/penghuni/katalog' : '/katalog',
            'room'          => $room,
            'settings'      => $settings,
            'isTenantShell' => $isTenantShell,
        ]);
    }
}
