<?php
$pageTitle     = 'Katalog Kamar';
$isTenantShell = $isTenantShell ?? false;
$catalogBase   = $isTenantShell ? '/penghuni/katalog' : '/katalog';
$managerName   = (string) ($settings['manager_display_name'] ?? 'Bik Alvaro');
$waChatUrl     = wa_url(
    $settings['whatsapp_number'] ?? '',
    "Halo {$managerName}, saya ingin bertanya ketersediaan kamar di " . ($settings['kost_name'] ?? 'Betcamp Kost') . '.'
);
?>
<?= $this->extend($isTenantShell ? 'layouts/app_shell' : 'layouts/base') ?>

<?php if ($isTenantShell): ?>
  <?php $headerTitle = 'Katalog Kamar'; $activeTab = 'catalog'; ?>
  <?= $this->section('content') ?>
<?php else: ?>
  <?= $this->section('body') ?>
  <div class="min-h-screen bg-[#F4F6FA]">
    <header class="sticky top-0 z-30 bg-white/95 backdrop-blur-md border-b border-slate-200/80 px-4 py-3 flex items-center justify-between gap-3 no-print">
      <div class="flex items-center gap-3 min-w-0">
        <a href="/login" aria-label="Kembali"
           class="w-10 h-10 min-w-[40px] rounded-xl bg-slate-100 hover:bg-slate-200 text-[#0B2149] flex items-center justify-center transition-colors">
          <i data-lucide="arrow-left" class="w-5 h-5"></i>
        </a>
        <div class="min-w-0">
          <h1 class="text-base font-bold text-[#0B2149] truncate">Katalog Kamar <?= esc($settings['kost_name'] ?? 'Betcamp') ?></h1>
        </div>
      </div>
      <a href="/login" class="px-3.5 py-2 rounded-xl bg-[#0B2149] text-white text-xs font-semibold shrink-0 hover:bg-[#132f63] transition">
        Masuk
      </a>
    </header>
    <main class="px-4 py-4 pb-10 space-y-4">
<?php endif; ?>

  <?php if (! $isTenantShell): ?>
    <!-- Hero Building Banner -->
    <div class="relative rounded-3xl overflow-hidden shadow-sm h-48 bg-gradient-to-br from-[#0B2149] via-[#132f63] to-[#1B428A]">
      <div class="absolute inset-0 opacity-20 bg-[radial-gradient(circle_at_top_right,#F6C344,transparent_60%)]"></div>
      <div class="absolute inset-0 flex items-center justify-center opacity-15 pointer-events-none">
        <i data-lucide="building-2" class="w-32 h-32 text-white"></i>
      </div>
      <div class="absolute inset-0 bg-gradient-to-t from-black/65 via-black/15 to-transparent"></div>
      <div class="absolute top-4 left-4 flex items-center gap-2">
        <div class="w-9 h-9 rounded-xl bg-[#F6C344] text-[#0B2149] flex items-center justify-center font-display font-extrabold text-sm">BK</div>
        <span class="text-xs font-bold text-white/90 tracking-wide"><?= esc($settings['kost_name'] ?? 'Betcamp Kost') ?></span>
      </div>
      <div class="absolute bottom-4 left-4 right-4 flex flex-col gap-2">
        <div class="inline-flex items-center gap-1.5 self-start px-3 py-1 rounded-full bg-[#F6C344] text-[#0B2149] text-xs font-bold shadow">
          <i data-lucide="bed-double" class="w-3.5 h-3.5"></i>
          <span>Kamar Tersedia: <?= (int) $availableCount ?></span>
        </div>
        <p class="text-white text-sm font-medium flex items-center gap-1.5">
          <i data-lucide="map-pin" class="w-4 h-4 text-[#F6C344] shrink-0"></i>
          <span><?= esc($settings['address'] ?? '') ?></span>
        </p>
      </div>
    </div>

    <!-- Search -->
    <form method="get" action="<?= esc($catalogBase) ?>" class="relative">
      <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-4 top-1/2 -translate-y-1/2"></i>
      <input type="text" name="q" value="<?= esc($searchQuery ?? '') ?>" placeholder="Cari kamar atau fasilitas..."
             class="w-full h-12 pl-11 pr-20 rounded-2xl bg-white border border-slate-200 text-sm text-[#0B2149] outline-none focus:border-[#0B2149]" />
      <input type="hidden" name="status" value="<?= esc($filterStatus ?? 'available') ?>" />
      <button type="submit" class="absolute right-2 top-1/2 -translate-y-1/2 px-3.5 py-1.5 rounded-xl bg-[#0B2149] text-white text-xs font-semibold">Cari</button>
    </form>

    <!-- Verified banner -->
    <div class="bg-white rounded-2xl border border-slate-200/80 px-4 py-3 flex items-center gap-3 text-xs text-slate-600">
      <i data-lucide="shield-check" class="w-4 h-4 text-[#0B2149] shrink-0"></i>
      <span>
        Menampilkan data ketersediaan langsung dari pengelola kos (<strong class="text-[#0B2149]"><?= esc($managerName) ?></strong>).
      </span>
    </div>
  <?php else: ?>
    <div class="flex flex-wrap items-center justify-between gap-3">
      <p class="text-xs font-medium text-slate-600 flex items-center gap-2">
        <span class="w-2 h-2 rounded-full bg-[#0B2149]"></span>
        <span>Menampilkan <strong class="text-[#0B2149]"><?= (int) $availableCount ?> kamar siap huni</strong></span>
      </p>
      <form method="get" action="<?= esc($catalogBase) ?>" class="relative w-44">
        <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
        <input type="text" name="q" value="<?= esc($searchQuery ?? '') ?>" placeholder="Cari kamar..."
               class="w-full h-9 pl-8 pr-3 rounded-xl bg-white border border-slate-200 text-xs text-[#0B2149] outline-none" />
      </form>
    </div>
  <?php endif; ?>

  <!-- 2-Column Room Grid + Promo Card -->
  <div class="grid grid-cols-2 gap-3">
    <?php foreach ($rooms as $room):
        $cover       = room_cover($room['photos_json'] ?? null);
        $isAvailable = ($room['status'] ?? '') === 'available';
    ?>
      <a href="/katalog/kamar/<?= (int) $room['id'] ?>"
         class="group bg-white rounded-2xl overflow-hidden shadow-sm border border-slate-200/70 flex flex-col hover:shadow-md transition-shadow">
        <div class="relative aspect-[4/3] bg-slate-100">
          <?php if ($cover): ?>
            <img src="/<?= esc($cover) ?>" alt="<?= esc($room['room_number']) ?>" class="w-full h-full object-cover" />
          <?php else: ?>
            <div class="w-full h-full bg-gradient-to-br from-slate-100 to-slate-200 flex flex-col items-center justify-center text-slate-400">
              <i data-lucide="building-2" class="w-7 h-7 mb-1 text-[#0B2149]/35"></i>
              <span class="text-[11px] font-medium text-slate-500 px-2 text-center"><?= esc($room['room_number']) ?></span>
            </div>
          <?php endif; ?>
          <span class="absolute top-2.5 left-2.5 px-2.5 py-0.5 rounded-full bg-white/95 text-[#0B2149] text-[10px] font-bold flex items-center gap-1 shadow-sm">
            <span class="w-1.5 h-1.5 rounded-full <?= $isAvailable ? 'bg-indigo-500' : 'bg-slate-400' ?>"></span>
            <?= $isAvailable ? 'Tersedia' : 'Terisi' ?>
          </span>
        </div>

        <div class="p-3.5 flex-1 flex flex-col justify-between gap-3">
          <div class="space-y-1">
            <h3 class="font-display font-bold text-sm text-[#0B2149]"><?= esc($room['room_number']) ?></h3>
            <p class="text-xs font-bold text-[#0B2149] tabular-nums">
              <?= rupiah($room['monthly_rate']) ?> <span class="font-normal text-slate-400">/ bln</span>
            </p>
            <p class="text-[11px] text-slate-500 line-clamp-2 leading-relaxed">
              <?= esc($room['facilities'] ?: 'Kamar nyaman dengan fasilitas lengkap.') ?>
            </p>
          </div>
          <span class="w-full h-10 rounded-xl text-xs font-semibold flex items-center justify-center gap-1.5 transition-colors bg-slate-100 text-[#0B2149] group-hover:bg-slate-200 group-active:bg-[#0B2149] group-active:text-white group-focus:bg-[#0B2149] group-focus:text-white active:bg-[#0B2149] active:text-white">
            <span>Lihat Detail</span>
            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
          </span>
        </div>
      </a>
    <?php endforeach; ?>

    <!-- Dark Navy Promo Card: Tanya Ketersediaan Lain? -->
    <div class="bg-[#0B2149] text-white rounded-2xl p-4 flex flex-col justify-between gap-4 shadow-sm">
      <div class="space-y-2.5">
        <div class="w-9 h-9 rounded-xl bg-white/10 flex items-center justify-center">
          <i data-lucide="message-square" class="w-4 h-4 text-[#F6C344]"></i>
        </div>
        <h3 class="font-display font-bold text-sm leading-snug">Tanya Ketersediaan Lain?</h3>
        <p class="text-[11px] text-slate-300 leading-relaxed">
          Ingin cek jadwal sewa bulan depan atau butuh info kamar tipe lain? Hubungi langsung pengelola.
        </p>
      </div>
      <a href="<?= esc($waChatUrl) ?>" target="_blank" rel="noopener noreferrer"
         class="w-full h-10 rounded-xl bg-[#4F63D8] hover:bg-[#4153c4] text-white text-xs font-semibold flex items-center justify-center gap-1.5 transition-colors">
        <i data-lucide="message-square" class="w-3.5 h-3.5"></i>
        <span>Chat <?= esc($managerName) ?></span>
      </a>
    </div>
  </div>

  <!-- Aturan Kos Ringkas -->
  <?php $rules = decode_json_list($settings['rules_json'] ?? '[]'); ?>
  <div class="bg-white rounded-3xl p-5 border border-slate-200/70 shadow-sm space-y-4">
    <h3 class="font-display font-bold text-sm text-[#0B2149] flex items-center gap-2">
      <i data-lucide="scale" class="w-4 h-4 text-[#0B2149]"></i>
      <span>Aturan Kos Ringkas</span>
    </h3>
    <?php if (! empty($rules)): ?>
      <div class="space-y-3">
        <?php foreach ($rules as $i => $rule):
            $ico = $i === 0 ? 'shield-check' : ($i === 1 ? 'clock' : 'user-check');
        ?>
          <div class="flex items-start gap-3 text-xs text-slate-600 leading-relaxed">
            <i data-lucide="<?= $ico ?>" class="w-4 h-4 text-[#0B2149] shrink-0 mt-0.5"></i>
            <span><?= esc($rule) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <div class="rounded-2xl bg-[#FDF3D7] p-4 flex items-start gap-3">
      <i data-lucide="badge-check" class="w-5 h-5 text-[#9A6E00] shrink-0 mt-0.5"></i>
      <div>
        <p class="text-xs font-bold text-[#0B2149]">Informasi Panjar (Tanda Jadi)</p>
        <p class="text-xs text-slate-700 mt-0.5">
          Panjar minimal <?= (int) ($settings['panjar_percent'] ?? 10) ?>% dari total tagihan sewa sebagai tanda jadi.
        </p>
      </div>
    </div>
  </div>

<?php if ($isTenantShell): ?>
  <?= $this->endSection() ?>
<?php else: ?>
    </main>
  </div>
  <?= $this->endSection() ?>
<?php endif; ?>
