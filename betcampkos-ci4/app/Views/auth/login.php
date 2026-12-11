<?php $pageTitle = 'Masuk Akun'; ?>
<?= $this->extend('layouts/base') ?>

<?= $this->section('body') ?>
<div class="min-h-[100dvh] bg-[#0B2149] flex flex-col">
  <!-- Top Android Brand Hero -->
  <div class="bg-[#0B2149] text-white px-6 pt-10 pb-8 flex flex-col items-center text-center">
    <div class="w-16 h-16 rounded-full bg-[#F6C344] text-[#0B2149] flex items-center justify-center mb-4 shadow-lg">
      <i data-lucide="home" class="w-7 h-7"></i>
    </div>
    <h1 class="font-display text-2xl font-extrabold tracking-tight"><?= esc($settings['kost_name'] ?? 'Betcamp Kost') ?></h1>
    <p class="text-xs text-slate-300 mt-1">
      Kelola kos lebih mudah, hunian lebih nyaman
    </p>

    <div class="mt-5 bg-white/10 border border-white/15 rounded-2xl px-4 py-3 flex items-center gap-3 text-left w-full">
      <div class="w-9 h-9 rounded-xl bg-[#F6C344] text-[#0B2149] flex items-center justify-center shrink-0">
        <i data-lucide="shield-check" class="w-5 h-5"></i>
      </div>
      <div>
        <p class="text-xs font-bold text-white">Hunian Nyaman</p>
        <p class="text-[11px] text-slate-300">Aman &amp; Terpercaya</p>
      </div>
    </div>
  </div>

  <!-- Rounded Bottom Sheet White Card -->
  <div class="bg-white rounded-t-3xl px-5 py-6 flex-1 space-y-5">
    <div>
      <h2 class="font-display text-xl font-bold text-[#0B2149]">
        Selamat datang kembali
      </h2>
      <p class="text-xs text-slate-500 mt-1">
        Masuk untuk melanjutkan ke akun Anda
      </p>
    </div>

    <form action="/login" method="post" class="space-y-4">
      <?= csrf_field() ?>
      <div class="space-y-1.5">
        <label class="block text-xs font-semibold text-[#0B2149]">Email atau No. HP</label>
        <div class="relative">
          <i data-lucide="mail" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
          <input type="text" name="identifier" value="<?= esc(old('identifier')) ?>" required
                 placeholder="nama@email.com / 0812xxxx"
                 class="w-full h-12 pl-10 pr-4 rounded-xl bg-slate-100/90 border border-transparent focus:border-[#0B2149] focus:bg-white text-sm text-[#0B2149] outline-none transition-colors" />
        </div>
      </div>

      <div class="space-y-1.5">
        <label class="block text-xs font-semibold text-[#0B2149]">Kata Sandi</label>
        <div class="relative">
          <i data-lucide="lock" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
          <input id="login_password" type="password" name="password" required placeholder="Masukkan kata sandi"
                 class="w-full h-12 pl-10 pr-11 rounded-xl bg-slate-100/90 border border-transparent focus:border-[#0B2149] focus:bg-white text-sm text-[#0B2149] outline-none transition-colors" />
          <button type="button" onclick="toggleLoginPassword()" aria-label="Lihat kata sandi"
                  class="absolute right-3 top-1/2 -translate-y-1/2 w-8 h-8 flex items-center justify-center text-slate-400 hover:text-slate-700">
            <i id="login_eye_icon" data-lucide="eye" class="w-4 h-4"></i>
          </button>
        </div>
      </div>

      <div class="flex items-center justify-between text-[11px]">
        <span class="font-medium text-slate-500">Lupa sandi? Hubungi pemilik</span>
      
      </div>

      <button type="submit"
              class="w-full h-12 rounded-xl bg-[#0B2149] hover:bg-[#132f63] text-white text-sm font-semibold flex items-center justify-center gap-2 transition-colors">
        <span>Masuk</span>
        <i data-lucide="arrow-right" class="w-4 h-4"></i>
      </button>
    </form>

    <!-- Info box -->
    <div class="bg-slate-50 border border-slate-200/70 rounded-xl p-3 flex items-start gap-2.5">
      <i data-lucide="info" class="w-4 h-4 text-amber-600 shrink-0 mt-0.5"></i>
      <p class="text-[11px] text-slate-600 leading-relaxed">
        Akun penghuni didaftarkan oleh pemilik kos. Lupa kata sandi? Silakan hubungi pemilik kos.
      </p>
    </div>

  
    <!-- Public Catalog CTA -->
    <a href="/katalog"
       class="w-full h-12 rounded-xl bg-[#FDF3D7] hover:bg-[#fae8b4] text-[#0B2149] text-xs font-bold flex items-center justify-center gap-2 transition-colors">
      <i data-lucide="store" class="w-4 h-4"></i>
      <span>Lihat Katalog Kamar Kosong</span>
      <i data-lucide="arrow-right" class="w-4 h-4"></i>
    </a>
  </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
  function toggleLoginPassword() {
    var inp = document.getElementById('login_password');
    var ico = document.getElementById('login_eye_icon');
    if (!inp) return;
    var isHidden = inp.type === 'password';
    inp.type = isHidden ? 'text' : 'password';
    if (ico && window.lucide) {
      ico.setAttribute('data-lucide', isHidden ? 'eye-off' : 'eye');
      window.lucide.createIcons();
    }
  }
</script>
<?= $this->endSection() ?>
