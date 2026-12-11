<?php
$isEdit       = ! empty($room);
$pageTitle    = $isEdit ? ('Detail ' . $room['room_number']) : 'Tambah Kamar Baru';
$headerTitle  = $pageTitle;
$headerKicker = $isEdit ? strtoupper($room['room_number']) : 'UNIT BARU';
$headerSub    = $isEdit ? ($room['floor'] . ' · ' . ($room['status'] === 'available' ? 'Kosong' : 'Terisi')) : 'Unit Kamar Betcamp Kost';
$backUrl      = '/pengelola/kamar';
$hasSticky    = true;
$photos       = $room ? decode_json_list($room['photos_json'] ?? '[]') : [];
?>
<?= $this->extend('layouts/app_shell') ?>

<?= $this->section('content') ?>
  <form id="room-form" action="/pengelola/kamar/simpan" method="post" enctype="multipart/form-data"
        class="bg-white rounded-3xl border border-slate-200/80 p-5 space-y-4 shadow-sm">
    <?= csrf_field() ?>
    <?php if ($isEdit): ?>
      <input type="hidden" name="id" value="<?= (int) $room['id'] ?>" />
    <?php endif; ?>

    <div class="grid grid-cols-2 gap-3">
      <div>
        <label class="block text-xs font-bold text-[#0B2149] mb-1.5">Nomor Kamar *</label>
        <input id="rf_room_number_input" type="text" name="room_number" value="<?= esc(old('room_number') ?: ($room['room_number'] ?? '')) ?>" required
               placeholder="contoh: Kamar 05"
               class="w-full h-11 px-3.5 rounded-xl bg-slate-100 border border-transparent focus:bg-white focus:border-[#0B2149] text-sm font-semibold text-[#0B2149] outline-none" />
        <p id="rf_room_number_error" class="hidden text-[11px] font-semibold text-rose-600 mt-1">
          Sudah ada.
        </p>
      </div>
      <div>
        <label class="block text-xs font-bold text-[#0B2149] mb-1.5">Lantai *</label>
        <input type="text" name="floor" value="<?= esc(old('floor') ?: ($room['floor'] ?? 'Lantai 1')) ?>" required
               placeholder="contoh: Lantai 1"
               class="w-full h-11 px-3.5 rounded-xl bg-slate-100 border border-transparent focus:bg-white focus:border-[#0B2149] text-sm font-semibold text-[#0B2149] outline-none" />
      </div>
    </div>

    <div>
      <label class="block text-xs font-bold text-[#0B2149] mb-1.5">Tarif Bulanan *</label>
      <div class="flex items-center bg-slate-100 rounded-xl px-3.5 h-11 gap-2 border border-transparent focus-within:bg-white focus-within:border-[#0B2149]">
        <span class="text-sm font-medium text-slate-400">Rp</span>
        <input type="number" name="monthly_rate" min="50000"
               value="<?= esc(old('monthly_rate') ?: ($room['monthly_rate'] ?? ($settings['default_monthly_rate'] ?? 420000))) ?>" required
               class="w-full bg-transparent text-sm font-bold text-[#0B2149] outline-none tabular-nums" />
      </div>
    </div>

    <div>
      <label class="block text-xs font-bold text-[#0B2149] mb-1.5">Fasilitas Kamar</label>
      <textarea name="facilities" rows="3" placeholder="AC, springbed, lemari, kamar mandi dalam, WiFi..."
                class="w-full p-3.5 rounded-xl bg-slate-100 border border-transparent focus:bg-white focus:border-[#0B2149] text-sm text-[#0B2149] outline-none"><?= esc(old('facilities') ?: ($room['facilities'] ?? '')) ?></textarea>
    </div>

    <label class="flex items-center gap-2.5 p-3.5 rounded-2xl bg-[#EEF2FF]/70 border border-indigo-100 text-xs font-semibold text-[#0B2149] cursor-pointer">
      <input type="checkbox" name="is_public" value="1" <?= (!$isEdit || (int) $room['is_public'] === 1) ? 'checked' : '' ?> class="accent-[#0B2149]" />
      <span>Tampilkan kamar ini di Katalog Publik</span>
    </label>

    <?php if (! empty($photos)): ?>
      <div class="space-y-2">
        <p class="text-xs font-bold text-[#0B2149]">Foto Saat Ini (centang untuk hapus)</p>
        <div class="grid grid-cols-3 gap-2">
          <?php foreach ($photos as $photo): ?>
            <label class="relative block rounded-2xl overflow-hidden border border-slate-200 cursor-pointer">
              <img src="/<?= esc($photo) ?>" alt="Foto kamar" class="w-full h-20 object-cover" />
              <div class="bg-white/95 px-2 py-1 flex items-center gap-1 text-[10px] font-bold text-rose-600">
                <input type="checkbox" name="remove_photos[]" value="<?= esc($photo) ?>" class="accent-rose-600" />
                <span>Hapus</span>
              </div>
            </label>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>

    <div>
      <label class="block text-xs font-bold text-[#0B2149] mb-1.5">Unggah Foto Kamar (Maks. 5 foto total)</label>
      <input type="file" name="photos[]" multiple accept="image/jpeg,image/png,image/webp"
             class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:bg-[#0B2149] file:text-white file:font-bold" />
    </div>
  </form>

  <?php if ($isEdit): ?>
    <?php if ($room['status'] === 'occupied' && $tenant && $tenancy): ?>
      <div class="bg-white rounded-3xl border border-slate-200/80 p-5 space-y-3 shadow-sm">
        <div class="flex items-center justify-between">
          <h3 class="font-display font-bold text-sm text-[#0B2149]">Penghuni Saat Ini</h3>
          <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200/80 text-[11px] font-semibold">
            Sewa Aktif
          </span>
        </div>
        <div class="rounded-2xl bg-slate-50 p-3.5 space-y-1 text-xs">
          <p class="font-display font-bold text-sm text-[#0B2149]"><?= esc($tenant['full_name']) ?></p>
          <p class="text-slate-600"><?= esc($tenant['phone']) ?> · <?= esc($tenant['email']) ?></p>
          <p class="text-slate-500">Kontrak s.d. <strong class="text-[#0B2149]"><?= esc(tgl_id($tenancy['end_date'])) ?></strong></p>
        </div>
        <div class="grid grid-cols-3 gap-2.5">
          <a href="/pengelola/sewa/<?= (int) $tenancy['id'] ?>"
             class="col-span-2 h-11 rounded-full bg-[#0B2149] hover:bg-[#132f63] text-white text-xs font-bold flex items-center justify-center">
            Kelola / Perpanjang Sewa
          </a>
          <form action="/pengelola/kamar/<?= (int) $room['id'] ?>/kosongkan" method="post"
                onsubmit="return confirm('Kosongkan <?= esc($room['room_number']) ?> dan akhiri kontrak aktif?');">
            <?= csrf_field() ?>
            <button type="submit" class="w-full h-11 rounded-full border border-rose-200 text-rose-600 text-xs font-bold hover:bg-rose-50">
              Kosongkan
            </button>
          </form>
        </div>
      </div>
    <?php elseif ($room['status'] === 'available'): ?>
      <div class="bg-white rounded-3xl border border-slate-200/80 p-5 space-y-3.5 shadow-sm">
        <h3 class="font-display font-bold text-sm text-[#0B2149]">Tempatkan Penghuni ke Kamar Ini</h3>
        <?php if (empty($unassigned)): ?>
          <p class="text-xs text-slate-500">Tidak ada penghuni tanpa kamar saat ini.</p>
          <a href="/pengelola/penghuni/tambah" class="inline-flex h-10 px-4 rounded-full bg-[#F6C344] text-[#0B2149] text-xs font-extrabold items-center gap-1.5">
            <i data-lucide="user-plus" class="w-4 h-4"></i>
            <span>Daftarkan Penghuni Baru</span>
          </a>
        <?php else: ?>
          <form action="/pengelola/kamar/<?= (int) $room['id'] ?>/tempatkan" method="post" class="space-y-3.5">
            <?= csrf_field() ?>
            <div class="space-y-1.5">
              <select id="rf_tenant_select" name="tenant_id" required
                      onchange="window.applyTenantPlannedLease && window.applyTenantPlannedLease(this)"
                      class="w-full h-11 px-3.5 rounded-xl bg-slate-100 text-sm text-[#0B2149] font-medium outline-none">
                <option value="">-- Pilih Penghuni --</option>
                <?php foreach ($unassigned as $u):
                    $effDur    = max(1, (int) ($u['effective_duration'] ?? 1));
                    $effStart  = (string) ($u['effective_start_date'] ?? date('Y-m-d'));
                    $effScheme = (string) ($u['effective_scheme'] ?? 'lunas');
                ?>
                  <option value="<?= (int) $u['id'] ?>"
                          data-duration="<?= $effDur ?>"
                          data-start-date="<?= esc($effStart) ?>"
                          data-scheme="<?= esc($effScheme) ?>">
                    <?= esc($u['full_name']) ?> (<?= esc($u['phone']) ?>)<?= ! empty($u['planned_duration_months']) ? ' — ' . (int) $u['planned_duration_months'] . ' bln' : '' ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <p id="rf_autofill_hint" class="hidden text-[11px] font-semibold text-indigo-700 px-1"></p>
            </div>
            <div class="grid grid-cols-2 gap-2.5">
              <div>
                <label class="block text-[11px] font-bold text-[#0B2149] mb-1">Mulai Sewa</label>
                <input id="rf_start_date_input" type="date" name="start_date" value="<?= date('Y-m-d') ?>" required class="w-full h-11 px-3 rounded-xl bg-slate-100 text-xs font-semibold text-[#0B2149]" />
              </div>
              <div>
                <label class="block text-[11px] font-bold text-[#0B2149] mb-1">Durasi (Bulan)</label>
                <input id="rf_duration_input" type="number" name="duration_months" min="1" max="36" value="1" required
                       oninput="window.syncPaymentSchemeWidget && window.syncPaymentSchemeWidget('rf', parseInt(this.value || '1', 10)); window.syncRfPanjarSummary && window.syncRfPanjarSummary();"
                       class="w-full h-11 px-3 rounded-xl bg-slate-100 text-xs font-bold text-[#0B2149]" />
              </div>
            </div>
            <?= view('partials/payment_scheme_selector', [
                'prefix'      => 'rf',
                'months'      => 1,
                'selected'    => 'lunas',
                'monthlyRate' => (int) $room['monthly_rate'],
            ]) ?>
            <?php $panjarPctRf = max(0, min(100, (int) ($settings['panjar_percent'] ?? 10))); ?>
            <div class="rounded-2xl bg-[#FDF8E8] border border-amber-200/80 p-3.5 space-y-2">
              <div class="flex items-center justify-between text-xs">
                <span class="text-slate-600">Total Tagihan (<span id="rf_dur_label">1</span> bln)</span>
                <span id="rf_total_label" class="font-extrabold text-[#0B2149] tabular-nums"><?= rupiah((int) $room['monthly_rate']) ?></span>
              </div>
              <div class="flex items-center justify-between text-xs">
                <span class="text-slate-600">Panjar (<?= $panjarPctRf ?>% total tagihan)</span>
                <span id="rf_panjar_label" class="font-extrabold text-amber-900 tabular-nums"><?= rupiah((int) round(((int) $room['monthly_rate']) * $panjarPctRf / 100)) ?></span>
              </div>
              <div class="grid grid-cols-2 gap-2">
                <div>
                  <label class="block text-[11px] font-bold text-[#0B2149] mb-1">Panjar Dibayar (Opsional)</label>
                  <div class="flex items-center bg-white border border-amber-200 rounded-xl px-3 h-10 gap-1.5">
                    <span class="text-xs font-medium text-slate-400">Rp</span>
                    <input id="rf_deposit_input" type="number" name="initial_deposit" value="0" min="0"
                           class="w-full bg-transparent text-xs font-bold text-[#0B2149] outline-none tabular-nums" />
                  </div>
                </div>
                <div>
                  <label class="block text-[11px] font-bold text-[#0B2149] mb-1">Metode Panjar</label>
                  <select name="deposit_method" class="w-full h-10 px-2.5 rounded-xl bg-white border border-amber-200 text-xs font-bold text-[#0B2149] outline-none">
                    <option value="transfer">Transfer Bank</option>
                    <option value="cash">Tunai (Cash)</option>
                  </select>
                </div>
              </div>
              <div class="flex items-center gap-2">
                <button type="button" onclick="window.fillRfPanjar && window.fillRfPanjar()"
                        class="px-3 py-1 rounded-full bg-[#0B2149] text-white text-[11px] font-bold cursor-pointer">
                  Isi Panjar <?= $panjarPctRf ?>%
                </button>
                <button type="button" onclick="var el=document.getElementById('rf_deposit_input'); if(el) el.value='0';"
                        class="px-3 py-1 rounded-full bg-white border border-slate-200 text-slate-700 text-[11px] font-bold cursor-pointer">
                  Rp 0
                </button>
              </div>
            </div>
            <button type="submit" class="w-full h-11 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-sm transition">
              Tempatkan &amp; Buat Tagihan Awal
            </button>
          </form>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>
<?= $this->endSection() ?>

<?= $this->section('sticky_bar') ?>
  <div class="grid grid-cols-3 gap-3">
    <a href="<?= esc($backUrl) ?>"
       class="h-12 rounded-full bg-slate-100 hover:bg-slate-200 text-[#0B2149] text-xs font-bold flex items-center justify-center">
      Batal
    </a>
    <button type="submit" form="room-form"
            class="col-span-2 h-12 rounded-full bg-[#0B2149] hover:bg-[#132f63] text-white text-xs font-bold shadow transition cursor-pointer">
      <?= $isEdit ? 'Simpan Perubahan Kamar' : 'Simpan Kamar Baru' ?>
    </button>
  </div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function() {
  var roomRate = <?= (int) ($room['monthly_rate'] ?? 0) ?>;
  var panjarPct = <?= max(0, min(100, (int) ($settings['panjar_percent'] ?? 10))) ?>;
  function fmtRp(n) {
    return 'Rp ' + Math.round(n).toLocaleString('id-ID');
  }
  window.syncRfPanjarSummary = function() {
    var durEl = document.getElementById('rf_duration_input');
    if (!durEl) return;
    var dur = Math.max(1, parseInt(durEl.value || '1', 10) || 1);
    var total = roomRate * dur;
    var panjar = Math.round((total * panjarPct) / 100);
    var durLbl = document.getElementById('rf_dur_label');
    var totLbl = document.getElementById('rf_total_label');
    var pnjLbl = document.getElementById('rf_panjar_label');
    if (durLbl) durLbl.textContent = String(dur);
    if (totLbl) totLbl.textContent = fmtRp(total);
    if (pnjLbl) pnjLbl.textContent = fmtRp(panjar);
  };
  window.fillRfPanjar = function() {
    var durEl = document.getElementById('rf_duration_input');
    var depEl = document.getElementById('rf_deposit_input');
    if (!durEl || !depEl) return;
    var dur = Math.max(1, parseInt(durEl.value || '1', 10) || 1);
    depEl.value = String(Math.round((roomRate * dur * panjarPct) / 100));
  };
  window.applyTenantPlannedLease = function(selectEl) {
    if (!selectEl) return;
    var opt = selectEl.options[selectEl.selectedIndex];
    var hintEl = document.getElementById('rf_autofill_hint');
    if (!opt || !opt.value) {
      if (hintEl) hintEl.classList.add('hidden');
      return;
    }

    var dur = parseInt(opt.dataset.duration || '1', 10);
    if (isNaN(dur) || dur < 1) dur = 1;
    var startDate = opt.dataset.startDate || '';
    var scheme = opt.dataset.scheme === 'cicil' && dur >= 2 ? 'cicil' : 'lunas';

    var durInput = document.getElementById('rf_duration_input');
    var startInput = document.getElementById('rf_start_date_input');
    if (durInput) durInput.value = String(dur);
    if (startInput && startDate) startInput.value = startDate;

    var box = document.getElementById('rf_scheme_box');
    if (box) {
      var targetRadio = box.querySelector('input[value="' + scheme + '"]');
      if (targetRadio) {
        targetRadio.disabled = false;
        targetRadio.checked = true;
      }
    }
    if (window.syncPaymentSchemeWidget) {
      window.syncPaymentSchemeWidget('rf', dur);
    }
    if (window.syncRfPanjarSummary) {
      window.syncRfPanjarSummary();
    }

    if (hintEl) {
      hintEl.textContent = 'Durasi sewa (' + dur + ' bulan) & metode pembayaran otomatis terisi dari data penghuni.';
      hintEl.classList.remove('hidden');
    }
  };
  window.syncRfPanjarSummary();

  var existingRoomNames = <?= json_encode($existingRoomNames ?? []) ?>;
  var roomForm = document.getElementById('room-form');
  var roomNumInput = document.getElementById('rf_room_number_input');
  var roomNumErr = document.getElementById('rf_room_number_error');

  function checkDuplicateRoomName() {
    if (!roomNumInput || !roomNumErr) return false;
    var norm = roomNumInput.value.replace(/\s+/g, ' ').trim().toLowerCase();
    var isDup = norm !== '' && existingRoomNames.indexOf(norm) !== -1;
    if (isDup) {
      roomNumErr.classList.remove('hidden');
      roomNumInput.classList.add('border-rose-400', 'bg-rose-50/40');
    } else {
      roomNumErr.classList.add('hidden');
      roomNumInput.classList.remove('border-rose-400', 'bg-rose-50/40');
    }
    return isDup;
  }

  if (roomNumInput) {
    roomNumInput.addEventListener('input', checkDuplicateRoomName);
    checkDuplicateRoomName();
  }
  if (roomForm) {
    roomForm.addEventListener('submit', function(e) {
      if (checkDuplicateRoomName()) {
        e.preventDefault();
        if (roomNumInput) roomNumInput.focus();
      }
    });
  }
})();
</script>
<?= $this->endSection() ?>
