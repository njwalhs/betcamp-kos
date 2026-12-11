<?php
$pageTitle   = 'Keluhan & Izin Tamu';
$headerTitle = 'Operasional Kos';
$headerSub   = count($reports) . ' Keluhan · ' . count($permits) . ' Izin Tamu';
?>
<?= $this->extend('layouts/app_shell') ?>

<?= $this->section('content') ?>
  <!-- Segmented Toggle -->
  <div class="bg-slate-200/80 p-1 rounded-2xl grid grid-cols-2 gap-1">
    <a href="/pengelola/keluhan?tab=complaints"
       class="py-2.5 rounded-xl text-center text-xs font-bold transition-all <?= $tab === 'complaints' ? 'bg-white text-[#0B2149] shadow-sm' : 'text-slate-600' ?>">
      Keluhan &amp; Kerusakan
    </a>
    <a href="/pengelola/keluhan?tab=permits"
       class="py-2.5 rounded-xl text-center text-xs font-bold transition-all <?= $tab === 'permits' ? 'bg-white text-[#0B2149] shadow-sm' : 'text-slate-600' ?>">
      Izin Tamu Menginap
    </a>
  </div>

  <?php if ($tab === 'complaints'): ?>
    <?php if (empty($reports)): ?>
      <div class="bg-white rounded-3xl border border-slate-200/80 p-8 text-center text-xs text-slate-500 shadow-sm">
        Belum ada laporan atau keluhan dari penghuni.
      </div>
    <?php else: ?>
      <div class="space-y-3.5">
        <?php foreach ($reports as $rep):
            $t      = $tenantsMap[(int) $rep['tenant_id']] ?? null;
            $photos = decode_json_list($rep['photos_json'] ?? '[]');
        ?>
          <div class="bg-white rounded-3xl border border-slate-200/80 p-5 space-y-3 shadow-sm flex flex-col justify-between">
            <div class="space-y-3">
              <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                  <span class="text-[11px] font-mono text-slate-400"><?= esc($rep['ticket_number']) ?> · <?= esc($rep['location_label']) ?></span>
                  <h3 class="font-display font-bold text-sm text-[#0B2149] mt-0.5"><?= esc($rep['title']) ?></h3>
                  <p class="text-[11px] text-slate-500">Pelapor: <?= esc($t['full_name'] ?? '-') ?></p>
                </div>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border shrink-0 <?= $rep['status'] === 'resolved' ? 'bg-emerald-50 text-emerald-700 border-emerald-200/80' : ($rep['status'] === 'in_progress' ? 'bg-amber-50 text-amber-800 border-amber-200/80' : 'bg-slate-100 text-slate-700 border-slate-200') ?>">
                  <?= $rep['status'] === 'resolved' ? 'Selesai' : ($rep['status'] === 'in_progress' ? 'Diproses' : 'Menunggu') ?>
                </span>
              </div>

              <p class="text-xs text-slate-600 leading-relaxed bg-slate-50 rounded-2xl p-3"><?= esc($rep['description']) ?></p>

              <?php if (! empty($photos)): ?>
                <div class="flex gap-2 overflow-x-auto">
                  <?php foreach ($photos as $ph): ?>
                    <a href="/<?= esc($ph) ?>" target="_blank" class="shrink-0">
                      <img src="/<?= esc($ph) ?>" alt="Foto" class="w-16 h-16 rounded-xl object-cover border border-slate-200" />
                    </a>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </div>

            <form action="/pengelola/keluhan/<?= (int) $rep['id'] ?>/status" method="post" class="pt-3 border-t border-slate-100 space-y-2.5">
              <?= csrf_field() ?>
              <div class="grid grid-cols-2 gap-2">
                <select name="status" class="h-10 px-3 rounded-xl bg-slate-100 text-xs font-bold text-[#0B2149] outline-none">
                  <option value="pending" <?= $rep['status'] === 'pending' ? 'selected' : '' ?>>Menunggu</option>
                  <option value="in_progress" <?= $rep['status'] === 'in_progress' ? 'selected' : '' ?>>Diproses / Ditindaklanjuti</option>
                  <option value="resolved" <?= $rep['status'] === 'resolved' ? 'selected' : '' ?>>Selesai Ditangani</option>
                </select>
                <input type="text" name="visit_schedule" value="<?= esc($rep['visit_schedule'] ?? '') ?>" placeholder="Jadwal / Tindak Lanjut (cth: Besok 09:00)"
                       class="h-10 px-3 rounded-xl bg-slate-100 text-xs text-[#0B2149] outline-none" />
              </div>
              <input type="text" name="admin_note" value="<?= esc($rep['admin_note'] ?? '') ?>" placeholder="Catatan tindak lanjut / teguran untuk penghuni"
                     class="w-full h-10 px-3 rounded-xl bg-slate-100 text-xs text-[#0B2149] outline-none" />
              <button type="submit" class="w-full h-10 rounded-full bg-[#0B2149] hover:bg-[#132f63] text-white font-bold text-xs cursor-pointer transition">
                Perbarui Status Laporan
              </button>
            </form>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

  <?php else: ?>
    <!-- Guest Permits Approval Tab -->
    <?php if (empty($permits)): ?>
      <div class="bg-white rounded-3xl border border-slate-200/80 p-8 text-center text-xs text-slate-500 shadow-sm">
        Belum ada pengajuan izin tamu menginap.
      </div>
    <?php else: ?>
      <div class="space-y-3">
        <?php foreach ($permits as $pm):
            $t = $tenantsMap[(int) $pm['tenant_id']] ?? null;
        ?>
          <div class="bg-white rounded-3xl border border-slate-200/80 p-5 space-y-2.5 shadow-sm">
            <div class="flex items-start justify-between gap-2">
              <div>
                <h3 class="font-display font-bold text-sm text-[#0B2149]"><?= esc($pm['guest_name']) ?></h3>
                <p class="text-[11px] text-slate-500">
                  Tamu <?= esc($t['full_name'] ?? 'Penghuni') ?> (<?= esc($pm['room_number']) ?>) · <?= esc($pm['relationship']) ?>
                </p>
              </div>
              <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border shrink-0 <?= $pm['status'] === 'approved' ? 'bg-emerald-50 text-emerald-700 border-emerald-200/80' : ($pm['status'] === 'rejected' ? 'bg-rose-50 text-rose-700 border-rose-200/80' : ($pm['status'] === 'cancelled' ? 'bg-slate-100 text-slate-500 border-slate-200' : 'bg-amber-50 text-amber-800 border-amber-200/80')) ?>">
                <?= $pm['status'] === 'approved' ? 'Disetujui' : ($pm['status'] === 'rejected' ? 'Ditolak' : ($pm['status'] === 'cancelled' ? 'Dibatalkan' : 'Menunggu')) ?>
              </span>
            </div>

            <div class="bg-slate-50 rounded-2xl p-3 text-xs space-y-1">
              <p class="font-semibold text-[#0B2149]">
                <?= esc(tgl_id($pm['check_in_date'])) ?> — <?= esc(tgl_id($pm['check_out_date'])) ?> (<?= (int) $pm['nights_count'] ?> malam)
              </p>
              <p class="text-slate-600"><?= esc($pm['purpose']) ?></p>
            </div>

            <?php if (! empty($pm['id_photo_path'])): ?>
              <a href="/<?= esc($pm['id_photo_path']) ?>" target="_blank" class="inline-block text-xs font-bold text-[#0B2149] underline">
                Lihat Foto KTP Tamu
              </a>
            <?php endif; ?>

            <?php if ($pm['status'] === 'pending'): ?>
              <div class="grid grid-cols-2 gap-2 pt-2">
                <form action="/pengelola/izin-tamu/<?= (int) $pm['id'] ?>/review" method="post">
                  <?= csrf_field() ?>
                  <input type="hidden" name="decision" value="approved" />
                  <button type="submit" class="w-full h-10 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs cursor-pointer">
                    Setujui Tamu
                  </button>
                </form>
                <form action="/pengelola/izin-tamu/<?= (int) $pm['id'] ?>/review" method="post">
                  <?= csrf_field() ?>
                  <input type="hidden" name="decision" value="rejected" />
                  <button type="submit" class="w-full h-10 rounded-full bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs cursor-pointer">
                    Tolak
                  </button>
                </form>
              </div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>
<?= $this->endSection() ?>
