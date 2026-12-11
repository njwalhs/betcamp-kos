<?php
$isEdit       = ! empty($tenant);
$pageTitle    = $isEdit ? ('Edit ' . $tenant['full_name']) : 'Tambah Penghuni Baru';
$headerTitle  = $pageTitle;
$headerKicker = $isEdit ? 'PROFIL PENGHUNI' : 'PENGHUNI BARU';
$headerSub    = $isEdit ? 'Perbarui Data Diri & Kontak Darurat' : 'Registrasi Akun & Kontrak Awal';
$backUrl      = '/pengelola/kamar?tab=tenants';
$hasSticky    = true;
$defaultRate  = (int) ($settings['default_monthly_rate'] ?? 420000);
$panjarPct    = max(0, min(100, (int) ($settings['panjar_percent'] ?? 10)));
?>
<?= $this->extend('layouts/app_shell') ?>

<?= $this->section('content') ?>
  <form id="tenant-form" action="/pengelola/penghuni/simpan" method="post" class="space-y-4">
    <?= csrf_field() ?>
    <?php if ($isEdit): ?>
      <input type="hidden" name="id" value="<?= (int) $tenant['id'] ?>" />
    <?php endif; ?>

    <!-- Identity Section -->
    <div class="bg-white rounded-3xl border border-slate-200/80 p-5 space-y-3.5 shadow-sm">
      <h2 class="font-display font-bold text-sm text-[#0B2149]">Identitas Penghuni</h2>

      <div>
        <label class="block text-xs font-bold text-[#0B2149] mb-1.5">Nama Lengkap *</label>
        <input type="text" name="full_name" value="<?= esc(old('full_name') ?: ($tenant['full_name'] ?? '')) ?>" required
               placeholder="contoh: Nadia Putri"
               class="w-full h-11 px-3.5 rounded-xl bg-slate-100 border border-transparent focus:bg-white focus:border-[#0B2149] text-sm text-[#0B2149] outline-none" />
      </div>

      <div class="space-y-3">
        <div>
          <label class="block text-xs font-bold text-[#0B2149] mb-1.5">No. WhatsApp *</label>
          <input type="text" name="phone" value="<?= esc(old('phone') ?: ($tenant['phone'] ?? '')) ?>" required
                 placeholder="0812..."
                 class="w-full h-11 px-3.5 rounded-xl bg-slate-100 border border-transparent focus:bg-white focus:border-[#0B2149] text-sm text-[#0B2149] outline-none" />
        </div>
        <div>
          <label class="block text-xs font-bold text-[#0B2149] mb-1.5">Pekerjaan / Kampus</label>
          <input type="text" name="occupation" value="<?= esc(old('occupation') ?: ($tenant['occupation'] ?? '')) ?>"
                 placeholder="Mahasiswa / Karyawan"
                 class="w-full h-11 px-3.5 rounded-xl bg-slate-100 border border-transparent focus:bg-white focus:border-[#0B2149] text-sm text-[#0B2149] outline-none" />
        </div>
      </div>

      <div>
        <label class="block text-xs font-bold text-[#0B2149] mb-1.5">Email Akun *</label>
        <input type="email" name="email" value="<?= esc(old('email') ?: ($tenant['email'] ?? '')) ?>" required
               placeholder="nama@email.com"
               class="w-full h-11 px-3.5 rounded-xl bg-slate-100 border border-transparent focus:bg-white focus:border-[#0B2149] text-sm text-[#0B2149] outline-none" />
      </div>

      <?php if (! $isEdit): ?>
        <div>
          <label class="block text-xs font-bold text-[#0B2149] mb-1.5">Kata Sandi Awal Akun</label>
          <input type="text" name="password" value="Betcamp#2026"
                 class="w-full h-11 px-3.5 rounded-xl bg-slate-100 border border-transparent focus:bg-white focus:border-[#0B2149] font-mono text-xs text-[#0B2149] outline-none" />
        </div>
      <?php else: ?>
        <div>
          <label class="block text-xs font-bold text-[#0B2149] mb-1.5">Ubah / Reset Kata Sandi Akun (Opsional)</label>
          <input type="password" name="new_password" minlength="6" autocomplete="new-password"
                 placeholder="Kosongkan jika tidak ingin mengganti sandi penghuni"
                 class="w-full h-11 px-3.5 rounded-xl bg-slate-100 border border-transparent focus:bg-white focus:border-[#0B2149] text-sm text-[#0B2149] outline-none" />
          <p class="text-[11px] text-slate-400 mt-1">Hanya pemilik yang dapat mengatur atau mengubah kata sandi akun penghuni.</p>
        </div>
      <?php endif; ?>
    </div>

    <!-- Emergency Contact -->
    <div class="bg-white rounded-3xl border border-slate-200/80 p-5 space-y-3 shadow-sm">
      <h2 class="font-display font-bold text-sm text-[#0B2149]">Kontak Darurat</h2>
      <input type="text" name="emergency_name" value="<?= esc(old('emergency_name') ?: ($tenant['emergency_name'] ?? '')) ?>"
             placeholder="Nama keluarga / penanggung jawab"
             class="w-full h-11 px-3.5 rounded-xl bg-slate-100 border border-transparent focus:bg-white focus:border-[#0B2149] text-sm text-[#0B2149] outline-none" />
      <div class="grid grid-cols-2 gap-2.5">
        <input type="text" name="emergency_phone" value="<?= esc(old('emergency_phone') ?: ($tenant['emergency_phone'] ?? '')) ?>"
               placeholder="No. HP Darurat"
               class="w-full h-11 px-3.5 rounded-xl bg-slate-100 border border-transparent focus:bg-white focus:border-[#0B2149] text-sm text-[#0B2149] outline-none" />
        <input type="text" name="emergency_relation" value="<?= esc(old('emergency_relation') ?: ($tenant['emergency_relation'] ?? '')) ?>"
               placeholder="Hubungan (Ibu/Kakak)"
               class="w-full h-11 px-3.5 rounded-xl bg-slate-100 border border-transparent focus:bg-white focus:border-[#0B2149] text-sm text-[#0B2149] outline-none" />
      </div>
    </div>

    <?php if (! $isEdit): ?>
      <!-- Initial Room & Lease Assignment -->
      <div class="bg-white rounded-3xl border border-slate-200/80 p-5 space-y-3.5 shadow-sm">
        <h2 class="font-display font-bold text-sm text-[#0B2149]">Penempatan Kamar &amp; Kontrak Awal</h2>

        <div>
          <label class="block text-xs font-bold text-[#0B2149] mb-1.5">Pilih Kamar Tersedia</label>
          <select id="tf_room_select" name="room_id"
                  onchange="var opt=this.options[this.selectedIndex]; if(opt && opt.dataset.rate){ document.getElementById('tf_monthly_rate').value=opt.dataset.rate; } window.syncTfSummary && window.syncTfSummary();"
                  class="w-full h-11 px-3.5 rounded-xl bg-slate-100 text-sm text-[#0B2149] font-medium outline-none">
            <option value="">-- Simpan Tanpa Kamar Dulu --</option>
            <?php foreach ($availableRooms as $ar): ?>
              <option value="<?= (int) $ar['id'] ?>" data-rate="<?= (int) $ar['monthly_rate'] ?>">
                <?= esc($ar['room_number']) ?> (<?= esc($ar['floor']) ?> — <?= rupiah($ar['monthly_rate']) ?>/bln)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-xs font-bold text-[#0B2149] mb-1.5">Tanggal Masuk</label>
            <input type="date" name="start_date" value="<?= esc(old('start_date') ?: date('Y-m-d')) ?>"
                   class="w-full h-11 px-3.5 rounded-xl bg-slate-100 text-xs font-semibold text-[#0B2149] outline-none" />
          </div>
          <div>
            <label class="block text-xs font-bold text-[#0B2149] mb-1.5">Durasi (Bulan)</label>
            <input id="tf_duration_input" type="number" name="duration_months" min="1" max="36"
                   value="<?= (int) (old('duration_months') ?: 1) ?>"
                   oninput="window.syncPaymentSchemeWidget && window.syncPaymentSchemeWidget('tf', parseInt(this.value || '1', 10)); window.syncTfSummary && window.syncTfSummary();"
                   class="w-full h-11 px-3.5 rounded-xl bg-slate-100 text-xs font-bold text-[#0B2149] outline-none" />
          </div>
        </div>

        <?= view('partials/payment_scheme_selector', [
            'prefix'      => 'tf',
            'months'      => (int) (old('duration_months') ?: 1),
            'selected'    => old('payment_scheme') ?: 'lunas',
            'monthlyRate' => $defaultRate,
        ]) ?>

        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-xs font-bold text-[#0B2149] mb-1.5">Tarif / Bulan</label>
            <div class="flex items-center bg-slate-100 rounded-xl px-3.5 h-11 gap-2">
              <span class="text-xs font-medium text-slate-400">Rp</span>
              <input id="tf_monthly_rate" type="number" name="monthly_rate" value="<?= $defaultRate ?>"
                     oninput="window.syncTfSummary && window.syncTfSummary();"
                     class="w-full bg-transparent text-xs font-bold text-[#0B2149] outline-none tabular-nums" />
            </div>
          </div>
          <div>
            <label class="block text-xs font-bold text-[#0B2149] mb-1.5">Panjar Awal (<?= $panjarPct ?>%)</label>
            <div class="flex items-center bg-slate-100 rounded-xl px-3.5 h-11 gap-2">
              <span class="text-xs font-medium text-slate-400">Rp</span>
              <input id="tf_deposit_input" type="number" name="initial_deposit" value="0" min="0"
                     class="w-full bg-transparent text-xs font-bold text-[#0B2149] outline-none tabular-nums" />
            </div>
          </div>
        </div>

        <div class="rounded-2xl bg-[#FDF8E8] border border-amber-200/80 p-3.5 space-y-2">
          <div class="flex items-center justify-between text-xs">
            <span class="text-slate-600">Total Tagihan (<span id="tf_dur_label">1</span> bln)</span>
            <span id="tf_total_label" class="font-extrabold text-[#0B2149] tabular-nums"><?= rupiah($defaultRate) ?></span>
          </div>
          <div class="flex items-center justify-between text-xs">
            <span class="text-slate-600">Ketentuan Panjar (<?= $panjarPct ?>% total)</span>
            <span id="tf_panjar_label" class="font-extrabold text-amber-900 tabular-nums"><?= rupiah((int) round($defaultRate * $panjarPct / 100)) ?></span>
          </div>
          <div>
            <label class="block text-[11px] font-bold text-[#0B2149] mb-1">Metode Pembayaran Panjar</label>
            <select name="deposit_method" class="w-full h-10 px-3 rounded-xl bg-white border border-amber-200 text-xs font-bold text-[#0B2149] outline-none">
              <option value="transfer">Transfer Bank</option>
              <option value="cash">Tunai (Cash)</option>
            </select>
          </div>
          <div class="flex items-center gap-2 pt-1">
            <button type="button" id="tf_fill_panjar_btn"
                    onclick="window.fillTfPanjar && window.fillTfPanjar()"
                    class="px-3 py-1.5 rounded-full bg-[#0B2149] text-white text-[11px] font-bold cursor-pointer">
              Isi Panjar <?= $panjarPct ?>%
            </button>
            <button type="button"
                    onclick="var el=document.getElementById('tf_deposit_input'); if(el) el.value='0';"
                    class="px-3 py-1.5 rounded-full bg-white border border-slate-200 text-slate-700 text-[11px] font-bold cursor-pointer">
              Belum Bayar (Rp 0)
            </button>
          </div>
        </div>
      </div>
    <?php elseif (empty($tenant['current_room_id'])):
        $plannedDur    = max(1, (int) ($tenant['planned_duration_months'] ?? 1));
        $plannedStart  = ! empty($tenant['planned_start_date']) ? $tenant['planned_start_date'] : date('Y-m-d');
        $plannedScheme = ($tenant['planned_payment_scheme'] ?? 'lunas') === 'cicil' ? 'cicil' : 'lunas';
    ?>
      <!-- Planned Lease for Unassigned Tenant -->
      <div class="bg-white rounded-3xl border border-slate-200/80 p-5 space-y-3.5 shadow-sm">
        <div>
          <h2 class="font-display font-bold text-sm text-[#0B2149]">Rencana Durasi &amp; Mulai Sewa</h2>
          <p class="text-[11px] text-slate-500 mt-0.5">Otomatis terisi saat penghuni ini ditempatkan ke kamar kosong.</p>
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-xs font-bold text-[#0B2149] mb-1.5">Mulai Sewa</label>
            <input type="date" name="start_date" value="<?= esc(old('start_date') ?: $plannedStart) ?>"
                   class="w-full h-11 px-3.5 rounded-xl bg-slate-100 text-xs font-semibold text-[#0B2149] outline-none" />
          </div>
          <div>
            <label class="block text-xs font-bold text-[#0B2149] mb-1.5">Durasi (Bulan)</label>
            <input id="tf_duration_input" type="number" name="duration_months" min="1" max="36"
                   value="<?= (int) (old('duration_months') ?: $plannedDur) ?>"
                   oninput="window.syncPaymentSchemeWidget && window.syncPaymentSchemeWidget('tf', parseInt(this.value || '1', 10))"
                   class="w-full h-11 px-3.5 rounded-xl bg-slate-100 text-xs font-bold text-[#0B2149] outline-none" />
          </div>
        </div>
        <?= view('partials/payment_scheme_selector', [
            'prefix'      => 'tf',
            'months'      => (int) (old('duration_months') ?: $plannedDur),
            'selected'    => old('payment_scheme') ?: $plannedScheme,
            'monthlyRate' => $defaultRate,
        ]) ?>
      </div>
    <?php endif; ?>
  </form>
<?= $this->endSection() ?>

<?= $this->section('sticky_bar') ?>
  <div class="grid grid-cols-3 gap-3">
    <a href="<?= esc($backUrl) ?>"
       class="h-12 rounded-full bg-slate-100 hover:bg-slate-200 text-[#0B2149] text-xs font-bold flex items-center justify-center">
      Batal
    </a>
    <button type="submit" form="tenant-form"
            class="col-span-2 h-12 rounded-full bg-[#0B2149] hover:bg-[#132f63] text-white text-xs font-bold shadow transition cursor-pointer">
      <?= $isEdit ? 'Simpan Perubahan Penghuni' : 'Daftarkan Penghuni' ?>
    </button>
  </div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function() {
  var panjarPct = <?= $panjarPct ?>;
  function fmtRp(n) {
    return 'Rp ' + Math.round(n).toLocaleString('id-ID');
  }
  window.syncTfSummary = function() {
    var rateEl = document.getElementById('tf_monthly_rate');
    var durEl  = document.getElementById('tf_duration_input');
    if (!rateEl || !durEl) return;
    var rate = Math.max(0, parseInt(rateEl.value || '0', 10) || 0);
    var dur  = Math.max(1, parseInt(durEl.value || '1', 10) || 1);
    var total = rate * dur;
    var panjar = Math.round((total * panjarPct) / 100);
    var durLbl = document.getElementById('tf_dur_label');
    var totLbl = document.getElementById('tf_total_label');
    var pnjLbl = document.getElementById('tf_panjar_label');
    if (durLbl) durLbl.textContent = String(dur);
    if (totLbl) totLbl.textContent = fmtRp(total);
    if (pnjLbl) pnjLbl.textContent = fmtRp(panjar);
  };
  window.fillTfPanjar = function() {
    var rateEl = document.getElementById('tf_monthly_rate');
    var durEl  = document.getElementById('tf_duration_input');
    var depEl  = document.getElementById('tf_deposit_input');
    if (!rateEl || !durEl || !depEl) return;
    var rate = Math.max(0, parseInt(rateEl.value || '0', 10) || 0);
    var dur  = Math.max(1, parseInt(durEl.value || '1', 10) || 1);
    depEl.value = String(Math.round((rate * dur * panjarPct) / 100));
  };
  window.syncTfSummary();
})();
</script>
<?= $this->endSection() ?>
