<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover" />
  <title><?= esc($pageTitle ?? 'Betcamp Kost') ?> — Betcamp Kost</title>
  <meta name="theme-color" content="#0B2149" />
  <meta name="apple-mobile-web-app-capable" content="yes" />
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent" />
  <meta name="mobile-web-app-capable" content="yes" />
  <link rel="manifest" href="/manifest.json" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet" />
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            navy: {
              950: '#071631',
              900: '#0B2149',
              800: '#132f63',
              700: '#1B428A',
            },
            gold: {
              50: '#FDF8E8',
              100: '#FDF3D7',
              300: '#FCD34D',
              400: '#F6C344',
              500: '#E0A81E',
            }
          },
          fontFamily: {
            display: ['"Plus Jakarta Sans"', 'sans-serif'],
            sans: ['"DM Sans"', 'system-ui', 'sans-serif'],
            mono: ['"JetBrains Mono"', 'monospace'],
          }
        }
      }
    }
  </script>
  <script src="https://unpkg.com/lucide@latest"></script>
  <style>
    html, body {
      font-family: 'DM Sans', system-ui, -apple-system, sans-serif;
      background-color: #E2E8F0;
      color: #0F172A;
      overscroll-behavior-y: contain;
      -webkit-tap-highlight-color: transparent;
    }
    .android-shell {
      width: 100%;
      max-width: 430px;
      margin: 0 auto;
      min-height: 100dvh;
      background-color: #F4F6FA;
      position: relative;
      box-shadow: 0 20px 50px rgba(11, 33, 73, 0.16);
    }
    .font-display { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; }
    .tabular-nums { font-variant-numeric: tabular-nums; }
    .pb-safe { padding-bottom: env(safe-area-inset-bottom, 0px); }
    @media (max-width: 440px) {
      html, body { background-color: #F4F6FA; }
      .android-shell { box-shadow: none; }
    }
    @media print {
      html, body { background: #fff !important; }
      .android-shell { max-width: 100% !important; box-shadow: none !important; background: #fff !important; }
      .no-print { display: none !important; }
    }
  </style>
</head>
<body class="antialiased selection:bg-gold-300 selection:text-navy-900 min-h-screen">
  <?php if (session()->getFlashdata('success')): ?>
    <div id="flash-toast" class="no-print fixed top-16 left-1/2 -translate-x-1/2 z-50 w-[92%] max-w-[398px] rounded-2xl bg-[#0B2149] text-white border border-[#F6C344]/40 px-4 py-3 shadow-lg flex items-center gap-2.5 text-xs font-medium">
      <i data-lucide="check-circle-2" class="w-4 h-4 text-[#F6C344] shrink-0"></i>
      <span class="flex-1 leading-snug"><?= esc(session()->getFlashdata('success')) ?></span>
      <button type="button" onclick="this.parentElement.remove()" class="opacity-80 hover:opacity-100">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>
  <?php endif; ?>

  <?php if (session()->getFlashdata('error')): ?>
    <div id="flash-toast" class="no-print fixed top-16 left-1/2 -translate-x-1/2 z-50 w-[92%] max-w-[398px] rounded-2xl bg-rose-700 text-white border border-rose-400/40 px-4 py-3 shadow-lg flex items-center gap-2.5 text-xs font-medium">
      <i data-lucide="alert-triangle" class="w-4 h-4 text-rose-200 shrink-0"></i>
      <span class="flex-1 leading-snug"><?= esc(session()->getFlashdata('error')) ?></span>
      <button type="button" onclick="this.parentElement.remove()" class="opacity-80 hover:opacity-100">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>
  <?php endif; ?>

  <div class="android-shell">
    <?= $this->renderSection('body') ?>
  </div>

  <script>
    if (window.lucide) {
      window.lucide.createIcons();
    }
    setTimeout(function () {
      const toast = document.getElementById('flash-toast');
      if (toast) {
        toast.style.transition = 'opacity 300ms ease';
        toast.style.opacity = '0';
        setTimeout(() => toast.remove(), 320);
      }
    }, 5000);
  </script>
  <?= $this->renderSection('scripts') ?>
</body>
</html>
