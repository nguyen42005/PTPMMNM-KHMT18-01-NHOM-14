<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="utf-8"/>
  <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
  <title><?= h($pageTitle ?? 'Tóm tắt dẫn nguồn') ?></title>
  <link href="https://fonts.googleapis.com" rel="preconnect"/>
  <link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect"/>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet"/>
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
  <script src="https://cdn.tailwindcss.com"></script>
  <script id="tailwind-config">
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            "error": "#ba1a1a",
            "error-container": "#ffdad6",
            "surface-container-lowest": "#ffffff",
            "surface": "#f9f9ff",
            "surface-bright": "#f9f9ff",
            "surface-variant": "#dce2f7",
            "secondary": "#006d30",
            "secondary-fixed": "#95f8a7",
            "on-secondary": "#ffffff",
            "on-secondary-container": "#007233",
            "tertiary": "#6b3700",
            "tertiary-container": "#8d4b00",
            "tertiary-fixed": "#ffdcc3",
            "tertiary-fixed-dim": "#ffb77d",
            "on-primary-container": "#cad3ff",
            "on-primary-fixed": "#001551",
            "on-surface": "#141b2b",
            "outline": "#747686",
            "on-surface-variant": "#434655",
            "primary-container": "#1d4ed8",
            "surface-container": "#e9edff",
            "surface-container-high": "#e1e8fd",
            "surface-container-highest": "#dce2f7",
            "outline-variant": "#c4c5d7",
            "primary": "#0037b0",
            "primary-fixed": "#dce1ff",
            "on-primary": "#ffffff",
            "surface-container-low": "#f1f3ff",
            "on-primary-fixed-variant": "#0039b5"
          },
          fontFamily: {
            "sans": ["Inter", "system-ui", "sans-serif"],
            "mono": ["JetBrains Mono", "monospace"]
          }
        }
      }
    };
  </script>
  <style>
    html, body { margin: 0; padding: 0; font-family: 'Inter', system-ui, sans-serif; }
    .seg-row.is-highlighted {
      background-color: #FEF08A;
      border-left-color: #D97706 !important;
    }
    .item-block.is-active {
      background-color: #f1f3ff;
    }
  </style>
</head>
<body class="bg-surface text-on-surface antialiased min-h-screen flex flex-col">
  <?php $currentPage = $_GET['page'] ?? 'home'; ?>
  <header class="fixed top-0 left-0 right-0 z-50 bg-surface-container-lowest border-b border-outline-variant">
    <div class="h-[52px] w-full px-4 lg:px-6 flex items-center justify-between">
      <div class="flex items-center gap-6">
        <a href="?page=home" class="flex items-center gap-2 text-on-surface no-underline">
          <span class="w-7 h-7 rounded bg-primary-container text-on-primary inline-flex items-center justify-center font-bold text-sm">T</span>
          <span class="font-semibold text-[14px] tracking-tight">Tóm tắt dẫn nguồn</span>
          <span class="font-mono text-[11px] text-outline bg-surface-container-low px-1.5 py-0.5 rounded border border-outline-variant">v1.4</span>
        </a>
        <div class="h-4 w-px bg-outline-variant hidden md:block"></div>
        <nav class="hidden md:flex items-center gap-4 h-[52px]" aria-label="Điều hướng chính">
          <a href="?page=home" class="h-[52px] inline-flex items-center px-1 text-[13px] font-medium <?= $currentPage === 'home' ? 'text-primary border-b-2 border-primary' : 'text-on-surface-variant hover:text-on-surface' ?>">Quản lý tài liệu</a>
          <a href="?page=summary" class="h-[52px] inline-flex items-center px-1 text-[13px] font-medium <?= $currentPage === 'summary' ? 'text-primary border-b-2 border-primary' : 'text-on-surface-variant hover:text-on-surface' ?>">Hiệu đính &amp; Đối chiếu</a>
          <a href="?page=compare" class="h-[52px] inline-flex items-center px-1 text-[13px] font-medium <?= $currentPage === 'compare' ? 'text-primary border-b-2 border-primary' : 'text-on-surface-variant hover:text-on-surface' ?>">So sánh &amp; Đánh giá</a>
          <a href="?page=share" class="h-[52px] inline-flex items-center px-1 text-[13px] font-medium <?= $currentPage === 'share' ? 'text-primary border-b-2 border-primary' : 'text-on-surface-variant hover:text-on-surface' ?>">Bản chia sẻ</a>
        </nav>
      </div>
      <div class="flex items-center gap-3 text-[12px] text-on-surface-variant">
        <span class="hidden sm:inline-flex items-center gap-1.5">
          <span class="w-2 h-2 rounded-full bg-secondary"></span>
          <span>PHP + Python TextRank</span>
        </span>
      </div>
    </div>
  </header>

  <main class="w-full pt-[52px] flex-1">
    <div id="global-status" class="mx-4 lg:mx-8 mt-4 px-4 py-2.5 rounded border border-primary-container/30 bg-surface-container-low text-primary text-[13px] font-medium" hidden></div>

    <?php if (!empty($flashError)): ?>
      <div class="mx-4 lg:mx-8 mt-4 px-4 py-2.5 rounded border border-error/30 bg-error-container/50 text-error text-[13px] font-medium" role="alert">
        <?= h($flashError) ?>
      </div>
    <?php endif; ?>

    <?php if (!empty($flashSuccess)): ?>
      <div class="mx-4 lg:mx-8 mt-4 px-4 py-2.5 rounded border border-secondary/30 bg-[#f0fdf4] text-secondary text-[13px] font-medium" role="status">
        <?= h($flashSuccess) ?>
      </div>
    <?php endif; ?>

    <?= $content ?>
  </main>

  <footer class="w-full bg-surface-container-lowest border-t border-outline-variant py-3 mt-8">
    <div class="w-full px-4 lg:px-8 flex flex-col md:flex-row items-center justify-between gap-2">
      <div class="flex items-center gap-2 text-on-surface-variant text-[11px]">
        <span class="w-1.5 h-1.5 rounded-full bg-secondary"></span>
        <span>Hệ thống trích dẫn ngữ cảnh chuẩn xác</span>
        <span class="text-outline">•</span>
        <span>Việt ngữ học thuật v1.4</span>
      </div>
      <div class="font-mono text-[11px] text-outline">FIT4111 · Tóm tắt dẫn nguồn</div>
    </div>
  </footer>

  <script src="assets/app.js"></script>
</body>
</html>
