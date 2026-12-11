<?php
$pageTitle = 'Selamat Datang';
$targetUrl = session()->get('isLoggedIn')
    ? ($role === 'admin' ? '/pengelola' : '/penghuni')
    : '/login';
?>
<?= $this->extend('layouts/base') ?>

<?= $this->section('body') ?>
<div onclick="window.location.href='<?= esc($targetUrl) ?>'"
     class="min-h-[100dvh] bg-[#0B2149] text-white flex flex-col items-center justify-between py-14 px-6 cursor-pointer select-none">
  <div class="w-full flex justify-end">
    <a href="/katalog" onclick="event.stopPropagation();"
       class="px-3.5 py-1.5 rounded-full bg-white/10 hover:bg-white/15 border border-white/15 text-[11px] font-semibold text-gold-400 transition">
      Katalog Kamar Kosong
    </a>
  </div>

  <div class="flex flex-col items-center text-center space-y-5">
    <div class="w-20 h-20 rounded-full bg-[#F6C344] text-[#0B2149] flex items-center justify-center shadow-xl shadow-black/20">
      <i data-lucide="home" class="w-9 h-9"></i>
    </div>
    <div class="space-y-1.5">
      <h1 class="font-display text-3xl font-extrabold tracking-tight text-white">
        <?= esc($settings['kost_name'] ?? 'Betcamp Kost') ?>
      </h1>
      <p class="text-sm text-slate-300">
        Kelola kos lebih mudah, hunian lebih nyaman
      </p>
    </div>
  </div>

  <div class="flex flex-col items-center gap-4">
    <div class="flex items-center gap-2">
      <span class="w-2 h-2 rounded-full bg-[#F6C344] animate-bounce" style="animation-delay: 0ms"></span>
      <span class="w-2 h-2 rounded-full bg-[#F6C344] animate-bounce" style="animation-delay: 150ms"></span>
      <span class="w-2 h-2 rounded-full bg-[#F6C344] animate-bounce" style="animation-delay: 300ms"></span>
    </div>
    <a href="<?= esc($targetUrl) ?>"
       class="text-[11px] font-semibold tracking-[0.25em] text-slate-300 hover:text-white uppercase">
      MEMUAT... KETUK UNTUK MASUK
    </a>
  </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
  setTimeout(function () {
    window.location.href = <?= json_encode($targetUrl) ?>;
  }, 1600);
</script>
<?= $this->endSection() ?>
