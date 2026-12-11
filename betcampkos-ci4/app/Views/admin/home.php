<?php
$pageTitle    = 'Beranda Owner';
$headerTitle  = 'Beranda Owner';
$displayName  = (string) ($settings['manager_display_name'] ?? session()->get('displayName') ?: 'Bik Alvaro');
$pendingCount = count($pendingPayments);
$curPeriodLbl = function_exists('month_label') ? month_label(date('Y-m')) : date('M Y');
?>
<?= $this->extend('layouts/app_shell') ?>

<?= $this->section('content') ?>
  <!-- Greeting -->
  <div class="flex items-center gap-3.5">
    <div class="relative w-12 h-12 rounded-full bg-[#0B2149] text-[#F6C344] font-bold flex items-center justify-center shrink-0 text-sm">
      <?= esc(initials($displayName)) ?>
      <span class="absolute bottom-0 right-0 w-3.5 h-3.5 rounded-full bg-emerald-500 border-2 border-[#F4F6FA]"></span>
    </div>
    <div>
      <h2 class="font-display text-xl font-extrabold text-[#0B2149]">
        Halo, <?= esc($displayName) ?> 👋
      </h2>
      <p class="text-xs text-slate-500">
        Pengelola · <?= (int) $totalRooms ?> Unit Kamar
      </p>
    </div>
  </div>

  <!-- Operational Hero Navy Card -->
  <div class="bg-[#0B2149] text-white rounded-3xl p-5 shadow-md space-y-4">
    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/10 text-[#F6C344] text-[10px] font-bold tracking-wider uppercase">
      <span class="w-1.5 h-1.5 rounded-full bg-[#F6C344]"></span>
      OPERASIONAL HARI INI
    </span>
    <div>
      <h3 class="font-display text-2xl font-extrabold"><?= esc($settings['kost_name'] ?? 'Betcamp Kost') ?> Sehat!</h3>
      <p class="text-xs text-slate-300 mt-1">
        Pantau kosan santai &amp; rapi dalam satu genggaman
      </p>
    </div>
    <div class="flex items-center justify-between gap-3 pt-1">
      <div class="flex items-center gap-2 text-xs text-slate-200">
        <i data-lucide="calendar" class="w-4 h-4 text-[#F6C344]"></i>
        <span>Periode berjalan: <?= esc($curPeriodLbl) ?> · Terisi <?= (int) $occupancyPct ?>%</span>
      </div>
      <a href="/pengelola/tagihan?tab=recap"
         class="px-4 py-2 rounded-full bg-white text-[#0B2149] hover:bg-slate-100 text-xs font-bold flex items-center gap-1.5 shrink-0 transition">
        <span>Rekap</span>
        <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
      </a>
    </div>
  </div>

  <!-- 3 KPI Summary Cards -->
  <div class="grid grid-cols-3 gap-2.5">
    <a href="/pengelola/kamar?tab=rooms"
       class="bg-white rounded-2xl p-3.5 border border-slate-200/80 shadow-sm text-left hover:border-[#0B2149]/30 transition">
      <div class="w-9 h-9 rounded-xl bg-indigo-50 text-[#0B2149] flex items-center justify-center mb-2">
        <i data-lucide="bed-double" class="w-4 h-4"></i>
      </div>
      <p class="text-xl font-extrabold text-[#0B2149] tabular-nums">
        <?= (int) $occupiedCnt ?><span class="text-sm font-semibold text-slate-400">/<?= (int) $totalRooms ?></span>
      </p>
      <p class="text-[11px] text-slate-500 mt-0.5">Kamar Terisi</p>
      <p class="text-[11px] font-bold text-indigo-700 mt-1"><?= (int) $availableCnt ?> Kosong</p>
    </a>

    <a href="/pengelola/tagihan?status=pending_verify"
       class="bg-white rounded-2xl p-3.5 border border-slate-200/80 shadow-sm text-left hover:border-[#0B2149]/30 transition">
      <div class="w-9 h-9 rounded-xl bg-[#FDF3D7] text-[#9A6E00] flex items-center justify-center mb-2">
        <i data-lucide="receipt" class="w-4 h-4"></i>
      </div>
      <p class="text-xl font-extrabold text-[#0B2149] tabular-nums"><?= $pendingCount ?></p>
      <p class="text-[11px] text-slate-500 mt-0.5">Menunggu</p>
      <p class="text-[11px] font-bold text-amber-700 mt-1">Bukti Transfer</p>
    </a>

    <a href="/pengelola/keluhan?tab=complaints"
       class="bg-white rounded-2xl p-3.5 border border-slate-200/80 shadow-sm text-left hover:border-[#0B2149]/30 transition">
      <div class="w-9 h-9 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center mb-2">
        <i data-lucide="wrench" class="w-4 h-4"></i>
      </div>
      <p class="text-xl font-extrabold text-[#0B2149] tabular-nums"><?= (int) $openReportsCount ?></p>
      <p class="text-[11px] text-slate-500 mt-0.5">Keluhan Aktif</p>
      <p class="text-[11px] font-bold text-rose-600 mt-1">
        <?= (int) $pendingPermitsCount > 0 ? (int) $pendingPermitsCount . ' Izin Tamu' : 'Perlu Tindakan' ?>
      </p>
    </a>
  </div>

  <!-- Menunggu Konfirmasi -->
  <div class="space-y-3">
    <div class="flex items-center justify-between">
      <div>
        <h3 class="font-display font-bold text-base text-[#0B2149]">Menunggu Konfirmasi</h3>
        <p class="text-xs text-slate-500">Verifikasi mutasi &amp; bukti transfer penyewa</p>
      </div>
      <a href="/pengelola/tagihan?status=pending_verify"
         class="text-xs font-bold text-[#0B2149] hover:underline flex items-center gap-0.5">
        <span>Lihat Semua</span>
        <i data-lucide="chevron-right" class="w-4 h-4"></i>
      </a>
    </div>

    <?php if (empty($pendingPayments)): ?>
      <div class="bg-white rounded-2xl p-5 border border-slate-200/80 text-center text-xs text-slate-500">
        Semua bukti transfer sudah diverifikasi.
      </div>
    <?php else: ?>
      <div class="space-y-3">
        <?php foreach (array_slice($pendingPayments, 0, 4) as $pp):
            $t = $tenantsMap[(int) $pp['tenant_id']] ?? null;
            $r = ! empty($t['current_room_id']) ? ($roomsMap[(int) $t['current_room_id']] ?? null) : null;
        ?>
          <div class="bg-white rounded-3xl p-4 border border-slate-200/80 shadow-sm space-y-3">
            <div class="flex items-start justify-between gap-2">
              <div>
                <h4 class="font-display font-bold text-sm text-[#0B2149]"><?= esc($t['full_name'] ?? 'Penghuni') ?></h4>
                <p class="text-xs text-slate-500"><?= esc($r['room_number'] ?? 'Kamar') ?> · <?= esc($pp['channel']) ?></p>
              </div>
              <span class="text-[11px] text-slate-400 whitespace-nowrap"><?= esc(tgl_waktu_id($pp['submitted_at'])) ?></span>
            </div>

            <div class="flex items-center justify-between gap-3 pt-1">
              <div class="flex items-center gap-3">
                <div class="w-14 h-14 rounded-2xl overflow-hidden bg-slate-100 shrink-0 flex items-center justify-center">
                  <?php if (! empty($pp['proof_path'])): ?>
                    <img src="/<?= esc($pp['proof_path']) ?>" alt="Bukti transfer" class="w-full h-full object-cover" />
                  <?php else: ?>
                    <i data-lucide="receipt" class="w-6 h-6 text-[#0B2149]/40"></i>
                  <?php endif; ?>
                </div>
                <div>
                  <p class="text-[11px] text-slate-400">Nominal Masuk</p>
                  <p class="text-base font-extrabold text-[#0B2149] tabular-nums"><?= rupiah($pp['amount']) ?></p>
                  <p class="text-[11px] text-indigo-700 font-medium"><?= esc($pp['channel']) ?></p>
                </div>
              </div>

              <a href="/pengelola/pembayaran/<?= (int) $pp['id'] ?>/periksa"
                 class="px-4 h-10 rounded-full bg-[#0B2149] hover:bg-[#132f63] text-white text-xs font-bold flex items-center gap-1.5 shrink-0 transition">
                <span>Periksa</span>
                <i data-lucide="eye" class="w-3.5 h-3.5"></i>
              </a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <?php if (! empty($expiringLeases)): ?>
    <!-- Expiring Leases Alert (2 minggu / <= 14 hari untuk sewa bulanan maupun tahunan) -->
    <div class="bg-white rounded-3xl border border-rose-200 p-4 space-y-2.5 shadow-sm">
      <h3 class="font-display font-bold text-sm text-rose-700 flex items-center gap-2">
        <i data-lucide="clock" class="w-4 h-4"></i>
        <span>Pengingat 2 Minggu Akhir Kontrak</span>
      </h3>
      <div class="space-y-2">
        <?php foreach ($expiringLeases as $ten):
            $t = $tenantsMap[(int) $ten['tenant_id']] ?? null;
            $r = $roomsMap[(int) $ten['room_id']] ?? null;
        ?>
          <a href="/pengelola/sewa/<?= (int) $ten['id'] ?>"
             class="flex items-center justify-between gap-2 rounded-2xl bg-rose-50 px-3.5 py-2.5 hover:bg-rose-100/70 transition">
            <div>
              <p class="font-bold text-xs text-[#0B2149]"><?= esc($t['full_name'] ?? 'Penghuni') ?> · <?= esc($r['room_number'] ?? '') ?></p>
              <p class="text-[11px] text-rose-700">
                <?= ($ten['lease_type'] ?? 'monthly') === 'annual' ? 'Tahunan' : 'Bulanan' ?> · Berakhir <?= esc(tgl_id($ten['end_date'])) ?>
              </p>
            </div>
            <span class="px-2.5 py-1 rounded-full bg-rose-600 text-white text-[11px] font-bold">
              <?= esc($ten['countdown']['label']) ?>
            </span>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>

  <!-- Jatuh Tempo Terdekat (H-14 / 2 Minggu) -->
  <div class="space-y-3">
    <div class="flex items-center justify-between gap-2">
      <div>
        <h3 class="font-display font-bold text-base text-[#0B2149]">Jatuh Tempo Terdekat</h3>
        <p class="text-xs text-slate-500">Pengingat sewa jatuh tempo dalam 14 hari &amp; keterlambatan</p>
      </div>
      <a href="/pengelola/tagihan" class="min-h-[44px] px-2 text-xs font-bold text-[#0B2149] hover:underline flex items-center gap-0.5 shrink-0">
        <span>Semua</span>
        <i data-lucide="chevron-right" class="w-4 h-4"></i>
      </a>
    </div>

    <?php if (empty($openBills)): ?>
      <div class="bg-white rounded-3xl border border-slate-200/80 p-5 text-xs text-slate-500 text-center">
        Tidak ada tagihan jatuh tempo dalam 2 minggu ke depan.
      </div>
    <?php else: ?>
      <div class="space-y-3">
        <?php
        $todayTs  = strtotime(date('Y-m-d'));
        $kostName = (string) ($settings['kost_name'] ?? 'Betcamp Kost');
        $bankInfo = trim(
            trim((string) ($settings['bank_name'] ?? 'BANK BCA') . ' ' . (string) ($settings['account_number'] ?? ''))
            . (! empty($settings['account_holder']) ? ' a.n. ' . $settings['account_holder'] : '')
        );
        foreach ($openBills as $b):
            $t         = $tenantsMap[(int) $b['tenant_id']] ?? null;
            $r         = $roomsMap[(int) $b['room_id']] ?? null;
            $dueTs     = strtotime(substr((string) ($b['due_date'] ?? ''), 0, 10));
            $daysToDue = $dueTs ? (int) floor(($dueTs - $todayTs) / 86400) : 0;
            $isOverdue = $daysToDue < 0;
            $isToday   = $daysToDue === 0;

            if ($isOverdue) {
                $roomBadgeCls = 'bg-rose-50 text-rose-700';
                $dueBadge     = 'Lewat ' . abs($daysToDue) . ' hari';
                $dueBadgeCls  = 'text-rose-600';
                $dueSentence  = 'sudah melewati jatuh tempo ' . abs($daysToDue) . ' hari (' . tgl_id($b['due_date']) . ')';
            } elseif ($isToday) {
                $roomBadgeCls = 'bg-amber-50 text-amber-800';
                $dueBadge     = 'Jatuh tempo hari ini';
                $dueBadgeCls  = 'text-amber-700';
                $dueSentence  = 'jatuh tempo hari ini (' . tgl_id($b['due_date']) . ')';
            } else {
                $roomBadgeCls = 'bg-slate-100 text-[#0B2149]';
                $dueBadge     = $daysToDue . ' hari lagi';
                $dueBadgeCls  = 'text-[#0B2149]';
                $dueSentence  = 'akan jatuh tempo dalam ' . $daysToDue . ' hari (' . tgl_id($b['due_date']) . ')';
            }

            $tenantName  = (string) ($t['full_name'] ?? 'Penghuni');
            $roomLabel   = (string) ($r['room_number'] ?? 'Kamar');
            $roomShort   = preg_replace('/[^0-9]/', '', $roomLabel) ?: '01';
            $transferTxt = $bankInfo !== ''
                ? "\n\nTransfer ke: {$bankInfo}\nSetelah transfer, silakan unggah bukti pembayaran di aplikasi {$kostName}."
                : "\n\nSilakan unggah bukti pembayaran di aplikasi {$kostName} setelah transfer.";

            $msgGentle = "Halo {$tenantName}, semoga harinya menyenangkan. Pengingat ramah dari {$kostName} untuk tagihan {$roomLabel} ({$b['invoice_number']}) sebesar "
                . rupiah($b['remaining_amount']) . " yang {$dueSentence}.{$transferTxt}\n\nJika sudah melakukan pembayaran, pesan ini bisa diabaikan ya. Terima kasih!";
            $msgUrgent = "Halo {$tenantName}, kami dari pengelola {$kostName} ingin mengingatkan kembali tagihan {$roomLabel} ({$b['invoice_number']}) sebesar "
                . rupiah($b['remaining_amount']) . " yang {$dueSentence}.\n\nMohon bantuannya untuk segera melakukan pelunasan agar administrasi kamar tetap tercatat rapi.{$transferTxt}\n\nTerima kasih.";
            $msgInstall = "Halo {$tenantName}, kami dari {$kostName} menginformasikan sisa pembayaran cicilan kamar {$roomLabel} ({$b['invoice_number']}) saat ini sebesar "
                . rupiah($b['remaining_amount']) . " (sudah masuk " . rupiah($b['paid_amount'] ?? 0) . ") dengan batas waktu " . tgl_id($b['due_date']) . ".{$transferTxt}\n\nTerima kasih banyak.";

            $defaultMode = $daysToDue <= 2 ? 'urgent' : (($b['status'] ?? '') === 'partial' ? 'installment' : 'gentle');
            $phone       = trim((string) ($t['phone'] ?? ''));
            $waBaseUrl   = $phone !== '' ? wa_url($phone) : '#';
            $waPayload   = json_encode([
                'tenantName'  => $tenantName,
                'roomLabel'   => $roomLabel,
                'phone'       => $phone,
                'invoice'     => (string) $b['invoice_number'],
                'dueDate'     => tgl_id($b['due_date']),
                'amount'      => rupiah($b['remaining_amount']),
                'waBaseUrl'   => $waBaseUrl,
                'defaultMode' => $defaultMode,
                'templates'   => [
                    'gentle'      => $msgGentle,
                    'urgent'      => $msgUrgent,
                    'installment' => $msgInstall,
                ],
            ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
        ?>
          <div class="bg-white rounded-3xl border border-slate-200/80 p-4 shadow-sm space-y-3 transition-colors hover:border-[#0B2149]/30">
            <!-- Header Link: Tenant, Room & Amount -->
            <a href="/pengelola/tagihan/<?= (int) $b['id'] ?>" class="flex items-start justify-between gap-3">
              <div class="flex items-center gap-3 min-w-0">
                <span class="w-11 h-11 rounded-2xl font-display font-extrabold text-sm flex items-center justify-center tabular-nums shrink-0 <?= $roomBadgeCls ?>">
                  <?= esc($roomShort) ?>
                </span>
                <div class="min-w-0">
                  <p class="font-display font-bold text-[15px] text-[#0B2149] truncate">
                    <?= esc($tenantName) ?>
                  </p>
                  <p class="text-xs text-slate-500 truncate mt-0.5">
                    <?= esc($roomLabel) ?> · <?= esc($b['invoice_number']) ?>
                  </p>
                </div>
              </div>
              <div class="text-right shrink-0">
                <p class="font-display font-extrabold text-[15px] text-[#0B2149] tabular-nums"><?= rupiah($b['remaining_amount']) ?></p>
                <p class="text-[11px] font-semibold mt-0.5 <?= $b['status'] === 'partial' ? 'text-amber-700' : 'text-rose-600' ?>">
                  <?= $b['status'] === 'partial' ? 'Cicilan' : 'Belum Bayar' ?>
                </p>
              </div>
            </a>

            <!-- Footer: Due Date Strip & WhatsApp Symbol Icon -->
            <div class="flex items-center justify-between gap-3 pt-2.5 border-t border-slate-100">
              <a href="/pengelola/tagihan/<?= (int) $b['id'] ?>" class="min-w-0 flex items-center gap-1.5 text-xs truncate flex-1">
                <i data-lucide="clock" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                <span class="text-slate-500 truncate">Tempo <?= esc(tgl_id($b['due_date'])) ?></span>
                <span class="text-slate-300" aria-hidden="true">·</span>
                <span class="font-semibold tabular-nums whitespace-nowrap shrink-0 <?= $dueBadgeCls ?>">
                  <?= esc($dueBadge) ?>
                </span>
              </a>

              <?php if ($waBaseUrl !== '#'): ?>
                <button type="button"
                        title="Ingatkan via WhatsApp"
                        aria-label="Ingatkan <?= esc($tenantName) ?> via WhatsApp"
                        data-wa-payload="<?= esc($waPayload) ?>"
                        onclick="bcOpenWaReminder(this)"
                        class="w-11 h-11 min-w-[44px] min-h-[44px] rounded-2xl bg-emerald-50 hover:bg-emerald-600 text-emerald-600 hover:text-white active:scale-95 flex items-center justify-center transition-all shrink-0 cursor-pointer">
                  <svg viewBox="0 0 24 24" fill="currentColor" class="w-5 h-5" aria-hidden="true">
                    <path d="M12.03 2C6.5 2 2 6.48 2 12c0 1.77.46 3.5 1.34 5.02L2 22l5.12-1.33A9.96 9.96 0 0 0 12.03 22C17.55 22 22 17.52 22 12S17.55 2 12.03 2Zm5.8 14.17c-.24.68-1.41 1.3-1.95 1.38-.5.08-1.13.11-1.82-.11-.42-.14-.96-.32-1.65-.62-2.9-1.26-4.79-4.19-4.94-4.39-.14-.2-1.18-1.57-1.18-3 0-1.42.74-2.12 1-2.41.27-.29.58-.36.77-.36.2 0 .39 0 .56.01.18.01.42-.07.66.5.24.59.82 2.02.9 2.17.07.15.12.32.02.52-.1.2-.15.32-.3.49-.15.17-.31.38-.44.51-.15.15-.3.31-.13.61.17.29.77 1.27 1.65 2.05 1.13 1.01 2.08 1.32 2.38 1.47.3.15.47.12.64-.07.18-.2.74-.86.94-1.16.2-.29.4-.24.67-.14.27.1 1.72.81 2.02.96.3.15.49.22.56.34.07.13.07.72-.17 1.4Z" />
                  </svg>
                </button>
              <?php elseif (! empty($t['id'])): ?>
                <a href="/pengelola/penghuni/edit/<?= (int) $t['id'] ?>"
                   title="Lengkapi No. WhatsApp"
                   aria-label="Lengkapi nomor WhatsApp <?= esc($tenantName) ?>"
                   class="w-11 h-11 min-w-[44px] min-h-[44px] rounded-2xl bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 flex items-center justify-center transition-colors shrink-0">
                  <i data-lucide="phone" class="w-4 h-4"></i>
                </a>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <!-- Interactive WhatsApp Reminder Bottom Sheet -->
  <div id="bc_wa_sheet"
       class="fixed inset-0 z-50 hidden bg-[#0B2149]/45 backdrop-blur-sm flex items-end justify-center"
       onclick="if (event.target === this) bcCloseWaReminder();">
    <div class="w-full max-w-[430px] bg-white rounded-t-3xl shadow-2xl border-t border-slate-200/80 p-5 space-y-4 max-h-[90dvh] overflow-y-auto"
         onclick="event.stopPropagation()">
      <div class="w-10 h-1 bg-slate-200 rounded-full mx-auto"></div>

      <div class="flex items-start justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
          <div class="w-11 h-11 rounded-2xl bg-emerald-50 text-emerald-700 flex items-center justify-center shrink-0">
            <i data-lucide="message-circle" class="w-5 h-5"></i>
          </div>
          <div class="min-w-0">
            <h3 class="font-display font-bold text-base text-[#0B2149] truncate">Kirim Pengingat WhatsApp</h3>
            <p id="bc_wa_subtitle" class="text-xs text-slate-500 truncate mt-0.5">-</p>
          </div>
        </div>
        <button type="button" aria-label="Tutup" onclick="bcCloseWaReminder()"
                class="min-w-[44px] min-h-[44px] rounded-2xl bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center cursor-pointer shrink-0 transition-colors">
          <i data-lucide="x" class="w-4 h-4"></i>
        </button>
      </div>

      <div class="flex items-center justify-between gap-2 py-2.5 border-y border-slate-100 text-xs">
        <span id="bc_wa_meta" class="text-slate-500 truncate">-</span>
        <span id="bc_wa_amount" class="font-display font-extrabold text-[#0B2149] tabular-nums shrink-0">-</span>
      </div>

      <div class="space-y-1.5">
        <p class="text-xs font-bold text-[#0B2149]">Pilih Gaya Pesan</p>
        <div class="grid grid-cols-3 gap-1 p-1 rounded-2xl bg-slate-100">
          <button type="button" data-wa-tab="gentle" onclick="bcSwitchWaTemplate('gentle')"
                  class="bc-wa-tab h-9 rounded-xl text-xs font-bold transition-all cursor-pointer whitespace-nowrap text-slate-500">
            Ramah
          </button>
          <button type="button" data-wa-tab="urgent" onclick="bcSwitchWaTemplate('urgent')"
                  class="bc-wa-tab h-9 rounded-xl text-xs font-bold transition-all cursor-pointer whitespace-nowrap text-slate-500">
            Tenggat
          </button>
          <button type="button" data-wa-tab="installment" onclick="bcSwitchWaTemplate('installment')"
                  class="bc-wa-tab h-9 rounded-xl text-xs font-bold transition-all cursor-pointer whitespace-nowrap text-slate-500">
            Cicilan
          </button>
        </div>
      </div>

      <div class="space-y-1.5">
        <div class="flex items-center justify-between">
          <label for="bc_wa_draft" class="text-xs font-bold text-[#0B2149]">Pratinjau Pesan (Bisa Diedit)</label>
          <button type="button" onclick="bcResetWaTemplate()" class="text-[11px] font-semibold text-slate-500 hover:text-[#0B2149] cursor-pointer">
            Reset teks
          </button>
        </div>
        <textarea id="bc_wa_draft" rows="5" oninput="bcSyncWaLink()"
                  class="w-full p-3.5 rounded-2xl bg-slate-100 focus:bg-white border border-transparent focus:border-emerald-500/40 text-xs leading-relaxed text-[#0B2149] outline-none transition-colors"></textarea>
      </div>

      <div class="flex items-center gap-2.5 pt-1">
        <button type="button" id="bc_wa_copy_btn" onclick="bcCopyWaDraft()"
                class="h-12 px-4 rounded-2xl bg-slate-100 hover:bg-slate-200 text-[#0B2149] text-xs font-bold flex items-center justify-center gap-1.5 cursor-pointer shrink-0 whitespace-nowrap transition-colors">
          <i data-lucide="copy" class="w-4 h-4"></i>
          <span id="bc_wa_copy_lbl">Salin</span>
        </button>

        <a id="bc_wa_send_link" href="#" target="_blank" rel="noopener noreferrer" onclick="bcCloseWaReminder()"
           class="h-12 flex-1 px-4 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold flex items-center justify-center gap-2 shadow-sm whitespace-nowrap transition-colors">
          <i data-lucide="message-circle" class="w-4 h-4 shrink-0"></i>
          <span>Buka WhatsApp</span>
        </a>
      </div>
    </div>
  </div>

  <script>
    var bcActiveWaPayload = null;
    var bcActiveWaMode = 'gentle';

    function bcOpenWaReminder(btn) {
      try {
        bcActiveWaPayload = JSON.parse(btn.getAttribute('data-wa-payload') || '{}');
      } catch (e) {
        return;
      }
      var sheet = document.getElementById('bc_wa_sheet');
      if (!sheet || !bcActiveWaPayload) return;

      document.getElementById('bc_wa_subtitle').textContent =
        (bcActiveWaPayload.tenantName || '') + ' · ' + (bcActiveWaPayload.roomLabel || '') + ' · ' + (bcActiveWaPayload.phone || '');
      document.getElementById('bc_wa_meta').textContent =
        (bcActiveWaPayload.invoice || '') + ' · Tempo ' + (bcActiveWaPayload.dueDate || '');
      document.getElementById('bc_wa_amount').textContent = bcActiveWaPayload.amount || '';

      bcSwitchWaTemplate(bcActiveWaPayload.defaultMode || 'gentle');
      sheet.classList.remove('hidden');
      document.getElementById('bc_wa_copy_lbl').textContent = 'Salin';
    }

    function bcCloseWaReminder() {
      var sheet = document.getElementById('bc_wa_sheet');
      if (sheet) sheet.classList.add('hidden');
    }

    function bcSwitchWaTemplate(mode) {
      bcActiveWaMode = mode;
      var tabs = document.querySelectorAll('.bc-wa-tab');
      tabs.forEach(function (tab) {
        var isActive = tab.getAttribute('data-wa-tab') === mode;
        tab.className = 'bc-wa-tab h-9 rounded-xl text-xs font-bold transition-all cursor-pointer whitespace-nowrap ' +
          (isActive ? 'bg-white text-[#0B2149] shadow-sm' : 'text-slate-500 hover:text-[#0B2149]');
      });
      bcResetWaTemplate();
    }

    function bcResetWaTemplate() {
      if (!bcActiveWaPayload || !bcActiveWaPayload.templates) return;
      var draftEl = document.getElementById('bc_wa_draft');
      if (draftEl) {
        draftEl.value = bcActiveWaPayload.templates[bcActiveWaMode] || '';
      }
      bcSyncWaLink();
    }

    function bcSyncWaLink() {
      if (!bcActiveWaPayload) return;
      var draftEl = document.getElementById('bc_wa_draft');
      var sendLink = document.getElementById('bc_wa_send_link');
      if (draftEl && sendLink && bcActiveWaPayload.waBaseUrl && bcActiveWaPayload.waBaseUrl !== '#') {
        sendLink.href = bcActiveWaPayload.waBaseUrl + '?text=' + encodeURIComponent(draftEl.value || '');
      }
    }

    function bcCopyWaDraft() {
      var draftEl = document.getElementById('bc_wa_draft');
      var lbl = document.getElementById('bc_wa_copy_lbl');
      if (!draftEl) return;
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(draftEl.value || '').then(function () {
          if (lbl) lbl.textContent = 'Tersalin';
        });
      } else {
        draftEl.select();
        document.execCommand('copy');
        if (lbl) lbl.textContent = 'Tersalin';
      }
    }
  </script>
<?= $this->endSection() ?>
