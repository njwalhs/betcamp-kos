<?= $this->extend('layouts/app_shell') ?>

<?= $this->section('content') ?>
<?php
$notifBaseUrl = $isAdmin ? '/pengelola/notifikasi' : '/penghuni/notifikasi';
?>

  <!-- Ringkasan Status Notifikasi -->
  <section class="bg-[#0B2149] text-white rounded-3xl p-4 shadow-sm">
    <div class="flex items-start justify-between gap-3">
      <div class="flex items-center gap-3 min-w-0">
        <div class="w-11 h-11 rounded-2xl bg-[#F6C344] text-[#0B2149] flex items-center justify-center shrink-0">
          <i data-lucide="bell" class="w-5 h-5"></i>
        </div>
        <div class="min-w-0">
          <p class="text-[11px] font-bold uppercase tracking-wider text-[#F6C344]">Pusat Notifikasi</p>
          <h2 class="text-base font-bold truncate">
            <?= $unreadCount > 0 ? $unreadCount . ' Belum Dibaca' : 'Semua Sudah Dibaca' ?>
          </h2>
          <p class="text-[11px] text-slate-300">
            Total <?= (int) $totalCount ?> notifikasi aktif untuk Anda
          </p>
        </div>
      </div>

      <?php if ($unreadCount > 0): ?>
        <form method="post" action="/notifikasi/baca-semua" class="shrink-0">
          <?= csrf_field() ?>
          <button type="submit"
                  class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-[#F6C344] hover:bg-amber-300 text-[#0B2149] text-[11px] font-bold transition-colors cursor-pointer">
            <i data-lucide="check-check" class="w-3.5 h-3.5"></i>
            Tandai Semua
          </button>
        </form>
      <?php endif; ?>
    </div>
  </section>

  <!-- Filter Semua / Belum Dibaca -->
  <div class="flex items-center gap-2">
    <a href="<?= esc($notifBaseUrl) ?>?filter=all"
       class="px-3.5 py-2 rounded-full text-xs font-bold border transition-colors <?= $filter === 'all' ? 'bg-[#0B2149] text-white border-[#0B2149]' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' ?>">
      Semua (<?= (int) $totalCount ?>)
    </a>
    <a href="<?= esc($notifBaseUrl) ?>?filter=unread"
       class="px-3.5 py-2 rounded-full text-xs font-bold border transition-colors <?= $filter === 'unread' ? 'bg-[#0B2149] text-white border-[#0B2149]' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' ?>">
      Belum Dibaca (<?= (int) $unreadCount ?>)
    </a>
  </div>

  <!-- Daftar Notifikasi -->
  <?php if (empty($notifications)): ?>
    <div class="bg-white rounded-3xl border border-slate-200 p-8 text-center">
      <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3">
        <i data-lucide="bell-off" class="w-5 h-5"></i>
      </div>
      <p class="text-sm font-bold text-[#0B2149]">
        <?= $filter === 'unread' ? 'Tidak ada notifikasi yang belum dibaca' : 'Belum ada notifikasi saat ini' ?>
      </p>
      <p class="text-xs text-slate-500 mt-1 leading-relaxed">
        <?= $isAdmin
            ? 'Bukti transfer baru, pengaduan penghuni, pengajuan izin tamu, dan tagihan jatuh tempo akan tampil di sini.'
            : 'Pengumuman dari pengelola, konfirmasi pembayaran, status pengaduan, dan izin tamu akan tampil di sini.' ?>
      </p>
    </div>
  <?php else: ?>
    <div class="space-y-3">
      <?php foreach ($notifications as $item):
          $isRead   = ! empty($item['is_read']);
          $openHref = '/notifikasi/baca?key=' . rawurlencode((string) $item['key']) . '&next=' . rawurlencode((string) $item['href']);
      ?>
        <article class="rounded-3xl border p-4 transition-all <?= $isRead ? 'bg-white border-slate-200/90 opacity-85' : 'bg-[#FFFBEB] border-[#F6C344] shadow-xs' ?>">
          <a href="<?= esc($openHref) ?>" class="flex items-start gap-3">
            <div class="w-10 h-10 rounded-2xl flex items-center justify-center shrink-0 mt-0.5 <?= $isRead ? 'bg-slate-100 text-slate-500' : 'bg-[#0B2149] text-[#F6C344]' ?>">
              <i data-lucide="<?= esc($item['icon']) ?>" class="w-4 h-4"></i>
            </div>
            <div class="flex-1 min-w-0">
              <div class="flex items-start justify-between gap-2">
                <h3 class="text-xs font-bold leading-snug <?= $isRead ? 'text-slate-700' : 'text-[#0B2149]' ?>">
                  <?= esc($item['title']) ?>
                </h3>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border whitespace-nowrap shrink-0 <?= esc($item['badge_class']) ?>">
                  <?= esc($item['badge_label']) ?>
                </span>
              </div>
              <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                <?= esc($item['message']) ?>
              </p>
              <div class="flex items-center justify-between gap-2 mt-2.5">
                <span class="text-[10px] text-slate-400">
                  <?= esc($item['time_label']) ?>
                </span>
                <?php if ($isRead): ?>
                  <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                    <i data-lucide="check" class="w-3 h-3"></i>
                    Sudah dibaca
                  </span>
                <?php else: ?>
                  <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-300">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-600"></span>
                    Belum dibaca
                  </span>
                <?php endif; ?>
              </div>
            </div>
          </a>

          <?php if (! $isRead): ?>
            <div class="mt-3 pt-2.5 border-t border-amber-200/70 flex items-center justify-between gap-2">
              <a href="<?= esc($openHref) ?>" class="text-[11px] font-bold text-[#0B2149] hover:underline">
                Buka Halaman Terkait &rarr;
              </a>
              <form method="post" action="/notifikasi/tandai">
                <?= csrf_field() ?>
                <input type="hidden" name="key" value="<?= esc($item['key']) ?>">
                <input type="hidden" name="filter" value="<?= esc($filter) ?>">
                <button type="submit"
                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl bg-white border border-amber-300 text-[11px] font-bold text-[#0B2149] hover:bg-amber-50 cursor-pointer">
                  <i data-lucide="check" class="w-3 h-3"></i>
                  Tandai sudah dibaca
                </button>
              </form>
            </div>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

<?= $this->endSection() ?>
