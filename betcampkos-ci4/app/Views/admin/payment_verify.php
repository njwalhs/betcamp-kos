<?php
$pageTitle    = 'Verifikasi Pembayaran';
$headerTitle  = 'Periksa Bukti Transfer';
$headerKicker = (string) ($bill['invoice_number'] ?? 'VERIFIKASI');
$headerSub    = ($tenant['full_name'] ?? 'Penghuni') . ' · ' . ($bill['invoice_number'] ?? '');
$backUrl      = '/pengelola/tagihan/' . ($bill['id'] ?? '');
?>
<?= $this->extend('layouts/app_shell') ?>

<?= $this->section('content') ?>
  <div class="bg-white rounded-3xl border border-slate-200/80 p-5 space-y-4 shadow-sm">
    <div class="flex items-start justify-between gap-2">
      <div>
        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Nominal Dilaporkan</span>
        <h2 class="font-display font-extrabold text-2xl text-[#0B2149] tabular-nums mt-0.5"><?= rupiah($payment['amount']) ?></h2>
        <p class="text-xs text-slate-500 mt-0.5"><?= esc($payment['channel']) ?> · <?= esc(tgl_waktu_id($payment['submitted_at'])) ?></p>
      </div>
      <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border bg-amber-50 text-amber-800 border-amber-200/80">
        <?= $payment['status'] === 'pending' ? 'Menunggu' : esc(ucfirst($payment['status'])) ?>
      </span>
    </div>

    <div class="rounded-2xl bg-slate-50 border border-slate-200/70 p-3.5 text-xs space-y-1.5">
      <div class="flex justify-between gap-2">
        <span class="text-slate-500">Penghuni</span>
        <strong class="text-[#0B2149]"><?= esc($tenant['full_name'] ?? '-') ?></strong>
      </div>
      <div class="flex justify-between gap-2">
        <span class="text-slate-500">Kamar</span>
        <strong class="text-[#0B2149]"><?= esc($room['room_number'] ?? '-') ?></strong>
      </div>
      <div class="flex justify-between gap-2">
        <span class="text-slate-500">Sisa Tagihan Saat Ini</span>
        <strong class="text-[#0B2149] tabular-nums"><?= rupiah($bill['remaining_amount'] ?? 0) ?></strong>
      </div>
      <?php if (! empty($payment['note'])): ?>
        <div class="pt-1 border-t border-slate-200/70">
          <span class="text-slate-500">Catatan:</span> <?= esc($payment['note']) ?>
        </div>
      <?php endif; ?>
    </div>

    <?php if (! empty($payment['proof_path'])): ?>
      <div class="space-y-1.5">
        <p class="text-xs font-bold text-[#0B2149]">Foto Bukti Transfer</p>
        <a href="/<?= esc($payment['proof_path']) ?>" target="_blank" class="block rounded-2xl overflow-hidden border border-slate-200">
          <img src="/<?= esc($payment['proof_path']) ?>" alt="Bukti transfer" class="w-full max-h-96 object-contain bg-slate-100" />
        </a>
      </div>
    <?php else: ?>
      <div class="rounded-2xl bg-slate-100 p-6 text-center text-xs text-slate-500">
        Tidak ada lampiran gambar pada pembayaran demo ini.
      </div>
    <?php endif; ?>
  </div>

  <?php if ($payment['status'] === 'pending'): ?>
    <form action="/pengelola/pembayaran/<?= (int) $payment['id'] ?>/konfirmasi" method="post">
      <?= csrf_field() ?>
      <button type="submit"
              class="w-full h-12 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm flex items-center justify-center gap-2 shadow cursor-pointer transition">
        <i data-lucide="check-circle-2" class="w-5 h-5"></i>
        <span>Konfirmasi Pembayaran &amp; Terbitkan Kuitansi</span>
      </button>
    </form>

    <form action="/pengelola/pembayaran/<?= (int) $payment['id'] ?>/tolak" method="post"
          class="bg-white rounded-3xl border border-rose-200 p-5 space-y-3 shadow-sm">
      <?= csrf_field() ?>
      <h3 class="font-display font-bold text-sm text-rose-700">Tolak Bukti Transfer</h3>
      <input type="text" name="rejection_reason" placeholder="Alasan penolakan (contoh: Nominal tidak sesuai mutasi bank)"
             class="w-full h-11 px-3.5 rounded-xl bg-slate-100 text-sm text-[#0B2149] outline-none" />
      <button type="submit"
              class="w-full h-11 rounded-full bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs cursor-pointer transition">
        Tolak Bukti Pembayaran
      </button>
    </form>
  <?php endif; ?>
<?= $this->endSection() ?>
