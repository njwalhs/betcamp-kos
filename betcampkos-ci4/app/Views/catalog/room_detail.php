<?php
$pageTitle     = $room['room_number'] ?? 'Detail Kamar';
$isTenantShell = $isTenantShell ?? false;
$photos        = decode_json_list($room['photos_json'] ?? '[]');
$isAvailable   = ($room['status'] ?? '') === 'available';
$panjarPct     = (int) ($settings['panjar_percent'] ?? 10);
$panjarNominal = (int) round(((int) $room['monthly_rate']) * $panjarPct / 100);
$waMsg         = "Halo Pengelola Betcamp Kost, saya tertarik memesan {$room['room_number']} ({$room['floor']}) dengan tarif " . rupiah($room['monthly_rate']) . "/bulan. Apakah masih tersedia?";
?>
<?= $this->extend($isTenantShell ? 'layouts/app_shell' : 'layouts/base') ?>

<?php if ($isTenantShell): ?>
  <?php
  $activeTab    = 'catalog';
  $headerTitle  = $room['room_number'];
  $headerKicker = $room['floor'] . ' · ' . ($isAvailable ? 'TERSEDIA' : 'TERISI');
  $backUrl      = '/penghuni/katalog';
  $hasSticky    = true;
  ?>
  <?= $this->section('content') ?>
<?php else: ?>
  <?= $this->section('body') ?>
  <div class="min-h-screen bg-[#F4F6FA]">
    <header class="sticky top-0 z-30 bg-white/95 backdrop-blur-md border-b border-slate-200/80 px-4 py-3 flex items-center justify-between gap-3 no-print">
      <div class="flex items-center gap-3 min-w-0">
        <a href="/katalog" aria-label="Kembali"
           class="w-10 h-10 min-w-[40px] rounded-xl bg-slate-100 hover:bg-slate-200 text-[#0B2149] flex items-center justify-center transition-colors shrink-0">
          <i data-lucide="arrow-left" class="w-5 h-5"></i>
        </a>
        <div class="min-w-0">
          <p class="text-[10px] font-bold tracking-wider uppercase text-slate-400 truncate"><?= esc($room['floor']) ?></p>
          <h1 class="text-base font-bold text-[#0B2149] truncate"><?= esc($room['room_number']) ?></h1>
        </div>
      </div>
      <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold border <?= $isAvailable ? 'bg-emerald-50 text-emerald-700 border-emerald-200/80' : 'bg-slate-100 text-slate-700 border-slate-200' ?>">
        <?= $isAvailable ? 'Tersedia' : 'Terisi' ?>
      </span>
    </header>
    <main class="px-4 py-4 pb-28 space-y-4">
<?php endif; ?>

  <!-- Photo Gallery & Price Card -->
  <div class="bg-white rounded-3xl border border-slate-200/80 overflow-hidden shadow-sm">
    <?php if (! empty($photos)): ?>
      <div class="flex overflow-x-auto snap-x snap-mandatory">
        <?php foreach ($photos as $photo): ?>
          <img src="/<?= esc($photo) ?>" alt="<?= esc($room['room_number']) ?>"
               class="w-full h-60 object-cover shrink-0 snap-center" />
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="h-52 bg-gradient-to-br from-[#0B2149] to-[#1B428A] flex flex-col items-center justify-center text-white">
        <i data-lucide="bed-double" class="w-12 h-12 text-[#F6C344] mb-2"></i>
        <p class="font-display font-bold text-lg"><?= esc($room['room_number']) ?></p>
        <p class="text-xs text-slate-300"><?= esc($room['floor']) ?></p>
      </div>
    <?php endif; ?>

    <div class="p-5 space-y-3">
      <div class="flex items-start justify-between gap-3">
        <div>
          <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400"><?= esc($room['floor']) ?></span>
          <h2 class="font-display font-extrabold text-xl text-[#0B2149]"><?= esc($room['room_number']) ?></h2>
        </div>
        <div class="text-right">
          <p class="font-display font-extrabold text-xl text-[#0B2149] tabular-nums"><?= rupiah($room['monthly_rate']) ?></p>
          <p class="text-[11px] text-slate-500">per bulan</p>
        </div>
      </div>

      <div class="rounded-2xl bg-[#FDF8E8] border border-amber-200/80 p-3.5 flex items-center justify-between gap-3">
        <div>
          <p class="text-xs font-bold text-[#0B2149]">Booking Panjar Awal (<?= $panjarPct ?>% dari total tagihan)</p>
          <p class="text-[11px] text-slate-600">Contoh untuk sewa 1 bulan (<?= rupiah($room['monthly_rate']) ?>)</p>
        </div>
        <p class="font-display font-extrabold text-sm text-[#0B2149] tabular-nums shrink-0"><?= rupiah($panjarNominal) ?></p>
      </div>
    </div>
  </div>

  <!-- Facilities -->
  <div class="bg-white rounded-3xl border border-slate-200/80 p-5 space-y-2.5 shadow-sm">
    <h3 class="font-display font-bold text-sm text-[#0B2149] flex items-center gap-2">
      <i data-lucide="sparkles" class="w-4 h-4 text-[#E0A81E]"></i>
      <span>Fasilitas Kamar</span>
    </h3>
    <p class="text-sm text-slate-700 leading-relaxed">
      <?= esc($room['facilities'] ?: 'Kamar dilengkapi tempat tidur, lemari pakaian, meja belajar, dan akses WiFi.') ?>
    </p>
  </div>

  <!-- Location & Transfer Info -->
  <div class="bg-white rounded-3xl border border-slate-200/80 p-5 space-y-2 shadow-sm">
    <h3 class="font-display font-bold text-sm text-[#0B2149]">Lokasi &amp; Pengelola</h3>
    <p class="text-xs text-slate-600"><?= esc($settings['address'] ?? '') ?></p>
    <p class="text-xs text-slate-600">Pengelola: <span class="font-semibold text-[#0B2149]"><?= esc($settings['manager_display_name'] ?? '') ?></span></p>
  </div>

<?php if ($isTenantShell): ?>
  <?= $this->endSection() ?>
  <?= $this->section('sticky_bar') ?>
    <div class="flex items-center gap-3">
      <div class="flex-1 min-w-0">
        <p class="text-[11px] text-slate-500">Tarif Bulanan</p>
        <p class="font-display font-extrabold text-base text-[#0B2149] tabular-nums"><?= rupiah($room['monthly_rate']) ?></p>
      </div>
      <a href="<?= esc(wa_url($settings['whatsapp_number'] ?? '', $waMsg)) ?>" target="_blank" rel="noopener"
         class="px-5 py-3 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white font-display font-bold text-xs flex items-center gap-2 shadow">
        <i data-lucide="message-circle" class="w-4 h-4"></i>
        <span>Hubungi Pengelola</span>
      </a>
    </div>
  <?= $this->endSection() ?>
<?php else: ?>
    </main>
    <div class="no-print fixed left-1/2 -translate-x-1/2 bottom-0 w-full max-w-[430px] z-40 bg-white/95 backdrop-blur-md border-t border-slate-200/90 px-4 py-3">
      <div class="flex items-center gap-3">
        <div class="flex-1 min-w-0">
          <p class="text-[11px] text-slate-500">Tarif Bulanan</p>
          <p class="font-display font-extrabold text-base text-[#0B2149] tabular-nums"><?= rupiah($room['monthly_rate']) ?></p>
        </div>
        <a href="<?= esc(wa_url($settings['whatsapp_number'] ?? '', $waMsg)) ?>" target="_blank" rel="noopener"
           class="px-5 py-3 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white font-display font-bold text-xs flex items-center gap-2 shadow">
          <i data-lucide="message-circle" class="w-4 h-4"></i>
          <span>Booking via WhatsApp</span>
        </a>
      </div>
    </div>
  </div>
  <?= $this->endSection() ?>
<?php endif; ?>
