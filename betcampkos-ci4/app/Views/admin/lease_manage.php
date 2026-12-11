<?php
$roomNumber   = (string) ($room['room_number'] ?? 'Kamar 01');
$roomFloor    = (string) ($room['floor'] ?? 'Lantai 1');
$unitCode     = preg_replace('/\D+/', '', $roomNumber) ?: '01';
$isActive     = ($tenancy['status'] ?? '') === 'active';
$curDuration  = max(1, (int) ($tenancy['duration_months'] ?? 1));
$curRate      = max(0, (int) ($tenancy['monthly_rate'] ?? 0));
$roomBaseRate = max(0, (int) ($room['monthly_rate'] ?? $curRate));

$reqTab     = (string) (service('request')->getGet('tab') ?? ($isActive ? 'extend' : 'audit'));
$initialTab = in_array($reqTab, ['extend', 'correct', 'audit'], true) ? $reqTab : ($isActive ? 'extend' : 'audit');
if (! $isActive) {
    $initialTab = 'audit';
}

// Detect initial payment scheme from existing tenancy bills (matching React logic)
$initialCorScheme = 'lunas';
if (count($bills ?? []) > 1) {
    $initialCorScheme = 'cicil';
} else {
    foreach (($bills ?? []) as $bItem) {
        if (str_contains(mb_strtolower((string) ($bItem['installment_label'] ?? '')), 'cicil')) {
            $initialCorScheme = 'cicil';
            break;
        }
    }
}
if ($curDuration <= 1) {
    $initialCorScheme = 'lunas';
}

$titleMap = [
    'extend'  => 'Tambah Durasi Sewa',
    'correct' => 'Koreksi Durasi Sewa',
    'audit'   => 'Riwayat Audit Sewa',
];

$pageTitle    = $titleMap[$initialTab];
$headerTitle  = $titleMap[$initialTab];
$headerKicker = strtoupper($roomNumber);
$backUrl      = '/pengelola/kamar?tab=tenants';
$hasSticky    = $isActive;
?>
<?= $this->extend('layouts/app_shell') ?>

<?= $this->section('content') ?>
  <?php if ($isActive): ?>
    <!-- Segmented Mode Switcher -->
    <div class="bg-slate-200/80 p-1 rounded-2xl grid grid-cols-3 gap-1">
      <button type="button" id="tab-btn-extend" onclick="switchLeaseTab('extend')"
              class="py-2.5 rounded-xl text-xs font-bold transition-all cursor-pointer <?= $initialTab === 'extend' ? 'bg-white text-[#0B2149] shadow-sm' : 'text-slate-600' ?>">
        Tambah Durasi
      </button>
      <button type="button" id="tab-btn-correct" onclick="switchLeaseTab('correct')"
              class="py-2.5 rounded-xl text-xs font-bold transition-all cursor-pointer <?= $initialTab === 'correct' ? 'bg-white text-[#0B2149] shadow-sm' : 'text-slate-600' ?>">
        Koreksi Sewa
      </button>
      <button type="button" id="tab-btn-audit" onclick="switchLeaseTab('audit')"
              class="py-2.5 rounded-xl text-xs font-bold transition-all cursor-pointer <?= $initialTab === 'audit' ? 'bg-white text-[#0B2149] shadow-sm' : 'text-slate-600' ?>">
        Riwayat (<?= count($logs ?? []) ?>)
      </button>
    </div>

    <!-- TAB 1: TAMBAH DURASI SEWA -->
    <div id="tab-panel-extend" class="<?= $initialTab === 'extend' ? '' : 'hidden' ?> space-y-4">
      <form id="extend-lease-form" action="/pengelola/sewa/<?= (int) $tenancy['id'] ?>/perpanjang" method="post" class="space-y-4">
        <?= csrf_field() ?>

        <!-- Top Unit Summary Card -->
        <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-sm space-y-3">
          <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-3 min-w-0">
              <div class="w-10 h-10 rounded-full bg-[#EEF2FF] text-[#0B2149] flex items-center justify-center shrink-0">
                <i data-lucide="bed-double" class="w-5 h-5"></i>
              </div>
              <div class="min-w-0">
                <h2 class="font-display font-bold text-base text-[#0B2149] truncate">
                  <?= esc($roomNumber) ?> – <?= esc($tenant['full_name'] ?? 'Penghuni') ?>
                </h2>
                <p class="text-[11px] font-semibold text-slate-400 uppercase truncate">
                  <?= esc($roomFloor) ?>
                </p>
              </div>
            </div>
            <span class="px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-bold flex items-center gap-1.5 shrink-0">
              <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
              <span>Sewa Aktif</span>
            </span>
          </div>

          <div class="bg-slate-100/80 rounded-xl px-3.5 py-2.5 text-xs text-slate-600 flex items-center gap-2">
            <i data-lucide="calendar" class="w-4 h-4 text-slate-400 shrink-0"></i>
            <span>
              Sewa saat ini: <strong class="text-[#0B2149]"><?= $curDuration ?> bulan</strong>, berakhir
              <strong class="text-[#0B2149]"><?= esc(tgl_id($tenancy['end_date'])) ?></strong>
            </span>
          </div>
        </div>

        <!-- Duration Stepper & Payment Method Card -->
        <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-sm space-y-4">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">
              TAMBAH BERAPA BULAN?
            </span>
            <span class="text-[11px] font-semibold text-indigo-700">Satuan: Bulanan</span>
          </div>

          <div class="flex items-center justify-between bg-[#F3F5FA] rounded-2xl p-2">
            <button type="button" onclick="stepExtendMonths(-1)"
                    class="w-11 h-11 rounded-xl bg-white text-[#0B2149] flex items-center justify-center shadow-sm cursor-pointer hover:bg-slate-50 transition">
              <i data-lucide="minus" class="w-5 h-5"></i>
            </button>
            <div class="flex items-baseline gap-1.5">
              <input id="months_added_input" type="number" inputmode="numeric" name="months_added" min="1" max="36" value="" placeholder="0" required
                     oninput="updateExtendPreview()" onchange="updateExtendPreview()" onkeyup="updateExtendPreview()"
                     class="w-16 text-center bg-transparent font-display text-xl font-extrabold text-[#0B2149] focus:outline-none tabular-nums placeholder:text-slate-300" />
              <span class="text-sm font-medium text-slate-500">Bulan</span>
            </div>
            <button type="button" onclick="stepExtendMonths(1)"
                    class="w-11 h-11 rounded-xl bg-white text-[#0B2149] flex items-center justify-center shadow-sm cursor-pointer hover:bg-slate-50 transition">
              <i data-lucide="plus" class="w-5 h-5"></i>
            </button>
          </div>
          <p id="ext_form_error" class="hidden text-xs font-semibold text-rose-600 bg-rose-50 border border-rose-200 rounded-xl px-3 py-2"></p>

          <div class="grid grid-cols-5 gap-2">
            <?php foreach ([1, 2, 3, 6, 12] as $preset): ?>
              <button type="button" data-ext-preset="<?= $preset ?>" onclick="setExtendMonths(<?= $preset ?>)"
                      class="h-9 rounded-xl text-xs font-bold cursor-pointer transition bg-slate-100 text-slate-600">
                <?= $preset ?> bln
              </button>
            <?php endforeach; ?>
          </div>

          <?= view('partials/payment_scheme_selector', [
              'prefix'      => 'ext',
              'months'      => 1,
              'selected'    => 'lunas',
              'monthlyRate' => $curRate,
          ]) ?>

          <div class="space-y-1 pt-1">
            <label class="block text-xs font-bold text-[#0B2149]">Catatan Perpanjangan (Opsional)</label>
            <input type="text" name="reason"
                   placeholder="Contoh: Konfirmasi via WhatsApp perpanjangan semester baru"
                   class="w-full h-11 px-3.5 rounded-xl bg-slate-100 text-xs text-[#0B2149] outline-none focus:bg-white focus:ring-2 focus:ring-[#0B2149]/15" />
          </div>
        </div>

        <!-- Pratinjau Durasi & Biaya -->
        <div class="bg-[#FDF8E8] rounded-3xl p-5 border border-amber-200/80 space-y-3">
          <div class="flex items-center gap-2.5">
            <div class="w-7 h-7 rounded-lg bg-[#F6C344]/40 text-amber-900 flex items-center justify-center shrink-0">
              <i data-lucide="calculator" class="w-4 h-4"></i>
            </div>
            <p class="font-display font-bold text-sm text-amber-900">
              Pratinjau Durasi &amp; Biaya
            </p>
          </div>

          <div id="ext_summary_box" class="bg-white/85 rounded-2xl p-3.5 text-xs text-[#0B2149] leading-relaxed">
            Sewa saat ini <strong><?= $curDuration ?> bulan</strong>. Ketik jumlah tambahan bulan di atas untuk menghitung total durasi &amp; akhir sewa baru.
          </div>

          <div class="flex justify-between text-xs pt-1">
            <span class="text-slate-600">Tarif per bulan</span>
            <span class="font-bold text-[#0B2149] tabular-nums"><?= rupiah($curRate) ?></span>
          </div>

          <div id="ext_installment_row" class="hidden flex justify-between text-xs">
            <span class="text-slate-600">Skema tagihan</span>
            <span id="ext_installment_text" class="font-bold text-[#0B2149]"></span>
          </div>

          <div class="flex items-center justify-between pt-2.5 border-t border-amber-200/80">
            <span class="font-bold text-sm text-[#0B2149]">Biaya bertambah</span>
            <div class="text-right">
              <p id="ext_added_cost" class="font-display text-2xl font-extrabold text-[#0B2149] tabular-nums">
                Rp 0
              </p>
              <p id="ext_bill_note" class="text-[11px] text-slate-500">
                Ketik tambahan bulan (minimal 1 bulan)
              </p>
            </div>
          </div>
        </div>
      </form>
    </div>

    <!-- TAB 2: KOREKSI DURASI SEWA -->
    <div id="tab-panel-correct" class="<?= $initialTab === 'correct' ? '' : 'hidden' ?> space-y-4">
      <div class="bg-[#FDF3D7] rounded-2xl p-4 flex items-start gap-3 text-xs text-[#0B2149]">
        <i data-lucide="alert-triangle" class="w-5 h-5 text-amber-700 shrink-0 mt-0.5"></i>
        <div>
          <p class="font-bold">Perhatian Pemilik Kos</p>
          <p class="text-slate-700 mt-0.5 leading-relaxed">
            Gunakan menu ini hanya untuk memperbaiki catatan sewa yang salah atau keliru input data awal.
          </p>
        </div>
      </div>

      <form id="correct-lease-form" action="/pengelola/sewa/<?= (int) $tenancy['id'] ?>/koreksi" method="post" class="space-y-4">
        <?= csrf_field() ?>

        <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-sm space-y-4">
          <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <div class="flex items-center gap-3 min-w-0">
              <div class="w-10 h-10 rounded-full bg-[#EEF2FF] text-[#0B2149] font-display font-extrabold text-sm flex items-center justify-center shrink-0">
                <?= esc($unitCode) ?>
              </div>
              <div class="min-w-0">
                <p class="text-[11px] font-bold uppercase text-slate-400 truncate">
                  <?= esc($roomNumber) ?> • <?= esc($roomFloor) ?>
                </p>
                <p class="font-display font-bold text-base text-[#0B2149] truncate">
                  <?= esc($tenant['full_name'] ?? 'Penghuni') ?>
                </p>
              </div>
            </div>
            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border bg-slate-100 text-slate-700 border-slate-200">
              Aktif
            </span>
          </div>

          <div class="space-y-1">
            <label class="block text-xs font-bold text-[#0B2149]">Tanggal Mulai Sewa</label>
            <input id="cor_start_date" type="date" name="start_date" value="<?= esc($tenancy['start_date']) ?>" required
                   onchange="updateCorrectPreview()"
                   class="w-full h-11 px-3.5 rounded-xl bg-slate-100 text-sm font-semibold text-[#0B2149] outline-none focus:bg-white focus:ring-2 focus:ring-[#0B2149]/15" />
            <p class="text-[11px] text-slate-400">Tanggal pertama kali anak kos menempati kamar.</p>
          </div>

          <div class="space-y-2">
            <label class="block text-xs font-bold text-[#0B2149]">Total Durasi Sewa</label>
            <div class="flex items-center justify-between bg-[#F3F5FA] rounded-xl p-1.5">
              <button type="button" onclick="stepCorrectMonths(-1)"
                      class="w-10 h-10 rounded-lg bg-white text-[#0B2149] flex items-center justify-center shadow-sm cursor-pointer">
                <i data-lucide="minus" class="w-4 h-4"></i>
              </button>
              <div class="flex items-baseline gap-1.5">
                <input id="cor_duration_input" type="number" inputmode="numeric" name="duration_months" min="1" max="36" value="<?= $curDuration ?>" required
                       oninput="updateCorrectPreview()" onchange="updateCorrectPreview()" onkeyup="updateCorrectPreview()"
                       class="w-14 text-center bg-transparent font-display font-extrabold text-base text-[#0B2149] outline-none tabular-nums" />
                <span class="text-sm font-medium text-slate-500">Bulan</span>
              </div>
              <button type="button" onclick="stepCorrectMonths(1)"
                      class="w-10 h-10 rounded-lg bg-white text-[#0B2149] flex items-center justify-center shadow-sm cursor-pointer">
                <i data-lucide="plus" class="w-4 h-4"></i>
              </button>
            </div>
            <div class="grid grid-cols-5 gap-2">
              <?php foreach ([1, 2, 3, 6, 12] as $preset): ?>
                <button type="button" data-cor-preset="<?= $preset ?>" onclick="setCorrectMonths(<?= $preset ?>)"
                        class="h-9 rounded-xl text-xs font-bold cursor-pointer transition <?= $curDuration === $preset ? 'bg-[#0B2149] text-white' : 'bg-slate-100 text-slate-600' ?>">
                  <?= $preset ?> bln
                </button>
              <?php endforeach; ?>
            </div>
          </div>

          <?= view('partials/payment_scheme_selector', [
              'prefix'      => 'cor',
              'months'      => $curDuration,
              'selected'    => $initialCorScheme,
              'monthlyRate' => $curRate,
          ]) ?>

          <div class="space-y-1 pt-1">
            <label class="block text-xs font-bold text-[#0B2149]">Jatuh Tempo Pembayaran</label>
            <div class="flex items-center justify-between gap-2 bg-slate-100 rounded-xl px-3.5 h-11">
              <span class="text-sm font-medium text-[#0B2149]">
                Tanggal <strong id="cor_due_day_text"><?= (int) $tenancy['due_day_of_month'] ?></strong> setiap bulan
              </span>
              <input id="cor_due_day_input" type="number" name="due_day_of_month" min="1" max="28" value="<?= (int) $tenancy['due_day_of_month'] ?>" required
                     oninput="document.getElementById('cor_due_day_text').textContent = Math.min(28, Math.max(1, parseInt(this.value || '18', 10)))"
                     class="w-16 h-8 px-2 rounded-lg bg-white text-center text-sm font-bold text-[#0B2149] outline-none border border-slate-200 tabular-nums" />
            </div>
            <p class="text-[11px] text-slate-400">Sistem membuat tagihan otomatis pada tanggal ini.</p>
          </div>

          <div class="space-y-1">
            <label class="block text-xs font-bold text-[#0B2149]">Nominal Sewa per Bulan</label>
            <div class="flex items-center bg-slate-100 rounded-xl px-3.5 h-11 gap-2">
              <span class="text-sm font-medium text-slate-400">Rp</span>
              <input id="cor_rate_input" type="number" name="monthly_rate" min="50000" value="<?= $curRate ?>" required
                     oninput="updateCorrectPreview()"
                     class="w-full bg-transparent text-sm font-bold text-[#0B2149] outline-none tabular-nums" />
            </div>
            <p class="text-[11px] text-slate-400">Disesuaikan bila ada kesepakatan diskon atau tarif khusus.</p>
          </div>
        </div>

        <!-- Pratinjau Hasil Koreksi -->
        <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-sm space-y-3">
          <div class="flex items-center gap-2">
            <i data-lucide="refresh-cw" class="w-4 h-4 text-[#0B2149]"></i>
            <p class="font-display font-bold text-sm text-[#0B2149]">Pratinjau Hasil Koreksi</p>
          </div>
          <div class="bg-[#F8FAFD] rounded-2xl p-3.5 space-y-2 border border-slate-100">
            <div class="flex justify-between text-xs">
              <span class="text-slate-500">Akhir Sewa Baru</span>
              <span id="cor_new_end_label" class="font-bold text-[#0B2149]"><?= esc(tgl_id($tenancy['end_date'])) ?></span>
            </div>
            <div class="flex justify-between text-xs">
              <span class="text-slate-500">Estimasi Sisa Sewa</span>
              <span id="cor_rem_label" class="font-bold text-indigo-700"><?= esc($countdown['label'] ?? '-') ?></span>
            </div>
            <div class="flex justify-between text-xs">
              <span class="text-slate-500">Metode Tagihan</span>
              <span id="cor_scheme_text" class="font-bold text-[#0B2149]">
                <?= $initialCorScheme === 'cicil' ? ($curDuration >= 12 ? 'Cicil 2× Setahun' : 'Cicil 1× Perbulan') : 'Lunas di Awal' ?>
              </span>
            </div>
          </div>
          <div class="flex flex-wrap gap-2 items-center">
            <span id="cor_period_pill" class="text-[11px] bg-slate-100 text-slate-600 px-3 py-1 rounded-full font-medium">
              Periode: <?= esc(tgl_id($tenancy['start_date'])) ?> – <?= esc(tgl_id($tenancy['end_date'])) ?>
            </span>
            <span id="cor_rate_badge" class="text-[11px] px-3 py-1 rounded-full font-bold flex items-center gap-1 <?= $curRate === $roomBaseRate ? 'bg-[#FDF3D7] text-amber-900' : 'bg-indigo-50 text-indigo-700' ?>">
              <i data-lucide="badge-check" class="w-3.5 h-3.5"></i>
              <span id="cor_rate_badge_text"><?= $curRate === $roomBaseRate ? 'Sesuai data kamar' : ('Tarif khusus (kamar: ' . rupiah($roomBaseRate) . ')') ?></span>
            </span>
          </div>
        </div>

        <!-- Alasan Koreksi -->
        <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-sm space-y-2.5">
          <div class="flex items-center justify-between">
            <label class="text-xs font-bold text-[#0B2149]">Alasan Koreksi</label>
            <span class="text-[10px] font-bold text-rose-600 uppercase">WAJIB DIISI</span>
          </div>
          <textarea id="cor_reason_input" name="reason" rows="3" required
                    placeholder="Contoh: Koreksi tanggal awal sewa karena penyerahan kunci dimajukan 3 hari dari perjanjian awal."
                    class="w-full p-3.5 rounded-xl bg-slate-100 text-xs text-[#0B2149] outline-none focus:bg-white focus:ring-2 focus:ring-[#0B2149]/15"></textarea>
          <p id="cor_form_error" class="hidden text-xs font-semibold text-rose-600 bg-rose-50 border border-rose-200 rounded-xl px-3 py-2"></p>

          <input type="hidden" name="sync_unpaid_bills" value="0" />
          <label class="flex items-start gap-2.5 pt-1 text-xs text-slate-600 cursor-pointer">
            <input type="checkbox" name="sync_unpaid_bills" value="1" checked class="mt-0.5 accent-[#0B2149]" />
            <span>
              Sesuaikan tagihan yang belum dibayar (Rp 0 terbayar) mengikuti metode pembayaran &amp; nominal baru ini.
            </span>
          </label>
          <p class="text-[11px] text-slate-400 flex items-center gap-1.5">
            <i data-lucide="info" class="w-3.5 h-3.5 shrink-0"></i>
            <span>Catatan ini tersimpan di log riwayat kamar untuk audit pemilik kos.</span>
          </p>
        </div>
      </form>
    </div>
  <?php endif; ?>

  <!-- TAB 3: RIWAYAT AUDIT & KONTRAK -->
  <div id="tab-panel-audit" class="<?= $initialTab === 'audit' ? '' : 'hidden' ?> space-y-4">
    <div class="bg-[#0B2149] text-white rounded-3xl p-5 space-y-4 shadow-sm">
      <div class="flex items-start justify-between gap-2">
        <div>
          <span class="px-2.5 py-1 rounded-full bg-[#F6C344] text-[#0B2149] text-[11px] font-extrabold">
            <?= esc($roomNumber) ?> · <?= $isActive ? 'Sewa Aktif' : 'Kontrak Selesai' ?>
          </span>
          <h2 class="font-display font-extrabold text-2xl mt-2"><?= esc($countdown['label'] ?? '-') ?></h2>
          <p class="text-xs text-slate-300"><?= esc($tenant['full_name'] ?? '') ?></p>
        </div>
        <div class="text-right">
          <p class="text-[11px] text-slate-400">Tarif/Bln</p>
          <p class="font-display font-bold text-sm tabular-nums"><?= rupiah($curRate) ?></p>
        </div>
      </div>

      <div class="grid grid-cols-3 gap-2 pt-3 border-t border-white/15 text-xs">
        <div>
          <span class="text-slate-400 block">Mulai</span>
          <span class="font-bold"><?= esc(tgl_id($tenancy['start_date'])) ?></span>
        </div>
        <div>
          <span class="text-slate-400 block">Berakhir</span>
          <span class="font-bold text-[#F6C344]"><?= esc(tgl_id($tenancy['end_date'])) ?></span>
        </div>
        <div>
          <span class="text-slate-400 block">Total Durasi</span>
          <span class="font-bold"><?= $curDuration ?> Bulan</span>
        </div>
      </div>
    </div>

    <div class="bg-white rounded-3xl border border-slate-200/80 p-5 space-y-3 shadow-sm">
      <div class="flex items-center justify-between">
        <h3 class="font-display font-bold text-sm text-[#0B2149] flex items-center gap-2">
          <i data-lucide="history" class="w-4 h-4 text-[#0B2149]"></i>
          <span>Riwayat Audit Perubahan Sewa</span>
        </h3>
        <span class="text-[11px] font-bold text-slate-400"><?= count($logs ?? []) ?> peristiwa</span>
      </div>

      <?php if (empty($logs)): ?>
        <p class="text-xs text-slate-500 py-4 text-center">Belum ada riwayat perubahan kontrak.</p>
      <?php else: ?>
        <div class="space-y-3">
          <?php foreach ($logs as $log):
              $badgeMap = [
                  'initial'    => ['label' => 'Kontrak Awal',  'cls' => 'bg-slate-100 text-slate-700'],
                  'extension'  => ['label' => 'Perpanjangan',  'cls' => 'bg-emerald-50 text-emerald-700 border border-emerald-200/70'],
                  'correction' => ['label' => 'Koreksi Sewa',  'cls' => 'bg-amber-50 text-amber-800 border border-amber-200/70'],
                  'ended'      => ['label' => 'Diakhiri',      'cls' => 'bg-rose-50 text-rose-700 border border-rose-200/70'],
              ];
              $b = $badgeMap[$log['action_type']] ?? ['label' => $log['action_type'], 'cls' => 'bg-slate-100 text-slate-700'];
          ?>
            <div class="rounded-2xl bg-slate-50 border border-slate-200/70 p-3.5 space-y-1.5 text-xs">
              <div class="flex items-center justify-between gap-2">
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold <?= $b['cls'] ?>"><?= esc($b['label']) ?></span>
                <span class="text-[11px] text-slate-400"><?= esc(tgl_waktu_id($log['created_at'])) ?></span>
              </div>
              <p class="font-semibold text-[#0B2149]"><?= esc($log['reason']) ?></p>
              <div class="text-[11px] text-slate-500 space-y-0.5">
                <?php if (! empty($log['previous_end_date']) && ! empty($log['new_end_date'])): ?>
                  <p>Berakhir: <?= esc(tgl_id($log['previous_end_date'])) ?> → <strong class="text-[#0B2149]"><?= esc(tgl_id($log['new_end_date'])) ?></strong></p>
                <?php endif; ?>
                <?php if (! empty($log['previous_duration_months']) && ! empty($log['new_duration_months'])): ?>
                  <p>Durasi: <?= (int) $log['previous_duration_months'] ?> → <strong class="text-[#0B2149]"><?= (int) $log['new_duration_months'] ?> bulan</strong></p>
                <?php endif; ?>
                <?php if (! empty($log['added_cost']) && (int) $log['added_cost'] > 0): ?>
                  <p>Nilai Tambahan: <strong class="text-emerald-700"><?= rupiah($log['added_cost']) ?></strong></p>
                <?php endif; ?>
                <p>Oleh: <?= esc($log['actor_name']) ?></p>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <?php if ($isActive && ! empty($room['id'])): ?>
      <form action="/pengelola/kamar/<?= (int) $room['id'] ?>/kosongkan" method="post"
            onsubmit="return confirm('Akhiri kontrak dan kosongkan <?= esc($roomNumber) ?>?');"
            class="bg-white rounded-3xl border border-rose-200 p-4 flex items-center justify-between gap-3">
        <?= csrf_field() ?>
        <div class="text-xs">
          <p class="font-bold text-rose-700">Akhiri Kontrak / Kosongkan Kamar</p>
          <p class="text-[11px] text-slate-500">Gunakan jika penghuni sudah keluar dari kamar.</p>
        </div>
        <button type="submit" class="px-4 py-2 rounded-full bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold shrink-0">
          Kosongkan
        </button>
      </form>
    <?php endif; ?>
  </div>
<?= $this->endSection() ?>

<?php if ($isActive): ?>
  <?= $this->section('sticky_bar') ?>
    <div id="sticky-extend-bar" class="<?= $initialTab === 'extend' ? 'grid' : 'hidden' ?> grid-cols-3 gap-3">
      <a href="<?= esc($backUrl) ?>"
         class="h-12 rounded-full bg-slate-100 hover:bg-slate-200 text-[#0B2149] text-xs font-bold flex items-center justify-center">
        Batal
      </a>
      <button id="ext_submit_btn" type="submit" form="extend-lease-form"
              class="col-span-2 h-12 rounded-full bg-[#0B2149] hover:bg-[#132f63] disabled:opacity-50 text-white text-xs font-bold cursor-pointer">
        Simpan
      </button>
    </div>

    <div id="sticky-correct-bar" class="<?= $initialTab === 'correct' ? 'grid' : 'hidden' ?> grid-cols-3 gap-3">
      <a href="<?= esc($backUrl) ?>"
         class="h-12 rounded-full bg-slate-100 hover:bg-slate-200 text-[#0B2149] text-xs font-bold flex items-center justify-center">
        Batal
      </a>
      <button type="submit" form="correct-lease-form"
              class="col-span-2 h-12 rounded-full bg-[#0B2149] hover:bg-[#132f63] text-white text-xs font-bold flex items-center justify-center gap-1.5 cursor-pointer">
        <i data-lucide="check-circle-2" class="w-4 h-4"></i>
        <span>Simpan Koreksi</span>
      </button>
    </div>

    <div id="sticky-audit-bar" class="<?= $initialTab === 'audit' ? 'flex' : 'hidden' ?> justify-end">
      <a href="<?= esc($backUrl) ?>"
         class="w-full h-12 rounded-full bg-slate-100 hover:bg-slate-200 text-[#0B2149] text-xs font-bold flex items-center justify-center">
        Kembali ke Daftar Penghuni
      </a>
    </div>
  <?= $this->endSection() ?>
<?php endif; ?>

<?= $this->section('scripts') ?>
<?php if ($isActive): ?>
<script>
(function() {
  var MONTHS_ID = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
  var curEndIso = <?= json_encode($tenancy['end_date']) ?>;
  var curDur    = <?= (int) $curDuration ?>;
  var curRate   = <?= (int) $curRate ?>;
  var roomRate  = <?= (int) $roomBaseRate ?>;
  var titleMap  = {
    extend:  'Tambah Durasi Sewa',
    correct: 'Koreksi Durasi Sewa',
    audit:   'Riwayat Audit Sewa'
  };

  function addMonthsIso(iso, months) {
    if (!iso || iso.length < 10) return '';
    var p = iso.split('-').map(Number);
    var d = new Date(Date.UTC(p[0], p[1] - 1, p[2]));
    var origDay = d.getUTCDate();
    d.setUTCMonth(d.getUTCMonth() + months);
    if (d.getUTCDate() !== origDay) d.setUTCDate(0);
    return d.toISOString().slice(0, 10);
  }

  function formatTglId(iso) {
    if (!iso || iso.length < 10) return '-';
    var p = iso.split('-').map(Number);
    return p[2] + ' ' + (MONTHS_ID[p[1] - 1] || '') + ' ' + p[0];
  }

  function formatRp(num) {
    return 'Rp ' + Math.round(num || 0).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  }

  function calcRemainingLabel(endIso) {
    if (!endIso || endIso.length < 10) return '-';
    var now = new Date();
    var p = endIso.split('-').map(Number);
    var end = new Date(Date.UTC(p[0], p[1] - 1, p[2]));
    var diffDays = Math.ceil((end.getTime() - now.getTime()) / 86400000);
    if (diffDays <= 0) return 'Berakhir';
    var m = Math.max(1, Math.round(diffDays / 30));
    return m + ' Bulan lagi';
  }

  window.switchLeaseTab = function(tab) {
    ['extend', 'correct', 'audit'].forEach(function(k) {
      var panel = document.getElementById('tab-panel-' + k);
      var btn   = document.getElementById('tab-btn-' + k);
      var bar   = document.getElementById('sticky-' + k + '-bar');
      if (panel) panel.classList.toggle('hidden', k !== tab);
      if (btn) {
        btn.className = 'py-2.5 rounded-xl text-xs font-bold transition-all cursor-pointer ' +
          (k === tab ? 'bg-white text-[#0B2149] shadow-sm' : 'text-slate-600');
      }
      if (bar) {
        bar.classList.toggle('hidden', k !== tab);
        if (k === 'audit') {
          bar.classList.toggle('flex', k === tab);
        } else {
          bar.classList.toggle('grid', k === tab);
        }
      }
    });
    var h1 = document.getElementById('subpage-title');
    if (h1 && titleMap[tab]) h1.textContent = titleMap[tab];
  };

  window.setExtendMonths = function(val) {
    var inp = document.getElementById('months_added_input');
    if (!inp) return;
    inp.value = Math.max(1, Math.min(36, parseInt(val, 10) || 1));
    updateExtendPreview();
  };

  window.stepExtendMonths = function(delta) {
    var inp = document.getElementById('months_added_input');
    if (!inp) return;
    var cur = parseInt(inp.value, 10) || 0;
    var next = cur < 1 ? 1 : Math.max(1, Math.min(36, cur + delta));
    inp.value = next;
    updateExtendPreview();
  };

  window.updateExtendPreview = function() {
    var inp = document.getElementById('months_added_input');
    var rawDigits = inp ? String(inp.value || '').replace(/\D+/g, '') : '';
    var months = rawDigits === '' ? 0 : Math.min(36, parseInt(rawDigits, 10) || 0);
    if (inp && rawDigits !== '' && months > 0 && String(months) !== inp.value) {
      inp.value = String(months);
    } else if (inp && months === 0 && inp.value !== '') {
      inp.value = '';
    }
    var hasValid = months >= 1;

    document.querySelectorAll('[data-ext-preset]').forEach(function(btn) {
      var p = parseInt(btn.getAttribute('data-ext-preset'), 10);
      btn.className = 'h-9 rounded-xl text-xs font-bold cursor-pointer transition ' +
        (hasValid && p === months ? 'bg-[#0B2149] text-white' : 'bg-slate-100 text-slate-600');
    });

    var errEl = document.getElementById('ext_form_error');
    if (hasValid && errEl) errEl.classList.add('hidden');

    if (window.syncPaymentSchemeWidget) {
      window.syncPaymentSchemeWidget('ext', hasValid ? months : 1, true);
    }

    var extBox = document.getElementById('ext_scheme_box');
    var cicilRadio = extBox ? extBox.querySelector('input[value="cicil"]') : null;
    var isCicil = !!(hasValid && cicilRadio && cicilRadio.checked && months >= 2);
    var step = isCicil ? (months >= 12 ? 6 : 1) : Math.max(1, months);
    var cnt  = isCicil ? Math.ceil(months / step) : 1;
    var perInst = curRate * Math.min(step, Math.max(1, months));

    var sumBox   = document.getElementById('ext_summary_box');
    var costEl   = document.getElementById('ext_added_cost');
    var instRow  = document.getElementById('ext_installment_row');
    var instTxt  = document.getElementById('ext_installment_text');
    var noteEl   = document.getElementById('ext_bill_note');
    var submitEl = document.getElementById('ext_submit_btn');

    if (submitEl) submitEl.disabled = !hasValid;

    if (!hasValid) {
      if (sumBox) {
        sumBox.innerHTML = 'Sewa saat ini <strong>' + curDur + ' bulan</strong>. Ketik jumlah tambahan bulan di atas untuk menghitung total durasi &amp; akhir sewa baru.';
      }
      if (costEl) costEl.textContent = formatRp(0);
      if (instRow) instRow.classList.add('hidden');
      if (noteEl) noteEl.textContent = 'Ketik tambahan bulan (minimal 1 bulan)';
      return;
    }

    var newEnd = addMonthsIso(curEndIso, months);
    if (sumBox) {
      sumBox.innerHTML = 'Sewa ' + curDur + ' bulan + <strong>' + months + ' bulan</strong> = <strong>' + (curDur + months) + ' bulan</strong>. Berakhir <strong class="underline">' + formatTglId(newEnd) + '</strong>.';
    }
    if (costEl) costEl.textContent = formatRp(curRate * months);
    if (instRow) instRow.classList.toggle('hidden', !isCicil);
    if (instTxt) instTxt.textContent = cnt + '× termin (' + formatRp(perInst) + ' / ' + (step === 6 ? '6 bln' : 'bln') + ')';
    if (noteEl) {
      noteEl.textContent = isCicil
        ? ('Diterbitkan ' + cnt + ' tagihan bertahap · Tanpa biaya admin')
        : '1 tagihan lunas di awal · Tanpa biaya admin';
    }
  };

  window.setCorrectMonths = function(val) {
    var inp = document.getElementById('cor_duration_input');
    if (!inp) return;
    inp.value = Math.max(1, Math.min(36, parseInt(val, 10) || 1));
    updateCorrectPreview();
  };

  window.stepCorrectMonths = function(delta) {
    var inp = document.getElementById('cor_duration_input');
    if (!inp) return;
    var next = Math.max(1, Math.min(36, (parseInt(inp.value, 10) || 1) + delta));
    inp.value = next;
    updateCorrectPreview();
  };

  window.updateCorrectPreview = function() {
    var startInp = document.getElementById('cor_start_date');
    var durInp   = document.getElementById('cor_duration_input');
    var rateInp  = document.getElementById('cor_rate_input');
    var rawDigits = durInp ? String(durInp.value || '').replace(/\D+/g, '') : '';
    var months   = rawDigits === '' ? 1 : Math.max(1, Math.min(36, parseInt(rawDigits, 10) || 1));
    if (durInp && rawDigits !== '' && parseInt(rawDigits, 10) > 36) {
      durInp.value = '36';
    }
    var rate     = Math.max(0, parseInt(rateInp && rateInp.value, 10) || 0);
    var startVal = startInp ? startInp.value : '';
    var newEnd   = addMonthsIso(startVal, months);

    document.querySelectorAll('[data-cor-preset]').forEach(function(btn) {
      var p = parseInt(btn.getAttribute('data-cor-preset'), 10);
      btn.className = 'h-9 rounded-xl text-xs font-bold cursor-pointer transition ' +
        (p === months ? 'bg-[#0B2149] text-white' : 'bg-slate-100 text-slate-600');
    });

    if (window.syncPaymentSchemeWidget) {
      window.syncPaymentSchemeWidget('cor', months, true);
    }

    var corBox = document.getElementById('cor_scheme_box');
    var cicilRadio = corBox ? corBox.querySelector('input[value="cicil"]') : null;
    var isCicil = !!(cicilRadio && cicilRadio.checked && months >= 2);

    var endEl      = document.getElementById('cor_new_end_label');
    var remEl      = document.getElementById('cor_rem_label');
    var schemeEl   = document.getElementById('cor_scheme_text');
    var periodPill = document.getElementById('cor_period_pill');
    var badgeEl    = document.getElementById('cor_rate_badge');
    var badgeTxt   = document.getElementById('cor_rate_badge_text');

    if (endEl) endEl.textContent = formatTglId(newEnd);
    if (remEl) remEl.textContent = calcRemainingLabel(newEnd);
    if (schemeEl) schemeEl.textContent = isCicil ? (months >= 12 ? 'Cicil 2× Setahun' : 'Cicil 1× Perbulan') : 'Lunas di Awal';
    if (periodPill) periodPill.textContent = 'Periode: ' + formatTglId(startVal) + ' – ' + formatTglId(newEnd);
    if (badgeEl && badgeTxt) {
      var match = rate === roomRate;
      badgeEl.className = 'text-[11px] px-3 py-1 rounded-full font-bold flex items-center gap-1 ' +
        (match ? 'bg-[#FDF3D7] text-amber-900' : 'bg-indigo-50 text-indigo-700');
      badgeTxt.textContent = match ? 'Sesuai data kamar' : ('Tarif khusus (kamar: ' + formatRp(roomRate) + ')');
    }
  };

  var extForm = document.getElementById('extend-lease-form');
  if (extForm) {
    extForm.addEventListener('submit', function(e) {
      var inp = document.getElementById('months_added_input');
      var val = parseInt(inp && inp.value, 10) || 0;
      var errEl = document.getElementById('ext_form_error');
      if (val < 1 || val > 36) {
        e.preventDefault();
        if (errEl) {
          errEl.textContent = 'Ketik atau pilih jumlah tambahan bulan antara 1 hingga 36 bulan.';
          errEl.classList.remove('hidden');
        }
        if (inp) {
          inp.focus();
          inp.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
      }
    });
  }

  var corForm = document.getElementById('correct-lease-form');
  if (corForm) {
    corForm.setAttribute('novalidate', 'novalidate');
    corForm.addEventListener('submit', function(e) {
      var durInp    = document.getElementById('cor_duration_input');
      var reasonInp = document.getElementById('cor_reason_input');
      var errEl     = document.getElementById('cor_form_error');
      var durVal    = parseInt(durInp && durInp.value, 10) || 0;
      if (durInp && (durVal < 1 || durVal > 36)) {
        durInp.value = String(Math.max(1, Math.min(36, durVal || 1)));
      }
      var reasonTxt = reasonInp ? reasonInp.value.trim() : '';
      if (reasonTxt.length < 5) {
        e.preventDefault();
        if (errEl) {
          errEl.textContent = 'Alasan koreksi wajib diisi minimal 5 karakter sebelum menyimpan.';
          errEl.classList.remove('hidden');
        }
        if (reasonInp) {
          reasonInp.scrollIntoView({ behavior: 'smooth', block: 'center' });
          reasonInp.focus();
        }
        return;
      }
      if (errEl) errEl.classList.add('hidden');
    });
  }

  var extBoxEl = document.getElementById('ext_scheme_box');
  if (extBoxEl) extBoxEl.dataset.onChangeCallback = 'updateExtendPreview';
  var corBoxEl = document.getElementById('cor_scheme_box');
  if (corBoxEl) corBoxEl.dataset.onChangeCallback = 'updateCorrectPreview';

  updateExtendPreview();
  updateCorrectPreview();
})();
</script>
<?php endif; ?>
<?= $this->endSection() ?>
