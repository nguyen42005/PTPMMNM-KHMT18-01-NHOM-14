<div class="flex flex-col w-full">
  <!-- Top Document Sub-Header & Controls Bar -->
  <section class="w-full bg-surface-container-lowest border-b border-outline-variant px-4 lg:px-6 py-2.5">
    <div class="max-w-[1720px] mx-auto flex flex-col xl:flex-row items-start xl:items-center justify-between gap-2">
      <div class="flex items-center gap-2 min-w-0">
        <div class="w-7 h-7 rounded bg-surface-container-high flex items-center justify-center text-primary shrink-0">
          <span class="material-symbols-outlined text-[18px]">verified</span>
        </div>
        <div class="flex items-center gap-1.5 min-w-0 text-[13px]">
          <span class="font-mono text-outline truncate">Tài liệu chia sẻ công khai</span>
          <span class="text-outline font-mono">/</span>
          <span class="font-semibold text-on-surface truncate"><?= h($document['title']) ?></span>
        </div>
      </div>

      <div class="flex items-center gap-1.5 px-2.5 py-1 bg-surface-container rounded-full">
        <span class="w-2 h-2 rounded-full bg-secondary"></span>
        <span class="text-[11.5px] font-medium text-on-secondary-container">Bản đã duyệt &amp; xác thực nguồn</span>
        <span class="material-symbols-outlined text-secondary text-[15px]">check_circle</span>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <?php if (!empty($allApproved) && count($allApproved) > 1): ?>
          <select aria-label="Chọn bản chia sẻ khác" onchange="if(this.value) window.location='?page=share&token=' + this.value;" class="h-8 bg-surface-container-low border border-outline-variant rounded px-2.5 text-[12px] text-on-surface max-w-[230px]">
            <?php foreach ($allApproved as $a): ?>
              <option value="<?= h($a['share_token']) ?>" <?= ((int) $a['id'] === (int) $summary['id']) ? 'selected' : '' ?>>
                #<?= (int) $a['id'] ?> · <?= h(mb_substr($a['title'], 0, 38)) ?>
              </option>
            <?php endforeach; ?>
          </select>
        <?php endif; ?>
        <button type="button" data-copy-url="?page=share&token=<?= h($summary['share_token']) ?>" class="h-8 px-3 inline-flex items-center gap-1.5 bg-surface-container-low text-on-surface hover:bg-surface-container rounded transition-colors text-[12px] font-medium">
          <span class="material-symbols-outlined text-[16px] text-outline">link</span>
          <span>Sao chép liên kết</span>
        </button>
        <a href="?action=export_json&id=<?= (int) $summary['id'] ?>" class="h-8 px-3 inline-flex items-center gap-1.5 bg-surface-container-low text-on-surface hover:bg-surface-container rounded transition-colors text-[12px] font-medium">
          <span class="material-symbols-outlined text-[16px] text-outline">code</span>
          <span>Tải JSON</span>
        </a>
      </div>
    </div>
  </section>

  <!-- Editorial Dual-Pane Content Body -->
  <div class="w-full px-4 lg:px-6 py-5">
    <div class="max-w-[1720px] mx-auto grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

      <!-- LEFT PANE: 40% Executive Synthesis -->
      <section class="lg:col-span-5 flex flex-col gap-4">
        <article class="bg-surface-container-lowest p-5 rounded border border-outline-variant shadow-sm flex flex-col gap-2">
          <div class="flex items-center gap-2 font-mono text-[11.5px]">
            <span class="uppercase tracking-wider text-primary font-semibold">Tài liệu phân tích</span>
            <span class="text-outline">•</span>
            <span class="text-outline">DOC-<?= (int) $document['id'] ?></span>
          </div>
          <h1 class="text-[20px] font-semibold text-on-surface leading-tight"><?= h($document['title']) ?></h1>
          <div class="pt-1 flex flex-wrap items-center gap-2 font-mono text-[11.5px] text-on-surface-variant">
            <span>Nguồn: <strong class="text-on-surface"><?= h($document['source_info'] ?: 'Không ghi') ?></strong></span>
            <span>•</span>
            <span class="inline-flex items-center gap-1 text-secondary font-medium">
              <span class="w-1.5 h-1.5 rounded-full bg-secondary"></span>
              <?= h($document['usage_rights']) ?>
            </span>
          </div>
          <div class="mt-2 p-3 bg-surface-container-low rounded flex items-start gap-2">
            <span class="material-symbols-outlined text-primary text-[18px] mt-0.5 shrink-0">info</span>
            <p class="text-[12.5px] text-on-surface-variant leading-relaxed">
              Nhấp vào nút <span class="font-mono text-[11px] bg-surface-container px-1 py-0.5 rounded text-on-surface">Kiểm tra đoạn [X]</span> ở từng ý để làm nổi đoạn nguồn tương ứng bên phải.
            </p>
          </div>
        </article>

        <div class="flex flex-col gap-3">
          <div class="flex items-center justify-between px-1">
            <h2 class="text-[15px] font-semibold text-on-surface flex items-center gap-1.5">
              <span class="material-symbols-outlined text-primary text-[18px]">format_list_numbered</span>
              Luận điểm trích xuất cốt lõi
            </h2>
            <span class="font-mono text-[11.5px] text-outline"><?= count($summary['items']) ?> luận điểm</span>
          </div>

          <?php foreach ($summary['items'] as $idx => $item): ?>
            <article class="item-block bg-surface-container-lowest p-4 rounded border border-outline-variant transition-all flex flex-col gap-2">
              <div class="flex items-center justify-between">
                <span class="font-mono text-[12.5px] font-semibold text-primary"><?= str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) ?></span>
                <?php if (!empty($item['segment_id'])): ?>
                  <button type="button" data-highlight-segment="<?= (int) $item['segment_id'] ?>" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded bg-[#FEF08A] text-[#92400E] border border-[#FDE047] text-[11.5px] font-semibold hover:brightness-95">
                    <span class="material-symbols-outlined text-[13px]">format_quote</span>
                    <span>Kiểm tra đoạn [<?= (int) $item['segment_index'] + 1 ?>]</span>
                  </button>
                <?php else: ?>
                  <span class="bg-[#FEF3C7] text-[#B45309] border border-[#FDE68A] px-2 py-0.5 rounded text-[11px] font-medium">Chưa có căn cứ</span>
                <?php endif; ?>
              </div>
              <p class="text-[15px] leading-relaxed text-on-surface"><?= h($item['content']) ?></p>
            </article>
          <?php endforeach; ?>
        </div>
      </section>

      <!-- RIGHT PANE: 60% Original Source Document Reader -->
      <section class="lg:col-span-7 bg-surface-container-lowest rounded border border-outline-variant shadow-sm flex flex-col">
        <header class="p-4 bg-surface-container-low border-b border-outline-variant flex items-center justify-between rounded-t">
          <div class="flex items-center gap-2 min-w-0">
            <span class="material-symbols-outlined text-primary text-[20px]">article</span>
            <span class="font-semibold text-[14px] text-on-surface truncate"><?= h($document['title']) ?></span>
          </div>
          <span class="font-mono text-[11.5px] bg-surface-container-lowest px-2 py-0.5 rounded border border-outline-variant text-on-surface-variant">
            <?= count($segments) ?> đoạn
          </span>
        </header>

        <div class="p-5 lg:p-8 flex flex-col gap-2 max-h-[780px] overflow-y-auto scroll-smooth">
          <?php foreach ($segments as $seg): ?>
            <div id="seg-<?= (int) $seg['id'] ?>" class="seg-row group relative flex items-start gap-4 p-2 rounded border-l-[3px] border-transparent transition-all hover:bg-surface-container-low/40">
              <span class="font-mono text-[12px] text-outline select-none w-8 text-right shrink-0 pt-1">§ <?= str_pad((string) ((int) $seg['segment_index'] + 1), 2, '0', STR_PAD_LEFT) ?></span>
              <p class="flex-1 text-[15.5px] text-on-surface leading-[1.8]"><?= h($seg['content']) ?></p>
            </div>
          <?php endforeach; ?>
        </div>
      </section>

    </div>
  </div>
</div>
