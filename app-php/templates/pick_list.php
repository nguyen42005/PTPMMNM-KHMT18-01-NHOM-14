<div class="w-full px-4 lg:px-8 py-6 max-w-[1200px] mx-auto">
  <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pb-4 mb-5 border-b border-outline-variant">
    <div>
      <h1 class="text-[20px] font-semibold text-on-surface"><?= h($listHeading) ?></h1>
      <p class="text-[13px] text-on-surface-variant mt-0.5"><?= h($listSubtitle) ?></p>
    </div>

    <div class="flex items-center gap-2 flex-wrap">
      <div class="relative w-48 sm:w-56">
        <span class="material-symbols-outlined absolute left-2.5 top-1.5 text-[16px] text-outline">search</span>
        <input id="doc-search-input" type="text" placeholder="Tìm theo tiêu đề..." class="w-full bg-surface-container-lowest border border-outline-variant rounded pl-8 pr-2.5 py-1 text-[13px] text-on-surface placeholder:text-outline focus:outline-none focus:border-primary-container"/>
      </div>

      <?php if (!empty($showStatusFilter)): ?>
        <form method="get" action="">
          <input type="hidden" name="page" value="<?= h($targetPage) ?>"/>
          <select name="status" onchange="this.form.submit()" aria-label="Lọc theo trạng thái" class="bg-surface-container-lowest border border-outline-variant rounded px-2.5 py-1 text-[13px] text-on-surface cursor-pointer">
            <option value="approved" <?= ($filterStatus ?? 'approved') === 'approved' ? 'selected' : '' ?>>Đã duyệt</option>
            <option value="draft" <?= ($filterStatus ?? '') === 'draft' ? 'selected' : '' ?>>Bản nháp / Tự động gốc</option>
            <option value="failed" <?= ($filterStatus ?? '') === 'failed' ? 'selected' : '' ?>>Lỗi xử lý</option>
            <option value="all" <?= ($filterStatus ?? '') === 'all' ? 'selected' : '' ?>>Tất cả trạng thái</option>
          </select>
        </form>
      <?php endif; ?>

      <a href="?page=home" class="px-3 py-1 rounded border border-outline-variant bg-surface-container-lowest hover:bg-surface-container text-[13px] font-medium text-on-surface inline-flex items-center gap-1">
        <span class="material-symbols-outlined text-[16px]">add</span>
        <span>Tài liệu mới</span>
      </a>
    </div>
  </div>

  <div class="bg-surface-container-lowest border border-outline-variant rounded-lg divide-y divide-outline-variant">
    <?php if (empty($items)): ?>
      <div class="p-8 text-center text-[13.5px] text-on-surface-variant">
        <?= h($emptyMessage) ?>
      </div>
    <?php else: ?>
      <?php foreach ($items as $row): ?>
        <?php
          $isApp = ($row['status'] ?? '') === 'approved';
          $isFail = ($row['status'] ?? '') === 'failed';
          $href = match ($targetPage) {
            'compare' => '?page=compare&id=' . (int) $row['id'],
            'share' => '?page=share&token=' . urlencode((string) $row['share_token']),
            default => '?page=summary&id=' . (int) $row['id'],
          };
        ?>
        <a href="<?= h($href) ?>" data-doc-row data-doc-title="<?= h($row['title']) ?>" class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-surface-container-low/60 transition-colors no-underline block">
          <div class="space-y-1 min-w-0">
            <div class="flex items-center gap-2 flex-wrap">
              <span class="font-mono text-[12px] text-primary font-medium">#<?= (int) $row['id'] ?></span>
              <span class="font-semibold text-[14.5px] text-on-surface truncate"><?= h($row['title']) ?></span>
            </div>
            <div class="flex items-center gap-2 text-[12px] text-on-surface-variant">
              <span><?= ($row['origin'] ?? 'auto') === 'auto' ? 'Tóm tắt tự động (TextRank)' : 'Bản hiệu đính' ?></span>
              <span>•</span>
              <span>Nguồn: <?= h($row['source_info'] ?: 'Không ghi') ?></span>
            </div>
          </div>

          <div class="flex items-center gap-3 shrink-0">
            <?php if ($isApp): ?>
              <span class="inline-flex items-center gap-1.5 bg-surface-container-lowest border border-outline-variant px-2.5 py-0.5 rounded text-[12px] text-secondary font-medium">
                <span class="w-1.5 h-1.5 rounded-full bg-secondary"></span> Đã duyệt
              </span>
            <?php elseif ($isFail): ?>
              <span class="inline-flex items-center gap-1.5 bg-error-container/30 border border-error/30 px-2.5 py-0.5 rounded text-[12px] text-error font-medium">
                <span class="w-1.5 h-1.5 rounded-full bg-error"></span> Lỗi xử lý
              </span>
            <?php else: ?>
              <span class="inline-flex items-center gap-1.5 bg-surface-container-lowest border border-outline-variant px-2.5 py-0.5 rounded text-[12px] text-[#B45309] font-medium">
                <span class="w-1.5 h-1.5 rounded-full bg-[#D97706]"></span> <?= ($row['origin'] ?? 'auto') === 'auto' ? 'Bản tự động (Gốc)' : 'Bản nháp' ?>
              </span>
            <?php endif; ?>
            <span class="text-primary text-[12.5px] font-medium inline-flex items-center gap-0.5">
              Mở <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
            </span>
          </div>
        </a>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>
