<?php
$pageTitle        = 'Lainnya';
$headerTitle      = 'Lainnya';
$headerSub        = $tenant['email'] ?? session()->get('email');
$managerName      = $settings['manager_display_name'] ?? 'Bik Alvaro';
$managerFirstName = explode(' ', trim($managerName))[0] ?: 'Admin';
$waUrl            = wa_url(
    $settings['whatsapp_number'] ?? '',
    'Halo ' . $managerName . ', saya ingin bertanya mengenai Betcamp Kost.'
);
?>
<?= $this->extend('layouts/app_shell') ?>

<?= $this->section('content') ?>
  <div class="space-y-5">
    <!-- Hero Card -->
    <div class="relative overflow-hidden bg-[#0B2149] text-white rounded-3xl p-5 shadow-md space-y-4">
      <i data-lucide="building-2" class="w-20 h-20 text-white/10 absolute right-4 top-3 pointer-events-none"></i>

      <span class="relative z-10 inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/10 text-[#F6C344] text-[11px] font-semibold">
        <i data-lucide="badge-check" class="w-3.5 h-3.5"></i>
        <span>Pedoman Resmi Penghuni</span>
      </span>

      <div class="relative z-10">
        <h2 class="font-display text-lg font-extrabold">
          Pusat Informasi &amp; Pedoman Kos
        </h2>
        <p class="text-xs text-slate-300 mt-1 leading-relaxed">
          Informasi resmi, tata tertib, dan transparansi biaya operasional Betcamp Kost.
        </p>
      </div>

      <div class="relative z-10 flex items-center justify-between gap-3 pt-1">
        <div class="flex items-center gap-2.5 min-w-0">
          <div class="relative w-10 h-10 rounded-full bg-[#F6C344] text-[#0B2149] font-bold text-xs flex items-center justify-center shrink-0">
            <?= esc(initials($managerName)) ?>
            <span class="absolute -bottom-0.5 -right-0.5 w-3 h-3 rounded-full bg-emerald-500 border-2 border-[#0B2149]"></span>
          </div>
          <div class="min-w-0">
            <p class="text-xs font-bold text-white truncate"><?= esc($managerName) ?></p>
            <p class="text-[11px] text-slate-300 truncate">Pengelola &amp; Penanggung Jawab</p>
          </div>
        </div>
        <a href="<?= esc($waUrl) ?>" target="_blank" rel="noopener"
           class="px-3.5 py-2 rounded-xl bg-[#F6C344] hover:bg-[#e5b334] text-[#0B2149] text-xs font-bold flex items-center gap-1.5 shrink-0 transition-colors">
          <i data-lucide="message-square" class="w-3.5 h-3.5"></i>
          <span>Tanya <?= esc($managerFirstName) ?></span>
        </a>
      </div>
    </div>

    <!-- INFORMASI -->
    <div class="space-y-2">
      <p class="text-[11px] font-bold tracking-wider uppercase text-slate-400 px-1">
        INFORMASI
      </p>
      <div class="bg-white rounded-3xl border border-slate-200/80 divide-y divide-slate-100 overflow-hidden shadow-sm">
        <a href="/penghuni/info-kos"
           class="w-full p-4 flex items-center justify-between gap-3 hover:bg-slate-50 text-left transition-colors">
          <div class="flex items-center gap-3.5 min-w-0">
            <span class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
              <i data-lucide="info" class="w-5 h-5"></i>
            </span>
            <div class="min-w-0">
              <p class="text-sm font-bold text-[#0B2149] truncate">Info Kos</p>
              <p class="text-xs text-slate-500 truncate">Pengumuman, tata tertib, rincian biaya</p>
            </div>
          </div>
          <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400 shrink-0"></i>
        </a>

        <a href="/penghuni/izin-tamu"
           class="w-full p-4 flex items-center justify-between gap-3 hover:bg-slate-50 text-left transition-colors">
          <div class="flex items-center gap-3.5 min-w-0">
            <span class="w-10 h-10 rounded-xl bg-[#FDF3D7] text-[#B7791F] flex items-center justify-center shrink-0">
              <i data-lucide="user-check" class="w-5 h-5"></i>
            </span>
            <div class="min-w-0">
              <p class="text-sm font-bold text-[#0B2149] truncate">Izin Tamu</p>
              <p class="text-xs text-slate-500 truncate">Ajukan izin tamu menginap &amp; catat kunjungan</p>
            </div>
          </div>
          <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400 shrink-0"></i>
        </a>
      </div>
    </div>

    <!-- KOMUNIKASI & AKUN -->
    <div class="space-y-2">
      <p class="text-[11px] font-bold tracking-wider uppercase text-slate-400 px-1">
        KOMUNIKASI &amp; AKUN
      </p>
      <div class="bg-white rounded-3xl border border-slate-200/80 divide-y divide-slate-100 overflow-hidden shadow-sm">
        <a href="<?= esc($waUrl) ?>" target="_blank" rel="noopener"
           class="w-full p-4 flex items-center justify-between gap-3 hover:bg-slate-50 text-left transition-colors">
          <div class="flex items-center gap-3.5 min-w-0">
            <span class="w-10 h-10 rounded-xl bg-[#FDF3D7] text-[#B7791F] flex items-center justify-center shrink-0">
              <i data-lucide="message-square" class="w-5 h-5"></i>
            </span>
            <div class="min-w-0">
              <div class="flex items-center gap-2 flex-wrap">
                <p class="text-sm font-bold text-[#0B2149]">Hubungi Pemilik</p>
                <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-bold">
                  WhatsApp
                </span>
              </div>
              <p class="text-xs text-slate-500 truncate mt-0.5">
                Chat langsung <?= esc($managerName) ?> untuk hal mendesak
              </p>
            </div>
          </div>
          <i data-lucide="external-link" class="w-4 h-4 text-slate-400 shrink-0"></i>
        </a>

        <a href="/penghuni/profil"
           class="w-full p-4 flex items-center justify-between gap-3 hover:bg-slate-50 text-left transition-colors">
          <div class="flex items-center gap-3.5 min-w-0">
            <span class="w-10 h-10 rounded-xl bg-slate-100 text-[#0B2149] flex items-center justify-center shrink-0">
              <i data-lucide="user-cog" class="w-5 h-5"></i>
            </span>
            <div class="min-w-0">
              <p class="text-sm font-bold text-[#0B2149] truncate">Profil Saya</p>
              <p class="text-xs text-slate-500 truncate">
                Data diri penghuni &amp; kontak darurat
              </p>
            </div>
          </div>
          <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400 shrink-0"></i>
        </a>
      </div>
    </div>

    <!-- KEAMANAN & SESI -->
    <div class="space-y-2">
      <p class="text-[11px] font-bold tracking-wider uppercase text-slate-400 px-1">
        KEAMANAN &amp; SESI
      </p>
      <a href="/logout"
         class="w-full bg-white rounded-3xl p-4 border border-slate-200/80 shadow-sm flex items-center justify-between gap-3 hover:bg-rose-50/40 transition-colors text-left">
        <div class="flex items-center gap-3.5 min-w-0">
          <span class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
            <i data-lucide="log-out" class="w-5 h-5"></i>
          </span>
          <div class="min-w-0">
            <p class="text-sm font-bold text-rose-600">Keluar</p>
            <p class="text-xs text-slate-500 truncate">Keluar dari sesi akun penghuni</p>
          </div>
        </div>
        <i data-lucide="chevron-right" class="w-4 h-4 text-rose-400 shrink-0"></i>
      </a>
    </div>

    <!-- Footer Pill -->
    <div class="flex justify-center pt-1 pb-2">
      <span class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full bg-white border border-slate-200/80 text-xs text-slate-600 shadow-sm">
        <i data-lucide="heart" class="w-3.5 h-3.5 text-[#B7791F] shrink-0"></i>
        <span>Dikelola dengan cinta oleh <?= esc($managerName) ?></span>
      </span>
    </div>
  </div>
<?= $this->endSection() ?>
