<?php
$rulesList = decode_json_list($settings['rules_json'] ?? '[]');
?>
<?= $this->extend('layouts/app_shell') ?>

<?= $this->section('content') ?>
  <!-- Pengumuman -->
  <div class="space-y-3">
    <div class="flex items-center justify-between px-1">
      <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Pengumuman Aktif</p>
      <span class="text-xs font-bold text-indigo-700 bg-indigo-50 px-2.5 py-0.5 rounded-full">
        <?= count($announcements) ?> Info
      </span>
    </div>

    <?php if (empty($announcements)): ?>
      <div class="bg-white rounded-3xl p-5 border border-slate-200/80 text-center text-xs text-slate-500">
        Belum ada pengumuman terbaru dari pengelola.
      </div>
    <?php else: ?>
      <?php foreach ($announcements as $ann): ?>
        <div class="bg-white rounded-3xl p-4 border border-slate-200/80 shadow-sm space-y-2">
          <div class="flex items-center justify-between gap-2">
            <span class="px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-[10px] font-bold">
              <?= esc($ann['category']) ?>
            </span>
            <span class="text-[11px] text-slate-400"><?= esc(tgl_id($ann['published_date'] ?? '')) ?></span>
          </div>
          <h3 class="font-display font-bold text-sm text-[#0B2149]"><?= esc($ann['title']) ?></h3>
          <p class="text-xs text-slate-600 leading-relaxed"><?= esc($ann['body']) ?></p>
          <?php if (! empty($ann['affected_scope']) || ! empty($ann['estimated_duration'])): ?>
            <div class="flex flex-wrap gap-1.5 pt-1">
              <?php if (! empty($ann['affected_scope'])): ?>
                <span class="text-[10px] font-semibold bg-slate-100 text-slate-700 px-2 py-0.5 rounded-lg">
                  Terdampak: <?= esc($ann['affected_scope']) ?>
                </span>
              <?php endif; ?>
              <?php if (! empty($ann['estimated_duration'])): ?>
                <span class="text-[10px] font-semibold bg-slate-100 text-slate-700 px-2 py-0.5 rounded-lg">
                  Estimasi: <?= esc($ann['estimated_duration']) ?>
                </span>
              <?php endif; ?>
            </div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <!-- Tata Tertib -->
  <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-sm space-y-2.5">
    <h3 class="font-display font-bold text-sm text-[#0B2149]">Tata Tertib <?= esc($settings['kost_name'] ?? 'Betcamp Kost') ?></h3>
    <?php if (empty($rulesList)): ?>
      <p class="text-xs text-slate-500">Belum ada tata tertib tertulis.</p>
    <?php else: ?>
      <ul class="space-y-2 text-xs text-slate-600 list-disc pl-4">
        <?php foreach ($rulesList as $rule): ?>
          <li><?= esc($rule) ?></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>

  <!-- Rincian Biaya -->
  <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-sm space-y-3">
    <h3 class="font-display font-bold text-sm text-[#0B2149]">Rincian Biaya &amp; Pembayaran</h3>
    <div class="space-y-2 text-xs">
      <div class="flex items-center justify-between py-1.5 border-b border-slate-100">
        <span class="text-slate-500">Tarif Standar Mulai</span>
        <span class="font-bold text-[#0B2149]"><?= esc(rupiah($settings['default_monthly_rate'] ?? 1200000)) ?> / bln</span>
      </div>
      <div class="flex items-center justify-between py-1.5 border-b border-slate-100">
        <span class="text-slate-500">Ketentuan Panjar (DP)</span>
        <span class="font-bold text-[#0B2149]"><?= (int) ($settings['panjar_percent'] ?? 10) ?>% dari total tagihan</span>
      </div>
      <div class="flex items-center justify-between py-1.5 gap-3">
        <span class="text-slate-500 shrink-0">Rekening Transfer</span>
        <span class="font-bold text-[#0B2149] text-right">
          <?= esc($settings['bank_name'] ?? '') ?> · <?= esc($settings['account_number'] ?? '') ?> (<?= esc($settings['account_holder'] ?? '') ?>)
        </span>
      </div>
    </div>
  </div>
<?= $this->endSection() ?>
