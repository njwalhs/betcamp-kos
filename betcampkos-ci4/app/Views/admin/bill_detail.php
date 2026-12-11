<?php
$pageTitle    = 'Detail Rincian Bayar';
$headerTitle  = 'Detail Rincian Bayar';
$headerKicker = (string) ($bill['invoice_number'] ?? 'INVOICE');
$headerSub    = ($tenant['full_name'] ?? 'Penghuni') . ' · ' . ($room['room_number'] ?? '');
$backUrl      = '/pengelola/tagihan';
$remaining    = (int) $bill['remaining_amount'];
$lastPayId    = session()->getFlashdata('lastReceiptPaymentId');
?>
<?= $this->extend('layouts/app_shell') ?>

<?= $this->section('content') ?>
  <?php if ($lastPayId): ?>
    <div class="bg-emerald-50 border border-emerald-200 rounded-3xl p-4 flex items-center justify-between gap-3">
      <div>
        <p class="font-display font-bold text-sm text-emerald-800">Kuitansi Siap Dicetak</p>
        <p class="text-xs text-emerald-700">Pembayaran telah tercatat resmi di sistem.</p>
      </div>
      <a href="/kuitansi/<?= (int) $lastPayId ?>"
         class="px-4 py-2 rounded-full bg-emerald-600 text-white font-bold text-xs shrink-0">
        Buka Kuitansi
      </a>
    </div>
  <?php endif; ?>

  <!-- Invoice Summary Card -->
  <div class="bg-[#0B2149] text-white rounded-3xl p-5 shadow-md space-y-4">
    <div class="flex items-start justify-between gap-3">
      <div>
        <p class="text-[10px] font-bold uppercase tracking-wider text-[#F6C344]">
          <?= esc($room['room_number'] ?? 'Kamar') ?><?= ! empty($room['floor']) ? (' · ' . esc($room['floor'])) : '' ?>
        </p>
        <h2 class="font-display text-xl font-extrabold mt-0.5"><?= esc($tenant['full_name'] ?? 'Penghuni') ?></h2>
        <p class="text-xs text-slate-300 mt-1"><?= esc($bill['period_label']) ?></p>
      </div>
      <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border whitespace-nowrap shrink-0 <?= $remaining === 0 ? 'bg-emerald-50 text-emerald-700 border-emerald-200/80' : ($bill['status'] === 'partial' ? 'bg-amber-50 text-amber-800 border-amber-200/80' : 'bg-rose-50 text-rose-700 border-rose-200/80') ?>">
        <?= $remaining === 0 ? 'Lunas' : ($bill['status'] === 'partial' ? 'Cicilan Aktif' : 'Belum Bayar') ?>
      </span>
    </div>

    <div class="grid grid-cols-3 gap-2.5 bg-white/10 rounded-2xl p-3.5 text-xs">
      <div>
        <p class="text-[10px] text-slate-300">Total Tagihan</p>
        <p class="font-bold text-white mt-0.5 tabular-nums"><?= rupiah($bill['total_amount']) ?></p>
      </div>
      <div>
        <p class="text-[10px] text-slate-300">Sudah Dibayar</p>
        <p class="font-bold text-emerald-300 mt-0.5 tabular-nums"><?= rupiah($bill['paid_amount']) ?></p>
      </div>
      <div>
        <p class="text-[10px] text-slate-300">Sisa Tagihan</p>
        <p class="font-bold text-[#F6C344] mt-0.5 tabular-nums"><?= rupiah($remaining) ?></p>
      </div>
    </div>

    <div class="flex items-center justify-between text-[11px] text-slate-300">
      <span>Jatuh tempo: <?= esc(tgl_id($bill['due_date'])) ?></span>
      <?php if (! empty($bill['paid_at'])): ?>
        <span>Tgl Lunas: <?= esc(tgl_id($bill['paid_at'])) ?></span>
      <?php elseif (! empty($tenant['phone'])): ?>
        <a href="<?= esc(wa_url($tenant['phone'], 'Halo ' . ($tenant['full_name'] ?? 'Penghuni') . ', pengingat tagihan ' . $bill['invoice_number'] . ' (' . ($room['room_number'] ?? '') . ') sebesar ' . rupiah($remaining) . '.')) ?>"
           target="_blank" rel="noopener"
           class="px-2.5 py-1 rounded-full bg-white/15 hover:bg-white/25 text-[#F6C344] font-bold inline-flex items-center gap-1">
          <i data-lucide="message-square" class="w-3 h-3"></i>
          <span>Ingatkan WA</span>
        </a>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($remaining > 0): ?>
    <!-- Direct Cash Payment Form -->
    <form action="/pengelola/tagihan/<?= (int) $bill['id'] ?>/bayar-tunai" method="post"
          class="bg-white rounded-3xl border border-slate-200/80 p-5 space-y-3.5 shadow-sm">
      <?= csrf_field() ?>
      <h3 class="font-display font-bold text-sm text-[#0B2149] flex items-center gap-2">
        <i data-lucide="banknote" class="w-4 h-4 text-emerald-600"></i>
        <span>Catat Pembayaran Tunai Langsung</span>
      </h3>

      <div>
        <label class="block text-xs font-bold text-[#0B2149] mb-1.5">Nominal Tunai Diterima *</label>
        <div class="flex items-center bg-slate-100 rounded-xl px-3.5 h-11 gap-2">
          <span class="text-sm font-medium text-slate-400">Rp</span>
          <input type="number" name="amount" min="1" max="<?= $remaining ?>" value="<?= $remaining ?>" required
                 class="w-full bg-transparent text-sm font-bold text-[#0B2149] outline-none tabular-nums" />
        </div>
      </div>

      <div>
        <label class="block text-xs font-bold text-[#0B2149] mb-1.5">Keterangan (Opsional)</label>
        <input type="text" name="note" placeholder="contoh: Dibayar tunai di pos pengelola"
               class="w-full h-11 px-3.5 rounded-xl bg-slate-100 text-sm text-[#0B2149] outline-none" />
      </div>

      <button type="submit" class="w-full h-12 rounded-full bg-[#0B2149] hover:bg-[#132f63] text-white font-bold text-xs flex items-center justify-center gap-2 shadow transition cursor-pointer">
        <i data-lucide="plus" class="w-4 h-4 text-[#F6C344]"></i>
        <span>Catat Tunai &amp; Terbitkan Kuitansi</span>
      </button>
    </form>
  <?php endif; ?>

  <!-- Payment History on this Bill -->
  <div class="bg-white rounded-3xl border border-slate-200/80 p-5 space-y-3 shadow-sm">
    <div class="flex items-center justify-between">
      <h3 class="font-display font-bold text-sm text-[#0B2149]">Riwayat Pembayaran Tagihan</h3>
      <span class="text-xs text-slate-500"><?= count($payments) ?> Transaksi</span>
    </div>
    <?php if (empty($payments)): ?>
      <p class="text-xs text-slate-500 py-4 text-center">Belum ada pembayaran tercatat untuk tagihan ini.</p>
    <?php else: ?>
      <div class="space-y-3">
        <?php foreach ($payments as $p): ?>
          <div class="rounded-2xl bg-slate-50 border border-slate-200/70 p-3.5 space-y-2.5">
            <div class="flex items-start justify-between gap-2">
              <div>
                <p class="font-display font-extrabold text-sm text-[#0B2149] tabular-nums"><?= rupiah($p['amount']) ?></p>
                <p class="text-[11px] text-slate-500"><?= esc($p['channel']) ?> · <?= esc(tgl_waktu_id($p['confirmed_at'] ?? $p['submitted_at'])) ?></p>
              </div>
              <?php if ($p['status'] === 'confirmed'): ?>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border bg-emerald-50 text-emerald-700 border-emerald-200/80">Dikonfirmasi</span>
              <?php elseif ($p['status'] === 'rejected'): ?>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border bg-rose-50 text-rose-700 border-rose-200/80">Ditolak</span>
              <?php else: ?>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border bg-amber-50 text-amber-800 border-amber-200/80">Menunggu</span>
              <?php endif; ?>
            </div>

            <?php if (! empty($p['note'])): ?>
              <p class="text-xs text-slate-600"><?= esc($p['note']) ?></p>
            <?php endif; ?>

            <?php if (! empty($p['rejection_reason'])): ?>
              <p class="text-xs text-rose-700 bg-rose-50 px-2.5 py-1.5 rounded-xl">
                Alasan tolak: <?= esc($p['rejection_reason']) ?>
              </p>
            <?php endif; ?>

            <div class="flex flex-wrap gap-2 pt-1">
              <?php if ($p['status'] === 'pending'): ?>
                <a href="/pengelola/pembayaran/<?= (int) $p['id'] ?>/periksa"
                   class="px-3.5 py-1.5 rounded-xl bg-[#F6C344] text-[#0B2149] text-xs font-bold inline-flex items-center gap-1.5">
                  <i data-lucide="check-circle-2" class="w-3.5 h-3.5"></i>
                  <span>Periksa &amp; Konfirmasi</span>
                </a>
              <?php elseif ($p['status'] === 'confirmed'): ?>
                <a href="/kuitansi/<?= (int) $p['id'] ?>"
                   class="px-3.5 py-1.5 rounded-xl bg-[#0B2149] text-white text-xs font-bold inline-flex items-center gap-1.5">
                  <i data-lucide="receipt" class="w-3.5 h-3.5 text-[#F6C344]"></i>
                  <span>Kuitansi (<?= esc($p['receipt_number']) ?>)</span>
                </a>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
<?= $this->endSection() ?>
