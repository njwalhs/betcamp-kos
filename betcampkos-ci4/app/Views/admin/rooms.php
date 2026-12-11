<?php
$pageTitle   = 'Kelola Kamar & Penghuni';
$headerTitle = 'Kamar & Penghuni';
$headerSub   = count($rooms) . ' Kamar · ' . count($tenants) . ' Penghuni';
?>
<?= $this->extend('layouts/app_shell') ?>

<?= $this->section('content') ?>
  <!-- Segmented Tab Switch (matching React white active pill) -->
  <div class="bg-slate-200/80 p-1 rounded-2xl grid grid-cols-2 gap-1">
    <a href="/pengelola/kamar?tab=rooms<?= $searchQuery ? '&q=' . urlencode($searchQuery) : '' ?>"
       class="py-2.5 rounded-xl text-center text-xs font-bold transition-all <?= $tab === 'rooms' ? 'bg-white text-[#0B2149] shadow-sm' : 'text-slate-600' ?>">
      Daftar Kamar
    </a>
    <a href="/pengelola/kamar?tab=tenants<?= $searchQuery ? '&q=' . urlencode($searchQuery) : '' ?>"
       class="py-2.5 rounded-xl text-center text-xs font-bold transition-all <?= $tab === 'tenants' ? 'bg-white text-[#0B2149] shadow-sm' : 'text-slate-600' ?>">
      Daftar Penghuni
    </a>
  </div>

  <!-- Search -->
  <form method="get" action="/pengelola/kamar" class="relative">
    <input type="hidden" name="tab" value="<?= esc($tab) ?>" />
    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-4 top-1/2 -translate-y-1/2"></i>
    <input type="text" name="q" value="<?= esc($searchQuery ?? '') ?>"
           placeholder="<?= $tab === 'rooms' ? 'Cari nomor kamar, lantai, atau nama penghuni...' : 'Cari nama penghuni, no. HP, atau kamar...' ?>"
           class="w-full h-11 pl-11 pr-4 rounded-2xl bg-white border border-slate-200 text-sm text-[#0B2149] outline-none focus:border-[#0B2149]" />
  </form>

  <?php if ($tab === 'rooms'): ?>
    <div class="flex items-center justify-between text-xs">
      <span class="font-bold text-[#0B2149]">Daftar Unit (<?= count($rooms) ?> Kamar)</span>
      <span class="text-slate-400">Ketuk kartu untuk kelola</span>
    </div>

    <?php if (empty($rooms)): ?>
      <div class="bg-white rounded-3xl border border-slate-200/80 p-8 text-center space-y-2 shadow-sm">
        <i data-lucide="bed-double" class="w-10 h-10 text-slate-300 mx-auto"></i>
        <p class="font-display font-bold text-sm text-[#0B2149]">Tidak ada kamar ditemukan</p>
        <p class="text-xs text-slate-500">Coba kata kunci lain atau tambahkan kamar baru.</p>
      </div>
    <?php else: ?>
      <div class="space-y-3 pb-16">
        <?php foreach ($rooms as $room):
            $isAvail = $room['status'] === 'available';
            $tenancy = ! empty($room['current_tenancy_id']) ? ($tenancies[(int) $room['current_tenancy_id']] ?? null) : null;
            $tenant  = $tenancy ? ($tenantsMap[(int) $tenancy['tenant_id']] ?? null) : null;
            $cover   = room_cover($room['photos_json'] ?? null);
            $remInfo = $tenancy ? diff_months_rem($tenancy['end_date']) : null;
        ?>
          <div class="bg-white rounded-3xl p-4 border border-slate-200/80 shadow-sm space-y-3 hover:border-[#0B2149]/35 transition">
            <div class="flex items-start justify-between gap-2">
              <div class="flex items-center gap-3 min-w-0">
                <div class="w-12 h-12 rounded-2xl bg-slate-100 overflow-hidden shrink-0">
                  <?php if ($cover): ?>
                    <img src="/<?= esc($cover) ?>" alt="<?= esc($room['room_number']) ?>" class="w-full h-full object-cover" />
                  <?php else: ?>
                    <div class="w-full h-full bg-[#0B2149] text-[#F6C344] flex items-center justify-center">
                      <i data-lucide="bed-double" class="w-5 h-5"></i>
                    </div>
                  <?php endif; ?>
                </div>
                <div class="min-w-0">
                  <h3 class="font-display font-bold text-sm text-[#0B2149] truncate"><?= esc($room['room_number']) ?></h3>
                  <p class="text-xs text-slate-500 truncate"><?= esc($room['floor']) ?></p>
                </div>
              </div>

              <div class="flex flex-wrap items-center justify-end gap-1.5 shrink-0">
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border <?= $isAvail ? 'bg-amber-50 text-amber-800 border-amber-200/80' : 'bg-slate-100 text-slate-700 border-slate-200' ?>">
                  <?= $isAvail ? 'Kosong' : 'Terisi' ?>
                </span>
                <?php if (! $isAvail && $remInfo): ?>
                  <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border <?= $remInfo['isUrgent'] ? 'bg-amber-50 text-amber-800 border-amber-200/80' : 'bg-indigo-50 text-indigo-700 border-indigo-200/80' ?>">
                    <?= esc($remInfo['label']) ?>
                  </span>
                <?php elseif ($isAvail && (int) $room['is_public'] === 1): ?>
                  <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border bg-indigo-50 text-indigo-700 border-indigo-200/80">
                    Katalog
                  </span>
                <?php endif; ?>
              </div>
            </div>

            <div class="flex items-center justify-between gap-2 text-xs">
              <span class="font-medium text-slate-600 truncate">
                <?= $tenant ? esc($tenant['full_name']) : 'Belum ada penghuni' ?>
              </span>
              <span class="font-extrabold text-[#0B2149] tabular-nums shrink-0">
                <?= rupiah($room['monthly_rate']) ?>
                <span class="font-normal text-slate-400">/ bln</span>
              </span>
            </div>

            <?php if (! empty($room['facilities'])): ?>
              <div class="bg-slate-50 rounded-2xl p-3 text-xs text-slate-600 line-clamp-2 leading-relaxed">
                <?= esc($room['facilities']) ?>
              </div>
            <?php endif; ?>

            <div class="flex items-center justify-between gap-2 pt-1 text-xs">
              <span class="<?= $tenancy ? 'text-slate-600' : 'text-amber-700 font-semibold' ?>">
                <?= $tenancy ? ('Berakhir ' . esc(tgl_id($tenancy['end_date']))) : 'Siap huni' ?>
              </span>
              <div class="flex items-center gap-2">
                <?php if ($tenancy): ?>
                  <a href="/pengelola/sewa/<?= (int) $tenancy['id'] ?>"
                     class="px-3 py-1.5 rounded-xl bg-[#FDF3D7] hover:bg-[#fae7b5] text-[#0B2149] text-xs font-bold">
                    Durasi Sewa
                  </a>
                <?php endif; ?>
                <a href="/pengelola/kamar/<?= (int) $room['id'] ?>"
                   class="px-3 py-1.5 rounded-xl bg-[#0B2149] text-white text-xs font-bold inline-flex items-center gap-1">
                  <span><?= $isAvail ? 'Tempatkan' : 'Detail' ?></span>
                  <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
                </a>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <!-- Floating Gold Action Pill inside Android frame -->
    <div class="fixed bottom-[84px] left-1/2 -translate-x-1/2 w-full max-w-[430px] px-4 pointer-events-none flex justify-end z-30">
      <a href="/pengelola/kamar/tambah"
         class="pointer-events-auto h-12 px-5 rounded-full bg-[#F6C344] hover:bg-[#e5b334] text-[#0B2149] text-xs font-extrabold shadow-lg flex items-center gap-2">
        <i data-lucide="plus" class="w-4 h-4"></i>
        <span>Tambah Kamar</span>
      </a>
    </div>

  <?php else: ?>
    <div class="flex items-center justify-between text-xs">
      <span class="font-bold text-[#0B2149]">Daftar Aktif (<?= count($tenants) ?> Anak Kos)</span>
      <span class="text-slate-400">Terupdate Hari Ini</span>
    </div>

    <?php if (empty($tenants)): ?>
      <div class="bg-white rounded-3xl border border-slate-200/80 p-8 text-center space-y-2 shadow-sm">
        <i data-lucide="users" class="w-10 h-10 text-slate-300 mx-auto"></i>
        <p class="font-display font-bold text-sm text-[#0B2149]">Penghuni tidak ditemukan</p>
        <p class="text-xs text-slate-500">
          <?= $searchQuery ? 'Tidak ada hasil yang cocok untuk "' . esc($searchQuery) . '".' : 'Belum ada data penghuni terdaftar.' ?>
        </p>
        <?php if ($searchQuery): ?>
          <a href="/pengelola/kamar?tab=tenants" class="inline-block mt-2 px-4 py-2 rounded-full bg-[#0B2149] text-white text-xs font-bold">
            Reset Pencarian
          </a>
        <?php endif; ?>
      </div>
    <?php else: ?>
      <div class="space-y-3 pb-16">
        <?php foreach ($tenants as $t):
            $rm      = ! empty($t['current_room_id']) ? ($roomsMap[(int) $t['current_room_id']] ?? null) : null;
            $tenancy = ! empty($t['current_tenancy_id']) ? ($tenancies[(int) $t['current_tenancy_id']] ?? null) : null;
            $rem     = $tenancy ? diff_months_rem($tenancy['end_date']) : null;
        ?>
          <div class="bg-white rounded-3xl p-4 border border-slate-200/80 shadow-sm space-y-3 hover:border-[#0B2149]/35 transition">
            <div class="flex items-start justify-between gap-2">
              <div class="flex items-center gap-3 min-w-0">
                <div class="w-12 h-12 rounded-full bg-[#0B2149] text-[#F6C344] font-bold text-sm flex items-center justify-center shrink-0">
                  <?= esc(initials($t['full_name'])) ?>
                </div>
                <div class="min-w-0">
                  <p class="font-display font-bold text-sm text-[#0B2149] flex items-center gap-1 truncate">
                    <span class="truncate"><?= esc($t['full_name']) ?></span>
                    <i data-lucide="badge-check" class="w-4 h-4 text-[#F6C344] shrink-0"></i>
                  </p>
                  <p class="text-xs text-slate-500 mt-0.5 truncate">
                    <?= $rm ? esc($rm['room_number']) : 'Belum menempati kamar' ?>
                    <?= $rm ? (' · ' . esc($rm['floor'])) : '' ?>
                  </p>
                </div>
              </div>
              <?php if ($rem): ?>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border shrink-0 <?= $rem['isUrgent'] ? 'bg-amber-50 text-amber-800 border-amber-200/80' : 'bg-slate-100 text-slate-700 border-slate-200' ?>">
                  <?= esc($rem['label']) ?>
                </span>
              <?php endif; ?>
            </div>

            <div class="bg-slate-50 rounded-2xl px-3.5 py-2.5 flex items-center justify-between gap-2 text-xs">
              <span class="font-semibold text-[#0B2149] flex items-center gap-2 truncate">
                <i data-lucide="phone" class="w-3.5 h-3.5 text-emerald-600 shrink-0"></i>
                <span><?= esc($t['phone']) ?></span>
              </span>
              <?php if ($tenancy): ?>
                <span class="text-slate-500 shrink-0">
                  Berakhir <?= esc(tgl_id($tenancy['end_date'])) ?>
                </span>
              <?php endif; ?>
            </div>

            <div class="flex items-center justify-between gap-2 pt-1">
              <a href="/pengelola/penghuni/<?= (int) $t['id'] ?>/edit"
                 class="px-3.5 py-2 rounded-xl bg-[#FDF8E8] hover:bg-[#fae9b8] text-[#0B2149] text-xs font-bold inline-flex items-center gap-1.5">
                <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                <span>Edit Profil</span>
              </a>
              <?php if ($tenancy): ?>
                <a href="/pengelola/sewa/<?= (int) $tenancy['id'] ?>"
                   class="px-3.5 py-2 rounded-xl bg-[#0B2149] text-white text-xs font-bold inline-flex items-center gap-1.5">
                  <i data-lucide="calendar" class="w-3.5 h-3.5 text-[#F6C344]"></i>
                  <span>Kelola Sewa</span>
                </a>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <div class="fixed bottom-[84px] left-1/2 -translate-x-1/2 w-full max-w-[430px] px-4 pointer-events-none flex justify-end z-30">
      <a href="/pengelola/penghuni/tambah"
         class="pointer-events-auto h-12 px-5 rounded-full bg-[#F6C344] hover:bg-[#e5b334] text-[#0B2149] text-xs font-extrabold shadow-lg flex items-center gap-2">
        <i data-lucide="user-plus" class="w-4 h-4"></i>
        <span>Tambah Penghuni</span>
      </a>
    </div>
  <?php endif; ?>
<?= $this->endSection() ?>
