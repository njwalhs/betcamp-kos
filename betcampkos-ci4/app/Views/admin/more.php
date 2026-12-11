<?php
$pageTitle   = 'Lainnya';
$headerTitle = 'Lainnya';
$headerSub   = $settings['kost_name'] ?? 'Betcamp Kost';
$managerName = $settings['manager_display_name'] ?? 'Bik Alvaro';
$publicCnt   = (int) ($publicRoomsCount ?? 0);
?>
<?= $this->extend('layouts/app_shell') ?>

<?= $this->section('content') ?>
  <div class="space-y-5">
    <!-- LAPORAN & INFORMASI -->
    <div class="space-y-2">
      <p class="text-[11px] font-bold tracking-wider uppercase text-slate-400 px-1">
        LAPORAN &amp; INFORMASI
      </p>
      <div class="bg-white rounded-3xl border border-slate-200/80 divide-y divide-slate-100 overflow-hidden shadow-sm">
        <a href="/pengelola/tagihan?tab=recap"
           class="w-full p-4 flex items-center justify-between gap-3 hover:bg-slate-50 transition-colors text-left">
          <div class="flex items-center gap-3.5 min-w-0">
            <span class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
              <i data-lucide="receipt" class="w-5 h-5"></i>
            </span>
            <div class="min-w-0">
              <p class="text-sm font-bold text-[#0B2149] truncate">Rekap Pembayaran</p>
              <p class="text-xs text-slate-500 truncate">Ringkasan uang masuk tiap bulan</p>
            </div>
          </div>
          <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400 shrink-0"></i>
        </a>

        <a href="/pengelola/pengumuman"
           class="w-full p-4 flex items-center justify-between gap-3 hover:bg-slate-50 transition-colors text-left">
          <div class="flex items-center gap-3.5 min-w-0">
            <span class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
              <i data-lucide="megaphone" class="w-5 h-5"></i>
            </span>
            <div class="min-w-0">
              <p class="text-sm font-bold text-[#0B2149] truncate">Pengumuman</p>
              <p class="text-xs text-slate-500 truncate">Kirim info ke semua penghuni</p>
            </div>
          </div>
          <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400 shrink-0"></i>
        </a>

        <a href="/pengelola/aturan"
           class="w-full p-4 flex items-center justify-between gap-3 hover:bg-slate-50 transition-colors text-left">
          <div class="flex items-center gap-3.5 min-w-0">
            <span class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center shrink-0">
              <i data-lucide="shield" class="w-5 h-5"></i>
            </span>
            <div class="min-w-0">
              <p class="text-sm font-bold text-[#0B2149] truncate">Aturan Kos</p>
              <p class="text-xs text-slate-500 truncate">Atur peraturan parkir, tamu, kebersihan</p>
            </div>
          </div>
          <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400 shrink-0"></i>
        </a>

        <a href="/pengelola/rincian-biaya"
           class="w-full p-4 flex items-center justify-between gap-3 hover:bg-slate-50 transition-colors text-left">
          <div class="flex items-center gap-3.5 min-w-0">
            <span class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
              <i data-lucide="banknote" class="w-5 h-5"></i>
            </span>
            <div class="min-w-0">
              <p class="text-sm font-bold text-[#0B2149] truncate">Rincian Biaya</p>
              <p class="text-xs text-slate-500 truncate">Harga sewa, diskon, dan panjar</p>
            </div>
          </div>
          <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400 shrink-0"></i>
        </a>
      </div>
    </div>

    <!-- KATALOG & AKUN -->
    <div class="space-y-2">
      <p class="text-[11px] font-bold tracking-wider uppercase text-slate-400 px-1">
        KATALOG &amp; AKUN
      </p>
      <div class="bg-white rounded-3xl border border-slate-200/80 divide-y divide-slate-100 overflow-hidden shadow-sm">
        <a href="/katalog" target="_blank" rel="noopener"
           class="w-full p-4 flex items-center justify-between gap-3 hover:bg-slate-50 transition-colors text-left">
          <div class="flex items-center gap-3.5 min-w-0">
            <span class="w-10 h-10 rounded-xl bg-orange-50 text-orange-600 flex items-center justify-center shrink-0">
              <i data-lucide="book-open" class="w-5 h-5"></i>
            </span>
            <div class="min-w-0">
              <div class="flex items-center gap-2 flex-wrap">
                <p class="text-sm font-bold text-[#0B2149]">Katalog Publik</p>
                <span class="px-2.5 py-0.5 rounded-full bg-blue-50 text-blue-700 text-[11px] font-bold whitespace-nowrap">
                  <?= $publicCnt ?> kamar tampil
                </span>
              </div>
              <p class="text-xs text-slate-500 mt-0.5">
                Salin tautan atau unduh PDF katalog
              </p>
            </div>
          </div>
          <i data-lucide="arrow-up-right" class="w-4 h-4 text-slate-400 shrink-0"></i>
        </a>

        <a href="/pengelola/profil"
           class="w-full p-4 flex items-center justify-between gap-3 hover:bg-slate-50 transition-colors text-left">
          <div class="flex items-center gap-3.5 min-w-0">
            <span class="w-10 h-10 rounded-xl bg-slate-100 text-[#0B2149] flex items-center justify-center shrink-0">
              <i data-lucide="user-cog" class="w-5 h-5"></i>
            </span>
            <div class="min-w-0">
              <p class="text-sm font-bold text-[#0B2149] truncate">Profil Saya</p>
              <p class="text-xs text-slate-500 truncate">Data diri, kontak, dan ganti kata sandi</p>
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
            <p class="text-xs text-slate-500 truncate">Akhiri sesi di perangkat ini</p>
          </div>
        </div>
        <i data-lucide="chevron-right" class="w-4 h-4 text-rose-400 shrink-0"></i>
      </a>
    </div>

    <!-- Footer Pill -->
    <div class="flex justify-center pt-1 pb-2">
      <span class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full bg-[#FDF3D7] text-[#0B2149] text-xs font-semibold">
        <i data-lucide="heart" class="w-3.5 h-3.5 text-amber-500 fill-amber-500 shrink-0"></i>
        <span>Dikelola dengan cinta oleh <?= esc($managerName) ?></span>
      </span>
    </div>
  </div>
<?= $this->endSection() ?>
