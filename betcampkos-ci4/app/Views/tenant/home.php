<?php
$pageTitle   = 'Beranda';
$headerTitle = 'Beranda';
$fullName    = (string) ($tenant['full_name'] ?? session()->get('displayName') ?: 'Penghuni');
$firstName   = explode(' ', trim($fullName))[0] ?: 'Penghuni';
$daysLeft    = $tenancy && ! empty($tenancy['end_date'])
    ? max(0, (int) floor((strtotime($tenancy['end_date']) - strtotime(date('Y-m-d'))) / 86400))
    : 0;
$daysToDue   = $activeBill && ! empty($activeBill['due_date'])
    ? (int) floor((strtotime($activeBill['due_date']) - strtotime(date('Y-m-d'))) / 86400)
    : 999;
$totalBillSum     = (int) ($totalContractAmount ?? ($activeBill['total_amount'] ?? 0));
$paidBillSum      = (int) ($totalContractPaid ?? ($activeBill['paid_amount'] ?? 0));
$remainingBillSum = (int) ($totalContractRemaining ?? ($activeBill['remaining_amount'] ?? 0));
$billsCount       = (int) ($contractBillsCount ?? ($activeBill ? 1 : 0));
$panjarPercentVal = (int) ($panjarPct ?? ($settings['panjar_percent'] ?? 10));
$panjarNominalVal = (int) ($panjarAmount ?? round(($totalBillSum * $panjarPercentVal) / 100));
$pct              = $totalBillSum > 0
    ? min(100, (int) round(($paidBillSum / $totalBillSum) * 100))
    : 100;
$waOwnerUrl  = wa_url(
    $settings['whatsapp_number'] ?? '',
    'Halo ' . ($settings['manager_display_name'] ?? 'Pengelola') . ', saya ' . $fullName . ($room ? ' (' . $room['room_number'] . ')' : '') . ' ingin menanyakan perpanjangan sewa.'
);
?>
<?= $this->extend('layouts/app_shell') ?>

<?= $this->section('content') ?>
  <!-- Greeting Header -->
  <div class="flex items-center gap-3.5">
    <div class="relative w-12 h-12 rounded-full bg-[#0B2149] text-[#F6C344] font-bold flex items-center justify-center shrink-0 text-sm">
      <?= esc(initials($fullName)) ?>
      <span class="absolute bottom-0 right-0 w-3.5 h-3.5 rounded-full bg-emerald-500 border-2 border-[#F4F6FA]"></span>
    </div>
    <div class="min-w-0">
      <h2 class="font-display text-xl font-extrabold text-[#0B2149] truncate">
        Halo, <?= esc($firstName) ?> 👋
      </h2>
      <p class="text-xs text-slate-500 truncate">
        <?= $room ? esc($room['room_number']) : 'Belum Ada Kamar' ?> ·
        <?= $tenancy ? (($tenancy['lease_type'] ?? 'monthly') === 'annual' ? 'Sewa Tahunan' : 'Sewa Bulanan') : 'Belum ada kontrak' ?>
        <?php if ($tenancy): ?>
          · <?= esc($countdown['label'] ?? '') ?> (<?= $daysLeft ?> hari)
        <?php endif; ?>
      </p>
    </div>
  </div>

  <!-- Hero Active Bill Card -->
  <div class="bg-[#0B2149] text-white rounded-3xl p-5 shadow-md space-y-4">
    <div class="flex items-start justify-between gap-2">
      <div>
        <div class="flex items-center gap-2 text-xs font-semibold text-slate-200">
          <i data-lucide="receipt" class="w-4 h-4 text-[#F6C344]"></i>
          <span>Tagihan Berjalan</span>
        </div>
        <?php if ($tenancy): ?>
          <p class="text-[11px] text-slate-300 mt-1">
            Sewa <?= (int) $tenancy['duration_months'] ?> bulan (<?= ($tenancy['lease_type'] ?? 'monthly') === 'annual' ? 'Tahunan' : 'Bulanan' ?>):
            <?= esc(tgl_id($tenancy['start_date'])) ?> – <?= esc(tgl_id($tenancy['end_date'])) ?>
          </p>
        <?php endif; ?>
      </div>
      <span class="px-2.5 py-1 rounded-full bg-white/15 text-[#F6C344] text-[11px] font-bold whitespace-nowrap">
        <?= ($totalBillSum > 0 && $remainingBillSum === 0) ? 'Lunas' : ($activeBill ? ($activeBill['installment_label'] ?: 'Cicilan Aktif') : 'Aman') ?>
      </span>
    </div>

    <div class="grid grid-cols-2 gap-3 pt-1">
      <div>
        <p class="text-[10px] font-semibold tracking-wider text-slate-300 uppercase">TOTAL TAGIHAN</p>
        <p class="text-lg font-extrabold text-white tabular-nums mt-0.5">
          <?= rupiah($totalBillSum) ?>
        </p>
      </div>
      <div>
        <p class="text-[10px] font-semibold tracking-wider text-slate-300 uppercase">SUDAH DIBAYAR</p>
        <p class="text-lg font-extrabold text-emerald-300 tabular-nums mt-0.5">
          <?= rupiah($paidBillSum) ?>
        </p>
      </div>
    </div>

    <div class="rounded-2xl bg-white/10 p-3.5 flex items-center justify-between gap-2">
      <div>
        <p class="text-[10px] font-semibold tracking-wider text-slate-300 uppercase">SISA TAGIHAN ANDA</p>
        <p class="text-2xl font-extrabold text-[#F6C344] tabular-nums mt-0.5">
          <?= rupiah($remainingBillSum) ?>
        </p>
      </div>
      <span class="px-2.5 py-1 rounded-full bg-white/15 text-white text-xs font-bold tabular-nums">
        <?= $pct ?>% Lunas
      </span>
    </div>

    <?php if ($totalBillSum > 0): ?>
      <div class="rounded-2xl bg-white/10 px-3.5 py-2.5 space-y-1 text-[11px]">
        <div class="flex items-center justify-between gap-2">
          <span class="text-slate-300">Panjar (<?= $panjarPercentVal ?>% dari total tagihan)</span>
          <span class="font-bold text-[#F6C344] tabular-nums"><?= rupiah($panjarNominalVal) ?></span>
        </div>
        <?php if ($activeBill && (int) $activeBill['remaining_amount'] > 0): ?>
          <div class="flex items-center justify-between gap-2 pt-1 border-t border-white/10">
            <span class="text-slate-300">
              <?= $billsCount > 1 ? 'Tagihan terdekat' : 'Jatuh tempo' ?> (<?= esc(tgl_id($activeBill['due_date'])) ?>)
            </span>
            <span class="font-bold text-white tabular-nums"><?= rupiah($activeBill['remaining_amount']) ?></span>
          </div>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <div class="w-full h-2 rounded-full bg-white/15 overflow-hidden">
      <div class="h-full bg-[#F6C344] rounded-full transition-all" style="width: <?= $pct ?>%"></div>
    </div>

    <a href="<?= $activeBill ? '/penghuni/tagihan/' . (int) $activeBill['id'] : '/penghuni/tagihan' ?>"
       class="w-full h-11 rounded-2xl bg-white text-[#0B2149] hover:bg-slate-100 text-xs font-bold flex items-center justify-center gap-1.5 transition-colors">
      <span>Lihat Tagihan &amp; Rincian</span>
      <i data-lucide="chevron-right" class="w-4 h-4"></i>
    </a>
  </div>

  <!-- Aksi Cepat Penghuni -->
  <div class="bg-white rounded-3xl p-4 border border-slate-200/70 shadow-sm space-y-3">
    <p class="text-[11px] font-bold tracking-wider uppercase text-slate-400">AKSI CEPAT PENGHUNI</p>
    <div class="grid grid-cols-4 gap-2">
      <a href="/penghuni/tagihan" class="flex flex-col items-center justify-center gap-1.5 py-2 rounded-2xl hover:bg-slate-50 transition-colors">
        <span class="w-12 h-12 rounded-2xl bg-[#FDF3D7] text-[#0B2149] flex items-center justify-center">
          <i data-lucide="receipt" class="w-5 h-5"></i>
        </span>
        <span class="text-[11px] font-semibold text-[#0B2149]">Tagihan</span>
      </a>
      <a href="/penghuni/lapor" class="flex flex-col items-center justify-center gap-1.5 py-2 rounded-2xl hover:bg-slate-50 transition-colors relative">
        <span class="w-12 h-12 rounded-2xl bg-[#FDF3D7] text-[#0B2149] flex items-center justify-center">
          <i data-lucide="wrench" class="w-5 h-5"></i>
        </span>
        <span class="text-[11px] font-semibold text-[#0B2149]">Lapor</span>
        <?php if ($openReports > 0): ?>
          <span class="absolute top-1 right-2 px-1.5 min-w-[16px] h-4 rounded-full bg-amber-400 text-[#0B2149] text-[9px] font-bold flex items-center justify-center"><?= (int) $openReports ?></span>
        <?php endif; ?>
      </a>
      <a href="/penghuni/izin-tamu" class="flex flex-col items-center justify-center gap-1.5 py-2 rounded-2xl hover:bg-slate-50 transition-colors relative">
        <span class="w-12 h-12 rounded-2xl bg-[#FDF3D7] text-[#0B2149] flex items-center justify-center">
          <i data-lucide="id-card" class="w-5 h-5"></i>
        </span>
        <span class="text-[11px] font-semibold text-[#0B2149]">Izin Tamu</span>
        <?php if ($permitsCount > 0): ?>
          <span class="absolute top-1 right-2 px-1.5 min-w-[16px] h-4 rounded-full bg-indigo-500 text-white text-[9px] font-bold flex items-center justify-center"><?= (int) $permitsCount ?></span>
        <?php endif; ?>
      </a>
      <a href="/penghuni/katalog" class="flex flex-col items-center justify-center gap-1.5 py-2 rounded-2xl hover:bg-slate-50 transition-colors">
        <span class="w-12 h-12 rounded-2xl bg-[#FDF3D7] text-[#0B2149] flex items-center justify-center">
          <i data-lucide="store" class="w-5 h-5"></i>
        </span>
        <span class="text-[11px] font-semibold text-[#0B2149]">Katalog</span>
      </a>
    </div>
  </div>

  <!-- Alerts Stack (Notifikasi 2 Minggu / <= 14 hari untuk sewa bulanan & tahunan) -->
  <div class="space-y-3">
    <?php if ($activeBill && (int) $activeBill['remaining_amount'] > 0 && $daysToDue <= 14): ?>
      <div class="bg-[#FDF8E8] border border-amber-200/80 rounded-2xl p-4 flex items-start gap-3">
        <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-800 flex items-center justify-center shrink-0">
          <i data-lucide="calendar" class="w-5 h-5"></i>
        </div>
        <div class="text-xs space-y-1">
          <p class="font-bold text-[#0B2149]">
            <?= $daysToDue >= 0 ? "Pengingat 2 Minggu: Jatuh tempo {$daysToDue} hari lagi" : 'Terlambat ' . abs($daysToDue) . ' hari' ?>
          </p>
          <p class="text-slate-600 leading-relaxed">
            Tagihan yang belum dibayar sebesar
            <strong class="text-[#0B2149]"><?= rupiah($activeBill['remaining_amount']) ?></strong>
            jatuh tempo pada <?= esc(tgl_id($activeBill['due_date'])) ?>.
          </p>
        </div>
      </div>
    <?php endif; ?>

    <?php if ($tenancy): ?>
      <div class="bg-white border <?= $daysLeft <= 14 ? 'border-rose-200' : 'border-slate-200/80' ?> rounded-2xl p-4 space-y-3 shadow-sm">
        <div class="flex items-start gap-3">
          <div class="w-10 h-10 rounded-xl <?= $daysLeft <= 14 ? 'bg-rose-50 text-rose-600' : 'bg-indigo-50 text-[#0B2149]' ?> flex items-center justify-center shrink-0">
            <i data-lucide="key-round" class="w-5 h-5"></i>
          </div>
          <div class="text-xs space-y-1">
            <p class="font-bold text-[#0B2149]">
              <?= $daysLeft <= 14 ? 'Pengingat 2 Minggu: Masa Sewa Akan Selesai' : 'Durasi Sewa Aktif' ?>
            </p>
            <p class="text-slate-600 leading-relaxed">
              Kontrak berakhir pada <strong class="text-[#0B2149]"><?= esc(tgl_id($tenancy['end_date'])) ?></strong>
              (<?= esc($countdown['label'] ?? '') ?>).
            </p>
          </div>
        </div>
        <a href="<?= esc($waOwnerUrl) ?>" target="_blank" rel="noopener"
           class="w-full h-9 rounded-xl bg-[#0B2149] hover:bg-[#132f63] text-white text-xs font-semibold flex items-center justify-center gap-1.5 transition">
          <i data-lucide="message-square" class="w-3.5 h-3.5"></i>
          <span>Hubungi Pemilik (WA)</span>
        </a>
      </div>
    <?php endif; ?>
  </div>

  <!-- Announcements -->
  <div class="space-y-2.5">
    <div class="flex items-center justify-between">
      <h3 class="font-display font-bold text-sm text-[#0B2149]">Pengumuman Kos</h3>
      <a href="/penghuni/lainnya" class="text-xs font-semibold text-[#0B2149] hover:underline">Lihat Semua</a>
    </div>
    <?php if (empty($announcements)): ?>
      <div class="bg-white rounded-2xl border border-slate-200 p-4 text-xs text-slate-500 text-center">
        Belum ada pengumuman terbaru dari pengelola.
      </div>
    <?php else: ?>
      <div class="space-y-2.5">
        <?php foreach ($announcements as $ann): ?>
          <div class="bg-white rounded-2xl border border-slate-200/80 p-4 space-y-1.5 shadow-sm">
            <div class="flex items-center justify-between gap-2">
              <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border <?= $ann['category'] === 'Penting' ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-slate-100 text-slate-700 border-slate-200' ?>">
                <?= esc($ann['category']) ?>
              </span>
              <span class="text-[11px] text-slate-400"><?= esc(tgl_id($ann['published_date'])) ?></span>
            </div>
            <h4 class="font-display font-bold text-sm text-[#0B2149]"><?= esc($ann['title']) ?></h4>
            <p class="text-xs text-slate-600 leading-relaxed"><?= esc($ann['body']) ?></p>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
<?= $this->endSection() ?>
