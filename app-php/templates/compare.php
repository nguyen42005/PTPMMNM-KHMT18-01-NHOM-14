<?php
  $autoCount = $autoSummary ? count($autoSummary['items']) : 0;
  $editedCount = count($summary['items']);
  $verifiedCount = count(array_filter($summary['items'], static fn(array $it): bool => !empty($it['segment_id'])));
  $coveragePct = $editedCount > 0 ? round(($verifiedCount / $editedCount) * 100) : 0;
  $issueCount = count($evaluationNotes);
?>

<div class="flex flex-col w-full">
  <!-- Workspace Sub-Header -->
  <div class="w-full bg-surface-container-lowest border-b border-outline-variant px-4 lg:px-8 py-4">
    <div class="max-w-[1600px] mx-auto flex flex-col lg:flex-row lg:items-center justify-between gap-4">
      <div class="flex flex-col gap-0.5">
        <div class="flex items-center gap-2 text-outline font-mono text-[11.5px]">
          <a href="?page=home" class="hover:text-primary">QUẢN LÝ TÀI LIỆU</a>
          <span>/</span>
          <a href="?page=summary&id=<?= (int) $summary['id'] ?>" class="hover:text-primary">HIỆU ĐÍNH #<?= (int) $summary['id'] ?></a>
          <span>/</span>
          <span class="text-on-surface-variant font-medium uppercase"><?= h($document['title']) ?></span>
        </div>
        <div class="flex items-center gap-3 mt-0.5 flex-wrap">
          <h1 class="text-[22px] font-semibold text-on-surface tracking-tight">
            Đánh giá &amp; So sánh đối chiếu chất lượng tóm tắt
          </h1>
          <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded bg-secondary-fixed/30 text-secondary text-[11.5px] font-medium border border-secondary/20">
            <span class="w-1.5 h-1.5 rounded-full bg-secondary"></span>
            <?= $coveragePct ?>% có căn cứ nguồn
          </span>
        </div>
      </div>

      <div class="flex items-center gap-2 shrink-0 flex-wrap">
        <?php if (!empty($allSummaries)): ?>
          <select aria-label="Chuyển nhanh tài liệu" onchange="if(this.value) window.location='?page=compare&id=' + this.value;" class="bg-surface-container-low border border-outline-variant rounded px-2.5 py-1.5 text-[12.5px] text-on-surface max-w-[240px]">
            <?php foreach ($allSummaries as $s): ?>
              <option value="<?= (int) $s['id'] ?>" <?= ((int) $s['id'] === (int) $summary['id']) ? 'selected' : '' ?>>
                #<?= (int) $s['id'] ?> · <?= h(mb_substr($s['title'], 0, 40)) ?> (<?= $s['status'] === 'approved' ? 'Đã duyệt' : 'Nháp' ?>)
              </option>
            <?php endforeach; ?>
          </select>
        <?php endif; ?>
        <a href="?page=summary&id=<?= (int) $summary['id'] ?>" class="flex items-center gap-1.5 px-3 py-1.5 bg-surface-container-lowest border border-outline-variant rounded text-[13px] font-medium text-on-surface hover:bg-surface-container-low">
          <span class="material-symbols-outlined text-[17px]">arrow_back</span>
          <span>Quay lại hiệu đính</span>
        </a>
        <a href="?action=export_json&id=<?= (int) $summary['id'] ?>" class="flex items-center gap-1.5 px-3.5 py-1.5 bg-primary-container hover:bg-primary text-on-primary rounded text-[13px] font-medium transition-colors shadow-sm">
          <span class="material-symbols-outlined text-[17px]">file_download</span>
          <span>Xuất JSON đối chiếu</span>
        </a>
      </div>
    </div>
  </div>

  <!-- Main Workspace -->
  <div class="w-full px-4 lg:px-8 py-6 max-w-[1600px] mx-auto space-y-6">

    <!-- Metric Ribbon Summary Bar -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 p-4 bg-surface-container-lowest border border-outline-variant rounded">
      <div class="flex items-center justify-between px-2 border-r border-outline-variant/60">
        <div>
          <span class="text-[11px] font-medium text-outline uppercase tracking-wider block">Ý tự động (TextRank)</span>
          <span class="text-[22px] font-semibold text-on-surface font-mono"><?= $autoCount ?></span>
        </div>
        <div class="w-8 h-8 rounded bg-surface-container flex items-center justify-center text-primary">
          <span class="material-symbols-outlined text-[20px]">memory</span>
        </div>
      </div>

      <div class="flex items-center justify-between px-2 border-r border-outline-variant/60">
        <div>
          <span class="text-[11px] font-medium text-outline uppercase tracking-wider block">Ý sau hiệu đính</span>
          <span class="text-[22px] font-semibold text-on-surface font-mono"><?= $editedCount ?></span>
        </div>
        <div class="w-8 h-8 rounded bg-surface-container flex items-center justify-center text-primary">
          <span class="material-symbols-outlined text-[20px]">edit_note</span>
        </div>
      </div>

      <div class="flex items-center justify-between px-2 border-r border-outline-variant/60">
        <div>
          <span class="text-[11px] font-medium text-outline uppercase tracking-wider block">Căn cứ nguồn xác thực</span>
          <div class="flex items-baseline gap-1.5">
            <span class="text-[22px] font-semibold text-secondary font-mono"><?= $coveragePct ?>%</span>
            <span class="text-[11px] text-outline"><?= $verifiedCount ?>/<?= $editedCount ?> ý</span>
          </div>
        </div>
        <div class="w-8 h-8 rounded bg-secondary-fixed/40 flex items-center justify-center text-secondary">
          <span class="material-symbols-outlined text-[20px]">verified</span>
        </div>
      </div>

      <div class="flex items-center justify-between px-2">
        <div>
          <span class="text-[11px] font-medium text-outline uppercase tracking-wider block">Lỗi đã ghi nhận</span>
          <span class="text-[22px] font-semibold text-tertiary-container font-mono"><?= str_pad((string) $issueCount, 2, '0', STR_PAD_LEFT) ?></span>
        </div>
        <div class="w-8 h-8 rounded bg-tertiary-fixed flex items-center justify-center text-tertiary-container">
          <span class="material-symbols-outlined text-[20px]">flag</span>
        </div>
      </div>
    </div>

    <!-- Side-by-Side Comparison Matrix -->
    <div class="w-full bg-surface-container-lowest border border-outline-variant rounded overflow-hidden">
      <div class="grid grid-cols-1 lg:grid-cols-2 divide-y lg:divide-y-0 lg:divide-x divide-outline-variant bg-surface-container-low border-b border-outline-variant">
        <div class="p-4 flex items-center justify-between">
          <div class="flex items-center gap-2.5">
            <span class="material-symbols-outlined text-[20px] text-outline">memory</span>
            <div>
              <span class="text-[15px] font-semibold text-on-surface block">Bản trích xuất tự động</span>
              <span class="text-[11.5px] text-outline">Thuật toán: Python TextRank</span>
            </div>
          </div>
        </div>

        <div class="p-4 flex items-center justify-between bg-surface-container-lowest">
          <div class="flex items-center gap-2.5">
            <span class="material-symbols-outlined text-[20px] text-secondary">verified_user</span>
            <div>
              <span class="text-[15px] font-semibold text-on-surface block">Bản hiệu đính &amp; Chuẩn hóa</span>
              <span class="text-[11.5px] text-on-surface-variant">Trạng thái: <?= $summary['status'] === 'approved' ? 'Đã duyệt' : 'Bản nháp' ?></span>
            </div>
          </div>
          <span class="font-mono text-[11px] text-secondary bg-secondary-fixed/30 border border-secondary/20 px-2 py-0.5 rounded">
            <?= $summary['status'] === 'approved' ? 'Đã duyệt' : 'Đang hiệu đính' ?>
          </span>
        </div>
      </div>

      <div class="divide-y divide-outline-variant text-[15px]">
        <?php $maxRows = max($autoCount, $editedCount, 1); ?>
        <?php for ($i = 0; $i < $maxRows; $i++): ?>
          <?php
            $leftItem = $autoSummary['items'][$i] ?? null;
            $rightItem = $summary['items'][$i] ?? null;
          ?>
          <div class="grid grid-cols-1 lg:grid-cols-2 divide-y lg:divide-y-0 lg:divide-x divide-outline-variant hover:bg-surface/50 transition-colors">
            <div class="p-4 flex flex-col justify-between gap-2">
              <?php if ($leftItem): ?>
                <div class="flex items-start gap-2.5">
                  <span class="font-mono text-[12px] font-medium text-outline shrink-0 mt-1"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?>.</span>
                  <div class="space-y-1.5">
                    <p class="text-on-surface leading-relaxed"><?= h($leftItem['content']) ?></p>
                    <div class="flex items-center gap-2 pt-1">
                      <?php if (!empty($leftItem['segment_id'])): ?>
                        <span class="bg-[#FEF08A] text-[#92400E] border border-[#FDE047] px-1.5 py-0.5 rounded text-[11.5px] font-semibold inline-flex items-center gap-1">
                          <span class="material-symbols-outlined text-[13px]">pin_drop</span>
                          Đoạn <?= (int) $leftItem['segment_index'] + 1 ?>
                        </span>
                      <?php else: ?>
                        <span class="bg-amber-100 text-amber-900 border border-amber-300 px-1.5 py-0.5 rounded text-[11.5px] font-medium">Chưa có căn cứ</span>
                      <?php endif; ?>
                      <?php if ($leftItem['confidence_score'] !== null): ?>
                        <span class="font-mono text-[11.5px] text-outline">Trọng số: <?= number_format((float) $leftItem['confidence_score'], 3) ?></span>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
              <?php else: ?>
                <span class="text-[13px] text-outline italic">Không có ý tương ứng ở bản tự động.</span>
              <?php endif; ?>
            </div>

            <div class="p-4 flex flex-col justify-between gap-2 bg-surface-container-lowest">
              <?php if ($rightItem): ?>
                <div class="flex items-start gap-2.5">
                  <span class="font-mono text-[12px] font-medium text-secondary shrink-0 mt-1"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?>.</span>
                  <div class="space-y-1.5">
                    <p class="text-on-surface leading-relaxed"><?= h($rightItem['content']) ?></p>
                    <div class="flex items-center gap-2 pt-1">
                      <?php if (!empty($rightItem['segment_id'])): ?>
                        <span class="bg-[#FEF08A] text-[#92400E] border border-[#FDE047] px-1.5 py-0.5 rounded text-[11.5px] font-semibold inline-flex items-center gap-1">
                          <span class="material-symbols-outlined text-[13px]">pin_drop</span>
                          Đoạn <?= (int) $rightItem['segment_index'] + 1 ?>
                        </span>
                      <?php else: ?>
                        <span class="bg-amber-100 text-amber-900 border border-amber-300 px-1.5 py-0.5 rounded text-[11.5px] font-medium">Chưa có căn cứ</span>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
              <?php else: ?>
                <span class="text-[13px] text-outline italic">Ý này đã được lược bỏ khi hiệu đính.</span>
              <?php endif; ?>
            </div>
          </div>
        <?php endfor; ?>
      </div>
    </div>

    <!-- Evaluation Form & Logged Issues Table -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
      <!-- Left 5 Cols: Form Ghi nhận -->
      <div class="lg:col-span-5 bg-surface-container-lowest border border-outline-variant rounded p-5 space-y-4">
        <div class="flex items-center justify-between border-b border-outline-variant pb-3">
          <div class="flex items-center gap-2">
            <span class="material-symbols-outlined text-primary text-[20px]">assignment_add</span>
            <h2 class="text-[15.5px] font-semibold text-on-surface">Ghi nhận vấn đề trích xuất</h2>
          </div>
        </div>

        <form method="post" action="?action=add_eval" class="space-y-4">
          <input type="hidden" name="document_id" value="<?= (int) $document['id'] ?>"/>
          <input type="hidden" name="summary_id" value="<?= (int) $summary['id'] ?>"/>

          <div>
            <label for="eval-type" class="text-[13px] font-medium text-on-surface block mb-1">Phân loại sai sót kỹ thuật *</label>
            <select id="eval-type" name="issue_type" required class="w-full bg-surface-container-lowest border border-outline-variant rounded px-3 py-2 text-[13.5px] text-on-surface">
              <option value="missing_point">Ý bỏ sót thông tin quan trọng (Missing Point)</option>
              <option value="ungrounded">Ý thiếu căn cứ (Ungrounded)</option>
              <option value="wrong_source">Sai lệch số đoạn nguồn (Wrong Source)</option>
            </select>
          </div>

          <div>
            <label for="eval-item" class="text-[13px] font-medium text-on-surface block mb-1">Luận điểm liên quan (bỏ trống nếu là bỏ sót)</label>
            <select id="eval-item" name="summary_item_id" class="w-full bg-surface-container-lowest border border-outline-variant rounded px-3 py-2 text-[13.5px] text-on-surface">
              <option value="">-- Không chọn --</option>
              <?php foreach ($summary['items'] as $idx => $it): ?>
                <option value="<?= (int) $it['id'] ?>">Luận điểm #<?= $idx + 1 ?>: <?= h(mb_substr($it['content'], 0, 55)) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label for="eval-seg" class="text-[13px] font-medium text-on-surface block mb-1">Đoạn nguồn đúng thực tế (tùy chọn)</label>
            <select id="eval-seg" name="expected_segment_id" class="w-full bg-surface-container-lowest border border-outline-variant rounded px-3 py-2 text-[13.5px] text-on-surface">
              <option value="">-- Không chọn --</option>
              <?php foreach ($segments as $seg): ?>
                <option value="<?= (int) $seg['id'] ?>">Đoạn <?= (int) $seg['segment_index'] + 1 ?>: <?= h(mb_substr($seg['content'], 0, 55)) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label for="eval-note" class="text-[13px] font-medium text-on-surface block mb-1">Ghi chú phản biện &amp; Căn cứ thực tế *</label>
            <textarea id="eval-note" name="note" rows="3" required placeholder="Ví dụ: Bỏ sót hạn nộp 17h00 thứ Sáu ở đoạn cuối." class="w-full bg-surface-container-lowest border border-outline-variant rounded p-2.5 text-[13.5px] text-on-surface"></textarea>
          </div>

          <button type="submit" class="w-full py-2.5 px-4 bg-primary-container hover:bg-primary text-on-primary rounded text-[13px] font-medium transition-colors flex items-center justify-center gap-2">
            <span class="material-symbols-outlined text-[18px]">add_task</span>
            <span>Thêm vào nhật ký đánh giá</span>
          </button>
        </form>
      </div>

      <!-- Right 7 Cols: Logged Issues & Reference Points -->
      <div class="lg:col-span-7 bg-surface-container-lowest border border-outline-variant rounded overflow-hidden flex flex-col">
        <div class="p-4 border-b border-outline-variant flex items-center justify-between bg-surface-container-low/50">
          <div class="flex items-center gap-2">
            <span class="material-symbols-outlined text-[20px] text-outline">history</span>
            <div>
              <h2 class="text-[15.5px] font-semibold text-on-surface">Nhật ký đánh giá &amp; Ý chuẩn tham chiếu</h2>
              <span class="text-[11.5px] text-outline">Ghi nhận các lỗi bỏ sót hoặc sai nguồn trên bộ mẫu</span>
            </div>
          </div>
          <span class="font-mono text-[12px] px-2 py-0.5 rounded bg-surface-container-highest text-on-surface font-medium border border-outline-variant">
            <?= $issueCount ?> vấn đề
          </span>
        </div>

        <?php if (!empty($referencePoints)): ?>
          <div class="p-4 bg-surface-container-low/30 border-b border-outline-variant">
            <p class="text-[12px] font-semibold text-on-surface-variant uppercase tracking-wider mb-2">Ý chuẩn do hai người đọc thống nhất</p>
            <ul class="space-y-1 list-disc pl-5 text-[13.5px] text-on-surface">
              <?php foreach ($referencePoints as $rp): ?>
                <li>
                  <?= h($rp['content']) ?>
                  <?php if ($rp['segment_index'] !== null): ?>
                    <span class="font-mono text-[11px] text-primary">[Đoạn <?= (int) $rp['segment_index'] + 1 ?>]</span>
                  <?php endif; ?>
                </li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <div class="overflow-x-auto w-full">
          <?php if (empty($evaluationNotes)): ?>
            <p class="p-5 text-[13.5px] text-outline">Chưa có lỗi nào được ghi nhận cho bản tóm tắt này.</p>
          <?php else: ?>
            <table class="w-full text-left border-collapse">
              <thead>
                <tr class="bg-surface-container-low/30 border-b border-outline-variant font-mono text-[11px] text-outline uppercase tracking-wider">
                  <th class="py-2.5 px-4 font-medium">Phân loại lỗi</th>
                  <th class="py-2.5 px-3 font-medium">Đoạn đúng</th>
                  <th class="py-2.5 px-4 font-medium">Ghi chú phản hồi</th>
                  <th class="py-2.5 px-3 text-right font-medium">Xóa</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-outline-variant text-[13.5px]">
                <?php foreach ($evaluationNotes as $en): ?>
                  <?php
                    $issueLabel = match ($en['issue_type']) {
                      'missing_point' => 'Ý bỏ sót',
                      'ungrounded' => 'Ý thiếu căn cứ',
                      'wrong_source' => 'Sai nguồn',
                      default => $en['issue_type'],
                    };
                  ?>
                  <tr class="hover:bg-surface transition-colors">
                    <td class="py-3 px-4 align-top whitespace-nowrap">
                      <span class="inline-flex items-center gap-1.5 font-medium text-tertiary-container text-[12px]">
                        <span class="w-2 h-2 rounded-full bg-tertiary-container"></span>
                        <?= h($issueLabel) ?>
                      </span>
                    </td>
                    <td class="py-3 px-3 align-top whitespace-nowrap">
                      <?php if ($en['expected_segment_index'] !== null): ?>
                        <span class="font-mono text-[12px] bg-surface-container px-1.5 py-0.5 rounded font-medium text-on-surface">
                          Đoạn <?= (int) $en['expected_segment_index'] + 1 ?>
                        </span>
                      <?php else: ?>
                        <span class="text-outline text-[12px]">—</span>
                      <?php endif; ?>
                    </td>
                    <td class="py-3 px-4 align-top text-on-surface"><?= h($en['note']) ?></td>
                    <td class="py-3 px-3 align-top text-right">
                      <form method="post" action="?action=delete_eval" onsubmit="return confirm('Xóa ghi nhận lỗi này?');">
                        <input type="hidden" name="note_id" value="<?= (int) $en['id'] ?>"/>
                        <input type="hidden" name="summary_id" value="<?= (int) $summary['id'] ?>"/>
                        <button type="submit" class="text-outline hover:text-error p-1" title="Xóa ghi nhận">
                          <span class="material-symbols-outlined text-[16px]">delete_outline</span>
                        </button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          <?php endif; ?>
        </div>
      </div>
    </div>

  </div>
</div>
