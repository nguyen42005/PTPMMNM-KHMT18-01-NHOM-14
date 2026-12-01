<?php
  $isApproved = $summary['status'] === 'approved';
  $isFailed = $summary['status'] === 'failed';
  $totalItems = count($summary['items']);
  $verifiedItems = count(array_filter($summary['items'], static fn(array $it): bool => !empty($it['has_evidence']) && !empty($it['segment_id'])));
?>

<div class="flex flex-col w-full text-on-surface">
  <!-- Header Context & Breadcrumb Sub-bar -->
  <div class="w-full bg-surface-container-lowest border-b border-outline-variant px-4 lg:px-6 py-2.5 flex flex-wrap items-center justify-between gap-y-2">
    <div class="flex items-center gap-1.5 text-[13px] font-medium text-on-surface-variant min-w-0">
      <a href="?page=home" class="hover:text-primary truncate">Quản lý tài liệu</a>
      <span class="text-outline-variant text-[12px]">/</span>
      <span class="truncate max-w-[220px] md:max-w-xs"><?= h($document['title']) ?></span>
      <span class="text-outline-variant text-[12px]">/</span>
      <span class="text-on-surface font-semibold truncate flex items-center gap-1.5">
        Hiệu đính &amp; Đối chiếu
        <span class="font-mono text-[11px] bg-surface-container text-primary px-1.5 py-0.5 rounded border border-outline-variant">#<?= (int) $summary['id'] ?></span>
      </span>
    </div>

    <div class="flex items-center gap-3 flex-wrap">
      <?php if (!empty($allSummaries)): ?>
        <select aria-label="Chuyển nhanh tài liệu" onchange="if(this.value) window.location='?page=summary&id=' + this.value;" class="bg-surface-container-low border border-outline-variant rounded px-2.5 py-1 text-[12px] text-on-surface max-w-[240px]">
          <?php foreach ($allSummaries as $s): ?>
            <option value="<?= (int) $s['id'] ?>" <?= ((int) $s['id'] === (int) $summary['id']) ? 'selected' : '' ?>>
              #<?= (int) $s['id'] ?> · <?= h(mb_substr($s['title'], 0, 40)) ?> (<?= $s['status'] === 'approved' ? 'Đã duyệt' : 'Nháp' ?>)
            </option>
          <?php endforeach; ?>
        </select>
      <?php endif; ?>
      <?php if ($isApproved): ?>
        <div class="flex items-center gap-1.5 text-[11.5px] font-medium text-secondary bg-secondary-fixed/40 px-2.5 py-1 rounded border border-secondary/30">
          <span class="w-2 h-2 rounded-full bg-secondary"></span>
          <span>Đã duyệt</span>
        </div>
      <?php elseif ($isFailed): ?>
        <div class="flex items-center gap-1.5 text-[11.5px] font-medium text-error bg-error-container/40 px-2.5 py-1 rounded border border-error/30">
          <span class="w-2 h-2 rounded-full bg-error"></span>
          <span>Lỗi xử lý</span>
        </div>
      <?php else: ?>
        <div class="flex items-center gap-1.5 text-[11.5px] font-medium text-tertiary-container bg-tertiary-fixed/40 px-2.5 py-1 rounded border border-tertiary-fixed-dim">
          <span class="w-2 h-2 rounded-full bg-tertiary"></span>
          <span>Bản nháp biên tập</span>
        </div>
      <?php endif; ?>

      <div class="flex items-center gap-1.5">
        <a href="?page=compare&id=<?= (int) $summary['id'] ?>" class="inline-flex items-center gap-1 px-2.5 py-1 bg-surface-container-low hover:bg-surface-container border border-outline-variant rounded text-[12px] font-medium text-on-surface-variant transition-colors">
          <span class="material-symbols-outlined text-[16px]">compare_arrows</span>
          <span>So sánh</span>
        </a>
        <?php if ($isApproved): ?>
          <?php if (empty($summary['share_token'])): ?>
            <form method="post" action="?action=enable_share" style="display:inline;">
              <input type="hidden" name="summary_id" value="<?= (int) $summary['id'] ?>"/>
              <button type="submit" class="inline-flex items-center gap-1 px-2.5 py-1 bg-primary-container hover:bg-primary text-on-primary rounded text-[12px] font-medium transition-colors">
                <span class="material-symbols-outlined text-[15px]">share</span>
                <span>Tạo link chia sẻ</span>
              </button>
            </form>
          <?php else: ?>
            <button type="button" data-copy-url="?page=share&token=<?= h($summary['share_token']) ?>" class="inline-flex items-center gap-1 px-2.5 py-1 bg-surface-container-low hover:bg-surface-container border border-outline-variant rounded text-[12px] font-medium text-on-surface-variant transition-colors">
              <span class="material-symbols-outlined text-[15px]">link</span>
              <span>Sao chép link</span>
            </button>
            <a href="?page=share&token=<?= h($summary['share_token']) ?>" class="inline-flex items-center gap-1 px-2.5 py-1 bg-primary-container hover:bg-primary text-on-primary rounded text-[12px] font-medium transition-colors">
              <span class="material-symbols-outlined text-[15px]">open_in_new</span>
              <span>Mở chia sẻ</span>
            </a>
            <form method="post" action="?action=disable_share" style="display:inline;" onsubmit="return confirm('Thu hồi liên kết chia sẻ này?');">
              <input type="hidden" name="summary_id" value="<?= (int) $summary['id'] ?>"/>
              <button type="submit" class="inline-flex items-center gap-1 px-2.5 py-1 bg-surface-container-low hover:bg-error-container/40 border border-outline-variant rounded text-[12px] font-medium text-error transition-colors">
                <span>Tắt chia sẻ</span>
              </button>
            </form>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <?php if ($isFailed): ?>
    <div class="mx-4 lg:mx-6 mt-4 p-4 rounded border border-error/30 bg-error-container/40 text-error text-[13px]">
      <strong>Dịch vụ Python gặp lỗi:</strong> <?= h($summary['error_message'] ?: 'Không rõ nguyên nhân') ?>
      <form method="post" action="?action=summarize" class="mt-2" data-loading-text="Đang thử lại...">
        <input type="hidden" name="document_id" value="<?= (int) $document['id'] ?>"/>
        <input type="hidden" name="request_id" value="<?= h($summary['request_id']) ?>"/>
        <input type="hidden" name="max_items" value="4"/>
        <button type="submit" class="px-3 py-1.5 rounded bg-primary-container text-on-primary text-[12.5px] font-medium">Thử lại (giữ nguyên mã yêu cầu)</button>
      </form>
    </div>
  <?php endif; ?>

  <template id="segment-options-template">
    <option value="">-- Chưa gán đoạn nguồn --</option>
    <?php foreach ($segments as $seg): ?>
      <option value="<?= (int) $seg['id'] ?>">
        [Đoạn <?= (int) $seg['segment_index'] + 1 ?>: <?= h(mb_substr($seg['content'], 0, 65)) ?>...]
      </option>
    <?php endforeach; ?>
  </template>

  <!-- Dual-Pane Academic Split Workbench -->
  <div class="w-full grid grid-cols-1 lg:grid-cols-2 lg:h-[calc(100vh-105px)] divide-y lg:divide-y-0 lg:divide-x divide-outline-variant bg-surface">

    <!-- LEFT PANE: Extractive Summary & Editor -->
    <section aria-label="Bảng biên tập tóm tắt" class="flex flex-col bg-surface h-full min-h-0">
      <div class="bg-surface-container-lowest border-b border-outline-variant px-5 py-3 flex items-center justify-between">
        <div class="flex items-center gap-2">
          <h2 class="text-[15px] font-semibold text-on-surface tracking-tight">Các luận điểm trích xuất</h2>
          <span class="font-mono text-[12px] px-2 py-0.5 rounded bg-surface-container text-on-surface-variant border border-outline-variant font-medium"><?= $totalItems ?> ý</span>
        </div>
        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-secondary-fixed/50 border border-secondary text-secondary text-[11.5px] font-medium">
          <span class="w-1.5 h-1.5 rounded-full bg-secondary"></span>
          <?= $verifiedItems ?>/<?= $totalItems ?> Đã kiểm chứng
        </span>
      </div>

      <form method="post" action="?action=save_summary" class="flex flex-col flex-1 min-h-0">
        <input type="hidden" name="summary_id" value="<?= (int) $summary['id'] ?>"/>

        <div id="editable-items" class="flex-1 p-4 lg:p-5 space-y-4 overflow-y-auto">
          <?php if (empty($summary['items'])): ?>
            <p class="text-[13px] text-on-surface-variant">Chưa có ý tóm tắt nào. Bấm "+ Thêm luận điểm mới" bên dưới để nhập thủ công.</p>
          <?php endif; ?>

          <?php foreach ($summary['items'] as $idx => $item): ?>
            <?php $hasEvidence = !empty($item['has_evidence']) && !empty($item['segment_id']); ?>
            <article class="item-block bg-surface-container-lowest border <?= $hasEvidence ? 'border-outline-variant hover:border-outline' : 'border-amber-300 bg-amber-50/20' ?> rounded-lg p-4 transition-all">
              <header class="flex items-center justify-between pb-2.5 border-b <?= $hasEvidence ? 'border-outline-variant/60' : 'border-amber-200' ?> gap-2">
                <div class="flex items-center gap-2 flex-wrap">
                  <span class="text-[13px] font-semibold text-on-surface">Luận điểm #<?= $idx + 1 ?></span>
                  <?php if ($hasEvidence): ?>
                    <button type="button" data-highlight-segment="<?= (int) $item['segment_id'] ?>" class="inline-flex items-center gap-1 px-2 py-0.5 bg-surface-container-low hover:bg-surface-container text-secondary border border-secondary/30 rounded text-[11.5px] font-semibold transition-colors cursor-pointer">
                      <span class="material-symbols-outlined text-[13px]">verified</span>
                      <span>Xem đoạn [<?= (int) $item['segment_index'] + 1 ?>]</span>
                      <span class="material-symbols-outlined text-[13px] text-outline">arrow_outward</span>
                    </button>
                  <?php else: ?>
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-[#FEF08A] text-[#92400E] border border-[#FDE047] rounded text-[11.5px] font-semibold">
                      <span class="w-1.5 h-1.5 rounded-full bg-[#D97706]"></span>
                      Chưa có căn cứ
                    </span>
                  <?php endif; ?>
                </div>

                <div class="flex items-center gap-2">
                  <?php if ($item['confidence_score'] !== null): ?>
                    <span class="font-mono text-[11.5px] text-on-surface-variant bg-surface-container px-2 py-0.5 rounded" title="Điểm xếp hạng độ nổi bật khi trích xuất (TextRank), không đồng nghĩa tính đúng/sai pháp lý của thông tin">
                      Độ nổi bật: <?= round((float) $item['confidence_score'] * 100) ?>%
                    </span>
                  <?php endif; ?>
                  <button type="button" class="text-outline hover:text-error p-1" onclick="this.closest('.item-block').remove()" title="Xóa ý">
                    <span class="material-symbols-outlined text-[16px]">delete_outline</span>
                  </button>
                </div>
              </header>

              <div class="pt-3 space-y-2.5">
                <?php if (!$hasEvidence): ?>
                  <div class="flex items-start gap-2 p-2.5 bg-amber-100/60 border border-amber-300/80 rounded text-amber-900 text-[12.5px] leading-snug">
                    <span class="material-symbols-outlined text-[17px] text-[#D97706] shrink-0">warning</span>
                    <p>Ý tóm tắt này chưa được đối chiếu trực tiếp với đoạn văn bản nào trong tài liệu gốc. Vui lòng chọn đoạn nguồn hoặc điều chỉnh nội dung.</p>
                  </div>
                <?php endif; ?>

                <div class="flex items-center gap-2">
                  <label for="item-seg-<?= $idx ?>" class="text-[11.5px] font-medium text-on-surface-variant whitespace-nowrap">Đoạn nguồn:</label>
                  <select id="item-seg-<?= $idx ?>" name="items[<?= $idx ?>][segment_id]" class="w-full text-[12px] bg-surface-container-low border <?= $hasEvidence ? 'border-outline-variant' : 'border-amber-300' ?> rounded px-2 py-1 text-on-surface focus:outline-none focus:border-primary">
                    <option value="">[-- Chưa gán đoạn nguồn --]</option>
                    <?php foreach ($segments as $seg): ?>
                      <option value="<?= (int) $seg['id'] ?>" <?= ((int) ($item['segment_id'] ?? 0) === (int) $seg['id']) ? 'selected' : '' ?>>
                        [Đoạn <?= (int) $seg['segment_index'] + 1 ?>: <?= h(mb_substr($seg['content'], 0, 65)) ?>...]
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <textarea id="item-text-<?= $idx ?>" name="items[<?= $idx ?>][content]" rows="3" spellcheck="false" class="w-full text-[14.5px] leading-relaxed text-on-surface bg-transparent resize-y border border-transparent focus:border-outline-variant focus:bg-surface-container-low p-1.5 rounded transition-colors"><?= h($item['content']) ?></textarea>
              </div>
            </article>
          <?php endforeach; ?>
        </div>

        <!-- Sticky Footer Bar -->
        <div class="bg-surface-container-lowest border-t border-outline-variant px-5 py-3 flex flex-wrap items-center justify-between gap-2">
          <button type="button" id="add-summary-item" class="inline-flex items-center gap-1.5 px-3 py-1.5 border border-dashed border-outline hover:border-primary hover:text-primary rounded text-[13px] font-medium text-on-surface-variant transition-colors">
            <span class="material-symbols-outlined text-[18px]">add</span>
            Thêm luận điểm mới
          </button>
          <div class="flex items-center gap-2">
            <button type="submit" name="approve" value="0" class="px-3.5 py-1.5 bg-surface-container-low hover:bg-surface-container border border-outline-variant rounded text-[13px] font-medium text-on-surface transition-colors">
              Lưu nháp
            </button>
            <button type="submit" name="approve" value="1" class="inline-flex items-center gap-1.5 px-4 py-1.5 bg-secondary hover:bg-on-secondary-container text-on-secondary rounded text-[13px] font-medium transition-colors shadow-sm">
              <span class="material-symbols-outlined text-[17px]">done_all</span>
              Lưu &amp; Duyệt tài liệu
            </button>
          </div>
        </div>
      </form>
    </section>

    <!-- RIGHT PANE: Original Document & Citations -->
    <section aria-label="Tài liệu nguồn gốc" class="flex flex-col bg-surface-container-lowest h-full min-h-0">
      <div class="bg-surface-container-lowest border-b border-outline-variant px-5 py-2.5 flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
          <span class="material-symbols-outlined text-[20px] text-primary shrink-0">article</span>
          <span class="font-semibold text-[13.5px] truncate text-on-surface"><?= h($document['title']) ?></span>
        </div>
        <span class="font-mono text-[11.5px] text-outline bg-surface-container px-2 py-0.5 rounded border border-outline-variant">
          <?= count($segments) ?> đoạn
        </span>
      </div>

      <div id="source-segments" class="flex-1 p-5 lg:p-8 overflow-y-auto text-[15.5px] text-on-surface space-y-2 leading-[1.8]">
        <div class="border-b border-outline-variant pb-4 mb-5">
          <div class="font-mono text-[11px] text-outline uppercase tracking-wider mb-1">Tài liệu nguồn · ID #<?= (int) $document['id'] ?></div>
          <h1 class="text-[22px] font-semibold text-on-surface tracking-tight"><?= h($document['title']) ?></h1>
          <p class="text-[12.5px] text-on-surface-variant mt-1">
            <?= h($document['source_info'] ?: 'Nguồn nội bộ') ?> · <?= h($document['usage_rights']) ?>
          </p>
        </div>

        <?php if (empty($segments)): ?>
          <p><?= nl2br(h($document['content'])) ?></p>
        <?php else: ?>
          <?php foreach ($segments as $seg): ?>
            <div id="seg-<?= (int) $seg['id'] ?>" class="seg-row group flex gap-3 transition-colors rounded p-1.5 border-l-[3px] border-transparent hover:bg-surface-container-low/40">
              <div class="font-mono text-[12px] text-outline select-none w-7 text-right shrink-0 pt-0.5"><?= (int) $seg['segment_index'] + 1 ?></div>
              <div class="flex-1 text-on-surface"><?= h($seg['content']) ?></div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </section>

  </div>
</div>
