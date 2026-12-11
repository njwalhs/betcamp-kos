<?php
$displayName = $user['display_name'] ?? session()->get('displayName') ?? ($settings['manager_display_name'] ?? 'Bik Alvaro');
$email       = $user['email'] ?? session()->get('email') ?? '';
$phone       = $user['phone'] ?? ($settings['whatsapp_number'] ?? '');
?>
<?= $this->extend('layouts/app_shell') ?>

<?= $this->section('content') ?>
  <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-sm text-center space-y-2.5">
    <div class="w-16 h-16 rounded-full bg-[#0B2149] text-[#F6C344] font-display font-extrabold text-xl flex items-center justify-center mx-auto">
      <?= esc(initials($displayName)) ?>
    </div>
    <div>
      <h2 class="font-display text-base font-extrabold text-[#0B2149]"><?= esc($displayName) ?></h2>
      <p class="text-xs text-slate-500"><?= esc($email) ?></p>
    </div>
    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-bold">
      <i data-lucide="shield-check" class="w-3.5 h-3.5"></i>
      <span>Peran: Pemilik / Pengelola</span>
    </span>
  </div>

  <form action="/pengelola/profil" method="post" class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-sm space-y-3.5">
    <?= csrf_field() ?>
    <h3 class="font-display font-bold text-sm text-[#0B2149]">Data Diri, Kontak &amp; Kata Sandi</h3>

    <div>
      <label class="block text-xs font-bold text-[#0B2149] mb-1">Nama Lengkap *</label>
      <input type="text" name="display_name" value="<?= esc($displayName) ?>" required
             class="w-full h-11 px-3.5 rounded-xl bg-slate-100 text-sm text-[#0B2149] outline-none" />
    </div>

    <div>
      <label class="block text-xs font-bold text-[#0B2149] mb-1">No. HP / WhatsApp</label>
      <input type="text" name="phone" value="<?= esc($phone) ?>" placeholder="628..."
             class="w-full h-11 px-3.5 rounded-xl bg-slate-100 text-sm text-[#0B2149] outline-none" />
    </div>

    <div class="pt-2 border-t border-slate-100">
      <label class="block text-xs font-bold text-[#0B2149] mb-1">Kata Sandi Baru (Opsional)</label>
      <input type="password" name="new_password" minlength="6" placeholder="Kosongkan jika tidak ingin mengganti"
             class="w-full h-11 px-3.5 rounded-xl bg-slate-100 text-sm text-[#0B2149] outline-none" />
    </div>

    <button type="submit" class="w-full h-11 rounded-2xl bg-[#0B2149] hover:bg-[#132f63] text-white font-bold text-xs cursor-pointer transition">
      Simpan Perubahan Profil
    </button>
  </form>
<?= $this->endSection() ?>
