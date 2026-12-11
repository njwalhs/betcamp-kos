<?php

namespace App\Controllers;

use App\Models\AnnouncementModel;
use App\Models\BillModel;
use App\Models\DamageReportModel;
use App\Models\GuestPermitModel;
use App\Models\KostSettingModel;
use App\Models\PaymentModel;
use App\Models\RoomModel;
use App\Models\TenancyAuditLogModel;
use App\Models\TenancyModel;
use App\Models\TenantModel;
use App\Models\UserModel;
use DateTimeImmutable;

class AdminController extends BaseController
{
    public function home()
    {
        $roomModel         = new RoomModel();
        $tenantModel       = new TenantModel();
        $tenancyModel      = new TenancyModel();
        $billModel         = new BillModel();
        $paymentModel      = new PaymentModel();
        $reportModel       = new DamageReportModel();
        $permitModel       = new GuestPermitModel();
        $announcementModel = new AnnouncementModel();
        $settings          = (new KostSettingModel())->getSettings();

        $rooms        = $roomModel->findAll();
        $totalRooms   = count($rooms);
        $occupiedCnt  = count(array_filter($rooms, static fn ($r) => ($r['status'] ?? '') === 'occupied'));
        $availableCnt = $totalRooms - $occupiedCnt;
        $occupancyPct = $totalRooms > 0 ? (int) round(($occupiedCnt / $totalRooms) * 100) : 0;

        $activeTenantsCount = $tenantModel->where('is_active', 1)->countAllResults();

        $confirmedPayments = $paymentModel->where('status', 'confirmed')->findAll();
        $currentYm         = date('Y-m');
        $monthlyRevenue    = 0;
        foreach ($confirmedPayments as $cp) {
            $dt = (string) ($cp['confirmed_at'] ?? $cp['submitted_at'] ?? '');
            if (str_starts_with($dt, $currentYm)) {
                $monthlyRevenue += (int) $cp['amount'];
            }
        }

        $allTenancies    = $tenancyModel->orderBy('end_date', 'ASC')->findAll();
        $tenancyStatuses = [];
        $activeTenancies = [];
        foreach ($allTenancies as $ten) {
            $tenancyStatuses[(int) $ten['id']] = (string) ($ten['status'] ?? '');
            if (($ten['status'] ?? '') === 'active') {
                $activeTenancies[] = $ten;
            }
        }

        $pendingPayments  = $paymentModel->where('status', 'pending')->orderBy('id', 'DESC')->findAll();
        $billIdsWithPay   = [];
        foreach ($paymentModel->where('status !=', 'rejected')->findAll() as $payRow) {
            $billIdsWithPay[(int) $payRow['bill_id']] = true;
        }

        $rawOpenBills = $billModel->whereIn('status', ['unpaid', 'partial'])->orderBy('due_date', 'ASC')->findAll();
        $allOpenBills = array_values(array_filter($rawOpenBills, static function ($b) use ($tenancyStatuses, $billIdsWithPay) {
            $tid    = (int) ($b['tenancy_id'] ?? 0);
            $bId    = (int) ($b['id'] ?? 0);
            $tStat  = $tenancyStatuses[$tid] ?? '';
            $isVoid = $tStat === 'ended'
                && (int) ($b['paid_amount'] ?? 0) === 0
                && ($b['status'] ?? '') === 'unpaid'
                && empty($billIdsWithPay[$bId]);
            return ! $isVoid;
        }));
        $outstandingSum = array_sum(array_map(static fn ($b) => (int) $b['remaining_amount'], $allOpenBills));

        // Notifikasi jatuh tempo tagihan hanya untuk <= 14 hari (2 minggu), baik sewa bulanan maupun tahunan
        $todayTs   = strtotime(date('Y-m-d'));
        $openBills = array_values(array_filter($allOpenBills, static function ($b) use ($todayTs) {
            if (empty($b['due_date'])) {
                return false;
            }
            $dueTs = strtotime(substr((string) $b['due_date'], 0, 10));
            if (! $dueTs) {
                return false;
            }
            $daysToDue = (int) floor(($dueTs - $todayTs) / 86400);
            return $daysToDue <= 14;
        }));

        $openReports    = $reportModel->where('status !=', 'resolved')->orderBy('id', 'DESC')->findAll();
        $pendingPermits = $permitModel->where('status', 'pending')->orderBy('id', 'DESC')->findAll();
        $announcements  = $announcementModel->orderBy('published_date', 'DESC')->orderBy('id', 'DESC')->findAll(3);

        $tenantsMap = [];
        foreach ($tenantModel->findAll() as $t) {
            $tenantsMap[(int) $t['id']] = $t;
        }
        $roomsMap = [];
        foreach ($rooms as $r) {
            $roomsMap[(int) $r['id']] = $r;
        }

        // Pengingat kontrak habis <= 14 hari (2 minggu) untuk sewa bulanan maupun tahunan
        $expiringLeases  = [];
        foreach ($activeTenancies as $ten) {
            $diff = diff_months_rem($ten['end_date']);
            if ($diff['isUrgent']) {
                $ten['countdown'] = $diff;
                $expiringLeases[] = $ten;
            }
        }

        $hasNotifDot = ! empty($pendingPayments) || ! empty($openBills) || ! empty($expiringLeases) || ! empty($openReports) || ! empty($pendingPermits);

        return view('admin/home', [
            'pageTitle'          => 'Beranda Owner',
            'headerTitle'        => 'Beranda Owner',
            'activeTab'          => 'home',
            'hasNotifDot'        => $hasNotifDot,
            'settings'           => $settings,
            'totalRooms'         => $totalRooms,
            'occupiedCnt'        => $occupiedCnt,
            'availableCnt'       => $availableCnt,
            'occupancyPct'       => $occupancyPct,
            'activeTenantsCount' => $activeTenantsCount,
            'monthlyRevenue'     => $monthlyRevenue,
            'outstandingSum'     => $outstandingSum,
            'pendingPayments'    => $pendingPayments,
            'openBills'          => array_slice($openBills, 0, 5),
            'openReportsCount'   => count($openReports),
            'pendingPermitsCount'=> count($pendingPermits),
            'announcements'      => $announcements,
            'expiringLeases'     => $expiringLeases,
            'tenantsMap'         => $tenantsMap,
            'roomsMap'           => $roomsMap,
        ]);
    }

    public function rooms()
    {
        $roomModel    = new RoomModel();
        $tenantModel  = new TenantModel();
        $tenancyModel = new TenancyModel();
        $settings     = (new KostSettingModel())->getSettings();

        $tab = $this->request->getGet('tab') === 'tenants' ? 'tenants' : 'rooms';
        $q   = trim((string) ($this->request->getGet('q') ?? ''));

        $rooms     = $roomModel->orderBy('room_number', 'ASC')->findAll();
        $tenants   = $tenantModel->orderBy('id', 'DESC')->findAll();
        $tenancies = [];
        foreach ($tenancyModel->findAll() as $ten) {
            $tenancies[(int) $ten['id']] = $ten;
        }
        $tenantsMap = [];
        foreach ($tenants as $t) {
            $tenantsMap[(int) $t['id']] = $t;
        }
        $roomsMap = [];
        foreach ($rooms as $r) {
            $roomsMap[(int) $r['id']] = $r;
        }

        if ($q !== '') {
            $needle = mb_strtolower($q);
            $rooms  = array_values(array_filter($rooms, static function ($r) use ($needle, $tenancies, $tenantsMap) {
                $ten    = ! empty($r['current_tenancy_id']) ? ($tenancies[(int) $r['current_tenancy_id']] ?? null) : null;
                $tenant = $ten ? ($tenantsMap[(int) $ten['tenant_id']] ?? null) : null;
                $hay    = mb_strtolower(($r['room_number'] ?? '') . ' ' . ($r['floor'] ?? '') . ' ' . ($tenant['full_name'] ?? ''));
                return str_contains($hay, $needle);
            }));

            $tenants = array_values(array_filter($tenants, static function ($t) use ($needle, $roomsMap) {
                $rm  = ! empty($t['current_room_id']) ? ($roomsMap[(int) $t['current_room_id']] ?? null) : null;
                $hay = mb_strtolower(($t['full_name'] ?? '') . ' ' . ($t['phone'] ?? '') . ' ' . ($t['email'] ?? '') . ' ' . ($rm['room_number'] ?? ''));
                return str_contains($hay, $needle);
            }));
        }

        $unassignedTenants = array_values(array_filter($tenantModel->orderBy('full_name', 'ASC')->findAll(), static fn ($t) => empty($t['current_room_id'])));

        return view('admin/rooms', [
            'pageTitle'         => 'Kelola Kamar & Penghuni',
            'headerTitle'       => 'Kamar & Penghuni',
            'headerSub'         => count($rooms) . ' Kamar · ' . count($tenants) . ' Penghuni',
            'activeTab'         => 'rooms',
            'tab'               => $tab,
            'searchQuery'       => $q,
            'rooms'             => $rooms,
            'tenants'           => $tenants,
            'tenancies'         => $tenancies,
            'tenantsMap'        => $tenantsMap,
            'roomsMap'          => $roomsMap,
            'unassignedTenants' => $unassignedTenants,
            'settings'          => $settings,
        ]);
    }

    public function roomForm($id = null)
    {
        $this->ensureTenantPlannedColumns();
        $roomModel    = new RoomModel();
        $tenantModel  = new TenantModel();
        $tenancyModel = new TenancyModel();
        $settings     = (new KostSettingModel())->getSettings();

        $room       = $id ? $roomModel->find((int) $id) : null;
        $tenancy    = ($room && ! empty($room['current_tenancy_id'])) ? $tenancyModel->find((int) $room['current_tenancy_id']) : null;
        $tenant     = $tenancy ? $tenantModel->find((int) $tenancy['tenant_id']) : null;
        $unassigned = $tenantModel->where('current_room_id', null)->orderBy('full_name', 'ASC')->findAll();

        foreach ($unassigned as &$u) {
            $plannedDur = (int) ($u['planned_duration_months'] ?? 0);
            if ($plannedDur <= 0) {
                $lastTen = $tenancyModel->where('tenant_id', (int) $u['id'])->orderBy('id', 'DESC')->first();
                $plannedDur = $lastTen ? max(1, (int) ($lastTen['duration_months'] ?? 1)) : 1;
            }
            $u['effective_duration']   = $plannedDur;
            $u['effective_start_date'] = ! empty($u['planned_start_date']) ? $u['planned_start_date'] : date('Y-m-d');
            $u['effective_scheme']     = (($u['planned_payment_scheme'] ?? 'lunas') === 'cicil' && $plannedDur >= 2) ? 'cicil' : 'lunas';
        }
        unset($u);

        if ($id && ! $room) {
            return redirect()->to('/pengelola/kamar')->with('error', 'Kamar tidak ditemukan.');
        }

        $isEditRoom = ! empty($room);
        $roomTitle  = $isEditRoom ? ('Detail ' . $room['room_number']) : 'Tambah Kamar Baru';

        $allRooms = $roomModel->select('id, room_number')->findAll();
        $otherRoomNames = [];
        foreach ($allRooms as $ar) {
            if ($room && (int) $ar['id'] === (int) $room['id']) {
                continue;
            }
            $norm = mb_strtolower(preg_replace('/\s+/', ' ', trim((string) ($ar['room_number'] ?? ''))));
            if ($norm !== '') {
                $otherRoomNames[] = $norm;
            }
        }

        return view('admin/room_form', [
            'pageTitle'         => $roomTitle,
            'headerTitle'       => $roomTitle,
            'headerKicker'      => $isEditRoom ? strtoupper($room['room_number']) : 'UNIT BARU',
            'headerSub'         => $isEditRoom ? ($room['floor'] . ' · ' . ($room['status'] === 'available' ? 'Kosong' : 'Terisi')) : 'Unit Kamar Betcamp Kost',
            'backUrl'           => '/pengelola/kamar',
            'activeTab'         => 'rooms',
            'room'              => $room,
            'tenancy'           => $tenancy,
            'tenant'            => $tenant,
            'unassigned'        => $unassigned,
            'settings'          => $settings,
            'existingRoomNames' => array_values(array_unique($otherRoomNames)),
        ]);
    }

    public function saveRoom()
    {
        $id          = (int) $this->request->getPost('id');
        $roomNumber  = preg_replace('/\s+/', ' ', trim((string) $this->request->getPost('room_number')));
        $floor       = trim((string) $this->request->getPost('floor'));
        $monthlyRate = (int) preg_replace('/\D+/', '', (string) $this->request->getPost('monthly_rate'));
        $facilities  = trim((string) $this->request->getPost('facilities'));
        $isPublic    = $this->request->getPost('is_public') ? 1 : 0;

        if ($roomNumber === '' || $floor === '' || $monthlyRate <= 0) {
            return redirect()->back()->withInput()->with('error', 'Nomor kamar, lantai, dan tarif bulanan wajib diisi dengan benar.');
        }

        $roomModel      = new RoomModel();
        $normalizedName = mb_strtolower($roomNumber);
        foreach ($roomModel->select('id, room_number')->findAll() as $otherRoom) {
            if ($id > 0 && (int) $otherRoom['id'] === $id) {
                continue;
            }
            $otherNorm = mb_strtolower(preg_replace('/\s+/', ' ', trim((string) ($otherRoom['room_number'] ?? ''))));
            if ($otherNorm !== '' && $otherNorm === $normalizedName) {
                return redirect()->back()->withInput()->with('error', 'Nama atau nomor kamar "' . $roomNumber . '" sudah digunakan. Gunakan nama kamar yang berbeda.');
            }
        }

        $existing  = $id > 0 ? $roomModel->find($id) : null;
        $photos    = $existing ? decode_json_list($existing['photos_json'] ?? null) : [];

        $removeList = $this->request->getPost('remove_photos');
        if (is_array($removeList) && ! empty($removeList)) {
            $photos = array_values(array_filter($photos, static fn ($p) => ! in_array($p, $removeList, true)));
        }

        $files = $this->request->getFileMultiple('photos');
        if (is_array($files)) {
            $uploadDir = FCPATH . 'uploads/rooms';
            if (! is_dir($uploadDir)) {
                mkdir($uploadDir, 0775, true);
            }
            foreach ($files as $file) {
                if (count($photos) >= 5) {
                    break;
                }
                if ($file && $file->isValid() && ! $file->hasMoved()) {
                    $mime = $file->getMimeType();
                    if (in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) && $file->getSizeByUnit('kb') <= 4096) {
                        $newName = $file->getRandomName();
                        $file->move($uploadDir, $newName);
                        $photos[] = 'uploads/rooms/' . $newName;
                    }
                }
            }
        }

        $payload = [
            'room_number'  => $roomNumber,
            'floor'        => $floor,
            'monthly_rate' => $monthlyRate,
            'facilities'   => $facilities,
            'photos_json'  => json_encode(array_slice($photos, 0, 5)),
            'is_public'    => $isPublic,
        ];

        if ($existing) {
            $roomModel->update($id, $payload);
            return redirect()->to('/pengelola/kamar/' . $id)->with('success', 'Data ' . $roomNumber . ' berhasil diperbarui.');
        }

        $payload['status']             = 'available';
        $payload['current_tenancy_id'] = null;
        $newId                         = $roomModel->insert($payload);

        return redirect()->to('/pengelola/kamar/' . $newId)->with('success', $roomNumber . ' berhasil ditambahkan.');
    }

    public function assignTenant($roomId)
    {
        $this->ensureTenantPlannedColumns();
        $roomModel   = new RoomModel();
        $tenantModel = new TenantModel();
        $room        = $roomModel->find((int) $roomId);

        if (! $room || $room['status'] !== 'available') {
            return redirect()->back()->with('error', 'Kamar tidak tersedia untuk penempatan.');
        }

        $tenantId   = (int) $this->request->getPost('tenant_id');
        $startDate  = trim((string) ($this->request->getPost('start_date') ?: date('Y-m-d')));
        $duration   = max(1, (int) ($this->request->getPost('duration_months') ?: 1));
        $rateInput  = (int) preg_replace('/\D+/', '', (string) $this->request->getPost('monthly_rate'));
        $rate       = $rateInput > 0 ? $rateInput : (int) $room['monthly_rate'];
        $deposit       = (int) preg_replace('/\D+/', '', (string) $this->request->getPost('initial_deposit'));
        $depositMethod = $this->request->getPost('deposit_method') === 'cash' ? 'cash' : 'transfer';
        $dueDay        = max(1, min(28, (int) ($this->request->getPost('due_day_of_month') ?: (int) date('j', strtotime($startDate)))));
        $paymentScheme = $this->request->getPost('payment_scheme') === 'cicil' ? 'cicil' : 'lunas';

        $tenant = $tenantModel->find($tenantId);
        if (! $tenant || ! empty($tenant['current_room_id'])) {
            return redirect()->back()->with('error', 'Pilih penghuni yang saat ini belum menempati kamar.');
        }

        $endDate      = (new DateTimeImmutable($startDate))->modify("+{$duration} months")->format('Y-m-d');
        $schemeLabel  = $this->schemeLabel($paymentScheme, $duration);
        $tenancyModel = new TenancyModel();
        $db           = db_connect();
        $db->transStart();

        // Pastikan kontrak lama yang mungkin masih aktif pada penghuni/kamar ditutup bersih beserta tagihan kosongnya
        $staleTenancies = $tenancyModel->groupStart()
            ->where('tenant_id', $tenantId)
            ->orWhere('room_id', (int) $roomId)
            ->groupEnd()
            ->where('status', 'active')
            ->findAll();
        foreach ($staleTenancies as $st) {
            $stId = (int) $st['id'];
            $tenancyModel->update($stId, ['status' => 'ended']);
            $this->cleanupEndedTenancyUnpaidBills($stId);
        }

        $tenancyId = $tenancyModel->insert([
            'tenant_id'        => $tenantId,
            'room_id'          => (int) $roomId,
            'monthly_rate'     => $rate,
            'start_date'       => $startDate,
            'end_date'         => $endDate,
            'duration_months'  => $duration,
            'due_day_of_month' => $dueDay,
            'initial_deposit'  => $deposit,
            'status'           => 'active',
            'lease_type'       => $duration >= 12 ? 'annual' : 'monthly',
        ]);

        $roomModel->update((int) $roomId, [
            'status'             => 'occupied',
            'current_tenancy_id' => $tenancyId,
            'is_public'          => 0,
        ]);

        $tenantModel->update($tenantId, [
            'current_room_id'         => (int) $roomId,
            'current_tenancy_id'      => $tenancyId,
            'planned_duration_months' => $duration,
            'planned_start_date'      => $startDate,
            'planned_payment_scheme'  => $paymentScheme,
            'is_active'               => 1,
        ]);

        (new TenancyAuditLogModel())->insert([
            'tenancy_id'          => $tenancyId,
            'action_type'         => 'initial',
            'actor_user_id'       => session()->get('userId'),
            'actor_name'          => (string) session()->get('displayName'),
            'months_added'        => $duration,
            'new_start_date'      => $startDate,
            'new_end_date'        => $endDate,
            'new_duration_months' => $duration,
            'new_monthly_rate'    => $rate,
            'added_cost'          => $rate * $duration,
            'reason'              => 'Penempatan penghuni ke ' . $room['room_number'] . ' (' . $duration . ' bulan · ' . $schemeLabel . ').',
            'created_at'          => date('Y-m-d H:i:s'),
        ]);

        $billCount = $this->createLeaseBills(
            $tenancyId,
            $tenantId,
            (int) $roomId,
            $rate,
            $duration,
            $startDate,
            $dueDay,
            $paymentScheme,
            $deposit,
            false,
            $depositMethod
        );

        $db->transComplete();

        return redirect()->to('/pengelola/kamar/' . $roomId)
            ->with('success', $tenant['full_name'] . ' berhasil ditempatkan di ' . $room['room_number'] . " ({$billCount} tagihan {$schemeLabel}).");
    }

    public function vacateRoom($roomId)
    {
        $roomModel    = new RoomModel();
        $tenantModel  = new TenantModel();
        $tenancyModel = new TenancyModel();

        $room = $roomModel->find((int) $roomId);
        if (! $room) {
            return redirect()->to('/pengelola/kamar')->with('error', 'Kamar tidak ditemukan.');
        }

        $db = db_connect();
        $db->transStart();

        if (! empty($room['current_tenancy_id'])) {
            $tenancy = $tenancyModel->find((int) $room['current_tenancy_id']);
            if ($tenancy) {
                $endedTenancyId = (int) $tenancy['id'];
                $tenancyModel->update($endedTenancyId, ['status' => 'ended']);
                $this->cleanupEndedTenancyUnpaidBills($endedTenancyId);
                (new TenancyAuditLogModel())->insert([
                    'tenancy_id'               => $endedTenancyId,
                    'action_type'              => 'ended',
                    'actor_user_id'            => session()->get('userId'),
                    'actor_name'               => (string) session()->get('displayName'),
                    'previous_end_date'        => $tenancy['end_date'],
                    'new_end_date'             => date('Y-m-d'),
                    'previous_duration_months' => (int) $tenancy['duration_months'],
                    'new_duration_months'      => (int) $tenancy['duration_months'],
                    'reason'                   => 'Kamar dikosongkan / kontrak diakhiri oleh pengelola.',
                    'created_at'               => date('Y-m-d H:i:s'),
                ]);
                $tenantModel->update((int) $tenancy['tenant_id'], [
                    'current_room_id'    => null,
                    'current_tenancy_id' => null,
                ]);
            }
        }

        $roomModel->update((int) $roomId, [
            'status'             => 'available',
            'current_tenancy_id' => null,
        ]);

        $db->transComplete();

        return redirect()->to('/pengelola/kamar/' . $roomId)->with('success', $room['room_number'] . ' berhasil dikosongkan dan siap disewakan kembali.');
    }

    public function tenantForm($id = null)
    {
        $this->ensureTenantPlannedColumns();
        $tenantModel = new TenantModel();
        $roomModel   = new RoomModel();
        $settings    = (new KostSettingModel())->getSettings();

        $tenant = $id ? $tenantModel->find((int) $id) : null;
        if ($id && ! $tenant) {
            return redirect()->to('/pengelola/kamar?tab=tenants')->with('error', 'Penghuni tidak ditemukan.');
        }

        $availableRooms = $roomModel->where('status', 'available')->orderBy('room_number', 'ASC')->findAll();

        $isEditTenant = ! empty($tenant);
        $tenantTitle  = $isEditTenant ? ('Edit ' . $tenant['full_name']) : 'Tambah Penghuni Baru';

        return view('admin/tenant_form', [
            'pageTitle'      => $tenantTitle,
            'headerTitle'    => $tenantTitle,
            'headerKicker'   => $isEditTenant ? 'PROFIL PENGHUNI' : 'PENGHUNI BARU',
            'headerSub'      => $isEditTenant ? 'Perbarui Data Diri & Kontak Darurat' : 'Registrasi Akun & Kontrak Awal',
            'backUrl'        => '/pengelola/kamar?tab=tenants',
            'activeTab'      => 'rooms',
            'tenant'         => $tenant,
            'availableRooms' => $availableRooms,
            'settings'       => $settings,
        ]);
    }

    public function saveTenant()
    {
        $this->ensureTenantPlannedColumns();
        $id                = (int) $this->request->getPost('id');
        $fullName          = trim((string) $this->request->getPost('full_name'));
        $phone             = trim((string) $this->request->getPost('phone'));
        $email             = mb_strtolower(trim((string) $this->request->getPost('email')));
        $occupation        = trim((string) $this->request->getPost('occupation'));
        $emergencyName     = trim((string) $this->request->getPost('emergency_name'));
        $emergencyPhone    = trim((string) $this->request->getPost('emergency_phone'));
        $emergencyRelation = trim((string) $this->request->getPost('emergency_relation'));

        if ($fullName === '' || mb_strlen(preg_replace('/\D+/', '', $phone)) < 6 || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return redirect()->back()->withInput()->with('error', 'Nama lengkap, No. HP (min. 6 digit), dan Email valid wajib diisi.');
        }

        $tenantModel = new TenantModel();
        $userModel   = new UserModel();
        $roomModel   = new RoomModel();

        // Update existing tenant
        if ($id > 0) {
            $existing = $tenantModel->find($id);
            if (! $existing) {
                return redirect()->to('/pengelola/kamar?tab=tenants')->with('error', 'Data penghuni tidak ditemukan.');
            }
            $updateData = [
                'full_name'          => $fullName,
                'phone'              => $phone,
                'email'              => $email,
                'occupation'         => $occupation,
                'emergency_name'     => $emergencyName,
                'emergency_phone'    => $emergencyPhone,
                'emergency_relation' => $emergencyRelation,
            ];
            if (empty($existing['current_room_id'])) {
                $plannedDur = $this->request->getPost('duration_months');
                if ($plannedDur !== null && $plannedDur !== '') {
                    $safeDur = max(1, min(36, (int) $plannedDur));
                    $updateData['planned_duration_months'] = $safeDur;
                    $updateData['planned_start_date']      = trim((string) ($this->request->getPost('start_date') ?: ($existing['planned_start_date'] ?? date('Y-m-d'))));
                    $updateData['planned_payment_scheme']  = $this->request->getPost('payment_scheme') === 'cicil' ? 'cicil' : 'lunas';
                }
            }
            $newPassword = (string) $this->request->getPost('new_password');
            if ($newPassword !== '' && mb_strlen($newPassword) < 6) {
                return redirect()->back()->withInput()->with('error', 'Kata sandi baru penghuni minimal 6 karakter.');
            }
            $tenantModel->update($id, $updateData);
            if (! empty($existing['user_id'])) {
                $userPayload = [
                    'display_name' => $fullName,
                    'phone'        => preg_replace('/\D+/', '', $phone),
                    'email'        => $email,
                ];
                if ($newPassword !== '') {
                    $userPayload['password_hash'] = password_hash($newPassword, PASSWORD_DEFAULT);
                }
                $userModel->update((int) $existing['user_id'], $userPayload);
            }
            return redirect()->to('/pengelola/kamar?tab=tenants')->with('success', 'Profil penghuni ' . $fullName . ' berhasil diperbarui.');
        }

        // Create new tenant (+ optional immediate room lease)
        $roomId        = (int) $this->request->getPost('room_id');
        $startDate     = trim((string) ($this->request->getPost('start_date') ?: date('Y-m-d')));
        $duration      = max(1, (int) ($this->request->getPost('duration_months') ?: 1));
        $rateInput     = (int) preg_replace('/\D+/', '', (string) $this->request->getPost('monthly_rate'));
        $deposit       = (int) preg_replace('/\D+/', '', (string) $this->request->getPost('initial_deposit'));
        $depositMethod = $this->request->getPost('deposit_method') === 'cash' ? 'cash' : 'transfer';
        $paymentScheme = $this->request->getPost('payment_scheme') === 'cicil' ? 'cicil' : 'lunas';
        $password      = (string) ($this->request->getPost('password') ?: 'Betcamp#2026');

        $room = $roomId > 0 ? $roomModel->find($roomId) : null;
        if ($roomId > 0 && (! $room || $room['status'] !== 'available')) {
            return redirect()->back()->withInput()->with('error', 'Kamar yang dipilih sedang terisi atau tidak tersedia.');
        }

        $db = db_connect();
        $db->transStart();

        $existingUser = $userModel->where('email', $email)->first();
        if ($existingUser) {
            $userId = (int) $existingUser['id'];
        } else {
            $userId = $userModel->insert([
                'email'         => $email,
                'phone'         => preg_replace('/\D+/', '', $phone),
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'display_name'  => $fullName,
                'role'          => 'tenant',
            ]);
        }

        $tenantId = $tenantModel->insert([
            'user_id'                 => $userId,
            'full_name'               => $fullName,
            'phone'                   => $phone,
            'email'                   => $email,
            'occupation'              => $occupation,
            'emergency_name'          => $emergencyName,
            'emergency_phone'         => $emergencyPhone,
            'emergency_relation'      => $emergencyRelation,
            'current_room_id'         => $room ? (int) $room['id'] : null,
            'current_tenancy_id'      => null,
            'planned_duration_months' => $duration,
            'planned_start_date'      => $startDate,
            'planned_payment_scheme'  => $paymentScheme,
            'is_active'               => 1,
        ]);

        if ($room) {
            $rate        = $rateInput > 0 ? $rateInput : (int) $room['monthly_rate'];
            $endDate     = (new DateTimeImmutable($startDate))->modify("+{$duration} months")->format('Y-m-d');
            $dueDay      = max(1, min(28, (int) date('j', strtotime($startDate))));
            $schemeLabel = $this->schemeLabel($paymentScheme, $duration);
            $tenancyId   = (new TenancyModel())->insert([
                'tenant_id'        => $tenantId,
                'room_id'          => (int) $room['id'],
                'monthly_rate'     => $rate,
                'start_date'       => $startDate,
                'end_date'         => $endDate,
                'duration_months'  => $duration,
                'due_day_of_month' => $dueDay,
                'initial_deposit'  => $deposit,
                'status'           => 'active',
                'lease_type'       => $duration >= 12 ? 'annual' : 'monthly',
            ]);

            $roomModel->update((int) $room['id'], [
                'status'             => 'occupied',
                'current_tenancy_id' => $tenancyId,
                'is_public'          => 0,
            ]);
            $tenantModel->update($tenantId, [
                'current_tenancy_id' => $tenancyId,
            ]);

            (new TenancyAuditLogModel())->insert([
                'tenancy_id'          => $tenancyId,
                'action_type'         => 'initial',
                'actor_user_id'       => session()->get('userId'),
                'actor_name'          => (string) session()->get('displayName'),
                'months_added'        => $duration,
                'new_start_date'      => $startDate,
                'new_end_date'        => $endDate,
                'new_duration_months' => $duration,
                'new_monthly_rate'    => $rate,
                'added_cost'          => $rate * $duration,
                'reason'              => 'Pendaftaran penghuni baru & kontrak awal ' . $room['room_number'] . " ({$duration} bulan · {$schemeLabel}).",
                'created_at'          => date('Y-m-d H:i:s'),
            ]);

            $this->createLeaseBills(
                $tenancyId,
                $tenantId,
                (int) $room['id'],
                $rate,
                $duration,
                $startDate,
                $dueDay,
                $paymentScheme,
                $deposit,
                false,
                $depositMethod
            );
        }

        $db->transComplete();

        return redirect()->to('/pengelola/kamar?tab=tenants')
            ->with('success', 'Penghuni baru ' . $fullName . ' berhasil didaftarkan.');
    }

    public function leaseManage($tenancyId)
    {
        $tenancy = (new TenancyModel())->find((int) $tenancyId);
        if (! $tenancy) {
            return redirect()->to('/pengelola/kamar?tab=tenants')->with('error', 'Kontrak sewa tidak ditemukan.');
        }

        $tenant   = (new TenantModel())->find((int) $tenancy['tenant_id']);
        $room     = (new RoomModel())->find((int) $tenancy['room_id']);
        $logs     = (new TenancyAuditLogModel())->where('tenancy_id', $tenancy['id'])->orderBy('id', 'DESC')->findAll();
        $bills    = (new BillModel())->where('tenancy_id', $tenancy['id'])->orderBy('id', 'DESC')->findAll();
        $settings = (new KostSettingModel())->getSettings();

        $isLeaseActive = ($tenancy['status'] ?? '') === 'active';
        $reqTab        = (string) ($this->request->getGet('tab') ?? ($isLeaseActive ? 'extend' : 'audit'));
        $initTab       = in_array($reqTab, ['extend', 'correct', 'audit'], true) ? $reqTab : ($isLeaseActive ? 'extend' : 'audit');
        if (! $isLeaseActive) {
            $initTab = 'audit';
        }
        $leaseTitleMap = [
            'extend'  => 'Tambah Durasi Sewa',
            'correct' => 'Koreksi Durasi Sewa',
            'audit'   => 'Riwayat Audit Sewa',
        ];

        return view('admin/lease_manage', [
            'pageTitle'    => $leaseTitleMap[$initTab],
            'headerTitle'  => $leaseTitleMap[$initTab],
            'headerKicker' => strtoupper((string) ($room['room_number'] ?? 'Kamar 01')),
            'backUrl'      => '/pengelola/kamar?tab=tenants',
            'activeTab'    => 'rooms',
            'tenancy'      => $tenancy,
            'tenant'       => $tenant,
            'room'         => $room,
            'logs'         => $logs,
            'bills'        => $bills,
            'countdown'    => diff_months_rem($tenancy['end_date']),
            'settings'     => $settings,
        ]);
    }

    public function extendLease($tenancyId)
    {
        $this->ensureTenantPlannedColumns();
        $tenancyModel = new TenancyModel();
        $tenancy      = $tenancyModel->find((int) $tenancyId);
        if (! $tenancy || $tenancy['status'] !== 'active') {
            return redirect()->back()->with('error', 'Hanya kontrak aktif yang dapat diperpanjang.');
        }

        $rawMonths = (int) $this->request->getPost('months_added');
        if ($rawMonths < 1) {
            return redirect()->back()->withInput()->with('error', 'Ketik atau pilih jumlah tambahan bulan sewa minimal 1 bulan.');
        }

        $monthsAdded   = max(1, min(36, $rawMonths));
        $paymentScheme = ($this->request->getPost('payment_scheme') === 'cicil' && $monthsAdded >= 2) ? 'cicil' : 'lunas';
        $reason        = trim((string) $this->request->getPost('reason'));
        $createBill    = $this->request->getPost('create_bill') !== '0';
        $schemeLabel   = $this->schemeLabel($paymentScheme, $monthsAdded);

        if ($reason === '') {
            $reason = "Perpanjangan durasi sewa (+{$monthsAdded} bulan · {$schemeLabel}).";
        } else {
            $reason = "{$reason} ({$schemeLabel})";
        }

        $prevEndDate  = ! empty($tenancy['end_date']) ? $tenancy['end_date'] : date('Y-m-d');
        $newEndDate   = (new DateTimeImmutable($prevEndDate))->modify("+{$monthsAdded} months")->format('Y-m-d');
        $prevDuration = max(1, (int) $tenancy['duration_months']);
        $newDuration  = min(120, $prevDuration + $monthsAdded);
        $monthlyRate  = (int) $tenancy['monthly_rate'];
        $addedCost    = $monthlyRate * $monthsAdded;
        $actorName    = trim((string) session()->get('displayName')) ?: 'Pengelola';

        $db = db_connect();
        $db->transStart();

        $tenancyModel->update((int) $tenancyId, [
            'end_date'        => $newEndDate,
            'duration_months' => $newDuration,
            'lease_type'      => $newDuration >= 12 ? 'annual' : $tenancy['lease_type'],
        ]);

        if (! empty($tenancy['tenant_id'])) {
            $tenantModel = new TenantModel();
            if ($tenantModel->find((int) $tenancy['tenant_id'])) {
                $tenantModel->update((int) $tenancy['tenant_id'], [
                    'planned_duration_months' => $newDuration,
                ]);
            }
        }

        $billModel = new BillModel();
        foreach ($billModel->where('tenancy_id', (int) $tenancyId)->findAll() as $existingBill) {
            $lbl = (string) ($existingBill['installment_label'] ?? '');
            if (preg_match('/^Cicil Bulanan \((\d+)\/\d+\)$/', $lbl, $matches)) {
                $billModel->update((int) $existingBill['id'], [
                    'installment_label' => mb_substr('Cicil Bulanan (' . $matches[1] . "/{$newDuration})", 0, 40),
                ]);
            }
        }

        (new TenancyAuditLogModel())->insert([
            'tenancy_id'               => (int) $tenancyId,
            'action_type'              => 'extension',
            'actor_user_id'            => session()->get('userId'),
            'actor_name'               => mb_substr($actorName, 0, 120),
            'months_added'             => $monthsAdded,
            'previous_end_date'        => $prevEndDate,
            'new_end_date'             => $newEndDate,
            'previous_duration_months' => $prevDuration,
            'new_duration_months'      => $newDuration,
            'previous_monthly_rate'    => $monthlyRate,
            'new_monthly_rate'         => $monthlyRate,
            'added_cost'               => $addedCost,
            'reason'                   => mb_substr($reason, 0, 500),
            'created_at'               => date('Y-m-d H:i:s'),
        ]);

        $billCount = 0;
        if ($createBill) {
            $billCount = $this->createLeaseBills(
                (int) $tenancyId,
                (int) $tenancy['tenant_id'],
                (int) $tenancy['room_id'],
                $monthlyRate,
                $monthsAdded,
                $prevEndDate,
                (int) $tenancy['due_day_of_month'],
                $paymentScheme,
                0,
                true,
                'transfer',
                $prevDuration,
                $newDuration
            );
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->withInput()->with('error', 'Gagal menyimpan penambahan durasi sewa ke database. Silakan coba lagi.');
        }

        $suffix = $createBill ? " ({$billCount} tagihan {$schemeLabel})" : '';

        return redirect()->to('/pengelola/sewa/' . $tenancyId)
            ->with('success', "Durasi sewa diperpanjang +{$monthsAdded} bulan menjadi {$newDuration} bulan hingga " . tgl_id($newEndDate) . $suffix . '.');
    }

    public function correctLease($tenancyId)
    {
        $tenancyModel = new TenancyModel();
        $tenancy      = $tenancyModel->find((int) $tenancyId);
        if (! $tenancy) {
            return redirect()->back()->with('error', 'Kontrak sewa tidak ditemukan.');
        }

        $newStart        = trim((string) $this->request->getPost('start_date'));
        $durationInput   = (int) $this->request->getPost('duration_months');
        $endInput        = trim((string) $this->request->getPost('end_date'));
        $newRate         = (int) preg_replace('/\D+/', '', (string) $this->request->getPost('monthly_rate'));
        $newDueDay       = max(1, min(28, (int) $this->request->getPost('due_day_of_month')));
        $paymentScheme   = $this->request->getPost('payment_scheme') === 'cicil' ? 'cicil' : 'lunas';
        $syncUnpaidBills = $this->request->getPost('sync_unpaid_bills') === '1';
        $reason          = trim((string) $this->request->getPost('reason'));

        if ($newStart === '' || strtotime($newStart) === false) {
            return redirect()->back()->withInput()->with('error', 'Tanggal mulai sewa tidak valid.');
        }

        if ($durationInput > 0) {
            $newDuration = max(1, min(36, $durationInput));
            $newEnd      = (new DateTimeImmutable($newStart))->modify("+{$newDuration} months")->format('Y-m-d');
        } else {
            $newEnd = $endInput;
            if ($newEnd === '' || strtotime($newEnd) <= strtotime($newStart)) {
                return redirect()->back()->withInput()->with('error', 'Tanggal selesai harus lebih besar dari tanggal mulai.');
            }
            $d1          = new DateTimeImmutable($newStart);
            $d2          = new DateTimeImmutable($newEnd);
            $diff        = $d1->diff($d2);
            $newDuration = max(1, ($diff->y * 12) + $diff->m + ($diff->d > 10 ? 1 : 0));
        }

        if ($newRate <= 0) {
            return redirect()->back()->withInput()->with('error', 'Tarif bulanan harus lebih dari Rp 0.');
        }
        if (mb_strlen($reason) < 5) {
            return redirect()->back()->withInput()->with('error', 'Alasan koreksi sewa wajib diisi (minimal 5 karakter) untuk jejak audit.');
        }

        $schemeLabel = $this->schemeLabel($paymentScheme, $newDuration);
        $cleanReason = "{$reason} [{$schemeLabel}]";

        $db = db_connect();
        $db->transStart();

        $tenancyModel->update((int) $tenancyId, [
            'start_date'       => $newStart,
            'end_date'         => $newEnd,
            'duration_months'  => $newDuration,
            'monthly_rate'     => $newRate,
            'due_day_of_month' => $newDueDay,
            'lease_type'       => $newDuration >= 12 ? 'annual' : 'monthly',
        ]);

        if (! empty($tenancy['tenant_id'])) {
            $this->ensureTenantPlannedColumns();
            (new TenantModel())->update((int) $tenancy['tenant_id'], [
                'planned_duration_months' => $newDuration,
            ]);
        }

        (new TenancyAuditLogModel())->insert([
            'tenancy_id'               => (int) $tenancyId,
            'action_type'              => 'correction',
            'actor_user_id'            => session()->get('userId'),
            'actor_name'               => (string) session()->get('displayName'),
            'months_added'             => $newDuration - (int) $tenancy['duration_months'],
            'previous_start_date'      => $tenancy['start_date'],
            'new_start_date'           => $newStart,
            'previous_end_date'        => $tenancy['end_date'],
            'new_end_date'             => $newEnd,
            'previous_duration_months' => (int) $tenancy['duration_months'],
            'new_duration_months'      => $newDuration,
            'previous_monthly_rate'    => (int) $tenancy['monthly_rate'],
            'new_monthly_rate'         => $newRate,
            'added_cost'               => 0,
            'reason'                   => $cleanReason,
            'created_at'               => date('Y-m-d H:i:s'),
        ]);

        if ($syncUnpaidBills) {
            $billModel    = new BillModel();
            $paymentModel = new PaymentModel();
            $existingBills = $billModel->where('tenancy_id', (int) $tenancyId)->findAll();
            $activePays    = $paymentModel
                ->where('tenancy_id', (int) $tenancyId)
                ->where('status !=', 'rejected')
                ->findAll();
            $paidBillIds   = array_unique(array_map(static fn ($p) => (int) $p['bill_id'], $activePays));

            $lockedBills   = [];
            $deletableIds  = [];
            foreach ($existingBills as $eb) {
                $ebId     = (int) $eb['id'];
                $isLocked = (int) $eb['paid_amount'] > 0
                    || $eb['status'] !== 'unpaid'
                    || in_array($ebId, $paidBillIds, true);
                if ($isLocked) {
                    $lockedBills[] = $eb;
                } else {
                    $deletableIds[] = $ebId;
                }
            }

            if (! empty($deletableIds)) {
                $billModel->whereIn('id', $deletableIds)->delete();
            }

            if (! empty($deletableIds) || empty($existingBills)) {
                if (empty($lockedBills)) {
                    $this->createLeaseBills(
                        (int) $tenancyId,
                        (int) $tenancy['tenant_id'],
                        (int) $tenancy['room_id'],
                        $newRate,
                        $newDuration,
                        $newStart,
                        $newDueDay,
                        $paymentScheme,
                        0,
                        false
                    );
                } else {
                    $coveredAmount = array_sum(array_map(static fn ($b) => (int) $b['total_amount'], $lockedBills));
                    $newTotal      = $newRate * $newDuration;
                    if ($newTotal > $coveredAmount) {
                        $diffAmt   = $newTotal - $coveredAmount;
                        $seq       = $billModel->countAllResults() + 13;
                        $pm        = substr($newStart, 0, 7);
                        $dueDayPad = str_pad((string) $newDueDay, 2, '0', STR_PAD_LEFT);
                        $billModel->insert([
                            'invoice_number'    => '#INV-' . date('Y') . '-' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
                            'tenancy_id'        => (int) $tenancyId,
                            'tenant_id'         => (int) $tenancy['tenant_id'],
                            'room_id'           => (int) $tenancy['room_id'],
                            'period_label'      => 'Penyesuaian Koreksi (' . tgl_id($newStart) . ' - ' . tgl_id($newEnd) . ')',
                            'period_month'      => $pm,
                            'total_amount'      => $diffAmt,
                            'paid_amount'       => 0,
                            'remaining_amount'  => $diffAmt,
                            'due_date'          => "{$pm}-{$dueDayPad}",
                            'status'            => 'unpaid',
                            'installment_label' => $schemeLabel,
                        ]);
                    }
                }
            }
        }

        $db->transComplete();

        return redirect()->to('/pengelola/sewa/' . $tenancyId)
            ->with('success', 'Koreksi kontrak sewa & sinkronisasi tagihan tersimpan di riwayat audit.');
    }

    public function bills()
    {
        $billModel    = new BillModel();
        $paymentModel = new PaymentModel();
        $paymentModel->syncUnrecordedInitialDeposits((string) (session()->get('displayName') ?: 'Pengelola'));
        $tenantModel  = new TenantModel();
        $roomModel    = new RoomModel();
        $settings     = (new KostSettingModel())->getSettings();

        $tab           = $this->request->getGet('tab') === 'recap' ? 'recap' : 'details';
        $status        = (string) ($this->request->getGet('status') ?? 'all');
        $rawMonth      = trim((string) ($this->request->getGet('month') ?? date('Y-m')));
        $selectedMonth = preg_match('/^\d{4}-\d{2}$/', $rawMonth) ? $rawMonth : date('Y-m');
        $monthDt       = new DateTimeImmutable($selectedMonth . '-01');
        $prevMonth     = $monthDt->modify('-1 month')->format('Y-m');
        $nextMonth     = $monthDt->modify('+1 month')->format('Y-m');
        $monthLabel    = month_label($selectedMonth);

        $allBills        = $billModel->orderBy('id', 'DESC')->findAll();
        $allPayments     = $paymentModel->orderBy('id', 'DESC')->findAll();
        $pendingPayments = array_values(array_filter($allPayments, static fn ($p) => $p['status'] === 'pending'));

        $tenancyStatuses = [];
        foreach ((new TenancyModel())->findAll() as $ten) {
            $tenancyStatuses[(int) $ten['id']] = (string) ($ten['status'] ?? '');
        }
        $billIdsWithPayments = [];
        foreach ($allPayments as $p) {
            if (($p['status'] ?? '') !== 'rejected') {
                $billIdsWithPayments[(int) $p['bill_id']] = true;
            }
        }
        $activeBills = array_values(array_filter($allBills, static function ($b) use ($tenancyStatuses, $billIdsWithPayments) {
            $tid    = (int) ($b['tenancy_id'] ?? 0);
            $bId    = (int) ($b['id'] ?? 0);
            $tStat  = $tenancyStatuses[$tid] ?? '';
            $isVoid = $tStat === 'ended'
                && (int) ($b['paid_amount'] ?? 0) === 0
                && ($b['status'] ?? '') === 'unpaid'
                && empty($billIdsWithPayments[$bId]);
            return ! $isVoid;
        }));

        // Tampilkan tagihan perbulan saja (sesuai bulan yang dipilih)
        $monthBills = array_values(array_filter($activeBills, static function ($b) use ($selectedMonth) {
            $pm = (string) ($b['period_month'] ?? '');
            if ($pm === '') {
                $pm = substr((string) ($b['due_date'] ?? ''), 0, 7);
            }
            return $pm === $selectedMonth;
        }));

        $bills = $monthBills;
        if (in_array($status, ['unpaid', 'partial', 'paid'], true)) {
            $bills = array_values(array_filter($monthBills, static fn ($b) => $b['status'] === $status));
        } elseif ($status === 'pending_verify') {
            $pendingBillIds = array_unique(array_map(static fn ($p) => (int) $p['bill_id'], $pendingPayments));
            $bills          = array_values(array_filter($monthBills, static fn ($b) => in_array((int) $b['id'], $pendingBillIds, true)));
        }

        $tenantsMap = [];
        foreach ($tenantModel->findAll() as $t) {
            $tenantsMap[(int) $t['id']] = $t;
        }
        $roomsMap = [];
        foreach ($roomModel->findAll() as $r) {
            $roomsMap[(int) $r['id']] = $r;
        }

        $paymentsByBill = [];
        foreach ($allPayments as $p) {
            $paymentsByBill[(int) $p['bill_id']][] = $p;
        }

        // Monthly 6-month revenue recap
        $monthlySeries = [];
        for ($i = 5; $i >= 0; $i--) {
            $ym = date('Y-m', strtotime("-{$i} months"));
            $monthlySeries[$ym] = ['ym' => $ym, 'label' => month_label($ym), 'cash' => 0, 'transfer' => 0, 'total' => 0];
        }
        $totalConfirmed = 0;
        $totalCash      = 0;
        $totalTransfer  = 0;

        foreach ($allPayments as $p) {
            if ($p['status'] !== 'confirmed') {
                continue;
            }
            $amt = (int) $p['amount'];
            $totalConfirmed += $amt;
            if ($p['method'] === 'cash') {
                $totalCash += $amt;
            } else {
                $totalTransfer += $amt;
            }
            $ym = substr((string) ($p['confirmed_at'] ?? $p['submitted_at'] ?? ''), 0, 7);
            if (isset($monthlySeries[$ym])) {
                if ($p['method'] === 'cash') {
                    $monthlySeries[$ym]['cash'] += $amt;
                } else {
                    $monthlySeries[$ym]['transfer'] += $amt;
                }
                $monthlySeries[$ym]['total'] += $amt;
            }
        }

        $confirmedPayments = array_values(array_filter($allPayments, static fn ($p) => $p['status'] === 'confirmed'));

        return view('admin/bills', [
            'pageTitle'         => 'Kelola Tagihan',
            'headerTitle'       => 'Kelola Tagihan',
            'headerSub'         => $monthLabel . ' · ' . count($bills) . ' Tagihan',
            'activeTab'         => 'bills',
            'hasNotifDot'       => ! empty($pendingPayments),
            'tab'               => $tab,
            'statusFilter'      => $status,
            'selectedMonth'     => $selectedMonth,
            'prevMonth'         => $prevMonth,
            'nextMonth'         => $nextMonth,
            'monthLabel'        => $monthLabel,
            'monthTotalCount'   => count($monthBills),
            'bills'             => $bills,
            'pendingPayments'   => $pendingPayments,
            'confirmedPayments' => $confirmedPayments,
            'paymentsByBill'    => $paymentsByBill,
            'tenantsMap'        => $tenantsMap,
            'roomsMap'          => $roomsMap,
            'monthlySeries'     => array_values($monthlySeries),
            'totalConfirmed'    => $totalConfirmed,
            'totalCash'         => $totalCash,
            'totalTransfer'     => $totalTransfer,
            'totalOutstanding'  => array_sum(array_map(static fn ($b) => (int) $b['remaining_amount'], $monthBills)),
            'settings'          => $settings,
        ]);
    }

    public function exportRecapCsv()
    {
        $paymentModel = new PaymentModel();
        $paymentModel->syncUnrecordedInitialDeposits((string) (session()->get('displayName') ?: 'Pengelola'));
        $payments = $paymentModel->where('status', 'confirmed')->orderBy('confirmed_at', 'DESC')->findAll();
        $tenants  = [];
        foreach ((new TenantModel())->findAll() as $t) {
            $tenants[(int) $t['id']] = $t;
        }
        $bills = [];
        foreach ((new BillModel())->findAll() as $b) {
            $bills[(int) $b['id']] = $b;
        }
        $rooms = [];
        foreach ((new RoomModel())->findAll() as $r) {
            $rooms[(int) $r['id']] = $r;
        }

        $fh = fopen('php://temp', 'r+');
        fwrite($fh, "\xEF\xBB\xBF");
        fputcsv($fh, ['No Kuitansi', 'Tanggal Konfirmasi', 'Invoice', 'Penghuni', 'Kamar', 'Metode', 'Kanal', 'Nominal (Rp)', 'Catatan', 'Dikonfirmasi Oleh']);
        foreach ($payments as $p) {
            $bill   = $bills[(int) $p['bill_id']] ?? [];
            $tenant = $tenants[(int) $p['tenant_id']] ?? [];
            $room   = ! empty($bill['room_id']) ? ($rooms[(int) $bill['room_id']] ?? []) : [];
            fputcsv($fh, [
                $p['receipt_number'] ?? '-',
                $p['confirmed_at'] ?? $p['submitted_at'],
                $bill['invoice_number'] ?? '-',
                $tenant['full_name'] ?? '-',
                $room['room_number'] ?? '-',
                $p['method'] === 'cash' ? 'Tunai' : 'Transfer',
                $p['channel'],
                (int) $p['amount'],
                $p['note'] ?? '-',
                $p['confirmed_by_name'] ?? '-',
            ]);
        }
        rewind($fh);
        $csv = stream_get_contents($fh);
        fclose($fh);

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="rekap-pembayaran-betcamp-kost.csv"')
            ->setBody($csv);
    }

    public function billDetail($id)
    {
        $bill = (new BillModel())->find((int) $id);
        if (! $bill) {
            return redirect()->to('/pengelola/tagihan')->with('error', 'Tagihan tidak ditemukan.');
        }

        $paymentModel = new PaymentModel();
        $paymentModel->syncUnrecordedInitialDeposits((string) (session()->get('displayName') ?: 'Pengelola'));

        $tenant   = (new TenantModel())->find((int) $bill['tenant_id']);
        $room     = (new RoomModel())->find((int) $bill['room_id']);
        $tenancy  = (new TenancyModel())->find((int) $bill['tenancy_id']);
        $payments = $paymentModel->where('bill_id', $bill['id'])->orderBy('id', 'DESC')->findAll();
        $settings = (new KostSettingModel())->getSettings();

        return view('admin/bill_detail', [
            'pageTitle'    => 'Detail Rincian Bayar',
            'headerTitle'  => 'Detail Rincian Bayar',
            'headerKicker' => (string) ($bill['invoice_number'] ?? 'INVOICE'),
            'headerSub'    => ($tenant['full_name'] ?? 'Penghuni') . ' · ' . ($room['room_number'] ?? ''),
            'backUrl'      => '/pengelola/tagihan',
            'activeTab'    => 'bills',
            'bill'         => $bill,
            'tenant'       => $tenant,
            'room'         => $room,
            'tenancy'      => $tenancy,
            'payments'     => $payments,
            'settings'     => $settings,
        ]);
    }

    public function recordCashPayment($billId)
    {
        $billModel    = new BillModel();
        $paymentModel = new PaymentModel();
        $bill         = $billModel->find((int) $billId);

        if (! $bill) {
            return redirect()->to('/pengelola/tagihan')->with('error', 'Tagihan tidak ditemukan.');
        }

        $remaining = (int) $bill['remaining_amount'];
        if ($remaining <= 0) {
            return redirect()->back()->with('error', 'Tagihan ini sudah lunas.');
        }

        $amount = (int) preg_replace('/\D+/', '', (string) $this->request->getPost('amount'));
        $note   = trim((string) $this->request->getPost('note'));

        if ($amount <= 0 || $amount > $remaining) {
            return redirect()->back()->withInput()->with('error', 'Nominal tunai harus antara Rp 1 dan ' . rupiah($remaining) . '.');
        }

        $db = db_connect();
        $db->transStart();

        $receiptNo = $this->nextReceiptNumber($paymentModel);
        $now       = date('Y-m-d H:i:s');

        $paymentId = $paymentModel->insert([
            'receipt_number'    => $receiptNo,
            'bill_id'           => (int) $bill['id'],
            'tenancy_id'        => (int) $bill['tenancy_id'],
            'tenant_id'         => (int) $bill['tenant_id'],
            'amount'            => $amount,
            'method'            => 'cash',
            'channel'           => 'Tunai (Cash)',
            'note'              => $note !== '' ? $note : 'Pembayaran tunai diterima oleh pengelola.',
            'status'            => 'confirmed',
            'submitted_at'      => $now,
            'confirmed_at'      => $now,
            'confirmed_by_name' => (string) session()->get('displayName'),
        ]);

        $newPaid = (int) $bill['paid_amount'] + $amount;
        $newRem  = max(0, (int) $bill['total_amount'] - $newPaid);

        $billModel->update((int) $bill['id'], [
            'paid_amount'      => $newPaid,
            'remaining_amount' => $newRem,
            'status'           => $newRem === 0 ? 'paid' : 'partial',
            'paid_at'          => $newRem === 0 ? date('Y-m-d') : $bill['paid_at'],
        ]);

        $db->transComplete();

        return redirect()->to('/pengelola/tagihan/' . $billId)
            ->with('success', 'Pembayaran tunai ' . rupiah($amount) . ' dicatat (' . $receiptNo . ').')
            ->with('lastReceiptPaymentId', $paymentId);
    }

    public function verifyPaymentView($paymentId)
    {
        $payment = (new PaymentModel())->find((int) $paymentId);
        if (! $payment) {
            return redirect()->to('/pengelola/tagihan')->with('error', 'Data pembayaran tidak ditemukan.');
        }

        $bill     = (new BillModel())->find((int) $payment['bill_id']);
        $tenant   = (new TenantModel())->find((int) $payment['tenant_id']);
        $room     = $bill ? (new RoomModel())->find((int) $bill['room_id']) : null;
        $settings = (new KostSettingModel())->getSettings();

        return view('admin/payment_verify', [
            'pageTitle'    => 'Verifikasi Pembayaran',
            'headerTitle'  => 'Periksa Bukti Transfer',
            'headerKicker' => (string) ($bill['invoice_number'] ?? 'VERIFIKASI'),
            'headerSub'    => ($tenant['full_name'] ?? 'Penghuni') . ' · ' . ($bill['invoice_number'] ?? ''),
            'backUrl'      => '/pengelola/tagihan/' . ($bill['id'] ?? ''),
            'activeTab'    => 'bills',
            'payment'      => $payment,
            'bill'         => $bill,
            'tenant'       => $tenant,
            'room'         => $room,
            'settings'     => $settings,
        ]);
    }

    public function confirmPayment($paymentId)
    {
        $paymentModel = new PaymentModel();
        $billModel    = new BillModel();
        $payment      = $paymentModel->find((int) $paymentId);

        if (! $payment || $payment['status'] !== 'pending') {
            return redirect()->to('/pengelola/tagihan')->with('error', 'Pembayaran sudah diproses sebelumnya.');
        }

        $bill = $billModel->find((int) $payment['bill_id']);
        if (! $bill) {
            return redirect()->to('/pengelola/tagihan')->with('error', 'Tagihan terkait tidak ditemukan.');
        }

        $db = db_connect();
        $db->transStart();

        $receiptNo = $this->nextReceiptNumber($paymentModel);
        $now       = date('Y-m-d H:i:s');

        $paymentModel->update((int) $paymentId, [
            'receipt_number'    => $receiptNo,
            'status'            => 'confirmed',
            'confirmed_at'      => $now,
            'confirmed_by_name' => (string) session()->get('displayName'),
        ]);

        $newPaid = (int) $bill['paid_amount'] + (int) $payment['amount'];
        $newRem  = max(0, (int) $bill['total_amount'] - $newPaid);

        $billModel->update((int) $bill['id'], [
            'paid_amount'      => $newPaid,
            'remaining_amount' => $newRem,
            'status'           => $newRem === 0 ? 'paid' : 'partial',
            'paid_at'          => $newRem === 0 ? date('Y-m-d') : $bill['paid_at'],
        ]);

        $db->transComplete();

        return redirect()->to('/pengelola/tagihan/' . $bill['id'])
            ->with('success', 'Pembayaran transfer dikonfirmasi! Kuitansi ' . $receiptNo . ' telah diterbitkan.')
            ->with('lastReceiptPaymentId', (int) $paymentId);
    }

    public function rejectPayment($paymentId)
    {
        $paymentModel = new PaymentModel();
        $payment      = $paymentModel->find((int) $paymentId);
        if (! $payment || $payment['status'] !== 'pending') {
            return redirect()->to('/pengelola/tagihan')->with('error', 'Pembayaran tidak valid untuk ditolak.');
        }

        $reason = trim((string) $this->request->getPost('rejection_reason'));
        if ($reason === '') {
            $reason = 'Bukti transfer tidak terbaca atau nominal belum sesuai rekening tujuan.';
        }

        $paymentModel->update((int) $paymentId, [
            'status'            => 'rejected',
            'rejection_reason'  => $reason,
            'confirmed_at'      => date('Y-m-d H:i:s'),
            'confirmed_by_name' => (string) session()->get('displayName'),
        ]);

        return redirect()->to('/pengelola/tagihan/' . $payment['bill_id'])
            ->with('success', 'Bukti transfer ditandai ditolak agar penghuni dapat mengunggah ulang.');
    }

    public function receipt($paymentId)
    {
        $payment = (new PaymentModel())->find((int) $paymentId);
        if (! $payment || $payment['status'] !== 'confirmed') {
            return redirect()->back()->with('error', 'Kuitansi hanya tersedia untuk pembayaran yang telah dikonfirmasi.');
        }

        $role     = session()->get('role');
        $tenantId = (int) session()->get('tenantId');

        if ($role !== 'admin' && (int) $payment['tenant_id'] !== $tenantId) {
            return redirect()->to('/penghuni/tagihan')->with('error', 'Anda tidak berhak melihat kuitansi ini.');
        }

        $bill     = (new BillModel())->find((int) $payment['bill_id']);
        $tenant   = (new TenantModel())->find((int) $payment['tenant_id']);
        $room     = $bill ? (new RoomModel())->find((int) $bill['room_id']) : null;
        $settings = (new KostSettingModel())->getSettings();

        return view('shared/receipt', [
            'pageTitle' => 'Kuitansi ' . ($payment['receipt_number'] ?? ''),
            'payment'   => $payment,
            'bill'      => $bill,
            'tenant'   => $tenant,
            'room'     => $room,
            'settings' => $settings,
            'backUrl'  => $role === 'admin'
                ? '/pengelola/tagihan/' . ($bill['id'] ?? '')
                : '/penghuni/tagihan/' . ($bill['id'] ?? ''),
        ]);
    }

    public function reports()
    {
        $tab         = $this->request->getGet('tab') === 'permits' ? 'permits' : 'complaints';
        $reports     = (new DamageReportModel())->orderBy('id', 'DESC')->findAll();
        $permits     = (new GuestPermitModel())->orderBy('id', 'DESC')->findAll();
        $settings    = (new KostSettingModel())->getSettings();

        $tenantsMap = [];
        foreach ((new TenantModel())->findAll() as $t) {
            $tenantsMap[(int) $t['id']] = $t;
        }
        $roomsMap = [];
        foreach ((new RoomModel())->findAll() as $r) {
            $roomsMap[(int) $r['id']] = $r;
        }

        return view('admin/reports', [
            'pageTitle'  => 'Keluhan & Izin Tamu',
            'headerTitle'=> 'Operasional Kos',
            'headerSub'  => count($reports) . ' Keluhan · ' . count($permits) . ' Izin Tamu',
            'activeTab'  => 'reports',
            'tab'        => $tab,
            'reports'    => $reports,
            'permits'    => $permits,
            'tenantsMap' => $tenantsMap,
            'roomsMap'   => $roomsMap,
            'settings'   => $settings,
        ]);
    }

    public function updateReportStatus($id)
    {
        $reportModel = new DamageReportModel();
        $report      = $reportModel->find((int) $id);
        if (! $report) {
            return redirect()->to('/pengelola/keluhan')->with('error', 'Laporan tidak ditemukan.');
        }

        $status        = (string) $this->request->getPost('status');
        $adminNote     = trim((string) $this->request->getPost('admin_note'));
        $visitSchedule = trim((string) $this->request->getPost('visit_schedule'));

        if (! in_array($status, ['pending', 'in_progress', 'resolved'], true)) {
            $status = $report['status'];
        }

        $now     = date('Y-m-d H:i:s');
        $payload = [
            'status'         => $status,
            'admin_note'     => $adminNote !== '' ? $adminNote : null,
            'visit_schedule' => $visitSchedule !== '' ? $visitSchedule : null,
        ];
        if ($status === 'in_progress' && empty($report['in_progress_at'])) {
            $payload['in_progress_at'] = $now;
        }
        if ($status === 'resolved' && empty($report['resolved_at'])) {
            if (empty($report['in_progress_at'])) {
                $payload['in_progress_at'] = $now;
            }
            $payload['resolved_at'] = $now;
        }

        $reportModel->update((int) $id, $payload);

        return redirect()->to('/pengelola/keluhan?tab=complaints')
            ->with('success', 'Status laporan ' . $report['ticket_number'] . ' diperbarui.');
    }

    public function reviewGuestPermit($id)
    {
        $permitModel = new GuestPermitModel();
        $permit      = $permitModel->find((int) $id);
        if (! $permit) {
            return redirect()->to('/pengelola/keluhan?tab=permits')->with('error', 'Izin tamu tidak ditemukan.');
        }

        $decision = $this->request->getPost('decision') === 'approved' ? 'approved' : 'rejected';
        $permitModel->update((int) $id, [
            'status'           => $decision,
            'reviewed_by_name' => (string) session()->get('displayName'),
            'reviewed_at'      => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('/pengelola/keluhan?tab=permits')
            ->with('success', 'Pengajuan tamu a.n. ' . $permit['guest_name'] . ' telah ' . ($decision === 'approved' ? 'disetujui' : 'ditolak') . '.');
    }

    private function adminHasNotifDot(): bool
    {
        $pendingPay  = (new PaymentModel())->where('status', 'pending')->countAllResults();
        $openReports = (new DamageReportModel())->where('status !=', 'resolved')->countAllResults();
        $pendingPerm = (new GuestPermitModel())->where('status', 'pending')->countAllResults();

        if ($pendingPay > 0 || $openReports > 0 || $pendingPerm > 0) {
            return true;
        }

        $todayTs         = strtotime(date('Y-m-d'));
        $tenancyStatuses = [];
        foreach ((new TenancyModel())->findAll() as $tenRow) {
            $tenancyStatuses[(int) $tenRow['id']] = (string) ($tenRow['status'] ?? '');
        }
        $openBills = (new BillModel())->whereIn('status', ['unpaid', 'partial'])->findAll();
        foreach ($openBills as $b) {
            $bTenId = (int) ($b['tenancy_id'] ?? 0);
            if (($tenancyStatuses[$bTenId] ?? '') === 'ended' && (int) ($b['paid_amount'] ?? 0) === 0) {
                continue;
            }
            if (! empty($b['due_date'])) {
                $dueTs = strtotime(substr((string) $b['due_date'], 0, 10));
                if ($dueTs && (int) floor(($dueTs - $todayTs) / 86400) <= 14) {
                    return true;
                }
            }
        }

        $activeTenancies = (new TenancyModel())->where('status', 'active')->findAll();
        foreach ($activeTenancies as $ten) {
            $diff = diff_months_rem($ten['end_date'] ?? null);
            if (! empty($diff['isUrgent'])) {
                return true;
            }
        }

        return false;
    }

    public function more()
    {
        $settings         = (new KostSettingModel())->getSettings();
        $publicRoomsCount = (new RoomModel())
            ->where('status', 'available')
            ->where('is_public', 1)
            ->countAllResults();

        return view('admin/more', [
            'pageTitle'        => 'Lainnya',
            'headerTitle'      => 'Lainnya',
            'headerSub'        => $settings['kost_name'] ?? 'Betcamp Kost',
            'activeTab'        => 'more',
            'settings'         => $settings,
            'publicRoomsCount' => $publicRoomsCount,
            'hasNotifDot'      => $this->adminHasNotifDot(),
        ]);
    }

    public function announcements()
    {
        $announcements = (new AnnouncementModel())->orderBy('published_date', 'DESC')->orderBy('id', 'DESC')->findAll();
        $settings      = (new KostSettingModel())->getSettings();

        return view('admin/announcements', [
            'pageTitle'     => 'Pengumuman Kos',
            'headerKicker'  => 'WARTA PENGELOLA',
            'headerTitle'   => 'Pengumuman',
            'backUrl'       => '/pengelola/lainnya',
            'announcements' => $announcements,
            'settings'      => $settings,
        ]);
    }

    public function rulesSettings()
    {
        $settings = (new KostSettingModel())->getSettings();

        return view('admin/rules_settings', [
            'pageTitle'    => 'Aturan Kos',
            'headerKicker' => 'PENGATURAN KOS',
            'headerTitle'  => 'Aturan Kos',
            'backUrl'      => '/pengelola/lainnya',
            'settings'     => $settings,
        ]);
    }

    public function feeSettings()
    {
        $settings = (new KostSettingModel())->getSettings();

        return view('admin/fee_settings', [
            'pageTitle'    => 'Rincian Biaya',
            'headerKicker' => 'PENGATURAN KOS',
            'headerTitle'  => 'Rincian Biaya',
            'backUrl'      => '/pengelola/lainnya',
            'settings'     => $settings,
        ]);
    }

    public function profile()
    {
        $settings = (new KostSettingModel())->getSettings();
        $user     = (new UserModel())->find((int) session()->get('userId'));

        return view('admin/profile', [
            'pageTitle'    => 'Profil Saya',
            'headerKicker' => 'AKUN PENGELOLA',
            'headerTitle'  => 'Profil Saya',
            'backUrl'      => '/pengelola/lainnya',
            'settings'     => $settings,
            'user'         => $user,
        ]);
    }

    public function updateProfile()
    {
        $userId      = (int) session()->get('userId');
        $userModel   = new UserModel();
        $user        = $userModel->find($userId);

        if (! $user) {
            return redirect()->to('/pengelola/profil')->with('error', 'Akun pengelola tidak ditemukan.');
        }

        $displayName = trim((string) $this->request->getPost('display_name'));
        $phone       = preg_replace('/\D+/', '', (string) $this->request->getPost('phone'));
        $newPassword = (string) $this->request->getPost('new_password');

        if ($displayName === '') {
            return redirect()->back()->with('error', 'Nama pengelola wajib diisi.');
        }

        $payload = [
            'display_name' => $displayName,
            'phone'        => $phone,
        ];

        if ($newPassword !== '') {
            if (mb_strlen($newPassword) < 6) {
                return redirect()->back()->with('error', 'Kata sandi baru minimal 6 karakter.');
            }
            $payload['password_hash'] = password_hash($newPassword, PASSWORD_DEFAULT);
        }

        $userModel->update($userId, $payload);
        session()->set('displayName', $displayName);

        return redirect()->to('/pengelola/profil')->with('success', 'Profil pengelola berhasil diperbarui.');
    }

    public function createAnnouncement()
    {
        $title    = trim((string) $this->request->getPost('title'));
        $body     = trim((string) $this->request->getPost('body'));
        $category = (string) $this->request->getPost('category');
        $scope    = trim((string) $this->request->getPost('affected_scope'));
        $duration = trim((string) $this->request->getPost('estimated_duration'));

        if (! in_array($category, ['Penting', 'Info Kos', 'Keamanan', 'Lingkungan'], true)) {
            $category = 'Info Kos';
        }
        if ($title === '' || $body === '') {
            return redirect()->back()->with('error', 'Judul dan isi pengumuman wajib diisi.');
        }

        (new AnnouncementModel())->insert([
            'title'              => $title,
            'body'               => $body,
            'category'           => $category,
            'affected_scope'     => $scope !== '' ? $scope : null,
            'estimated_duration' => $duration !== '' ? $duration : null,
            'author_name'        => (string) session()->get('displayName'),
            'published_date'     => date('Y-m-d'),
        ]);

        return redirect()->to('/pengelola/pengumuman')->with('success', 'Pengumuman baru dipublikasikan.');
    }

    public function deleteAnnouncement($id)
    {
        (new AnnouncementModel())->delete((int) $id);
        return redirect()->to('/pengelola/pengumuman')->with('success', 'Pengumuman dihapus.');
    }

    public function updateSettings()
    {
        $settingModel = new KostSettingModel();
        $current      = $settingModel->first();
        $scope        = (string) ($this->request->getPost('setting_scope') ?? 'all');

        $payload = ['updated_at' => date('Y-m-d H:i:s')];

        if ($scope === 'rules' || $scope === 'all') {
            $rulesRaw = (string) $this->request->getPost('rules_text');
            $rulesArr = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $rulesRaw) ?: [])));

            $payload['kost_name']            = trim((string) $this->request->getPost('kost_name')) ?: ($current['kost_name'] ?? 'Betcamp Kost');
            $payload['address']              = trim((string) $this->request->getPost('address'));
            $payload['manager_display_name'] = trim((string) $this->request->getPost('manager_display_name')) ?: ($current['manager_display_name'] ?? 'Pengelola');
            $payload['rules_json']           = json_encode($rulesArr);
        }

        if ($scope === 'fees' || $scope === 'all') {
            $payload['panjar_percent']       = max(0, min(100, (int) $this->request->getPost('panjar_percent')));
            $payload['bank_name']            = trim((string) $this->request->getPost('bank_name'));
            $payload['account_number']       = trim((string) $this->request->getPost('account_number'));
            $payload['account_holder']       = trim((string) $this->request->getPost('account_holder'));
            $payload['whatsapp_number']      = preg_replace('/\D+/', '', (string) $this->request->getPost('whatsapp_number'));
            $payload['default_monthly_rate'] = max(50000, (int) preg_replace('/\D+/', '', (string) $this->request->getPost('default_monthly_rate')));
        }

        if ($current) {
            $settingModel->update((int) $current['id'], $payload);
        } else {
            $defaults = $settingModel->getSettings();
            $settingModel->insert(array_merge($defaults, $payload));
        }

        $redirectTo = match ($scope) {
            'rules' => '/pengelola/aturan',
            'fees'  => '/pengelola/rincian-biaya',
            default => '/pengelola/lainnya',
        };

        return redirect()->to($redirectTo)->with('success', 'Pengaturan Betcamp Kost berhasil disimpan.');
    }

    private function schemeLabel(string $paymentScheme, int $duration): string
    {
        if ($paymentScheme === 'cicil' && $duration >= 2) {
            return $duration >= 12 ? 'Cicil 2× Setahun' : 'Cicil 1× Perbulan';
        }

        return 'Lunas di Awal';
    }

    private function createLeaseBills(
        int $tenancyId,
        int $tenantId,
        int $roomId,
        int $rate,
        int $duration,
        string $startDate,
        int $dueDay = 15,
        string $paymentScheme = 'lunas',
        int $initialDeposit = 0,
        bool $isExtension = false,
        string $depositMethod = 'transfer',
        int $previousDuration = 0,
        int $totalContractMonths = 0
    ): int {
        $billModel    = new BillModel();
        $paymentModel = new PaymentModel();
        if (! $isExtension && $billModel->where('tenancy_id', $tenancyId)->countAllResults() > 0) {
            return 0;
        }
        $safeDuration    = max(1, $duration);
        $safeRate        = max(0, $rate);
        $safeDueDay      = str_pad((string) max(1, min(28, $dueDay)), 2, '0', STR_PAD_LEFT);
        $useInstallment  = $paymentScheme === 'cicil' && $safeDuration >= 2;
        $stepMonths      = $useInstallment ? ($safeDuration >= 12 ? 6 : 1) : $safeDuration;

        $chunks = [];
        for ($offset = 0; $offset < $safeDuration; $offset += $stepMonths) {
            $chunks[] = [
                'offset' => $offset,
                'months' => min($stepMonths, $safeDuration - $offset),
            ];
        }

        $remainingDeposit = max(0, $initialDeposit);
        $maxBillId        = (int) (($billModel->selectMax('id')->first()['id'] ?? 0));
        $seqBase          = max($billModel->countAllResults() + 13, $maxBillId + 1);
        $year             = date('Y');
        $prefixLabel      = $isExtension ? 'Perpanjangan' : 'Sewa';
        $totalChunks      = count($chunks);
        $safePrevDur      = max(0, $previousDuration);
        $safeTotalDur     = max($safeDuration, $totalContractMonths);
        $nowDt            = date('Y-m-d H:i:s');
        $safeMethod       = $depositMethod === 'cash' ? 'cash' : 'transfer';
        $depositChannel   = $safeMethod === 'cash' ? 'Tunai (Panjar Awal)' : 'Transfer Bank (Panjar Awal)';

        foreach ($chunks as $idx => $chunk) {
            $chunkStartDt = (new DateTimeImmutable($startDate))->modify("+{$chunk['offset']} months");
            $chunkStart   = $chunkStartDt->format('Y-m-d');
            $chunkEnd     = $chunkStartDt->modify("+{$chunk['months']} months")->format('Y-m-d');
            $chunkMonth   = substr($chunkStart, 0, 7);
            $totalAmount  = $safeRate * $chunk['months'];
            $paidAmount   = min($totalAmount, $remainingDeposit);
            $remainingDeposit = max(0, $remainingDeposit - $paidAmount);
            $remainingAmount  = max(0, $totalAmount - $paidAmount);
            $dueDate      = "{$chunkMonth}-{$safeDueDay}";

            if (! $useInstallment) {
                $installmentLabel = $remainingAmount === 0
                    ? 'Lunas'
                    : ($paidAmount > 0 ? 'Cicilan Aktif' : 'Lunas di Awal');
            } elseif ($stepMonths === 6) {
                $installmentLabel = 'Cicil 2× Setahun (' . ($idx + 1) . "/{$totalChunks})";
            } elseif ($isExtension && $safeTotalDur > $safeDuration) {
                $installmentLabel = 'Cicil Bulanan (' . ($safePrevDur + $idx + 1) . "/{$safeTotalDur})";
            } else {
                $installmentLabel = 'Cicil Bulanan (' . ($idx + 1) . "/{$totalChunks})";
            }

            $periodLabel = "{$prefixLabel} {$chunk['months']} Bln (" . tgl_id($chunkStart) . ' - ' . tgl_id($chunkEnd) . ')';
            $status      = $remainingAmount === 0 ? 'paid' : ($paidAmount > 0 ? 'partial' : 'unpaid');

            $billId = $billModel->insert([
                'invoice_number'    => '#INV-' . $year . '-' . str_pad((string) ($seqBase + $idx), 4, '0', STR_PAD_LEFT),
                'tenancy_id'        => $tenancyId,
                'tenant_id'         => $tenantId,
                'room_id'           => $roomId,
                'period_label'      => mb_substr($periodLabel, 0, 80),
                'period_month'      => $chunkMonth,
                'total_amount'      => $totalAmount,
                'paid_amount'       => $paidAmount,
                'remaining_amount'  => $remainingAmount,
                'due_date'          => $dueDate,
                'status'            => $status,
                'paid_at'           => $status === 'paid' ? date('Y-m-d') : null,
                'installment_label' => mb_substr($installmentLabel, 0, 40),
            ]);

            if ($paidAmount > 0 && $billId) {
                $receiptNo = $this->nextReceiptNumber($paymentModel);
                $paymentModel->insert([
                    'receipt_number'    => $receiptNo,
                    'bill_id'           => (int) $billId,
                    'tenancy_id'        => $tenancyId,
                    'tenant_id'         => $tenantId,
                    'amount'            => $paidAmount,
                    'method'            => $safeMethod,
                    'channel'           => $depositChannel,
                    'note'              => 'Pembayaran panjar awal kontrak sewa.',
                    'status'            => 'confirmed',
                    'submitted_at'      => $nowDt,
                    'confirmed_at'      => $nowDt,
                    'confirmed_by_name' => (string) (session()->get('displayName') ?: 'Pengelola'),
                ]);
            }
        }

        return $totalChunks;
    }

    private function cleanupEndedTenancyUnpaidBills(int $tenancyId): void
    {
        if ($tenancyId <= 0) {
            return;
        }
        $billModel    = new BillModel();
        $paymentModel = new PaymentModel();
        $bills        = $billModel->where('tenancy_id', $tenancyId)->findAll();
        if (empty($bills)) {
            return;
        }
        $activePays = $paymentModel
            ->where('tenancy_id', $tenancyId)
            ->where('status !=', 'rejected')
            ->findAll();
        $lockedBillIds = array_unique(array_map(static fn ($p) => (int) ($p['bill_id'] ?? 0), $activePays));

        $deletableIds = [];
        foreach ($bills as $b) {
            $bId = (int) ($b['id'] ?? 0);
            if ((int) ($b['paid_amount'] ?? 0) === 0 && ($b['status'] ?? '') === 'unpaid' && ! in_array($bId, $lockedBillIds, true)) {
                $deletableIds[] = $bId;
            }
        }
        if (! empty($deletableIds)) {
            $billModel->whereIn('id', $deletableIds)->delete();
        }
    }

    private function nextReceiptNumber(PaymentModel $paymentModel): string
    {
        $confirmedCount = $paymentModel->where('status', 'confirmed')->countAllResults() + 13;
        return 'KW-' . date('Y') . '-' . str_pad((string) $confirmedCount, 4, '0', STR_PAD_LEFT);
    }

    private function ensureTenantPlannedColumns(): void
    {
        $db = db_connect();
        try {
            if (! $db->fieldExists('planned_duration_months', 'tenants')) {
                $db->query("ALTER TABLE tenants ADD COLUMN planned_duration_months INT UNSIGNED NULL AFTER current_tenancy_id");
            }
            if (! $db->fieldExists('planned_start_date', 'tenants')) {
                $db->query("ALTER TABLE tenants ADD COLUMN planned_start_date DATE NULL AFTER planned_duration_months");
            }
            if (! $db->fieldExists('planned_payment_scheme', 'tenants')) {
                $db->query("ALTER TABLE tenants ADD COLUMN planned_payment_scheme ENUM('lunas','cicil') NULL DEFAULT 'lunas' AFTER planned_start_date");
            }
        } catch (\Throwable $e) {
            // Ignore if DB engine already matches or lacks DDL permissions; migration handles fresh setup
        }
    }
}
