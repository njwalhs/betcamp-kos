<?php

namespace App\Controllers;

use App\Libraries\NotificationService;
use App\Models\KostSettingModel;

class NotificationController extends BaseController
{
    public function index()
    {
        $role     = (string) session()->get('role');
        $isAdmin  = $role === 'admin';
        $settings = (new KostSettingModel())->getSettings();
        $service  = new NotificationService();
        $summary  = $service->getSummaryForCurrentUser();

        $filter = (string) ($this->request->getGet('filter') ?? 'all');
        if ($filter !== 'unread') {
            $filter = 'all';
        }

        $allNotifications = $summary['notifications'];
        $items            = $filter === 'unread'
            ? array_values(array_filter($allNotifications, static fn ($n) => empty($n['is_read'])))
            : $allNotifications;

        return view('shared/notifications', [
            'pageTitle'        => 'Pusat Notifikasi',
            'headerTitle'      => 'Pusat Notifikasi',
            'headerKicker'     => $isAdmin ? 'PORTAL PENGELOLA' : 'PORTAL PENGHUNI',
            'backUrl'          => $isAdmin ? '/pengelola' : '/penghuni',
            'activeTab'        => 'home',
            'settings'         => $settings,
            'isAdmin'          => $isAdmin,
            'filter'           => $filter,
            'totalCount'       => count($allNotifications),
            'unreadCount'      => (int) $summary['unreadCount'],
            'notifications'    => $items,
        ]);
    }

    public function openAndMark()
    {
        $userId = (int) session()->get('userId');
        $role   = (string) session()->get('role');
        $key    = (string) ($this->request->getGet('key') ?? '');
        $next   = (string) ($this->request->getGet('next') ?? '');

        if ($key !== '') {
            (new NotificationService())->markAsRead($userId, $key);
        }

        $fallback = $role === 'admin' ? '/pengelola' : '/penghuni';
        $target   = $this->sanitizeInternalPath($next, $fallback);

        return redirect()->to($target);
    }

    public function markRead()
    {
        $userId = (int) session()->get('userId');
        $role   = (string) session()->get('role');
        $key    = (string) ($this->request->getPost('key') ?? '');
        $filter = (string) ($this->request->getPost('filter') ?? 'all');

        if ($key !== '') {
            (new NotificationService())->markAsRead($userId, $key);
        }

        $baseUrl = $role === 'admin' ? '/pengelola/notifikasi' : '/penghuni/notifikasi';
        if ($filter === 'unread') {
            $baseUrl .= '?filter=unread';
        }

        return redirect()->to($baseUrl)->with('success', 'Notifikasi ditandai sudah dibaca.');
    }

    public function markAllRead()
    {
        $userId  = (int) session()->get('userId');
        $role    = (string) session()->get('role');
        $service = new NotificationService();
        $summary = $service->getSummaryForCurrentUser();

        $keys = array_map(static fn ($n) => (string) ($n['key'] ?? ''), $summary['notifications']);
        $service->markAllAsRead($userId, $keys);

        $baseUrl = $role === 'admin' ? '/pengelola/notifikasi' : '/penghuni/notifikasi';
        return redirect()->to($baseUrl)->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }

    private function sanitizeInternalPath(string $path, string $fallback): string
    {
        $trimmed = trim($path);
        if ($trimmed === '' || ! str_starts_with($trimmed, '/') || str_starts_with($trimmed, '//')) {
            return $fallback;
        }
        return $trimmed;
    }
}
