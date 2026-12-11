<?= $this->extend('layouts/app_shell') ?>

<?= $this->section('content') ?>
  <?php if ($tenant): ?>
    <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-sm flex items-center gap-3.5">
      <div class="w-14 h-14 rounded-full bg-[#0B2149] text-[#F6C344] font-display font-extrabold text-lg flex items-center justify-center shrink-0">
        <?= esc(initials($tenant['full_name'] ?? 'P')) ?>
      </div>
      <div class="min-w-0">
        <h2 class="font-display font-bold text-base text-[#0B2149] truncate"><?= esc($tenant['full_name']) ?></h2>
        <p class="text-xs text-slate-500 truncate">
          <?= esc($tenant['email']) ?> · <?= esc($room ? $room['room_number'] . ' · ' . $room['floor'] : 'Penghuni Kost') ?>
        </p>
      </div>
    </div>

    <form action="/penghuni/profil" method="post" class="bg-white rounded-3xl border border-slate-200/80 p-5 space-y-3.5 shadow-sm">
      <?= csrf_field() ?>
      <h3 class="font-display font-bold text-sm text-[#0B2149]">Data Diri &amp; Kontak Darurat</h3>

      <div>
        <label class="block text-xs font-bold text-[#0B2149] mb-1.5">Nama Lengkap *</label>
        <input type="text" name="full_name" value="<?= esc($tenant['full_name']) ?>" required
               class="w-full h-11 px-3.5 rounded-xl bg-slate-100 text-sm text-[#0B2149] outline-none" />
      </div>

      <div class="grid grid-cols-2 gap-2.5">
        <div>
          <label class="block text-xs font-bold text-[#0B2149] mb-1.5">No. WhatsApp *</label>
          <input type="text" name="phone" value="<?= esc($tenant['phone']) ?>" required
                 class="w-full h-11 px-3.5 rounded-xl bg-slate-100 text-sm text-[#0B2149] outline-none" />
        </div>
        <div>
          <label class="block text-xs font-bold text-[#0B2149] mb-1.5">Pekerjaan / Kampus</label>
          <input type="text" name="occupation" value="<?= esc($tenant['occupation'] ?? '') ?>"
                 class="w-full h-11 px-3.5 rounded-xl bg-slate-100 text-sm text-[#0B2149] outline-none" />
        </div>
      </div>

      <div class="pt-2 border-t border-slate-100 space-y-2.5">
        <p class="text-xs font-bold text-slate-500">Kontak Darurat Keluarga</p>
        <input type="text" name="emergency_name" value="<?= esc($tenant['emergency_name'] ?? '') ?>" placeholder="Nama kontak darurat"
               class="w-full h-11 px-3.5 rounded-xl bg-slate-100 text-sm text-[#0B2149] outline-none" />
        <div class="grid grid-cols-2 gap-2.5">
          <input type="text" name="emergency_phone" value="<?= esc($tenant['emergency_phone'] ?? '') ?>" placeholder="No. HP Darurat"
                 class="w-full h-11 px-3.5 rounded-xl bg-slate-100 text-sm text-[#0B2149] outline-none" />
          <input type="text" name="emergency_relation" value="<?= esc($tenant['emergency_relation'] ?? '') ?>" placeholder="Hubungan"
                 class="w-full h-11 px-3.5 rounded-xl bg-slate-100 text-sm text-[#0B2149] outline-none" />
        </div>
      </div>

      <div class="pt-2 border-t border-slate-100">
        <div class="rounded-2xl bg-slate-50 border border-slate-200/80 px-3.5 py-3 flex items-start gap-2.5 text-xs text-slate-600">
          <i data-lucide="lock" class="w-4 h-4 text-[#0B2149] shrink-0 mt-0.5"></i>
          <span>Perubahan kata sandi akun penghuni hanya dapat dilakukan oleh pemilik kos.</span>
        </div>
      </div>

      <button type="submit" class="w-full h-11 rounded-2xl bg-[#0B2149] hover:bg-[#132f63] text-white font-bold text-xs cursor-pointer transition">
        Simpan Perubahan Profil
      </button>
    </form>
  <?php endif; ?>

  <?php if (! empty($auditLogs)): ?>
    <div class="bg-white rounded-3xl border border-slate-200/80 p-5 space-y-3 shadow-sm">
      <h3 class="font-display font-bold text-sm text-[#0B2149]">Riwayat Kontrak Sewa Saya</h3>
      <div class="space-y-2.5">
        <?php foreach ($auditLogs as $log): ?>
          <div class="border-l-2 border-[#F6C344] pl-3 py-0.5 text-xs space-y-0.5">
            <p class="font-bold text-[#0B2149]"><?= esc(ucfirst($log['action_type'])) ?> · <?= esc(tgl_waktu_id($log['created_at'])) ?></p>
            <p class="text-slate-600"><?= esc($log['reason']) ?></p>
            <?php if (! empty($log['new_end_date'])): ?>
              <p class="text-[11px] text-slate-400">Akhir kontrak: <?= esc(tgl_id($log['new_end_date'])) ?></p>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>
<?= $this->endSection() ?>
