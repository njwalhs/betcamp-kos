<?php
$rulesText = implode("\n", decode_json_list($settings['rules_json'] ?? '[]'));
?>
<?= $this->extend('layouts/app_shell') ?>

<?= $this->section('content') ?>
  <form id="rules-form" action="/pengelola/pengaturan" method="post" class="bg-white rounded-3xl border border-slate-200/80 p-5 space-y-4 shadow-sm">
    <?= csrf_field() ?>
    <input type="hidden" name="setting_scope" value="rules" />

    <div class="flex items-center gap-2 text-[#0B2149]">
      <i data-lucide="shield" class="w-4 h-4 text-purple-600"></i>
      <h2 class="font-display font-bold text-sm">Informasi Properti &amp; Tata Tertib</h2>
    </div>

    <div>
      <label class="block text-xs font-bold text-[#0B2149] mb-1">Nama Kos</label>
      <input type="text" name="kost_name" value="<?= esc($settings['kost_name'] ?? 'Betcamp Kost') ?>" required
             class="w-full h-11 px-4 rounded-2xl bg-slate-100 text-xs font-bold text-[#0B2149] outline-none" />
    </div>

    <div>
      <label class="block text-xs font-bold text-[#0B2149] mb-1">Alamat Lengkap</label>
      <input type="text" name="address" value="<?= esc($settings['address'] ?? '') ?>"
             class="w-full h-11 px-4 rounded-2xl bg-slate-100 text-xs text-[#0B2149] outline-none" />
    </div>

    <div>
      <label class="block text-xs font-bold text-[#0B2149] mb-1">Nama Pengelola</label>
      <input type="text" name="manager_display_name" value="<?= esc($settings['manager_display_name'] ?? 'Bik Alvaro') ?>" required
             class="w-full h-11 px-4 rounded-2xl bg-slate-100 text-xs text-[#0B2149] outline-none" />
    </div>

    <div>
      <label class="block text-xs font-bold text-[#0B2149] mb-1">
        Aturan Kos — Parkir, Tamu, Kebersihan (1 poin per baris)
      </label>
      <textarea name="rules_text" rows="7" class="w-full p-3.5 rounded-2xl bg-slate-100 text-xs text-[#0B2149] outline-none"><?= esc($rulesText) ?></textarea>
    </div>
  </form>
<?= $this->endSection() ?>

<?= $this->section('sticky_bar') ?>
  <div class="grid grid-cols-2 gap-3">
    <a href="/pengelola/lainnya" class="py-3 rounded-2xl bg-slate-100 text-[#0B2149] text-sm font-bold text-center">
      Batal
    </a>
    <button type="submit" form="rules-form" class="py-3 rounded-2xl bg-[#0B2149] hover:bg-[#132f63] text-white text-sm font-bold cursor-pointer">
      Simpan Aturan
    </button>
  </div>
<?= $this->endSection() ?>
