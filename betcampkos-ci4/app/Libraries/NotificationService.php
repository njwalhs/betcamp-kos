<?php

namespace App\Libraries;

use Throwable;

class NotificationService
{
    private function ensureReadTable(): bool
    {
        try {
            $db = db_connect();
            $db->query(
                'CREATE TABLE IF NOT EXISTS `notification_reads` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `user_id` INT UNSIGNED NOT NULL,
                    `notif_key` VARCHAR(160) NOT NULL,
                    `read_at` DATETIME NOT NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uniq_user_notif` (`user_id`, `notif_key`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
            );
            return true;
        } catch (Throwable $e) {
            return false;
        }
    }

    public function getReadKeys(int $userId): array
    {
        $map = [];
        $sessionKeys = session()->get('read_notif_keys');
        if (is_array($sessionKeys)) {
            foreach ($sessionKeys as $k) {
                if (is_string($k) && $k !== '') {
                    $map[$k] = true;
                }
            }
        }

        if ($userId > 0 && $this->ensureReadTable()) {
            try {
                $db   = db_connect();
                $rows = $db->table('notification_reads')
                    ->select('notif_key')
                    ->where('user_id', $userId)
                    ->get()
                    ->getResultArray();
                foreach ($rows as $row) {
                    $k = (string) ($row['notif_key'] ?? '');
                    if ($k !== '') {
                        $map[$k] = true;
                    }
                }
            } catch (Throwable $e) {
                // fallback to session map only
            }
        }

        return $map;
    }

    public function markAsRead(int $userId, string $notifKey): void
    {
        $cleanKey = trim(substr($notifKey, 0, 160));
        if ($cleanKey === '') {
            return;
        }

        $sessionKeys = session()->get('read_notif_keys');
        if (! is_array($sessionKeys)) {
            $sessionKeys = [];
        }
        if (! in_array($cleanKey, $sessionKeys, true)) {
            $sessionKeys[] = $cleanKey;
            session()->set('read_notif_keys', $sessionKeys);
        }

        if ($userId > 0 && $this->ensureReadTable()) {
            try {
                $db     = db_connect();
                $exists = $db->table('notification_reads')
                    ->where('user_id', $userId)
                    ->where('notif_key', $cleanKey)
                    ->countAllResults();
                if ($exists === 0) {
                    $db->table('notification_reads')->insert([
                        'user_id'   => $userId,
                        'notif_key' => $cleanKey,
                        'read_at'   => date('Y-m-d H:i:s'),
                    ]);
                }
            } catch (Throwable $e) {
                // ignore duplicate/db error; session already updated
            }
        }
    }

    public function markAllAsRead(int $userId, array $notifKeys): void
    {
        $cleanKeys = [];
        foreach ($notifKeys as $k) {
            $k = trim(substr((string) $k, 0, 160));
            if ($k !== '') {
                $cleanKeys[$k] = true;
            }
        }
        if (empty($cleanKeys)) {
            return;
        }

        $sessionKeys = session()->get('read_notif_keys');
        if (! is_array($sessionKeys)) {
            $sessionKeys = [];
        }
        $merged = array_values(array_unique(array_merge($sessionKeys, array_keys($cleanKeys))));
        session()->set('read_notif_keys', $merged);

        if ($userId > 0 && $this->ensureReadTable()) {
            try {
                $db       = db_connect();
                $existing = $this->getReadKeys($userId);
                $now      = date('Y-m-d H:i:s');
                foreach (array_keys($cleanKeys) as $k) {
                    if (! isset($existing[$k])) {
                        try {
                            $db->table('notification_reads')->insert([
                                'user_id'   => $userId,
                                'notif_key' => $k,
                                'read_at'   => $now,
                            ]);
                        } catch (Throwable $inner) {
                            // ignore race duplicate
                        }
                    }
                }
            } catch (Throwable $e) {
                // fallback to session
            }
        }
    }

    public function getSummaryForCurrentUser(): array
    {
        helper('betcamp');
        $session = session();
        if (! $session->get('isLoggedIn')) {
            return [
                'notifications' => [],
                'unreadCount'   => 0,
                'navBadges'     => ['bills' => 0, 'reports' => 0, 'more' => 0],
            ];
        }

        $role   = (string) $session->get('role');
        $userId = (int) $session->get('userId');
        $email  = (string) $session->get('email');

        $readMap       = $this->getReadKeys($userId);
        $notifications = [];
        $todayTs       = strtotime(date('Y-m-d'));

        $pendingPaymentsCount = 0;
        $openComplaintsCount  = 0;
        $pendingPermitsCount  = 0;

        try {
            $db = db_connect();

            if ($role === 'admin') {
                $tenantsMap = [];
                foreach ($db->table('tenants')->select('id, full_name')->get()->getResultArray() as $t) {
                    $tenantsMap[(int) $t['id']] = (string) ($t['full_name'] ?? 'Penghuni');
                }
                $roomsMap = [];
                foreach ($db->table('rooms')->select('id, room_number')->get()->getResultArray() as $r) {
                    $roomsMap[(int) $r['id']] = (string) ($r['room_number'] ?? 'Kamar');
                }
                $billsRoomMap = [];
                foreach ($db->table('bills')->select('id, room_id')->get()->getResultArray() as $b) {
                    $billsRoomMap[(int) $b['id']] = (int) ($b['room_id'] ?? 0);
                }

                // 1. Pembayaran Transfer Menunggu Verifikasi
                $pendingPays = $db->table('payments')
                    ->where('status', 'pending')
                    ->orderBy('id', 'DESC')
                    ->get()
                    ->getResultArray();
                $pendingPaymentsCount = count($pendingPays);

                foreach ($pendingPays as $p) {
                    $pId        = (int) ($p['id'] ?? 0);
                    $tenantName = $tenantsMap[(int) ($p['tenant_id'] ?? 0)] ?? 'Penghuni';
                    $roomId     = $billsRoomMap[(int) ($p['bill_id'] ?? 0)] ?? 0;
                    $roomNumber = $roomsMap[$roomId] ?? 'Kamar';
                    $key        = "adm_pay_{$pId}_pending";
                    $ts         = (string) ($p['submitted_at'] ?: ($p['created_at'] ?: date('Y-m-d H:i:s')));

                    $notifications[] = [
                        'key'         => $key,
                        'category'    => 'payment',
                        'title'       => "Bukti Transfer Baru · {$roomNumber}",
                        'message'     => "{$tenantName} mengirim " . rupiah((int) ($p['amount'] ?? 0)) . ' via ' . ((string) ($p['channel'] ?? 'Transfer Bank')) . '.',
                        'timestamp'   => $ts,
                        'time_label'  => tgl_waktu_id($ts),
                        'badge_label' => 'Verifikasi',
                        'badge_class' => 'bg-amber-50 text-amber-800 border-amber-200',
                        'href'        => "/pengelola/pembayaran/{$pId}/periksa",
                        'icon'        => 'receipt',
                        'is_read'     => isset($readMap[$key]),
                    ];
                }

                // 2. Pengaduan Penghuni yang Masih Terbuka
                $openReports = $db->table('damage_reports')
                    ->where('status !=', 'resolved')
                    ->orderBy('id', 'DESC')
                    ->get()
                    ->getResultArray();
                $openComplaintsCount = count($openReports);

                foreach ($openReports as $rep) {
                    $rId        = (int) ($rep['id'] ?? 0);
                    $status     = (string) ($rep['status'] ?? 'pending');
                    $tenantName = $tenantsMap[(int) ($rep['tenant_id'] ?? 0)] ?? 'Penghuni';
                    $roomNumber = $roomsMap[(int) ($rep['room_id'] ?? 0)] ?? ((string) ($rep['location_label'] ?? 'Area Kos'));
                    $key        = "adm_rep_{$rId}_{$status}";
                    $ts         = (string) ($rep['updated_at'] ?: ($rep['reported_at'] ?: ($rep['created_at'] ?: date('Y-m-d H:i:s'))));

                    $notifications[] = [
                        'key'         => $key,
                        'category'    => 'complaint',
                        'title'       => 'Pengaduan ' . ($status === 'pending' ? 'Baru' : 'Diproses') . " · {$roomNumber}",
                        'message'     => "{$tenantName}: \"" . ((string) ($rep['title'] ?? '')) . '" (' . ((string) ($rep['ticket_number'] ?? '')) . ')',
                        'timestamp'   => $ts,
                        'time_label'  => tgl_waktu_id($ts),
                        'badge_label' => $status === 'pending' ? 'Keluhan Baru' : 'Diproses',
                        'badge_class' => $status === 'pending'
                            ? 'bg-rose-50 text-rose-700 border-rose-200'
                            : 'bg-indigo-50 text-indigo-700 border-indigo-200',
                        'href'        => '/pengelola/keluhan?tab=complaints',
                        'icon'        => 'alert-triangle',
                        'is_read'     => isset($readMap[$key]),
                    ];
                }

                // 3. Izin Tamu Menunggu Persetujuan
                $pendingPermits = $db->table('guest_permits')
                    ->where('status', 'pending')
                    ->orderBy('id', 'DESC')
                    ->get()
                    ->getResultArray();
                $pendingPermitsCount = count($pendingPermits);

                foreach ($pendingPermits as $gp) {
                    $gId        = (int) ($gp['id'] ?? 0);
                    $tenantName = $tenantsMap[(int) ($gp['tenant_id'] ?? 0)] ?? 'Penghuni';
                    $roomNumber = (string) ($gp['room_number'] ?? 'Kamar');
                    $key        = "adm_perm_{$gId}_pending";
                    $ts         = (string) ($gp['created_at'] ?: ($gp['check_in_date'] . ' 08:00:00'));

                    $notifications[] = [
                        'key'         => $key,
                        'category'    => 'permit',
                        'title'       => "Izin Tamu Menunggu · {$roomNumber}",
                        'message'     => "{$tenantName} mengajukan tamu " . ((string) ($gp['guest_name'] ?? '')) . ' (' . ((int) ($gp['nights_count'] ?? 1)) . ' malam).',
                        'timestamp'   => $ts,
                        'time_label'  => tgl_waktu_id($ts),
                        'badge_label' => 'Izin Tamu',
                        'badge_class' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                        'href'        => '/pengelola/keluhan?tab=permits',
                        'icon'        => 'user-check',
                        'is_read'     => isset($readMap[$key]),
                    ];
                }

                // 4. Tagihan Jatuh Tempo <= 14 Hari (abaikan tagihan kosong dari kontrak berakhir)
                $tenancyStatuses = [];
                foreach ($db->table('tenancies')->select('id, status')->get()->getResultArray() as $tenRow) {
                    $tenancyStatuses[(int) $tenRow['id']] = (string) ($tenRow['status'] ?? '');
                }
                $openBills = $db->table('bills')
                    ->where('remaining_amount >', 0)
                    ->orderBy('due_date', 'ASC')
                    ->get()
                    ->getResultArray();
                foreach ($openBills as $b) {
                    $bTenId = (int) ($b['tenancy_id'] ?? 0);
                    if (($tenancyStatuses[$bTenId] ?? '') === 'ended' && (int) ($b['paid_amount'] ?? 0) === 0) {
                        continue;
                    }
                    $dueDate = substr((string) ($b['due_date'] ?? ''), 0, 10);
                    $dueTs   = $dueDate !== '' ? strtotime($dueDate) : false;
                    if (! $dueTs) {
                        continue;
                    }
                    $days = (int) floor(($dueTs - $todayTs) / 86400);
                    if ($days > 14) {
                        continue;
                    }
                    $bId        = (int) ($b['id'] ?? 0);
                    $rem        = (int) ($b['remaining_amount'] ?? 0);
                    $tenantName = $tenantsMap[(int) ($b['tenant_id'] ?? 0)] ?? 'Penghuni';
                    $roomNumber = $roomsMap[(int) ($b['room_id'] ?? 0)] ?? 'Kamar';
                    $key        = "adm_bill_{$bId}_{$dueDate}_{$rem}";

                    $notifications[] = [
                        'key'         => $key,
                        'category'    => 'bill',
                        'title'       => ($days < 0 ? 'Tagihan Lewat Tempo · ' : 'Tagihan Jatuh Tempo · ') . $roomNumber,
                        'message'     => "{$tenantName} — sisa " . rupiah($rem) . ' (tempo ' . tgl_id($dueDate) . ').',
                        'timestamp'   => $dueDate . ' 08:00:00',
                        'time_label'  => 'Tempo ' . tgl_id($dueDate),
                        'badge_label' => $days < 0 ? 'Lewat Tempo' : 'Jatuh Tempo',
                        'badge_class' => $days < 0
                            ? 'bg-rose-50 text-rose-700 border-rose-200'
                            : 'bg-amber-50 text-amber-800 border-amber-200',
                        'href'        => "/pengelola/tagihan/{$bId}",
                        'icon'        => 'clock',
                        'is_read'     => isset($readMap[$key]),
                    ];
                }

                // 5. Kontrak Sewa Berakhir <= 14 Hari
                $activeTenancies = $db->table('tenancies')
                    ->where('status', 'active')
                    ->orderBy('end_date', 'ASC')
                    ->get()
                    ->getResultArray();
                foreach ($activeTenancies as $ten) {
                    $endDate = substr((string) ($ten['end_date'] ?? ''), 0, 10);
                    $endTs   = $endDate !== '' ? strtotime($endDate) : false;
                    if (! $endTs) {
                        continue;
                    }
                    $days = (int) floor(($endTs - $todayTs) / 86400);
                    if ($days > 14) {
                        continue;
                    }
                    $tenId      = (int) ($ten['id'] ?? 0);
                    $tenantName = $tenantsMap[(int) ($ten['tenant_id'] ?? 0)] ?? 'Penghuni';
                    $roomNumber = $roomsMap[(int) ($ten['room_id'] ?? 0)] ?? 'Kamar';
                    $key        = "adm_lease_{$tenId}_{$endDate}";

                    $notifications[] = [
                        'key'         => $key,
                        'category'    => 'bill',
                        'title'       => "Kontrak Segera Berakhir · {$roomNumber}",
                        'message'     => "Masa sewa {$tenantName} berakhir pada " . tgl_id($endDate) . '.',
                        'timestamp'   => $endDate . ' 08:00:00',
                        'time_label'  => 'Berakhir ' . tgl_id($endDate),
                        'badge_label' => 'Kontrak',
                        'badge_class' => 'bg-amber-50 text-amber-800 border-amber-200',
                        'href'        => "/pengelola/sewa/{$tenId}",
                        'icon'        => 'clock',
                        'is_read'     => isset($readMap[$key]),
                    ];
                }
            } elseif ($role === 'tenant') {
                $tenant = $db->table('tenants')->where('user_id', $userId)->get()->getRowArray();
                if (! $tenant && $email !== '') {
                    $tenant = $db->table('tenants')->where('email', $email)->get()->getRowArray();
                }
                $tenantId = (int) ($tenant['id'] ?? 0);

                // 1. Pengumuman dari Pemilik
                $announcements = $db->table('announcements')
                    ->orderBy('published_date', 'DESC')
                    ->orderBy('id', 'DESC')
                    ->get()
                    ->getResultArray();
                foreach ($announcements as $ann) {
                    $aId  = (int) ($ann['id'] ?? 0);
                    $cat  = (string) ($ann['category'] ?? 'Info Kos');
                    $key  = "ten_ann_{$aId}";
                    $ts   = (string) ($ann['created_at'] ?: (($ann['published_date'] ?? date('Y-m-d')) . ' 08:00:00'));

                    $notifications[] = [
                        'key'         => $key,
                        'category'    => 'announcement',
                        'title'       => 'Pengumuman: ' . ((string) ($ann['title'] ?? '')),
                        'message'     => (string) ($ann['body'] ?? ''),
                        'timestamp'   => $ts,
                        'time_label'  => tgl_id((string) ($ann['published_date'] ?? $ts)),
                        'badge_label' => $cat,
                        'badge_class' => $cat === 'Penting'
                            ? 'bg-rose-50 text-rose-700 border-rose-200'
                            : 'bg-indigo-50 text-indigo-700 border-indigo-200',
                        'href'        => '/penghuni/info-kos',
                        'icon'        => 'megaphone',
                        'is_read'     => isset($readMap[$key]),
                    ];
                }

                if ($tenantId > 0) {
                    // 2. Status Pembayaran (Dikonfirmasi / Ditolak)
                    $pays = $db->table('payments')
                        ->where('tenant_id', $tenantId)
                        ->whereIn('status', ['confirmed', 'rejected'])
                        ->orderBy('id', 'DESC')
                        ->get()
                        ->getResultArray();
                    foreach ($pays as $p) {
                        $pId    = (int) ($p['id'] ?? 0);
                        $bId    = (int) ($p['bill_id'] ?? 0);
                        $status = (string) ($p['status'] ?? '');
                        $key    = "ten_pay_{$pId}_{$status}";
                        $ts     = (string) ($p['confirmed_at'] ?: ($p['updated_at'] ?: ($p['submitted_at'] ?: date('Y-m-d H:i:s'))));
                        $amt    = rupiah((int) ($p['amount'] ?? 0));

                        $notifications[] = [
                            'key'         => $key,
                            'category'    => 'payment',
                            'title'       => $status === 'confirmed' ? 'Pembayaran Dikonfirmasi' : 'Bukti Transfer Ditolak',
                            'message'     => $status === 'confirmed'
                                ? "Pembayaran {$amt} (" . ((string) ($p['receipt_number'] ?: ($p['channel'] ?? 'Transfer'))) . ') sudah masuk rekap & kuitansi.'
                                : "Transfer {$amt} ditolak: " . ((string) ($p['rejection_reason'] ?: 'Mohon periksa bukti transfer.')),
                            'timestamp'   => $ts,
                            'time_label'  => tgl_waktu_id($ts),
                            'badge_label' => $status === 'confirmed' ? 'Dikonfirmasi' : 'Ditolak',
                            'badge_class' => $status === 'confirmed'
                                ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                : 'bg-rose-50 text-rose-700 border-rose-200',
                            'href'        => $bId > 0 ? "/penghuni/tagihan/{$bId}" : '/penghuni/tagihan',
                            'icon'        => 'receipt',
                            'is_read'     => isset($readMap[$key]),
                        ];
                    }

                    // 3. Tindak Lanjut Pengaduan dari Pemilik
                    $reports = $db->table('damage_reports')
                        ->where('tenant_id', $tenantId)
                        ->orderBy('id', 'DESC')
                        ->get()
                        ->getResultArray();
                    foreach ($reports as $rep) {
                        $status    = (string) ($rep['status'] ?? 'pending');
                        $adminNote = trim((string) ($rep['admin_note'] ?? ''));
                        if ($status === 'pending' && $adminNote === '') {
                            continue;
                        }
                        $rId = (int) ($rep['id'] ?? 0);
                        $key = "ten_rep_{$rId}_{$status}_" . substr(md5($adminNote), 0, 8);
                        $ts  = (string) ($rep['resolved_at'] ?: ($rep['in_progress_at'] ?: ($rep['updated_at'] ?: ($rep['reported_at'] ?: date('Y-m-d H:i:s')))));

                        $notifications[] = [
                            'key'         => $key,
                            'category'    => 'complaint',
                            'title'       => $status === 'resolved'
                                ? 'Keluhan Selesai Ditangani'
                                : ($status === 'in_progress' ? 'Keluhan Sedang Diproses' : 'Tanggapan Pengelola'),
                            'message'     => (string) ($rep['title'] ?? '') . ($adminNote !== '' ? " — \"{$adminNote}\"" : ''),
                            'timestamp'   => $ts,
                            'time_label'  => tgl_waktu_id($ts),
                            'badge_label' => $status === 'resolved' ? 'Selesai' : 'Diproses',
                            'badge_class' => $status === 'resolved'
                                ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                : 'bg-indigo-50 text-indigo-700 border-indigo-200',
                            'href'        => '/penghuni/lapor',
                            'icon'        => 'wrench',
                            'is_read'     => isset($readMap[$key]),
                        ];
                    }

                    // 4. Keputusan Izin Tamu
                    $permits = $db->table('guest_permits')
                        ->where('tenant_id', $tenantId)
                        ->whereIn('status', ['approved', 'rejected'])
                        ->orderBy('id', 'DESC')
                        ->get()
                        ->getResultArray();
                    foreach ($permits as $gp) {
                        $gId    = (int) ($gp['id'] ?? 0);
                        $status = (string) ($gp['status'] ?? '');
                        $key    = "ten_perm_{$gId}_{$status}";
                        $ts     = (string) ($gp['reviewed_at'] ?: ($gp['updated_at'] ?: ($gp['created_at'] ?: date('Y-m-d H:i:s'))));

                        $notifications[] = [
                            'key'         => $key,
                            'category'    => 'permit',
                            'title'       => $status === 'approved' ? 'Izin Tamu Disetujui' : 'Izin Tamu Ditolak',
                            'message'     => 'Tamu ' . ((string) ($gp['guest_name'] ?? '')) . ' (' . tgl_id((string) ($gp['check_in_date'] ?? '')) . ' – ' . tgl_id((string) ($gp['check_out_date'] ?? '')) . ').',
                            'timestamp'   => $ts,
                            'time_label'  => tgl_waktu_id($ts),
                            'badge_label' => $status === 'approved' ? 'Disetujui' : 'Ditolak',
                            'badge_class' => $status === 'approved'
                                ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                : 'bg-rose-50 text-rose-700 border-rose-200',
                            'href'        => '/penghuni/izin-tamu',
                            'icon'        => 'user-check',
                            'is_read'     => isset($readMap[$key]),
                        ];
                    }

                    // 5. Pengingat Tagihan Jatuh Tempo <= 14 Hari (hanya kontrak aktif)
                    $activeTenancyId = (int) ($tenant['current_tenancy_id'] ?? 0);
                    $billsQuery      = $db->table('bills')
                        ->where('tenant_id', $tenantId)
                        ->where('remaining_amount >', 0);
                    if ($activeTenancyId > 0) {
                        $billsQuery->where('tenancy_id', $activeTenancyId);
                    }
                    $bills = $billsQuery->orderBy('due_date', 'ASC')
                        ->get()
                        ->getResultArray();
                    foreach ($bills as $b) {
                        $dueDate = substr((string) ($b['due_date'] ?? ''), 0, 10);
                        $dueTs   = $dueDate !== '' ? strtotime($dueDate) : false;
                        if (! $dueTs) {
                            continue;
                        }
                        $days = (int) floor(($dueTs - $todayTs) / 86400);
                        if ($days > 14) {
                            continue;
                        }
                        $bId = (int) ($b['id'] ?? 0);
                        $rem = (int) ($b['remaining_amount'] ?? 0);
                        $key = "ten_bill_{$bId}_{$dueDate}_{$rem}";

                        $notifications[] = [
                            'key'         => $key,
                            'category'    => 'bill',
                            'title'       => $days < 0 ? 'Tagihan Melewati Jatuh Tempo' : 'Pengingat Jatuh Tempo Tagihan',
                            'message'     => ((string) ($b['invoice_number'] ?? '#INV')) . ' — sisa ' . rupiah($rem) . ' jatuh tempo ' . tgl_id($dueDate) . '.',
                            'timestamp'   => $dueDate . ' 08:00:00',
                            'time_label'  => 'Tempo ' . tgl_id($dueDate),
                            'badge_label' => $days < 0 ? 'Lewat Tempo' : 'Jatuh Tempo',
                            'badge_class' => $days < 0
                                ? 'bg-rose-50 text-rose-700 border-rose-200'
                                : 'bg-amber-50 text-amber-800 border-amber-200',
                            'href'        => "/penghuni/tagihan/{$bId}",
                            'icon'        => 'clock',
                            'is_read'     => isset($readMap[$key]),
                        ];
                    }
                }
            }
        } catch (Throwable $e) {
            // Keep UI stable even if query fails
        }

        usort($notifications, static function (array $a, array $b): int {
            if ($a['is_read'] !== $b['is_read']) {
                return $a['is_read'] ? 1 : -1;
            }
            return strcmp((string) ($b['timestamp'] ?? ''), (string) ($a['timestamp'] ?? ''));
        });

        $unreadCount            = 0;
        $unreadPayOrBill        = 0;
        $unreadComplaintOrPerm  = 0;
        $unreadComplaintOnly    = 0;
        $unreadAnnOrPerm        = 0;

        foreach ($notifications as $n) {
            if (! $n['is_read']) {
                $unreadCount++;
                if ($n['category'] === 'payment' || $n['category'] === 'bill') {
                    $unreadPayOrBill++;
                }
                if ($n['category'] === 'complaint' || $n['category'] === 'permit') {
                    $unreadComplaintOrPerm++;
                }
                if ($n['category'] === 'complaint') {
                    $unreadComplaintOnly++;
                }
                if ($n['category'] === 'announcement' || $n['category'] === 'permit') {
                    $unreadAnnOrPerm++;
                }
            }
        }

        if ($role === 'admin') {
            $navBadges = [
                'bills'   => max($pendingPaymentsCount, $unreadPayOrBill),
                'reports' => max($openComplaintsCount + $pendingPermitsCount, $unreadComplaintOrPerm),
                'more'    => 0,
            ];
        } else {
            $navBadges = [
                'bills'   => $unreadPayOrBill,
                'reports' => $unreadComplaintOnly,
                'more'    => $unreadAnnOrPerm,
            ];
        }

        return [
            'notifications' => $notifications,
            'unreadCount'   => $unreadCount,
            'navBadges'     => $navBadges,
        ];
    }
}
