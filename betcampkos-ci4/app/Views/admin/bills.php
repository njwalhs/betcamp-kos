<?php
$pageTitle   = 'Kelola Tagihan';
$headerTitle = 'Kelola Tagihan';
$headerSub   = count($pendingPayments) . ' Menunggu Verifikasi · ' . count($bills) . ' Tagihan';
$paidBillsCount = count(array_filter($bills, static fn ($b) => $b['status'] === 'paid'));
?>
<?= $this->extend('layouts/app_shell') ?>

<?= $this->section('content') ?>
  <!-- Segmented Toggle -->
  <div class="bg-slate-200/80 p-1 rounded-2xl grid grid-cols-2 gap-1">
    <a href="/pengelola/tagihan?tab=details&month=<?= esc($selectedMonth) ?>"
       class="py-2.5 rounded-xl text-center text-xs font-bold transition-all <?= $tab === 'details' ? 'bg-white text-[#0B2149] shadow-sm' : 'text-slate-600' ?>">
      Rincian Tagihan
    </a>
    <a href="/pengelola/tagihan?tab=recap&month=<?= esc($selectedMonth) ?>"
       class="py-2.5 rounded-xl text-center text-xs font-bold transition-all <?= $tab === 'recap' ? 'bg-white text-[#0B2149] shadow-sm' : 'text-slate-600' ?>">
      Rekap
    </a>
  </div>

  <!-- Pending Verification Banner -->
  <?php if (! empty($pendingPayments)): ?>
    <a href="/pengelola/pembayaran/<?= (int) $pendingPayments[0]['id'] ?>/periksa"
       class="w-full bg-amber-50 border border-amber-200 rounded-2xl p-3.5 flex items-center justify-between gap-3 text-left hover:bg-amber-100/70 transition-colors">
      <div class="flex items-center gap-3 min-w-0">
        <div class="w-10 h-10 rounded-xl bg-amber-400 text-[#0B2149] flex items-center justify-center font-bold text-sm shrink-0">
          <?= count($pendingPayments) ?>
        </div>
        <div class="min-w-0">
          <p class="text-xs font-bold text-[#0B2149]">
            <?= count($pendingPayments) ?> Bukti Transfer Menunggu Verifikasi
          </p>
          <p class="text-[11px] text-amber-800 truncate">
            Ketuk untuk memeriksa bukti transfer &amp; terbitkan kuitansi
          </p>
        </div>
      </div>
      <i data-lucide="arrow-right" class="w-4 h-4 text-[#0B2149] shrink-0"></i>
    </a>
  <?php endif; ?>

  <?php if ($tab === 'details'): ?>
    <!-- Month Switcher (Tampilkan perbulan saja) -->
    <div class="bg-white border border-slate-200 rounded-2xl px-3 py-2 flex items-center justify-between gap-3">
      <a href="/pengelola/tagihan?tab=details&month=<?= esc($prevMonth) ?>&status=<?= esc($statusFilter) ?>"
         aria-label="Bulan sebelumnya"
         class="w-9 h-9 rounded-xl bg-slate-100 hover:bg-slate-200 flex items-center justify-center text-[#0B2149] transition">
        <i data-lucide="chevron-left" class="w-4 h-4"></i>
      </a>
      <div class="text-center">
        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">TAGIHAN BULAN</p>
        <p class="text-xs font-extrabold text-[#0B2149]"><?= esc($monthLabel) ?> (<?= (int) ($monthTotalCount ?? count($bills)) ?>)</p>
      </div>
      <a href="/pengelola/tagihan?tab=details&month=<?= esc($nextMonth) ?>&status=<?= esc($statusFilter) ?>"
         aria-label="Bulan berikutnya"
         class="w-9 h-9 rounded-xl bg-slate-100 hover:bg-slate-200 flex items-center justify-center text-[#0B2149] transition">
        <i data-lucide="chevron-right" class="w-4 h-4"></i>
      </a>
    </div>

    <!-- Filter Chips -->
    <div class="flex gap-2 overflow-x-auto pb-1">
      <?php
      $filters = [
          'all'            => 'Semua',
          'pending_verify' => 'Cek Transfer',
          'unpaid'         => 'Belum Bayar',
          'partial'        => 'Cicilan',
          'paid'           => 'Lunas',
      ];
      foreach ($filters as $k => $lbl):
      ?>
        <a href="/pengelola/tagihan?tab=details&month=<?= esc($selectedMonth) ?>&status=<?= $k ?>"
           class="px-3.5 py-2 rounded-xl text-xs font-semibold whitespace-nowrap border transition-colors shrink-0 <?= $statusFilter === $k ? 'bg-[#0B2149] text-white border-[#0B2149]' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' ?>">
          <?= esc($lbl) ?>
        </a>
      <?php endforeach; ?>
    </div>

    <?php if (empty($bills)): ?>
      <div class="bg-white rounded-3xl p-8 border border-slate-200/80 text-center space-y-2 shadow-sm">
        <i data-lucide="receipt" class="w-8 h-8 text-slate-300 mx-auto"></i>
        <p class="text-sm font-bold text-[#0B2149]">Tidak ada tagihan di <?= esc($monthLabel) ?></p>
        <p class="text-xs text-slate-500">Geser bulan di atas atau ubah filter status untuk melihat tagihan lain.</p>
      </div>
    <?php else: ?>
      <div class="space-y-3">
        <?php foreach ($bills as $b):
            $t          = $tenantsMap[(int) $b['tenant_id']] ?? null;
            $r          = $roomsMap[(int) $b['room_id']] ?? null;
            $pays       = $paymentsByBill[(int) $b['id']] ?? [];
            $hasPending = ! empty(array_filter($pays, static fn ($p) => $p['status'] === 'pending'));
            $tName      = (string) ($t['full_name'] ?? 'Penghuni');
        ?>
          <a href="/pengelola/tagihan/<?= (int) $b['id'] ?>"
             class="block bg-white rounded-3xl p-4 border border-slate-200/80 shadow-sm hover:border-[#0B2149]/35 transition-all space-y-3">
            <div class="flex items-start justify-between gap-2">
              <div class="flex items-center gap-3 min-w-0">
                <div class="w-10 h-10 rounded-full bg-[#0B2149] text-[#F6C344] text-xs font-bold flex items-center justify-center shrink-0">
                  <?= esc(initials($tName)) ?>
                </div>
                <div class="min-w-0">
                  <p class="text-sm font-bold text-[#0B2149] truncate"><?= esc($tName) ?></p>
                  <p class="text-[11px] text-slate-500 truncate">
                    <?= esc($r['room_number'] ?? '') ?> · <?= esc($b['invoice_number']) ?>
                  </p>
                </div>
              </div>
              <div class="flex flex-col items-end gap-1 shrink-0">
                <?php if ($b['status'] === 'paid'): ?>
                  <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border bg-emerald-50 text-emerald-700 border-emerald-200/80">Lunas</span>
                <?php elseif ($b['status'] === 'partial'): ?>
                  <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border bg-amber-50 text-amber-800 border-amber-200/80">Cicilan Aktif</span>
                <?php else: ?>
                  <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border bg-rose-50 text-rose-700 border-rose-200/80">Belum Bayar</span>
                <?php endif; ?>
                <?php if ($hasPending): ?>
                  <span class="text-[10px] font-bold text-amber-700 bg-amber-100 px-2 py-0.5 rounded-full">
                    Ada Bukti Baru
                  </span>
                <?php endif; ?>
              </div>
            </div>

            <div class="bg-slate-50 rounded-2xl p-3 grid grid-cols-3 gap-2 text-xs">
              <div>
                <p class="text-[10px] text-slate-500">Total Tagihan</p>
                <p class="font-bold text-[#0B2149] tabular-nums"><?= rupiah($b['total_amount']) ?></p>
              </div>
              <div>
                <p class="text-[10px] text-slate-500">Terbayar</p>
                <p class="font-bold text-emerald-700 tabular-nums"><?= rupiah($b['paid_amount']) ?></p>
              </div>
              <div>
                <p class="text-[10px] text-slate-500">Sisa</p>
                <p class="font-bold text-rose-700 tabular-nums"><?= rupiah($b['remaining_amount']) ?></p>
              </div>
            </div>

            <div class="flex items-center justify-between text-[11px] text-slate-500">
              <span>Jatuh tempo: <?= esc(tgl_id($b['due_date'])) ?></span>
              <span class="font-bold text-[#0B2149] flex items-center gap-1">
                <span>Rincian Bayar</span>
                <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
              </span>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

  <?php else: ?>
    <!-- Period & Print Bar -->
    <div class="flex items-center justify-between bg-white rounded-2xl px-4 py-3 border border-slate-200/80 shadow-sm">
      <div>
        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">PERIODE REKAPITULASI</p>
        <p class="text-sm font-bold text-[#0B2149]">
          <?= esc(tgl_id(date('Y-m-d'))) ?> (<?= count($bills) ?> Tagihan)
        </p>
      </div>
      <button type="button" onclick="window.print()"
              class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-[#0B2149] text-xs font-bold flex items-center gap-1.5 cursor-pointer">
        <i data-lucide="printer" class="w-3.5 h-3.5"></i>
        <span>Cetak</span>
      </button>
    </div>

    <!-- 3 Summary KPIs -->
    <div class="space-y-2.5">
      <div class="bg-emerald-50 border border-emerald-200/80 rounded-3xl p-4">
        <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-700">TOTAL DITERIMA</p>
        <p class="font-display text-xl font-extrabold text-emerald-900 mt-1 tabular-nums"><?= rupiah($totalConfirmed) ?></p>
        <p class="text-[11px] text-emerald-700 mt-0.5">
          Transfer <?= rupiah($totalTransfer) ?> · Tunai <?= rupiah($totalCash) ?>
        </p>
      </div>
      <div class="bg-amber-50 border border-amber-200/80 rounded-3xl p-4">
        <p class="text-[10px] font-bold uppercase tracking-wider text-amber-700">BELUM BAYAR</p>
        <p class="font-display text-xl font-extrabold text-amber-900 mt-1 tabular-nums"><?= rupiah($totalOutstanding) ?></p>
        <p class="text-[11px] text-amber-800 mt-0.5">Sisa piutang sewa berjalan</p>
      </div>
      <div class="bg-white border border-slate-200/80 rounded-3xl p-4">
        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">TAGIHAN LUNAS</p>
        <p class="font-display text-xl font-extrabold text-[#0B2149] mt-1 tabular-nums">
          <?= $paidBillsCount ?> / <?= count($bills) ?>
        </p>
        <p class="text-[11px] text-slate-500 mt-0.5">Tagihan status lunas penuh</p>
      </div>
    </div>

    <!-- 6-Month Vertical Bar Chart -->
    <?php
    $maxMonth = 1;
    foreach ($monthlySeries as $ms) {
        if ($ms['total'] > $maxMonth) {
            $maxMonth = $ms['total'];
        }
    }
    $seriesCount = count($monthlySeries);
    ?>
    <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-sm space-y-4">
      <div class="flex items-center justify-between">
        <div>
          <h3 class="text-sm font-bold text-[#0B2149]">Tren Penerimaan</h3>
          <p class="text-[11px] text-slate-500">6 bulan terakhir</p>
        </div>
        <span class="text-[11px] font-bold text-[#0B2149] bg-[#F6C344]/30 px-2.5 py-1 rounded-full">Aktif</span>
      </div>

      <div class="grid grid-cols-6 gap-2 items-end h-44 pt-4">
        <?php foreach ($monthlySeries as $idx => $ms):
            $hPct = $ms['total'] > 0 ? max(16, (int) round(($ms['total'] / $maxMonth) * 100)) : 8;
            $isCur = $idx === ($seriesCount - 1);
            $jtLabel = $ms['total'] >= 1000000
                ? number_format($ms['total'] / 1000000, 1, ',', '.') . 'jt'
                : ($ms['total'] > 0 ? number_format($ms['total'] / 1000, 0, ',', '.') . 'rb' : '0');
        ?>
          <div class="flex flex-col items-center h-full justify-end gap-1.5">
            <span class="text-[10px] font-bold text-slate-500 tabular-nums"><?= esc($jtLabel) ?></span>
            <div class="w-full max-w-[38px] bg-slate-100 rounded-t-xl flex-1 flex items-end overflow-hidden">
              <div style="height: <?= $hPct ?>%"
                   class="w-full rounded-t-xl transition-all <?= $isCur ? 'bg-[#0B2149]' : 'bg-[#0B2149]/30' ?>"></div>
            </div>
            <span class="text-[11px] font-bold <?= $isCur ? 'text-[#0B2149]' : 'text-slate-500' ?> truncate max-w-full">
              <?= esc(mb_substr($ms['label'], 0, 3)) ?>
            </span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Confirmed Payments Ledger -->
    <div class="bg-white rounded-3xl border border-slate-200/80 p-5 space-y-3 shadow-sm">
      <div class="flex items-center justify-between">
        <h3 class="text-sm font-bold text-[#0B2149]">Riwayat Pembayaran Masuk</h3>
        <span class="text-xs text-slate-500"><?= count($confirmedPayments) ?> Transaksi</span>
      </div>
      <?php if (empty($confirmedPayments)): ?>
        <p class="text-xs text-slate-500 py-4 text-center">Belum ada pembayaran terkonfirmasi.</p>
      <?php else: ?>
        <div class="divide-y divide-slate-100">
          <?php foreach ($confirmedPayments as $cp):
              $t        = $tenantsMap[(int) $cp['tenant_id']] ?? null;
              $isPanjar = str_contains(mb_strtolower((string) ($cp['channel'] ?? '') . ' ' . ($cp['note'] ?? '')), 'panjar');
          ?>
            <div class="py-3 flex items-center justify-between gap-2 text-xs">
              <div class="min-w-0">
                <div class="flex items-center gap-1.5 flex-wrap">
                  <p class="font-bold text-[#0B2149] truncate"><?= esc($t['full_name'] ?? 'Penghuni') ?></p>
                  <?php if ($isPanjar): ?>
                    <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold">Panjar</span>
                  <?php endif; ?>
                </div>
                <p class="text-[11px] text-slate-500 truncate">
                  <?= esc($cp['receipt_number']) ?> · <?= esc($cp['channel']) ?> · <?= esc(tgl_waktu_id($cp['confirmed_at'] ?? $cp['submitted_at'])) ?>
                </p>
              </div>
              <div class="text-right shrink-0">
                <p class="font-display font-extrabold text-emerald-700 tabular-nums"><?= rupiah($cp['amount']) ?></p>
                <a href="/kuitansi/<?= (int) $cp['id'] ?>" class="text-[11px] font-bold text-[#0B2149] hover:underline">Kuitansi</a>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <a href="/pengelola/tagihan/rekap-csv"
       class="w-full py-3.5 rounded-2xl bg-[#0B2149] hover:bg-[#142e61] text-white text-sm font-bold flex items-center justify-center gap-2 shadow-sm transition">
      <i data-lucide="download" class="w-4 h-4 text-[#F6C344]"></i>
      <span>Unduh Rekap Pembayaran (CSV)</span>
    </a>
  <?php endif; ?>
<?= $this->endSection() ?>
