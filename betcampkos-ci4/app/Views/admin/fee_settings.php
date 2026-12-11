<?= $this->extend('layouts/app_shell') ?>

<?= $this->section('content') ?>
  <form id="fee-form" action="/pengelola/pengaturan" method="post" class="bg-white rounded-3xl border border-slate-200/80 p-5 space-y-4 shadow-sm">
    <?= csrf_field() ?>
    <input type="hidden" name="setting_scope" value="fees" />

    <div class="flex items-center gap-2 text-[#0B2149]">
      <i data-lucide="banknote" class="w-4 h-4 text-emerald-600"></i>
      <h2 class="font-display font-bold text-sm">Tarif Sewa, Panjar, Rekening &amp; Kontak</h2>
    </div>

    <div class="grid grid-cols-2 gap-3">
      <div>
        <label class="block text-xs font-bold text-[#0B2149] mb-1">Tarif Default / Bln (Rp)</label>
        <input type="number" name="default_monthly_rate" value="<?= (int) ($settings['default_monthly_rate'] ?? 1200000) ?>" required
               class="w-full h-11 px-4 rounded-2xl bg-slate-100 text-xs font-bold text-[#0B2149] tabular-nums outline-none" />
      </div>
      <div>
        <label class="block text-xs font-bold text-[#0B2149] mb-1">Panjar / DP (% Total Tagihan)</label>
        <input type="number" name="panjar_percent" min="0" max="100" value="<?= (int) ($settings['panjar_percent'] ?? 10) ?>" required
               class="w-full h-11 px-4 rounded-2xl bg-slate-100 text-xs font-bold text-[#0B2149] tabular-nums outline-none" />
      </div>
    </div>

    <div class="grid grid-cols-2 gap-3">
      <div>
        <label class="block text-xs font-bold text-[#0B2149] mb-1">Nama Bank</label>
        <input type="text" name="bank_name" value="<?= esc($settings['bank_name'] ?? '') ?>"
               class="w-full h-11 px-4 rounded-2xl bg-slate-100 text-xs text-[#0B2149] outline-none" />
      </div>
      <div>
        <label class="block text-xs font-bold text-[#0B2149] mb-1">Nomor Rekening</label>
        <input type="text" name="account_number" value="<?= esc($settings['account_number'] ?? '') ?>"
               class="w-full h-11 px-4 rounded-2xl bg-slate-100 text-xs font-mono text-[#0B2149] outline-none" />
      </div>
    </div>

    <div>
      <label class="block text-xs font-bold text-[#0B2149] mb-1">Atas Nama Rekening</label>
      <input type="text" name="account_holder" value="<?= esc($settings['account_holder'] ?? '') ?>"
             class="w-full h-11 px-4 rounded-2xl bg-slate-100 text-xs text-[#0B2149] outline-none" />
    </div>

    <div>
      <label class="block text-xs font-bold text-[#0B2149] mb-1">No. WhatsApp Pemilik (awalan 62)</label>
      <input type="text" name="whatsapp_number" value="<?= esc($settings['whatsapp_number'] ?? '') ?>" placeholder="628..."
             class="w-full h-11 px-4 rounded-2xl bg-slate-100 text-xs text-[#0B2149] outline-none" />
      <p class="text-[11px] text-slate-400 mt-1">
        Nomor ini dipakai untuk tombol Hubungi Pemilik / Tanya Pengelola dan Katalog Publik.
      </p>
    </div>
  </form>
<?= $this->endSection() ?>

<?= $this->section('sticky_bar') ?>
  <div class="grid grid-cols-2 gap-3">
    <a href="/pengelola/lainnya" class="py-3 rounded-2xl bg-slate-100 text-[#0B2149] text-sm font-bold text-center">
      Batal
    </a>
    <button type="submit" form="fee-form" class="py-3 rounded-2xl bg-[#0B2149] hover:bg-[#132f63] text-white text-sm font-bold cursor-pointer">
      Simpan Rincian Biaya
    </button>
  </div>
<?= $this->endSection() ?>
