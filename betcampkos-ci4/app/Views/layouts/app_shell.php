<?= $this->extend('layouts/base') ?>

<?= $this->section('body') ?>
<?php
$role         = session()->get('role');
$isAdmin      = $role === 'admin';
$activeTab    = $activeTab ?? 'home';
$headerTitle  = $headerTitle ?? ($settings['kost_name'] ?? 'Betcamp Kost');
$headerSub    = $headerSub ?? ($isAdmin ? 'Portal Pengelola' : 'Portal Penghuni');
$headerKicker = $headerKicker ?? null;
$backUrl      = $backUrl ?? null;
ob_start();
echo $this->renderSection('sticky_bar');
$stickyBarHtml = trim((string) ob_get_clean());
$hasSticky     = $stickyBarHtml !== '';
$displayName  = (string) (session()->get('displayName') ?: ($isAdmin ? 'Bik Alvaro' : 'Penghuni'));
$initialsText = function_exists('initials') ? initials($displayName) : 'BK';

$notifUnreadCount = 0;
$navBadges        = ['bills' => 0, 'reports' => 0, 'more' => 0];
try {
    $notifSummary     = (new \App\Libraries\NotificationService())->getSummaryForCurrentUser();
    $notifUnreadCount = (int) ($notifSummary['unreadCount'] ?? 0);
    $navBadges        = $notifSummary['navBadges'] ?? $navBadges;
} catch (\Throwable $e) {
    // keep defaults if notification service fails
}

$tabs = $isAdmin
    ? [
        ['key' => 'home',    'label' => 'Beranda', 'icon' => 'home',           'href' => '/pengelola',         'badge' => 0],
        ['key' => 'rooms',   'label' => 'Kamar',   'icon' => 'building-2',     'href' => '/pengelola/kamar',   'badge' => 0],
        ['key' => 'bills',   'label' => 'Tagihan', 'icon' => 'receipt',        'href' => '/pengelola/tagihan', 'badge' => (int) ($navBadges['bills'] ?? 0)],
        ['key' => 'reports', 'label' => 'Keluhan', 'icon' => 'alert-triangle', 'href' => '/pengelola/keluhan', 'badge' => (int) ($navBadges['reports'] ?? 0)],
        ['key' => 'more',    'label' => 'Lainnya', 'icon' => 'more-horizontal','href' => '/pengelola/lainnya', 'badge' => 0],
    ]
    : [
        ['key' => 'home',    'label' => 'Beranda', 'icon' => 'home',           'href' => '/penghuni',          'badge' => 0],
        ['key' => 'bills',   'label' => 'Tagihan', 'icon' => 'receipt',        'href' => '/penghuni/tagihan',  'badge' => (int) ($navBadges['bills'] ?? 0)],
        ['key' => 'reports', 'label' => 'Lapor',   'icon' => 'wrench',         'href' => '/penghuni/lapor',    'badge' => (int) ($navBadges['reports'] ?? 0)],
        ['key' => 'catalog', 'label' => 'Katalog', 'icon' => 'store',          'href' => '/penghuni/katalog',  'badge' => 0],
        ['key' => 'more',    'label' => 'Lainnya', 'icon' => 'more-horizontal','href' => '/penghuni/lainnya',  'badge' => (int) ($navBadges['more'] ?? 0)],
    ];

$notifHref   = $isAdmin ? '/pengelola/notifikasi' : '/penghuni/notifikasi';
$profileHref = $isAdmin ? '/pengelola/profil' : '/penghuni/profil';
?>

<?php if ($backUrl): ?>
  <!-- Android SubPage Layout -->
  <div class="min-h-[100dvh] bg-[#F4F6FA] flex flex-col">
    <header class="sticky top-0 z-30 bg-white/95 backdrop-blur-md border-b border-slate-200/80 px-4 py-3 flex items-center justify-between gap-3 no-print">
      <div class="flex items-center gap-3 min-w-0">
        <a href="<?= esc($backUrl) ?>" aria-label="Kembali"
           class="w-10 h-10 min-w-[40px] rounded-xl bg-slate-100 hover:bg-slate-200 text-[#0B2149] flex items-center justify-center transition-colors shrink-0">
          <i data-lucide="arrow-left" class="w-5 h-5"></i>
        </a>
        <div class="min-w-0">
          <?php if ($headerKicker || $headerSub): ?>
            <p class="text-[10px] font-bold tracking-wider uppercase text-slate-400 truncate">
              <?= esc($headerKicker ?: $headerSub) ?>
            </p>
          <?php endif; ?>
          <h1 id="subpage-title" class="text-base font-bold text-[#0B2149] truncate"><?= esc($headerTitle) ?></h1>
        </div>
      </div>
      <div class="shrink-0">
        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold <?= $isAdmin ? 'bg-[#FDF3D7] text-[#0B2149]' : 'bg-slate-100 text-[#0B2149]' ?>">
          <?= $isAdmin ? 'Pengelola' : 'Penghuni' ?>
        </span>
      </div>
    </header>

    <main class="flex-1 px-4 py-4 <?= $hasSticky ? 'pb-28' : 'pb-10' ?> space-y-4">
      <?= $this->renderSection('content') ?>
    </main>

    <?php if ($hasSticky): ?>
      <div class="no-print fixed left-1/2 -translate-x-1/2 bottom-0 w-full max-w-[430px] z-30 bg-white/95 backdrop-blur-md border-t border-slate-200/90 px-4 py-3">
        <?= $stickyBarHtml ?>
      </div>
    <?php endif; ?>
  </div>

<?php else: ?>
  <!-- Android Main App Layout (Top App Bar + Content + Fixed 5-Tab Bottom Bar) -->
  <div class="min-h-[100dvh] bg-[#F4F6FA] flex flex-col">
    <!-- White Mobile App Bar -->
    <header class="sticky top-0 z-30 bg-white/95 backdrop-blur-md border-b border-slate-200/80 px-4 h-14 flex items-center justify-between gap-3 no-print">
      <div class="flex items-center gap-3 min-w-0">
        <div class="w-9 h-9 rounded-xl bg-[#F6C344] text-[#0B2149] flex items-center justify-center shrink-0">
          <i data-lucide="home" class="w-4 h-4"></i>
        </div>
        <div class="min-w-0">
          <p class="text-[10px] font-bold tracking-wider uppercase text-slate-400">
            <?= esc(strtoupper($settings['kost_name'] ?? 'BETCAMP KOST')) ?>
          </p>
          <h1 class="text-sm font-bold text-[#0B2149] truncate"><?= esc($headerTitle) ?></h1>
        </div>
      </div>

      <div class="flex items-center gap-2 shrink-0">
        <a href="<?= esc($notifHref) ?>" aria-label="Notifikasi"
           class="relative w-10 h-10 rounded-xl bg-slate-100 hover:bg-slate-200 text-[#0B2149] flex items-center justify-center transition-colors">
          <i data-lucide="bell" class="w-4 h-4"></i>
          <?php if ($notifUnreadCount > 0): ?>
            <span class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-rose-500 text-white text-[10px] font-bold flex items-center justify-center tabular-nums shadow-sm ring-2 ring-white">
              <?= $notifUnreadCount > 99 ? '99+' : $notifUnreadCount ?>
            </span>
          <?php endif; ?>
        </a>
        <a href="<?= esc($profileHref) ?>" aria-label="Profil"
           class="w-10 h-10 rounded-full bg-[#0B2149] text-[#F6C344] text-xs font-bold flex items-center justify-center">
          <?= esc($initialsText) ?>
        </a>
      </div>
    </header>

    <main class="flex-1 px-4 pt-4 <?= $hasSticky ? 'pb-36' : 'pb-24' ?> space-y-4">
      <?= $this->renderSection('content') ?>
    </main>

    <?php if ($hasSticky): ?>
      <div class="no-print fixed left-1/2 -translate-x-1/2 bottom-[68px] w-full max-w-[430px] z-30 bg-white/95 backdrop-blur-md border-t border-slate-200/90 px-4 py-3">
        <?= $stickyBarHtml ?>
      </div>
    <?php endif; ?>

    <!-- Fixed 5-Tab Android Bottom Navigation Bar (Always visible even on laptop) -->
    <nav aria-label="Navigasi Utama"
         class="fixed bottom-0 left-1/2 -translate-x-1/2 w-full max-w-[430px] z-40 bg-white/95 backdrop-blur-md border-t border-slate-200 pb-safe no-print">
      <div class="grid grid-cols-5 h-[68px] items-center">
        <?php foreach ($tabs as $item):
            $isActive = $activeTab === $item['key'];
            $badge    = (int) ($item['badge'] ?? 0);
        ?>
          <a href="<?= esc($item['href']) ?>"
             class="relative flex flex-col items-center justify-center min-h-[48px] px-1 group">
            <div class="relative">
              <i data-lucide="<?= esc($item['icon']) ?>"
                 class="w-5 h-5 transition-colors <?= $isActive ? 'text-[#0B2149]' : 'text-slate-400 group-hover:text-slate-600' ?>"></i>
              <?php if ($badge > 0): ?>
                <span class="absolute -top-1.5 -right-2.5 px-1.5 min-w-[16px] h-4 rounded-full bg-rose-500 text-white text-[9px] font-bold flex items-center justify-center tabular-nums ring-2 ring-white">
                  <?= $badge > 99 ? '99+' : $badge ?>
                </span>
              <?php endif; ?>
            </div>
            <span class="text-[10px] mt-1 font-semibold whitespace-nowrap <?= $isActive ? 'text-[#0B2149]' : 'text-slate-400' ?>">
              <?= esc($item['label']) ?>
            </span>
            <?php if ($isActive): ?>
              <span class="w-1.5 h-1.5 rounded-full bg-[#F6C344] mt-0.5"></span>
            <?php endif; ?>
          </a>
        <?php endforeach; ?>
      </div>
    </nav>
  </div>
<?php endif; ?>
<?= $this->endSection() ?>
