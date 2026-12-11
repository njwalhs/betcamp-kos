<?php
$pageTitle   = 'Tagihan Saya';
$headerTitle = 'Tagihan Saya';
$headerSub   = $room ? ($room['room_number'] . ' · Riwayat & Pembayaran') : 'Daftar Tagihan Sewa';
?>
<?= $this->extend('layouts/app_shell') ?>

<?= $this->section('content') ?>
  <!-- Month Switcher (Tampilkan perbulan saja) -->
  <div class="bg-white border border-slate-200 rounded-2xl px-3 py-2 flex items-center justify-between gap-3">
    <a href="/penghuni/tagihan?month=<?= esc($prevMonth) ?>"
       aria-label="Bulan sebelumnya"
       class="w-9 h-9 rounded-xl bg-slate-100 hover:bg-slate-200 flex items-center justify-center text-[#0B2149] transition">
      <i data-lucide="chevron-left" class="w-4 h-4"></i>
    </a>
    <div class="text-center">
      <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">TAGIHAN BULAN</p>
      <p class="text-xs font-extrabold text-[#0B2149]"><?= esc($monthLabel) ?> (<?= count($bills) ?>)</p>
    </div>
    <a href="/penghuni/tagihan?month=<?= esc($nextMonth) ?>"
       aria-label="Bulan berikutnya"
       class="w-9 h-9 rounded-xl bg-slate-100 hover:bg-slate-200 flex items-center justify-center text-[#0B2149] transition">
      <i data-lucide="chevron-right" class="w-4 h-4"></i>
    </a>
  </div>

  <?php if (empty($bills)): ?>
    <div class="bg-white rounded-3xl border border-slate-200/80 p-8 text-center space-y-2 shadow-sm">
      <i data-lucide="receipt" class="w-10 h-10 text-slate-300 mx-auto"></i>
      <p class="font-display font-bold text-sm text-[#0B2149]">Belum ada tagihan di <?= esc($monthLabel) ?></p>
      <p class="text-xs text-slate-500">Geser bulan di atas untuk melihat tagihan bulan lainnya.</p>
    </div>
  <?php else: ?>
    <div class="space-y-3">
      <?php foreach ($bills as $bill):
          $billPays   = $paymentsByBill[(int) $bill['id']] ?? [];
          $hasPending = ! empty(array_filter($billPays, static fn ($p) => $p['status'] === 'pending'));
          $confirmed  = array_values(array_filter($billPays, static fn ($p) => $p['status'] === 'confirmed'));
          $pct        = (int) $bill['total_amount'] > 0
              ? min(100, (int) round(((int) $bill['paid_amount'] / (int) $bill['total_amount']) * 100))
              : 0;
          $billRoom   = $roomsMap[(int) $bill['room_id']] ?? null;
      ?>
        <div class="bg-white rounded-3xl border border-slate-200/80 p-4 shadow-sm space-y-3 flex flex-col justify-between">
          <div class="space-y-3">
            <div class="flex items-start justify-between gap-2">
              <div class="min-w-0">
                <span class="text-[11px] font-mono text-slate-400">
                  <?= esc($bill['invoice_number']) ?> · <?= esc($billRoom['room_number'] ?? 'Kamar') ?>
                </span>
                <h3 class="font-display font-bold text-sm text-[#0B2149] mt-0.5 truncate">
                  <?= esc($bill['period_label']) ?>
                </h3>
                <?php if (! empty($bill['installment_label'])): ?>
                  <p class="text-[11px] text-indigo-700 font-semibold mt-0.5"><?= esc($bill['installment_label']) ?></p>
                <?php endif; ?>
              </div>

              <?php if ($bill['status'] === 'paid'): ?>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border bg-emerald-50 text-emerald-700 border-emerald-200/80 shrink-0">Lunas</span>
              <?php elseif ($hasPending): ?>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border bg-indigo-50 text-indigo-700 border-indigo-200/80 shrink-0">Menunggu Cek</span>
              <?php elseif ($bill['status'] === 'partial'): ?>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border bg-amber-50 text-amber-800 border-amber-200/80 shrink-0">Cicilan</span>
              <?php else: ?>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border bg-rose-50 text-rose-700 border-rose-200/80 shrink-0">Belum Bayar</span>
              <?php endif; ?>
            </div>

            <div class="grid grid-cols-3 gap-2 bg-slate-50 rounded-2xl p-3 text-xs">
              <div>
                <span class="text-[10px] text-slate-500 block">Total</span>
                <span class="font-bold text-[#0B2149] tabular-nums"><?= rupiah($bill['total_amount']) ?></span>
              </div>
              <div>
                <span class="text-[10px] text-slate-500 block">Dibayar</span>
                <span class="font-bold text-emerald-700 tabular-nums"><?= rupiah($bill['paid_amount']) ?></span>
              </div>
              <div>
                <span class="text-[10px] text-slate-500 block">Sisa</span>
                <span class="font-extrabold text-[#0B2149] tabular-nums"><?= rupiah($bill['remaining_amount']) ?></span>
              </div>
            </div>

            <div class="w-full h-1.5 rounded-full bg-slate-100 overflow-hidden">
              <div class="h-full bg-[#0B2149] rounded-full" style="width: <?= $pct ?>%"></div>
            </div>
          </div>

          <div class="flex items-center justify-between gap-2 pt-1">
            <span class="text-[11px] text-slate-500">Jatuh tempo <?= esc(tgl_id($bill['due_date'])) ?></span>
            <div class="flex items-center gap-2">
              <?php if (! empty($confirmed)): ?>
                <a href="/kuitansi/<?= (int) $confirmed[0]['id'] ?>"
                   class="px-3 py-1.5 rounded-full border border-emerald-200 bg-emerald-50 text-emerald-700 text-xs font-bold">
                  Kuitansi
                </a>
              <?php endif; ?>
              <a href="/penghuni/tagihan/<?= (int) $bill['id'] ?>"
                 class="px-4 py-1.5 rounded-full bg-[#0B2149] hover:bg-[#132f63] text-white text-xs font-bold transition">
                Detail
              </a>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
<?= $this->endSection() ?>
