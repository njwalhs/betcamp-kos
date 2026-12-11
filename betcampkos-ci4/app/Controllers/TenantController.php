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

class TenantController extends BaseController
{
    private function getContext(): array
    {
        $userId      = (int) session()->get('userId');
        $email       = (string) session()->get('email');
        $tenantModel = new TenantModel();

        $tenant = $tenantModel->where('user_id', $userId)->first()
            ?? $tenantModel->where('email', $email)->first();

        $tenancy = null;
        $room    = null;

        if ($tenant) {
            session()->set('tenantId', (int) $tenant['id']);
            if (! empty($tenant['current_tenancy_id'])) {
                $tenancy = (new TenancyModel())->find((int) $tenant['current_tenancy_id']);
            }
            if (! empty($tenant['current_room_id'])) {
                $room = (new RoomModel())->find((int) $tenant['current_room_id']);
            }
        }

        $settings = (new KostSettingModel())->getSettings();

        return [$tenant, $tenancy, $room, $settings];
    }

    public function home()
    {
        [$tenant, $tenancy, $room, $settings] = $this->getContext();

        $billModel         = new BillModel();
        $paymentModel      = new PaymentModel();
        $reportModel       = new DamageReportModel();
        $permitModel       = new GuestPermitModel();
        $announcementModel = new AnnouncementModel();

        $bills                 = [];
        $contractBills         = [];
        $activeBill            = null;
        $openReports           = 0;
        $permitsCount          = 0;
        $pendingPay            = 0;
        $totalContractAmount   = 0;
        $totalContractPaid     = 0;
        $totalContractRemaining = 0;

        if ($tenant) {
            $bills = $billModel->where('tenant_id', $tenant['id'])
                ->orderBy('due_date', 'ASC')
                ->orderBy('id', 'ASC')
                ->findAll();

            if ($tenancy) {
                $contractBills = array_values(array_filter(
                    $bills,
                    static fn ($b) => (int) ($b['tenancy_id'] ?? 0) === (int) $tenancy['id']
                ));
            } else {
                $contractBills = $bills;
            }

            foreach ($contractBills as $b) {
                $totalContractAmount    += (int) ($b['total_amount'] ?? 0);
                $totalContractPaid      += (int) ($b['paid_amount'] ?? 0);
                $totalContractRemaining += (int) ($b['remaining_amount'] ?? 0);
                if (! $activeBill && ($b['status'] ?? '') !== 'paid') {
                    $activeBill = $b;
                }
            }
            if (! $activeBill && ! empty($contractBills)) {
                $activeBill = $contractBills[0];
            }

            if ($totalContractAmount === 0 && $tenancy) {
                $totalContractAmount    = (int) ($tenancy['monthly_rate'] ?? 0) * max(1, (int) ($tenancy['duration_months'] ?? 1));
                $totalContractPaid      = (int) ($tenancy['initial_deposit'] ?? 0);
                $totalContractRemaining = max(0, $totalContractAmount - $totalContractPaid);
            }

            $pendingPay   = $paymentModel->where('tenant_id', $tenant['id'])->where('status', 'pending')->countAllResults();
            $openReports  = $reportModel->where('tenant_id', $tenant['id'])->where('status !=', 'resolved')->countAllResults();
            $permitsCount = $permitModel->where('tenant_id', $tenant['id'])->where('status', 'pending')->countAllResults();
        }

        $panjarPct     = max(0, min(100, (int) ($settings['panjar_percent'] ?? 10)));
        $panjarAmount  = (int) round(($totalContractAmount * $panjarPct) / 100);
        $announcements = $announcementModel->orderBy('published_date', 'DESC')->orderBy('id', 'DESC')->findAll(4);
        $countdown     = diff_months_rem($tenancy['end_date'] ?? null);

        $todayTs   = strtotime(date('Y-m-d'));
        $daysToDue = ($activeBill && ! empty($activeBill['due_date']))
            ? (int) floor((strtotime(substr((string) $activeBill['due_date'], 0, 10)) - $todayTs) / 86400)
            : 999;
        $hasBillAlert  = $activeBill && (int) $activeBill['remaining_amount'] > 0 && $daysToDue <= 14;
        $hasLeaseAlert = $tenancy && ! empty($countdown['isUrgent']);

        return view('tenant/home', [
            'pageTitle'              => 'Beranda',
            'headerTitle'            => 'Beranda',
            'activeTab'              => 'home',
            'hasNotifDot'            => $hasBillAlert || $hasLeaseAlert,
            'tenant'                 => $tenant,
            'tenancy'                => $tenancy,
            'room'                   => $room,
            'settings'               => $settings,
            'activeBill'             => $activeBill,
            'contractBillsCount'     => count($contractBills),
            'totalContractAmount'    => $totalContractAmount,
            'totalContractPaid'      => $totalContractPaid,
            'totalContractRemaining' => $totalContractRemaining,
            'panjarPct'              => $panjarPct,
            'panjarAmount'           => $panjarAmount,
            'countdown'              => $countdown,
            'pendingPay'             => $pendingPay,
            'openReports'            => $openReports,
            'permitsCount'           => $permitsCount,
            'announcements'          => $announcements,
        ]);
    }

    public function bills()
    {
        [$tenant, $tenancy, $room, $settings] = $this->getContext();

        $billModel    = new BillModel();
        $paymentModel = new PaymentModel();
        $roomModel    = new RoomModel();

        $rawMonth      = trim((string) ($this->request->getGet('month') ?? date('Y-m')));
        $selectedMonth = preg_match('/^\d{4}-\d{2}$/', $rawMonth) ? $rawMonth : date('Y-m');
        $monthDt       = new \DateTimeImmutable($selectedMonth . '-01');
        $prevMonth     = $monthDt->modify('-1 month')->format('Y-m');
        $nextMonth     = $monthDt->modify('+1 month')->format('Y-m');
        $monthLabel    = month_label($selectedMonth);

        $bills          = [];
        $paymentsByBill = [];
        $roomsMap       = [];

        foreach ($roomModel->findAll() as $rm) {
            $roomsMap[(int) $rm['id']] = $rm;
        }

        if ($tenant) {
            $paymentModel->syncUnrecordedInitialDeposits('Pengelola');
            $allBills = $billModel->where('tenant_id', $tenant['id'])->orderBy('id', 'ASC')->findAll();
            $payments = $paymentModel->where('tenant_id', $tenant['id'])->orderBy('id', 'DESC')->findAll();
            foreach ($payments as $p) {
                $paymentsByBill[(int) $p['bill_id']][] = $p;
            }

            if ($tenancy) {
                $allBills = array_values(array_filter(
                    $allBills,
                    static fn ($b) => (int) ($b['tenancy_id'] ?? 0) === (int) $tenancy['id']
                ));
            } else {
                $tenancyStatuses = [];
                foreach ((new TenancyModel())->where('tenant_id', $tenant['id'])->findAll() as $ten) {
                    $tenancyStatuses[(int) $ten['id']] = (string) ($ten['status'] ?? '');
                }
                $allBills = array_values(array_filter($allBills, static function ($b) use ($tenancyStatuses, $paymentsByBill) {
                    $tid = (int) ($b['tenancy_id'] ?? 0);
                    if (($tenancyStatuses[$tid] ?? '') === 'active') {
                        return true;
                    }
                    $bId       = (int) ($b['id'] ?? 0);
                    $hasPayAct = ! empty(array_filter($paymentsByBill[$bId] ?? [], static fn ($p) => ($p['status'] ?? '') !== 'rejected'));
                    return (int) ($b['paid_amount'] ?? 0) > 0 || ($b['status'] ?? '') !== 'unpaid' || $hasPayAct;
                }));
            }

            // Deduplicate accidental exact duplicate period rows in the same tenancy
            $deduped = [];
            foreach ($allBills as $b) {
                $pm = (string) ($b['period_month'] ?? '');
                if ($pm === '') {
                    $pm = substr((string) ($b['due_date'] ?? ''), 0, 7);
                }
                $key = ((int) ($b['tenancy_id'] ?? 0)) . '|' . $pm . '|' . trim((string) ($b['period_label'] ?? '')) . '|' . ((int) ($b['total_amount'] ?? 0));
                if (! isset($deduped[$key])) {
                    $deduped[$key] = $b;
                    continue;
                }
                $currId  = (int) ($b['id'] ?? 0);
                $prevId  = (int) ($deduped[$key]['id'] ?? 0);
                $currAct = (int) ($b['paid_amount'] ?? 0) > 0 || ! empty($paymentsByBill[$currId]);
                $prevAct = (int) ($deduped[$key]['paid_amount'] ?? 0) > 0 || ! empty($paymentsByBill[$prevId]);
                if ($currAct && ! $prevAct) {
                    $deduped[$key] = $b;
                }
            }

            $bills = array_values(array_filter(array_values($deduped), static function ($b) use ($selectedMonth) {
                $pm = (string) ($b['period_month'] ?? '');
                if ($pm === '') {
                    $pm = substr((string) ($b['due_date'] ?? ''), 0, 7);
                }
                return $pm === $selectedMonth;
            }));
        }

        return view('tenant/bills', [
            'pageTitle'      => 'Tagihan Saya',
            'headerTitle'    => 'Tagihan Saya',
            'headerSub'      => ($room ? $room['room_number'] . ' · ' : '') . $monthLabel,
            'activeTab'      => 'bills',
            'selectedMonth'  => $selectedMonth,
            'prevMonth'      => $prevMonth,
            'nextMonth'      => $nextMonth,
            'monthLabel'     => $monthLabel,
            'tenant'         => $tenant,
            'tenancy'        => $tenancy,
            'room'           => $room,
            'settings'       => $settings,
            'bills'          => $bills,
            'paymentsByBill' => $paymentsByBill,
            'roomsMap'       => $roomsMap,
        ]);
    }

    private function getBillPaymentRule(array $bill, ?array $tenancy, array $settings): array
    {
        $billModel    = new BillModel();
        $paymentModel = new PaymentModel();

        $tenancyId     = (int) ($bill['tenancy_id'] ?? 0);
        $tenancyBills  = $tenancyId > 0
            ? $billModel->where('tenancy_id', $tenancyId)->orderBy('due_date', 'ASC')->orderBy('id', 'ASC')->findAll()
            : $billModel->where('tenant_id', $bill['tenant_id'])->orderBy('due_date', 'ASC')->orderBy('id', 'ASC')->findAll();

        $firstBillId         = ! empty($tenancyBills) ? (int) $tenancyBills[0]['id'] : (int) $bill['id'];
        $isFirstContractBill = $firstBillId === (int) $bill['id'];

        $totalContractAmount = 0;
        foreach ($tenancyBills as $tb) {
            $totalContractAmount += (int) ($tb['total_amount'] ?? 0);
        }
        if ($totalContractAmount <= 0 && $tenancy) {
            $totalContractAmount = (int) ($tenancy['monthly_rate'] ?? 0) * max(1, (int) ($tenancy['duration_months'] ?? 1));
        }
        if ($totalContractAmount <= 0) {
            $totalContractAmount = (int) ($bill['total_amount'] ?? 0);
        }

        $panjarPct     = max(0, min(100, (int) ($settings['panjar_percent'] ?? 10)));
        $panjarAmount  = (int) round(($totalContractAmount * $panjarPct) / 100);
        $remaining     = (int) ($bill['remaining_amount'] ?? 0);
        $paidAmount    = (int) ($bill['paid_amount'] ?? 0);
        $hasBillPay    = $paymentModel->where('bill_id', (int) $bill['id'])
            ->whereIn('status', ['pending', 'confirmed'])
            ->countAllResults() > 0;

        $canPayPanjar = $isFirstContractBill
            && $remaining > 0
            && $paidAmount === 0
            && ! $hasBillPay
            && (int) ($tenancy['initial_deposit'] ?? 0) === 0
            && $panjarAmount > 0
            && $panjarAmount < $remaining;

        return [
            'isFirstContractBill' => $isFirstContractBill,
            'canPayPanjar'        => $canPayPanjar,
            'panjarPct'           => $panjarPct,
            'panjarAmount'        => $panjarAmount,
            'totalContractAmount' => $totalContractAmount,
            'remaining'           => $remaining,
            'isAfterPanjar'       => $paidAmount > 0 && $remaining > 0,
        ];
    }

    public function billDetail($id)
    {
        [$tenant, $tenancy, $room, $settings] = $this->getContext();

        if (! $tenant) {
            return redirect()->to('/penghuni')->with('error', 'Profil penghuni belum terhubung.');
        }

        $billModel    = new BillModel();
        $paymentModel = new PaymentModel();
        $bill         = $billModel->find((int) $id);

        if (! $bill || (int) $bill['tenant_id'] !== (int) $tenant['id']) {
            return redirect()->to('/penghuni/tagihan')->with('error', 'Tagihan tidak ditemukan.');
        }

        $paymentModel->syncUnrecordedInitialDeposits('Pengelola');
        $billRoom    = (new RoomModel())->find((int) $bill['room_id']);
        $payments    = $paymentModel->where('bill_id', $bill['id'])->orderBy('id', 'DESC')->findAll();
        $billTenancy = ! empty($bill['tenancy_id']) ? (new TenancyModel())->find((int) $bill['tenancy_id']) : $tenancy;
        $payRule     = $this->getBillPaymentRule($bill, $billTenancy, $settings);

        return view('tenant/bill_detail', [
            'pageTitle'    => 'Detail Tagihan',
            'headerTitle'  => 'Detail Tagihan',
            'headerKicker' => (string) ($bill['invoice_number'] ?? 'INVOICE'),
            'headerSub'    => (string) ($bill['period_label'] ?? ''),
            'backUrl'      => '/penghuni/tagihan',
            'activeTab'    => 'bills',
            'tenant'       => $tenant,
            'tenancy'      => $billTenancy,
            'room'         => $billRoom ?? $room,
            'settings'     => $settings,
            'bill'         => $bill,
            'payments'     => $payments,
            'payRule'      => $payRule,
        ]);
    }

    public function uploadTransferProof($billId)
    {
        [$tenant, $tenancy, , $settings] = $this->getContext();
        if (! $tenant) {
            return redirect()->to('/penghuni')->with('error', 'Profil penghuni tidak ditemukan.');
        }

        $billModel = new BillModel();
        $bill      = $billModel->find((int) $billId);
        if (! $bill || (int) $bill['tenant_id'] !== (int) $tenant['id']) {
            return redirect()->to('/penghuni/tagihan')->with('error', 'Tagihan tidak valid.');
        }

        $remaining = (int) $bill['remaining_amount'];
        if ($remaining <= 0) {
            return redirect()->to('/penghuni/tagihan/' . $billId)->with('error', 'Tagihan ini sudah lunas.');
        }

        $billTenancy    = ! empty($bill['tenancy_id']) ? (new TenancyModel())->find((int) $bill['tenancy_id']) : $tenancy;
        $payRule        = $this->getBillPaymentRule($bill, $billTenancy, $settings);
        $expectedAmount = $payRule['canPayPanjar'] ? (int) $payRule['panjarAmount'] : $remaining;

        $amount  = (int) preg_replace('/\D+/', '', (string) $this->request->getPost('amount'));
        $channel = trim((string) $this->request->getPost('channel'));
        $note    = trim((string) $this->request->getPost('note'));

        if ($amount !== $expectedAmount) {
            $expectedLabel = $payRule['canPayPanjar']
                ? rupiah($expectedAmount) . " (Panjar {$payRule['panjarPct']}%)"
                : rupiah($expectedAmount);
            return redirect()->back()->withInput()->with('error', 'Nominal transfer tidak bisa diubah manual. Wajib membayar ' . $expectedLabel . '.');
        }
        if ($channel === '') {
            $channel = 'Transfer Bank';
        }

        $file = $this->request->getFile('proof_image');
        if (! $file || ! $file->isValid() || $file->hasMoved()) {
            return redirect()->back()->withInput()->with('error', 'Silakan pilih foto bukti transfer yang valid (JPG/PNG/WEBP, maks 4MB).');
        }

        $mime = $file->getMimeType();
        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return redirect()->back()->withInput()->with('error', 'Format foto harus JPG, PNG, atau WEBP.');
        }
        if ($file->getSizeByUnit('kb') > 4096) {
            return redirect()->back()->withInput()->with('error', 'Ukuran gambar bukti transfer maksimal 4 MB.');
        }

        $uploadDir = FCPATH . 'uploads/proofs';
        if (! is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }
        $newName = $file->getRandomName();
        $file->move($uploadDir, $newName);

        if ($payRule['canPayPanjar'] && $amount === $payRule['panjarAmount']) {
            if ($note === '') {
                $note = 'Panjar ' . $payRule['panjarPct'] . '% dari total tagihan sewa.';
            } elseif (! str_contains(mb_strtolower($note), 'panjar')) {
                $note = 'Panjar ' . $payRule['panjarPct'] . '% · ' . $note;
            }
        }

        (new PaymentModel())->insert([
            'receipt_number' => null,
            'bill_id'        => (int) $bill['id'],
            'tenancy_id'     => (int) $bill['tenancy_id'],
            'tenant_id'      => (int) $tenant['id'],
            'amount'         => $amount,
            'method'         => 'transfer',
            'channel'        => $channel,
            'proof_path'     => 'uploads/proofs/' . $newName,
            'note'           => $note !== '' ? $note : null,
            'status'         => 'pending',
            'submitted_at'   => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('/penghuni/tagihan/' . $billId)
            ->with('success', 'Bukti transfer berhasil dikirim dan sedang menunggu verifikasi pengelola.');
    }

    public function reports()
    {
        [$tenant, $tenancy, $room, $settings] = $this->getContext();

        $reports = [];
        if ($tenant) {
            $reports = (new DamageReportModel())
                ->where('tenant_id', $tenant['id'])
                ->orderBy('id', 'DESC')
                ->findAll();
        }

        return view('tenant/reports', [
            'pageTitle'   => 'Laporan & Keluhan',
            'headerTitle' => 'Laporan & Keluhan',
            'headerSub'   => $room ? ($room['room_number'] . ' · Fasilitas, Kebisingan & Keluhan') : 'Keluhan Penghuni',
            'activeTab'   => 'reports',
            'tenant'      => $tenant,
            'tenancy'     => $tenancy,
            'room'        => $room,
            'settings'    => $settings,
            'reports'     => $reports,
        ]);
    }

    public function submitReport()
    {
        [$tenant, $tenancy, $room] = $this->getContext();
        if (! $tenant) {
            return redirect()->to('/penghuni/lapor')->with('error', 'Profil penghuni belum terhubung.');
        }

        $locationType   = $this->request->getPost('location_type') === 'shared' ? 'shared' : 'room';
        $locationLabel  = trim((string) $this->request->getPost('location_label'));
        $reportCategory = (string) $this->request->getPost('report_category');
        $title          = trim((string) $this->request->getPost('title'));
        $description    = trim((string) $this->request->getPost('description'));

        $roomDefault = (string) ($room['room_number'] ?? 'Kamar Penghuni');
        if ($locationType === 'room' && $locationLabel === '') {
            $locationLabel = $roomDefault;
        }
        if ($locationType === 'shared' && ($locationLabel === '' || $locationLabel === $roomDefault)) {
            $locationLabel = 'Area Bersama Kos';
        }

        if (mb_strlen($title) < 4 || mb_strlen($description) < 8) {
            return redirect()->back()->withInput()->with('error', 'Judul keluhan (min. 4 huruf) dan deskripsi detail (min. 8 huruf) wajib diisi.');
        }

        if ($reportCategory === 'noise' && ! str_starts_with(mb_strtolower($title), '[kebisingan]')) {
            $title = '[Kebisingan] ' . $title;
        } elseif ($reportCategory === 'other' && ! str_starts_with(mb_strtolower($title), '[keluhan umum]')) {
            $title = '[Keluhan Umum] ' . $title;
        }

        $photoPaths = [];
        $files      = $this->request->getFileMultiple('photos');
        if (is_array($files)) {
            $uploadDir = FCPATH . 'uploads/reports';
            if (! is_dir($uploadDir)) {
                mkdir($uploadDir, 0775, true);
            }
            foreach (array_slice($files, 0, 3) as $file) {
                if ($file && $file->isValid() && ! $file->hasMoved()) {
                    $mime = $file->getMimeType();
                    if (in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) && $file->getSizeByUnit('kb') <= 4096) {
                        $newName = $file->getRandomName();
                        $file->move($uploadDir, $newName);
                        $photoPaths[] = 'uploads/reports/' . $newName;
                    }
                }
            }
        }

        $reportModel = new DamageReportModel();
        $nextSeq     = $reportModel->countAllResults() + 43;
        $ticket      = '#LPR-' . date('Y') . '-' . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);

        $reportModel->insert([
            'ticket_number'  => $ticket,
            'tenant_id'      => (int) $tenant['id'],
            'room_id'        => $room ? (int) $room['id'] : null,
            'location_type'  => $locationType,
            'location_label' => $locationLabel,
            'title'          => mb_substr($title, 0, 140),
            'description'    => $description,
            'photos_json'    => json_encode($photoPaths),
            'status'         => 'pending',
            'reported_at'    => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('/penghuni/lapor')
            ->with('success', 'Laporan ' . $ticket . ' telah dikirim ke pengelola.');
    }

    public function catalog()
    {
        $roomModel = new RoomModel();
        $settings  = (new KostSettingModel())->getSettings();

        $filterStatus = (string) ($this->request->getGet('status') ?? 'all');
        $q            = trim((string) ($this->request->getGet('q') ?? ''));

        $builder = $roomModel;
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

        $allRooms       = $roomModel->findAll();
        $availableCount = count(array_filter($allRooms, static fn ($r) => ($r['status'] ?? '') === 'available'));

        return view('catalog/public', [
            'pageTitle'      => 'Katalog Kamar',
            'headerTitle'    => 'Katalog Kamar',
            'activeTab'      => 'catalog',
            'rooms'          => $rooms,
            'availableCount' => $availableCount,
            'totalPublic'    => count($allRooms),
            'filterStatus'   => $filterStatus,
            'searchQuery'    => $q,
            'settings'       => $settings,
            'isTenantShell'  => true,
        ]);
    }

    public function guestPermits()
    {
        [$tenant, $tenancy, $room, $settings] = $this->getContext();

        $permits = [];
        if ($tenant) {
            $permits = (new GuestPermitModel())
                ->where('tenant_id', $tenant['id'])
                ->orderBy('id', 'DESC')
                ->findAll();
        }

        $referer     = (string) $this->request->getServer('HTTP_REFERER');
        $refererPath = $referer !== '' ? (string) parse_url($referer, PHP_URL_PATH) : '';
        if (
            $refererPath !== ''
            && str_starts_with($refererPath, '/penghuni/')
            && ! str_starts_with($refererPath, '/penghuni/izin-tamu')
        ) {
            session()->set('guest_permit_back_url', $refererPath);
        } elseif ($refererPath === '' || ($refererPath !== '/penghuni/izin-tamu' && ! str_starts_with($refererPath, '/penghuni/izin-tamu'))) {
            session()->set('guest_permit_back_url', '/penghuni/lainnya');
        }

        $backUrl = (string) (session()->get('guest_permit_back_url') ?: '/penghuni/lainnya');

        return view('tenant/guest_permit', [
            'pageTitle'    => 'Izin Tamu Menginap',
            'headerTitle'  => 'Izin Tamu Menginap',
            'headerKicker' => strtoupper($room['room_number'] ?? 'TATA TERTIB KOS'),
            'headerSub'    => $room ? ($room['room_number'] . ' · Maks. 3 Malam Beruntun') : 'Tata Tertib Betcamp Kost',
            'backUrl'      => $backUrl,
            'activeTab'    => 'more',
            'tenant'       => $tenant,
            'tenancy'      => $tenancy,
            'room'         => $room,
            'settings'     => $settings,
            'permits'      => $permits,
        ]);
    }

    public function submitGuestPermit()
    {
        [$tenant, $tenancy, $room] = $this->getContext();
        if (! $tenant) {
            return redirect()->to('/penghuni/izin-tamu')->with('error', 'Profil penghuni belum tersedia.');
        }

        $guestName    = trim((string) $this->request->getPost('guest_name'));
        $relationship = trim((string) $this->request->getPost('relationship'));
        $checkIn      = trim((string) $this->request->getPost('check_in_date'));
        $checkOut     = trim((string) $this->request->getPost('check_out_date'));
        $purpose      = trim((string) $this->request->getPost('purpose'));

        if ($guestName === '' || $relationship === '' || $checkIn === '' || $checkOut === '' || $purpose === '') {
            return redirect()->back()->withInput()->with('error', 'Semua kolom formulir izin tamu wajib diisi.');
        }

        $inTs  = strtotime($checkIn);
        $outTs = strtotime($checkOut);
        if (! $inTs || ! $outTs || $outTs <= $inTs) {
            return redirect()->back()->withInput()->with('error', 'Tanggal selesai menginap harus setelah tanggal mulai menginap.');
        }

        $nights = (int) round(($outTs - $inTs) / 86400);
        if ($nights > 3) {
            return redirect()->back()->withInput()->with('error', 'Sesuai tata tertib kos, izin tamu menginap maksimal 3 malam beruntun.');
        }

        $idPhotoPath = null;
        $file        = $this->request->getFile('id_photo');
        if ($file && $file->isValid() && ! $file->hasMoved()) {
            $mime = $file->getMimeType();
            if (in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) && $file->getSizeByUnit('kb') <= 4096) {
                $uploadDir = FCPATH . 'uploads/permits';
                if (! is_dir($uploadDir)) {
                    mkdir($uploadDir, 0775, true);
                }
                $newName = $file->getRandomName();
                $file->move($uploadDir, $newName);
                $idPhotoPath = 'uploads/permits/' . $newName;
            }
        }

        (new GuestPermitModel())->insert([
            'tenant_id'      => (int) $tenant['id'],
            'room_number'    => $room['room_number'] ?? 'Kamar Kos',
            'guest_name'     => $guestName,
            'relationship'   => $relationship,
            'check_in_date'  => $checkIn,
            'check_out_date' => $checkOut,
            'nights_count'   => max(1, min(3, $nights)),
            'purpose'        => $purpose,
            'id_photo_path'  => $idPhotoPath,
            'status'         => 'pending',
        ]);

        return redirect()->to('/penghuni/izin-tamu')->with('success', 'Pengajuan izin tamu berhasil dikirim ke pengelola.');
    }

    public function cancelGuestPermit($id)
    {
        [$tenant] = $this->getContext();
        if (! $tenant) {
            return redirect()->to('/penghuni/izin-tamu');
        }

        $permitModel = new GuestPermitModel();
        $permit      = $permitModel->find((int) $id);
        if ($permit && (int) $permit['tenant_id'] === (int) $tenant['id'] && $permit['status'] === 'pending') {
            $permitModel->update((int) $id, ['status' => 'cancelled']);
            return redirect()->to('/penghuni/izin-tamu')->with('success', 'Pengajuan izin tamu dibatalkan.');
        }

        return redirect()->to('/penghuni/izin-tamu')->with('error', 'Izin tamu tidak dapat dibatalkan.');
    }

    private function tenantHasNotifDot(?array $tenant, ?array $tenancy): bool
    {
        if ($tenancy) {
            $countdown = diff_months_rem($tenancy['end_date'] ?? null);
            if (! empty($countdown['isUrgent'])) {
                return true;
            }
        }
        if ($tenant) {
            $todayTs = strtotime(date('Y-m-d'));
            $bills   = (new BillModel())
                ->where('tenant_id', $tenant['id'])
                ->whereIn('status', ['unpaid', 'partial'])
                ->findAll();
            foreach ($bills as $b) {
                if ((int) ($b['remaining_amount'] ?? 0) > 0 && ! empty($b['due_date'])) {
                    $dueTs = strtotime(substr((string) $b['due_date'], 0, 10));
                    if ($dueTs && (int) floor(($dueTs - $todayTs) / 86400) <= 14) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    public function more()
    {
        [$tenant, $tenancy, $room, $settings] = $this->getContext();

        return view('tenant/more', [
            'pageTitle'   => 'Lainnya',
            'headerTitle' => 'Lainnya',
            'headerSub'   => $tenant['email'] ?? session()->get('email'),
            'activeTab'   => 'more',
            'hasNotifDot' => $this->tenantHasNotifDot($tenant, $tenancy),
            'tenant'      => $tenant,
            'tenancy'     => $tenancy,
            'room'        => $room,
            'settings'    => $settings,
        ]);
    }

    public function infoKost()
    {
        [$tenant, $tenancy, $room, $settings] = $this->getContext();
        $announcements = (new AnnouncementModel())
            ->orderBy('published_date', 'DESC')
            ->orderBy('id', 'DESC')
            ->findAll();

        return view('tenant/info_kos', [
            'pageTitle'     => 'Info Kos',
            'headerKicker'  => 'INFO KOS',
            'headerTitle'   => 'Warta & Pemeliharaan Terkini',
            'backUrl'       => '/penghuni/lainnya',
            'tenant'        => $tenant,
            'tenancy'       => $tenancy,
            'room'          => $room,
            'settings'      => $settings,
            'announcements' => $announcements,
        ]);
    }

    public function profile()
    {
        [$tenant, $tenancy, $room, $settings] = $this->getContext();

        $auditLogs = [];
        if ($tenancy) {
            $auditLogs = (new TenancyAuditLogModel())
                ->where('tenancy_id', $tenancy['id'])
                ->orderBy('id', 'DESC')
                ->findAll();
        }

        return view('tenant/profile', [
            'pageTitle'    => 'Profil Saya',
            'headerKicker' => 'AKUN PENGHUNI',
            'headerTitle'  => 'Profil Saya',
            'backUrl'      => '/penghuni/lainnya',
            'tenant'       => $tenant,
            'tenancy'      => $tenancy,
            'room'         => $room,
            'settings'     => $settings,
            'auditLogs'    => $auditLogs,
        ]);
    }

    public function updateProfile()
    {
        [$tenant] = $this->getContext();
        if (! $tenant) {
            return redirect()->to('/penghuni/profil')->with('error', 'Data penghuni tidak ditemukan.');
        }

        $fullName          = trim((string) $this->request->getPost('full_name'));
        $phone             = trim((string) $this->request->getPost('phone'));
        $occupation        = trim((string) $this->request->getPost('occupation'));
        $emergencyName     = trim((string) $this->request->getPost('emergency_name'));
        $emergencyPhone    = trim((string) $this->request->getPost('emergency_phone'));
        $emergencyRelation = trim((string) $this->request->getPost('emergency_relation'));

        if ($fullName === '' || mb_strlen($phone) < 6) {
            return redirect()->back()->with('error', 'Nama lengkap dan nomor WhatsApp minimal 6 digit wajib diisi.');
        }

        (new TenantModel())->update((int) $tenant['id'], [
            'full_name'          => $fullName,
            'phone'              => $phone,
            'occupation'         => $occupation,
            'emergency_name'     => $emergencyName,
            'emergency_phone'    => $emergencyPhone,
            'emergency_relation' => $emergencyRelation,
        ]);

        if (! empty($tenant['user_id'])) {
            $userPayload = [
                'display_name' => $fullName,
                'phone'        => preg_replace('/\D+/', '', $phone),
            ];
            (new UserModel())->update((int) $tenant['user_id'], $userPayload);
        }

        session()->set('displayName', $fullName);

        return redirect()->to('/penghuni/profil')->with('success', 'Profil penghuni berhasil diperbarui.');
    }
}
