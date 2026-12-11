<?php
$pageTitle    = 'Detail Tagihan';
$headerTitle  = 'Detail Tagihan';
$headerKicker = (string) ($bill['invoice_number'] ?? 'INVOICE');
$headerSub    = $bill['period_label'];
$backUrl      = '/penghuni/tagihan';
$remaining    = (int) $bill['remaining_amount'];
$hasSticky    = $remaining > 0;
?>
<?= $this->extend('layouts/app_shell') ?>

<?= $this->section('content') ?>
  <!-- Bill Summary Card -->
  <div class="bg-[#0B2149] text-white rounded-3xl p-5 space-y-4 shadow-md">
    <div class="flex items-start justify-between gap-2">
      <div>
        <span class="text-[10px] font-bold uppercase tracking-wider text-[#F6C344]">
          <?= esc($room['room_number'] ?? 'Kamar') ?> · <?= esc($bill['installment_label'] ?: 'Tagihan Sewa') ?>
        </span>
        <h2 class="font-display font-extrabold text-2xl mt-1 tabular-nums"><?= rupiah($remaining) ?></h2>
        <p class="text-xs text-slate-300">Sisa yang harus dibayarkan</p>
      </div>
      <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border whitespace-nowrap shrink-0 <?= $remaining === 0 ? 'bg-emerald-50 text-emerald-700 border-emerald-200/80' : 'bg-[#F6C344] text-[#0B2149] border-[#F6C344]' ?>">
        <?= $remaining === 0 ? 'Lunas' : ($bill['status'] === 'partial' ? 'Cicilan' : 'Belum Bayar') ?>
      </span>
    </div>

    <div class="grid grid-cols-3 gap-2.5 bg-white/10 rounded-2xl p-3.5 text-xs">
      <div>
        <span class="text-slate-300 text-[10px] block">Total</span>
        <span class="font-bold tabular-nums"><?= rupiah($bill['total_amount']) ?></span>
      </div>
      <div>
        <span class="text-slate-300 text-[10px] block">Terbayar</span>
        <span class="font-bold text-emerald-300 tabular-nums"><?= rupiah($bill['paid_amount']) ?></span>
      </div>
      <div>
        <span class="text-slate-300 text-[10px] block">Jatuh Tempo</span>
        <span class="font-bold"><?= esc(tgl_id($bill['due_date'])) ?></span>
      </div>
    </div>
  </div>

  <?php if ($remaining > 0): ?>
    <!-- Transfer Bank Info -->
    <div class="bg-[#FDF8E8] border border-amber-200/80 rounded-3xl p-4 space-y-2.5">
      <div class="flex items-center justify-between">
        <span class="text-xs font-bold text-[#0B2149]">Rekening Transfer Pengelola</span>
        <span class="text-[11px] font-bold text-[#0B2149]"><?= esc($settings['bank_name'] ?? 'BANK BCA') ?></span>
      </div>
      <div class="flex items-center justify-between gap-2 bg-white rounded-2xl px-3.5 py-2.5 border border-amber-200/60">
        <div>
          <p class="font-mono font-bold text-base text-[#0B2149] tracking-wide"><?= esc($settings['account_number'] ?? '') ?></p>
          <p class="text-[11px] text-slate-500">a.n. <?= esc($settings['account_holder'] ?? '') ?></p>
        </div>
        <button type="button" onclick="navigator.clipboard?.writeText('<?= esc(preg_replace('/\s+/', '', $settings['account_number'] ?? '')) ?>'); this.innerText='Disalin!';"
                class="px-3.5 py-1.5 rounded-full bg-[#0B2149] text-white text-[11px] font-bold cursor-pointer">
          Salin
        </button>
      </div>
    </div>

    <!-- Upload Transfer Proof Form -->
    <?php
    $canPayPanjar = ! empty($payRule['canPayPanjar']);
    $panjarAmt    = (int) ($payRule['panjarAmount'] ?? 0);
    $panjarPct    = (int) ($payRule['panjarPct'] ?? ($settings['panjar_percent'] ?? 10));
    $isAfterPanjar = ! empty($payRule['isAfterPanjar']);
    $defaultAmt   = $canPayPanjar ? $panjarAmt : $remaining;
    ?>
    <form id="upload-proof-form" action="/penghuni/tagihan/<?= (int) $bill['id'] ?>/upload-bukti" method="post" enctype="multipart/form-data"
          class="bg-white rounded-3xl border border-slate-200/80 p-5 space-y-4 shadow-sm">
      <?= csrf_field() ?>
      <h3 class="font-display font-bold text-sm text-[#0B2149] flex items-center gap-2">
        <i data-lucide="upload-cloud" class="w-4 h-4 text-[#0B2149]"></i>
        <span>Unggah Bukti Pembayaran Transfer</span>
      </h3>

      <div>
        <div class="flex items-center justify-between mb-1.5">
          <label class="block text-xs font-bold text-[#0B2149]">Nominal Transfer *</label>
          <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[10px] font-bold">
            <?= $canPayPanjar ? "Panjar {$panjarPct}% · Otomatis" : 'Otomatis · Tidak Bisa Diubah' ?>
          </span>
        </div>
        <input id="bd_amount_input" type="hidden" name="amount" value="<?= $defaultAmt ?>" />
        <div class="flex items-center justify-between bg-slate-100 border border-slate-200/80 rounded-xl px-3.5 h-11 cursor-not-allowed select-none">
          <span id="bd_amount_display" class="text-sm font-extrabold text-[#0B2149] tabular-nums">
            <?= rupiah($defaultAmt) ?>
          </span>
          <i data-lucide="lock" class="w-4 h-4 text-slate-400"></i>
        </div>
        <p class="text-[11px] text-slate-500 mt-1.5 leading-relaxed">
          <?php if ($canPayPanjar): ?>
            Pembayaran pertama kontrak otomatis sebesar <strong>Panjar <?= $panjarPct ?>%</strong> (<strong><?= rupiah($panjarAmt) ?></strong>) dari total sewa. Sisa tagihan bulan pertama (<strong><?= rupiah(max(0, $remaining - $panjarAmt)) ?></strong>) akan muncul otomatis setelah panjar dikonfirmasi.
          <?php elseif ($isAfterPanjar): ?>
            Panjar sudah tercatat. Nominal otomatis dikunci hanya sebesar sisa tagihan bulan ini (<strong><?= rupiah($remaining) ?></strong>).
          <?php else: ?>
            Nominal otomatis dikunci sebesar sisa tagihan bulan ini (<strong><?= rupiah($remaining) ?></strong>).
          <?php endif; ?>
        </p>
      </div>

      <div>
        <label class="block text-xs font-bold text-[#0B2149] mb-1.5">Bank / E-Wallet Pengirim *</label>
        <input type="text" name="channel" value="<?= esc(old('channel') ?: 'BCA Mobile') ?>" required placeholder="contoh: BCA Mobile / BRI / DANA"
               class="w-full h-11 px-3.5 rounded-xl bg-slate-100 text-sm text-[#0B2149] outline-none" />
      </div>

      <div>
        <label class="block text-xs font-bold text-[#0B2149] mb-1.5">Foto / Screenshot Bukti Transfer *</label>
        <input type="file" name="proof_image" accept="image/jpeg,image/png,image/webp" required
               class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:bg-[#0B2149] file:text-white file:font-bold" />
      </div>

      <div>
        <label class="block text-xs font-bold text-[#0B2149] mb-1.5">Catatan (Opsional)</label>
        <input type="text" name="note" value="<?= esc(old('note')) ?>" placeholder="contoh: Cicilan sewa bulan Desember"
               class="w-full h-11 px-3.5 rounded-xl bg-slate-100 text-sm text-[#0B2149] outline-none" />
      </div>
    </form>
  <?php endif; ?>

  <!-- Payment History for this Bill -->
  <div class="bg-white rounded-3xl border border-slate-200/80 p-5 space-y-3 shadow-sm">
    <h3 class="font-display font-bold text-sm text-[#0B2149]">Riwayat Pembayaran Tagihan Ini</h3>
    <?php if (empty($payments)): ?>
      <p class="text-xs text-slate-500 py-3 text-center">Belum ada pembayaran atau bukti transfer yang dikirim.</p>
    <?php else: ?>
      <div class="space-y-3">
        <?php foreach ($payments as $pay): ?>
          <div class="rounded-2xl bg-slate-50 border border-slate-200/70 p-3.5 space-y-2">
            <div class="flex items-start justify-between gap-2">
              <div>
                <p class="font-display font-extrabold text-sm text-[#0B2149] tabular-nums"><?= rupiah($pay['amount']) ?></p>
                <p class="text-[11px] text-slate-500"><?= esc($pay['channel']) ?> · <?= esc(tgl_waktu_id($pay['submitted_at'])) ?></p>
              </div>
              <?php if ($pay['status'] === 'confirmed'): ?>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border bg-emerald-50 text-emerald-700 border-emerald-200/80">Terkonfirmasi</span>
              <?php elseif ($pay['status'] === 'rejected'): ?>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border bg-rose-50 text-rose-700 border-rose-200/80">Ditolak</span>
              <?php else: ?>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border bg-amber-50 text-amber-800 border-amber-200/80">Menunggu Cek</span>
              <?php endif; ?>
            </div>

            <?php if (! empty($pay['note'])): ?>
              <p class="text-xs text-slate-600"><?= esc($pay['note']) ?></p>
            <?php endif; ?>

            <?php if ($pay['status'] === 'rejected' && ! empty($pay['rejection_reason'])): ?>
              <p class="text-xs text-rose-600 font-medium">Alasan ditolak: <?= esc($pay['rejection_reason']) ?></p>
            <?php endif; ?>

            <?php if (! empty($pay['proof_path'])): ?>
              <a href="/<?= esc($pay['proof_path']) ?>" target="_blank" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#0B2149] hover:underline">
                <i data-lucide="image" class="w-3.5 h-3.5"></i>
                <span>Lihat Bukti Transfer</span>
              </a>
            <?php endif; ?>

            <?php if ($pay['status'] === 'confirmed'): ?>
              <div class="pt-1">
                <a href="/kuitansi/<?= (int) $pay['id'] ?>"
                   class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-[#0B2149] text-white text-xs font-bold">
                  <i data-lucide="receipt" class="w-3.5 h-3.5 text-[#F6C344]"></i>
                  <span>Cetak Kuitansi (<?= esc($pay['receipt_number']) ?>)</span>
                </a>
              </div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
<?= $this->endSection() ?>

<?php if ($remaining > 0): ?>
  <?= $this->section('sticky_bar') ?>
    <button type="submit" form="upload-proof-form"
            class="w-full h-12 rounded-full bg-[#0B2149] hover:bg-[#132f63] text-white font-bold text-sm flex items-center justify-center gap-2 shadow transition cursor-pointer">
      <i data-lucide="send" class="w-4 h-4 text-[#F6C344]"></i>
      <span>Kirim Bukti Pembayaran</span>
    </button>
  <?= $this->endSection() ?>
<?php endif; ?>
