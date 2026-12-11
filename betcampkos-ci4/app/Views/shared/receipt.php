<?php $pageTitle = 'Kuitansi ' . ($payment['receipt_number'] ?? ''); ?>
<?= $this->extend('layouts/base') ?>

<?= $this->section('body') ?>
<div class="min-h-[100dvh] bg-[#F4F6FA] pb-12">
  <!-- White SubPageHeader (Hidden on print) -->
  <header class="no-print sticky top-0 z-30 bg-white/95 backdrop-blur-md border-b border-slate-200/80 px-4 py-3 flex items-center justify-between gap-3">
    <div class="flex items-center gap-3 min-w-0">
      <a href="<?= esc($backUrl ?? '/') ?>" aria-label="Kembali"
         class="w-10 h-10 min-w-[40px] rounded-xl bg-slate-100 hover:bg-slate-200 text-[#0B2149] flex items-center justify-center transition-colors shrink-0">
        <i data-lucide="arrow-left" class="w-5 h-5"></i>
      </a>
      <div class="min-w-0">
        <p class="text-[10px] font-bold tracking-wider uppercase text-slate-400 font-mono truncate">
          <?= esc($payment['receipt_number'] ?? '-') ?>
        </p>
        <h1 class="text-base font-bold text-[#0B2149] truncate">Kuitansi Pembayaran</h1>
      </div>
    </div>
    <button type="button" onclick="window.print()"
            class="px-4 py-2 rounded-full bg-[#F6C344] hover:bg-[#e5b334] text-[#0B2149] font-extrabold text-xs flex items-center gap-1.5 cursor-pointer shrink-0">
      <i data-lucide="printer" class="w-4 h-4"></i>
      <span>Cetak / PDF</span>
    </button>
  </header>

  <!-- Printable Receipt Sheet -->
  <div class="p-4">
    <div class="bg-white rounded-3xl border border-slate-200/80 p-6 shadow-sm space-y-5 relative overflow-hidden">
      <div class="flex items-start justify-between gap-3 border-b border-slate-200 pb-4">
        <div>
          <p class="font-display font-extrabold text-lg text-[#0B2149]"><?= esc($settings['kost_name'] ?? 'Betcamp Kost') ?></p>
          <p class="text-xs text-slate-500 mt-0.5"><?= esc($settings['address'] ?? '') ?></p>
        </div>
        <span class="px-3 py-1 rounded-full border-2 border-emerald-600 text-emerald-700 font-display font-extrabold text-xs tracking-wider uppercase">
          LUNAS / SAH
        </span>
      </div>

      <div class="flex items-center justify-between text-xs">
        <div>
          <span class="text-slate-400 block">Nomor Kuitansi</span>
          <span class="font-mono font-bold text-[#0B2149] text-sm"><?= esc($payment['receipt_number'] ?? '-') ?></span>
        </div>
        <div class="text-right">
          <span class="text-slate-400 block">Tanggal Dikonfirmasi</span>
          <span class="font-semibold text-[#0B2149]"><?= esc(tgl_waktu_id($payment['confirmed_at'] ?? $payment['submitted_at'])) ?></span>
        </div>
      </div>

      <div class="rounded-2xl bg-slate-50 border border-slate-200/70 p-4 space-y-2.5 text-xs">
        <div class="flex justify-between gap-2">
          <span class="text-slate-500">Telah Terima Dari</span>
          <span class="font-bold text-[#0B2149] text-right"><?= esc($tenant['full_name'] ?? '-') ?></span>
        </div>
        <div class="flex justify-between gap-2">
          <span class="text-slate-500">Unit Kamar</span>
          <span class="font-bold text-[#0B2149]"><?= esc($room['room_number'] ?? '-') ?> (<?= esc($room['floor'] ?? '-') ?>)</span>
        </div>
        <div class="flex justify-between gap-2">
          <span class="text-slate-500">Nomor Tagihan</span>
          <span class="font-mono font-semibold text-[#0B2149]"><?= esc($bill['invoice_number'] ?? '-') ?></span>
        </div>
        <div class="flex justify-between gap-2">
          <span class="text-slate-500">Untuk Pembayaran</span>
          <span class="font-semibold text-[#0B2149] text-right"><?= esc($bill['period_label'] ?? '-') ?></span>
        </div>
        <div class="flex justify-between gap-2">
          <span class="text-slate-500">Metode &amp; Kanal</span>
          <span class="font-semibold text-[#0B2149]"><?= esc($payment['method'] === 'cash' ? 'Tunai' : 'Transfer') ?> · <?= esc($payment['channel']) ?></span>
        </div>
      </div>

      <!-- Nominal Box -->
      <div class="rounded-2xl bg-[#0B2149] text-white p-4 space-y-1">
        <span class="text-[11px] uppercase tracking-wider text-[#F6C344] font-bold">Jumlah Diterima</span>
        <p class="font-display font-extrabold text-2xl tabular-nums"><?= rupiah($payment['amount']) ?></p>
        <p class="text-xs text-slate-300 italic">"<?= esc(terbilang_rupiah((int) $payment['amount'])) ?>"</p>
      </div>

      <?php if ($bill): ?>
        <div class="flex items-center justify-between text-xs bg-slate-50 rounded-xl px-3.5 py-2.5">
          <span class="text-slate-500">Sisa Tagihan Invoice Ini</span>
          <span class="font-display font-bold text-[#0B2149] tabular-nums"><?= rupiah($bill['remaining_amount']) ?></span>
        </div>
      <?php endif; ?>

      <div class="pt-3 border-t border-slate-200 flex items-end justify-between text-xs">
        <div class="text-slate-400">
          <p>Diterbitkan secara digital</p>
          <p>Sah tanpa tanda tangan basah</p>
        </div>
        <div class="text-right">
          <p class="text-slate-500">Pengelola,</p>
          <p class="font-display font-bold text-[#0B2149] mt-4"><?= esc($payment['confirmed_by_name'] ?? ($settings['manager_display_name'] ?? 'Pengelola')) ?></p>
        </div>
      </div>
    </div>
  </div>
</div>
<?= $this->endSection() ?>
