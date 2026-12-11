<?php
$prefix        = $prefix ?? 'ps';
$months        = max(1, (int) ($months ?? 1));
$selected      = ($selected ?? 'lunas') === 'cicil' && $months >= 2 ? 'cicil' : 'lunas';
$monthlyRate   = (int) ($monthlyRate ?? 0);
$canCicil      = $months >= 2;
$isSixMonth    = $months >= 12;
$cicilTitle    = $isSixMonth ? 'Cicil 2× Setahun' : 'Cicil 1× Perbulan';
$cicilSubtitle = ! $canCicil
    ? 'Tersedia untuk durasi minimal 2 bulan'
    : ($isSixMonth ? 'Bayar setiap 6 bulan' : 'Bayar setiap bulan');
?>
<div id="<?= esc($prefix) ?>_scheme_box" class="space-y-2 pt-1" data-months="<?= (int) $months ?>" data-rate="<?= (int) $monthlyRate ?>">
  <div class="flex items-center justify-between">
    <p class="text-xs font-bold text-[#0B2149]">Metode Pembayaran</p>
    <span id="<?= esc($prefix) ?>_scheme_badge"
          class="text-[11px] font-bold text-indigo-700 <?= $selected === 'cicil' ? '' : 'hidden' ?>">
      Tagihan Terjadwal
    </span>
  </div>

  <div class="space-y-2">
    <label id="<?= esc($prefix) ?>_card_lunas"
           class="w-full rounded-2xl px-4 py-3.5 flex items-center justify-between gap-3 text-left transition cursor-pointer <?= $selected === 'lunas' ? 'bg-[#EEF2FF] ring-1 ring-[#0B2149]/20' : 'bg-[#F3F5FB] hover:bg-[#EEF2FF]/70' ?>">
      <input type="radio" name="payment_scheme" value="lunas" class="sr-only"
             <?= $selected === 'lunas' ? 'checked' : '' ?>
             onchange="window.syncPaymentSchemeWidget('<?= esc($prefix) ?>')" />
      <div class="min-w-0">
        <p class="font-display font-bold text-sm text-[#0B2149]">Lunas</p>
        <p class="text-xs text-slate-500 mt-0.5">Bayar penuh di awal</p>
      </div>
      <span id="<?= esc($prefix) ?>_dot_lunas"
            class="w-6 h-6 rounded-full flex items-center justify-center shrink-0 transition <?= $selected === 'lunas' ? 'bg-[#0B2149] text-white' : 'bg-white border border-slate-200' ?>">
        <?php if ($selected === 'lunas'): ?>
          <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>
        <?php endif; ?>
      </span>
    </label>

    <label id="<?= esc($prefix) ?>_card_cicil"
           class="w-full rounded-2xl px-4 py-3.5 flex items-center justify-between gap-3 text-left transition <?= ! $canCicil ? 'bg-slate-100 opacity-55 cursor-not-allowed' : ($selected === 'cicil' ? 'bg-[#EEF2FF] ring-1 ring-[#0B2149]/20 cursor-pointer' : 'bg-[#F3F5FB] hover:bg-[#EEF2FF]/70 cursor-pointer') ?>">
      <input type="radio" name="payment_scheme" value="cicil" class="sr-only"
             <?= $selected === 'cicil' ? 'checked' : '' ?>
             <?= ! $canCicil ? 'disabled' : '' ?>
             onchange="window.syncPaymentSchemeWidget('<?= esc($prefix) ?>')" />
      <div class="min-w-0">
        <p id="<?= esc($prefix) ?>_cicil_title" class="font-display font-bold text-sm text-[#0B2149]"><?= esc($cicilTitle) ?></p>
        <p id="<?= esc($prefix) ?>_cicil_sub" class="text-xs text-slate-500 mt-0.5"><?= esc($cicilSubtitle) ?></p>
      </div>
      <span id="<?= esc($prefix) ?>_dot_cicil"
            class="w-6 h-6 rounded-full flex items-center justify-center shrink-0 transition <?= $selected === 'cicil' ? 'bg-[#0B2149] text-white' : 'bg-white border border-slate-200' ?>">
        <?php if ($selected === 'cicil'): ?>
          <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>
        <?php endif; ?>
      </span>
    </label>
  </div>
</div>

<?php if (empty($GLOBALS['_betcamp_scheme_js_loaded'])): $GLOBALS['_betcamp_scheme_js_loaded'] = true; ?>
<script>
window.syncPaymentSchemeWidget = function(prefix, overrideMonths, skipCallback) {
  var box = document.getElementById(prefix + '_scheme_box');
  if (!box || box.dataset.syncing === '1') return;
  box.dataset.syncing = '1';

  try {
    var months = typeof overrideMonths === 'number' ? overrideMonths : parseInt(box.dataset.months || '1', 10);
    if (isNaN(months) || months < 1) months = 1;
    box.dataset.months = String(months);

    var lunasRadio = box.querySelector('input[value="lunas"]');
    var cicilRadio = box.querySelector('input[value="cicil"]');
    var cardLunas  = document.getElementById(prefix + '_card_lunas');
    var cardCicil  = document.getElementById(prefix + '_card_cicil');
    var dotLunas   = document.getElementById(prefix + '_dot_lunas');
    var dotCicil   = document.getElementById(prefix + '_dot_cicil');
    var titleEl    = document.getElementById(prefix + '_cicil_title');
    var subEl      = document.getElementById(prefix + '_cicil_sub');
    var badgeEl    = document.getElementById(prefix + '_scheme_badge');

    var canCicil   = months >= 2;
    var isSixMonth = months >= 12;

    if (titleEl) titleEl.textContent = isSixMonth ? 'Cicil 2× Setahun' : 'Cicil 1× Perbulan';
    if (subEl) {
      subEl.textContent = !canCicil
        ? 'Tersedia untuk durasi minimal 2 bulan'
        : (isSixMonth ? 'Bayar setiap 6 bulan' : 'Bayar setiap bulan');
    }

    if (cicilRadio) {
      cicilRadio.disabled = !canCicil;
      if (!canCicil && cicilRadio.checked && lunasRadio) {
        lunasRadio.checked = true;
      }
    }

    var isCicil = !!(cicilRadio && cicilRadio.checked && canCicil);
    var checkSvg = '<svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>';

    if (cardLunas) {
      cardLunas.className = 'w-full rounded-2xl px-4 py-3.5 flex items-center justify-between gap-3 text-left transition cursor-pointer ' +
        (!isCicil ? 'bg-[#EEF2FF] ring-1 ring-[#0B2149]/20' : 'bg-[#F3F5FB] hover:bg-[#EEF2FF]/70');
    }
    if (dotLunas) {
      dotLunas.className = 'w-6 h-6 rounded-full flex items-center justify-center shrink-0 transition ' +
        (!isCicil ? 'bg-[#0B2149] text-white' : 'bg-white border border-slate-200');
      dotLunas.innerHTML = !isCicil ? checkSvg : '';
    }

    if (cardCicil) {
      cardCicil.className = 'w-full rounded-2xl px-4 py-3.5 flex items-center justify-between gap-3 text-left transition ' +
        (!canCicil
          ? 'bg-slate-100 opacity-55 cursor-not-allowed'
          : (isCicil ? 'bg-[#EEF2FF] ring-1 ring-[#0B2149]/20 cursor-pointer' : 'bg-[#F3F5FB] hover:bg-[#EEF2FF]/70 cursor-pointer'));
    }
    if (dotCicil) {
      dotCicil.className = 'w-6 h-6 rounded-full flex items-center justify-center shrink-0 transition ' +
        (isCicil ? 'bg-[#0B2149] text-white' : 'bg-white border border-slate-200');
      dotCicil.innerHTML = isCicil ? checkSvg : '';
    }
    if (badgeEl) {
      badgeEl.classList.toggle('hidden', !isCicil);
    }

    var shouldRunCallback = !skipCallback && typeof overrideMonths !== 'number';
    if (shouldRunCallback && typeof box.dataset.onChangeCallback === 'string' && typeof window[box.dataset.onChangeCallback] === 'function') {
      window[box.dataset.onChangeCallback]();
    }
  } finally {
    delete box.dataset.syncing;
  }
};
</script>
<?php endif; ?>
