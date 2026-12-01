<div class="flex flex-col w-full">
  <!-- Sub-header bar -->
  <section class="w-full bg-surface-container-lowest px-4 lg:px-8 py-2.5 border-b border-outline-variant flex items-center justify-between flex-wrap gap-2">
    <div class="flex items-center gap-2">
      <span class="w-2 h-2 rounded-full bg-secondary"></span>
      <span class="font-semibold text-[15px] text-on-surface">Không gian làm việc: Tóm tắt &amp; Dẫn nguồn tài liệu</span>
      <span class="font-mono text-[11px] text-outline bg-surface-container-low px-1.5 py-0.5 rounded">FIT4111</span>
    </div>
    <div class="flex items-center gap-4 text-on-surface-variant text-[12px]">
      <span class="flex items-center gap-1">
        <span class="material-symbols-outlined text-[16px] text-secondary">database</span>
        <span>TiDB Cloud · <?= count($allDocuments) ?> tài liệu</span>
      </span>
    </div>
  </section>

  <!-- Main 12-Column Split Workspace -->
  <div class="w-full px-4 lg:px-8 py-6">
    <div class="grid grid-cols-12 gap-6 items-start">

      <!-- LEFT PANEL: Thêm tài liệu mới -->
      <div class="col-span-12 lg:col-span-5 bg-surface-container-lowest border border-outline-variant rounded-lg p-6 shadow-sm">
        <div class="flex items-center justify-between mb-2">
          <div>
            <h2 class="text-[18px] font-semibold text-on-surface">Thêm tài liệu mới</h2>
            <p class="text-[13px] text-on-surface-variant mt-0.5">Trích xuất tự động và gắn mã tham chiếu đoạn văn bản.</p>
          </div>
          <span class="inline-flex items-center justify-center w-8 h-8 rounded bg-surface-container-low text-primary">
            <span class="material-symbols-outlined text-[20px]">post_add</span>
          </span>
        </div>

        <form method="post" action="?action=create_document" enctype="multipart/form-data" class="space-y-4 mt-4" data-loading-text="Đang xử lý văn bản và trích xuất ý chính...">
          <div>
            <label class="block text-[13px] font-medium text-on-surface mb-1.5" for="doc-title">
              Tiêu đề tài liệu <span class="text-error">*</span>
            </label>
            <input class="w-full bg-surface-container-lowest border border-outline-variant rounded px-3 py-2 text-[14px] text-on-surface focus:outline-none focus:border-primary-container focus:ring-1 focus:ring-primary-container" id="doc-title" name="title" required maxlength="255" placeholder="Ví dụ: Thông báo lịch tổng kết và hạn nộp đồ án" type="text"/>
          </div>

          <!-- Segmented Tab Switcher -->
          <div class="inline-flex w-full p-1 bg-surface-container rounded border border-outline-variant" role="tablist">
            <button aria-selected="true" data-tab-target="paste" class="flex-1 py-1.5 text-center text-[13px] font-medium rounded bg-surface-container-lowest text-primary shadow-sm flex items-center justify-center gap-1.5" role="tab" type="button">
              <span class="material-symbols-outlined text-[16px]">edit_note</span>
              Dán văn bản
            </button>
            <button aria-selected="false" data-tab-target="upload" class="flex-1 py-1.5 text-center text-[13px] font-medium rounded text-on-surface-variant hover:text-on-surface flex items-center justify-center gap-1.5" role="tab" type="button">
              <span class="material-symbols-outlined text-[16px]">upload_file</span>
              Tải tệp (.txt, .pdf, .docx)
            </button>
          </div>

          <!-- Paste Textarea Panel -->
          <div data-tab-panel="paste">
            <textarea id="doc-content" name="content" class="w-full bg-surface-container-lowest border border-outline-variant rounded p-3 text-[14.5px] text-on-surface leading-relaxed focus:outline-none focus:border-primary-container focus:ring-1 focus:ring-primary-container resize-y" placeholder="Dán nội dung văn bản cần tóm tắt tại đây..." rows="8"></textarea>
            <div class="flex items-center justify-between mt-1 text-on-surface-variant font-mono text-[11.5px]">
              <span class="flex items-center gap-1 text-secondary">
                <span class="material-symbols-outlined text-[14px]">check_circle</span>
                Hỗ trợ tiếng Việt UTF-8
              </span>
              <span id="doc-char-count">0 ký tự • ~0 từ</span>
            </div>
          </div>

          <!-- File Upload Panel -->
          <div data-tab-panel="upload" hidden>
            <label class="block text-[12px] font-medium text-on-surface-variant mb-1.5" for="doc-file">Chọn tệp từ máy (.txt, .md, .pdf, .docx)</label>
            <div class="border border-dashed border-outline-variant rounded-lg p-4 bg-surface">
              <input id="doc-file" type="file" name="text_file" accept=".txt,.md,.pdf,.docx,text/plain,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document" class="w-full text-[13px] text-on-surface-variant"/>
            </div>
            <p class="text-[11.5px] text-outline mt-1.5">Tệp PDF dạng ảnh scan chưa hỗ trợ OCR.</p>
          </div>

          <!-- Metadata 2-Column Grid -->
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block text-[12px] font-medium text-on-surface-variant mb-1" for="doc-source">Nguồn &amp; Tác giả</label>
              <input id="doc-source" name="source_info" type="text" maxlength="500" placeholder="URL hoặc tên văn bản" class="w-full bg-surface-container-lowest border border-outline-variant rounded px-2.5 py-1.5 text-[13.5px] text-on-surface focus:outline-none focus:border-primary-container"/>
            </div>
            <div>
              <label class="block text-[12px] font-medium text-on-surface-variant mb-1" for="doc-rights">Quyền sử dụng *</label>
              <input id="doc-rights" name="usage_rights" type="text" required maxlength="255" value="Được phép dùng thử" class="w-full bg-surface-container-lowest border border-outline-variant rounded px-2.5 py-1.5 text-[13.5px] text-on-surface focus:outline-none focus:border-primary-container"/>
            </div>
          </div>

          <!-- Summary Count Stepper -->
          <div>
            <label for="max-items-input" class="block text-[13px] font-medium text-on-surface mb-1.5">Số lượng luận điểm tóm tắt (để trống = tự động)</label>
            <div class="inline-flex items-center border border-outline-variant rounded bg-surface-container-lowest overflow-hidden">
              <button type="button" data-stepper="-1" aria-label="Giảm số luận điểm" class="w-10 h-9 flex items-center justify-center text-on-surface hover:bg-surface-container border-r border-outline-variant font-semibold text-[16px]">−</button>
              <input id="max-items-input" name="max_items" type="number" min="1" max="30" value="" placeholder="Tự động" class="w-24 h-9 text-center font-mono text-[13px] font-semibold text-on-surface bg-transparent border-0 focus:outline-none placeholder:font-sans placeholder:font-normal placeholder:text-outline"/>
              <button type="button" data-stepper="1" aria-label="Tăng số luận điểm" class="w-10 h-9 flex items-center justify-center text-on-surface hover:bg-surface-container border-l border-outline-variant font-semibold text-[16px]">+</button>
            </div>
          </div>

          <!-- Submit CTA -->
          <div class="pt-1">
            <button type="submit" class="w-full bg-primary-container hover:bg-primary text-on-primary text-[13.5px] font-medium py-2.5 px-4 rounded flex items-center justify-center gap-2 transition-colors shadow-sm">
              <span class="material-symbols-outlined text-[18px]">account_tree</span>
              <span>Tạo &amp; Tóm tắt tự động</span>
              <span class="font-mono bg-on-primary-container text-on-primary-fixed px-1.5 py-0.5 rounded text-[10px] ml-1">TextRank</span>
            </button>
            <p class="text-[11px] text-on-surface-variant text-center mt-2 flex items-center justify-center gap-1">
              <span class="material-symbols-outlined text-[14px] text-secondary">verified_user</span>
              100% câu trích xuất đều tự động định vị chỉ mục đoạn gốc [§]
            </p>
          </div>
        </form>
      </div>

      <!-- RIGHT PANEL: Danh sách tài liệu -->
      <div class="col-span-12 lg:col-span-7 bg-surface-container-lowest border border-outline-variant rounded-lg">
        <!-- Toolbar -->
        <div class="p-4 border-b border-outline-variant flex flex-col sm:flex-row sm:items-center justify-between gap-3">
          <div class="flex items-center gap-2">
            <h3 class="text-[16px] font-semibold text-on-surface">Tài liệu trong hệ thống</h3>
            <span class="font-mono text-[12px] bg-surface-container text-primary font-medium px-2 py-0.5 rounded-full border border-outline-variant">
              <?= count($documents) ?> tài liệu
            </span>
          </div>
          <form method="get" action="" class="flex items-center gap-2 flex-wrap">
            <input type="hidden" name="page" value="home"/>
            <div class="relative w-44 sm:w-48">
              <span class="material-symbols-outlined absolute left-2.5 top-1.5 text-[16px] text-outline">search</span>
              <input id="doc-search-input" type="text" placeholder="Lọc tiêu đề..." class="w-full bg-surface-container-low border border-outline-variant rounded pl-8 pr-2.5 py-1 text-[13px] text-on-surface placeholder:text-outline focus:outline-none focus:border-primary-container"/>
            </div>
            <select name="status" onchange="this.form.submit()" aria-label="Lọc theo trạng thái" class="bg-surface-container-low border border-outline-variant rounded px-2.5 py-1 text-[13px] text-on-surface focus:outline-none focus:border-primary-container cursor-pointer">
              <option value="all" <?= $filterStatus === 'all' ? 'selected' : '' ?>>Tất cả trạng thái</option>
              <option value="approved" <?= $filterStatus === 'approved' ? 'selected' : '' ?>>Đã duyệt</option>
              <option value="draft" <?= $filterStatus === 'draft' ? 'selected' : '' ?>>Bản nháp / Tự động gốc</option>
              <option value="failed" <?= $filterStatus === 'failed' ? 'selected' : '' ?>>Lỗi trích xuất</option>
            </select>
          </form>
        </div>

        <!-- Flat Hairline List -->
        <div class="divide-y divide-outline-variant">
          <?php if (empty($documents)): ?>
            <div class="p-6 text-center text-[13.5px] text-on-surface-variant">
              Không tìm thấy tài liệu nào phù hợp bộ lọc.
            </div>
          <?php else: ?>
            <?php foreach ($documents as $doc): ?>
              <?php if ($filterDocId && (int) $doc['id'] !== $filterDocId) continue; ?>
              <?php
                $wordCount = count(preg_split('/\s+/u', trim((string) $doc['content']), -1, PREG_SPLIT_NO_EMPTY) ?: []);
                $firstSummary = $doc['summaries'][0] ?? null;
                $docStatus = $firstSummary['status'] ?? 'draft';
              ?>
              <article data-doc-row data-doc-title="<?= h($doc['title']) ?>" class="p-4 hover:bg-surface-container-low/50 transition-colors">
                <div class="flex items-start justify-between gap-3">
                  <div class="space-y-1">
                    <div class="flex items-center gap-2 flex-wrap">
                      <span class="font-mono text-[12px] text-primary font-medium">[DOC-<?= (int) $doc['id'] ?>]</span>
                      <span class="font-semibold text-[14px] text-on-surface"><?= h($doc['title']) ?></span>
                    </div>
                    <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11.5px] text-on-surface-variant">
                      <span><?= number_format($wordCount) ?> từ</span>
                      <span>•</span>
                      <span>Nguồn: <?= h($doc['source_info'] ?: 'Không ghi') ?></span>
                      <span>•</span>
                      <span><?= h($doc['usage_rights']) ?></span>
                    </div>
                  </div>
                  <div class="flex items-center gap-1.5 shrink-0">
                    <form method="post" action="?action=summarize" class="inline-flex items-center gap-1" data-loading-text="Đang tạo bản tóm tắt mới...">
                      <input type="hidden" name="document_id" value="<?= (int) $doc['id'] ?>"/>
                      <input type="hidden" name="request_id" value="<?= h('req-' . bin2hex(random_bytes(6))) ?>"/>
                      <input type="number" name="max_items" min="1" max="30" value="" placeholder="Tự động" title="Số luận điểm (để trống = tự động)" class="w-16 px-1.5 py-1 rounded border border-outline-variant bg-surface-container-lowest text-center font-mono text-[11.5px] text-on-surface placeholder:font-sans placeholder:text-outline"/>
                      <button type="submit" class="px-2.5 py-1 rounded border border-outline-variant bg-surface-container-lowest hover:bg-surface-container text-[12px] font-medium text-on-surface whitespace-nowrap">+ Tóm tắt mới</button>
                    </form>
                    <button type="button" onclick="const f = document.getElementById('edit-doc-<?= (int) $doc['id'] ?>'); f.hidden = !f.hidden;" class="p-1.5 rounded border border-outline-variant bg-surface-container-lowest hover:bg-surface-container text-on-surface-variant hover:text-primary" title="Sửa thông tin tài liệu">
                      <span class="material-symbols-outlined text-[15px]">edit</span>
                    </button>
                    <form method="post" action="?action=delete_document" onsubmit="return confirm('Xóa tài liệu này và toàn bộ bản tóm tắt liên quan?');">
                      <input type="hidden" name="document_id" value="<?= (int) $doc['id'] ?>"/>
                      <button type="submit" class="p-1.5 rounded border border-outline-variant bg-surface-container-lowest hover:bg-error-container/40 text-outline hover:text-error" title="Xóa tài liệu">
                        <span class="material-symbols-outlined text-[15px]">delete_outline</span>
                      </button>
                    </form>
                  </div>
                </div>

                <!-- Inline Edit Document Form (collapsed by default) -->
                <form id="edit-doc-<?= (int) $doc['id'] ?>" method="post" action="?action=update_document" hidden class="mt-3 p-3 bg-surface-container-low/60 border border-outline-variant rounded space-y-2">
                  <input type="hidden" name="document_id" value="<?= (int) $doc['id'] ?>"/>
                  <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                    <input type="text" name="title" value="<?= h($doc['title']) ?>" required maxlength="255" placeholder="Tiêu đề" class="bg-surface-container-lowest border border-outline-variant rounded px-2 py-1 text-[12.5px]"/>
                    <input type="text" name="source_info" value="<?= h($doc['source_info']) ?>" maxlength="500" placeholder="Nguồn" class="bg-surface-container-lowest border border-outline-variant rounded px-2 py-1 text-[12.5px]"/>
                    <input type="text" name="usage_rights" value="<?= h($doc['usage_rights']) ?>" required maxlength="255" placeholder="Quyền sử dụng" class="bg-surface-container-lowest border border-outline-variant rounded px-2 py-1 text-[12.5px]"/>
                  </div>
                  <div class="flex justify-end gap-2">
                    <button type="button" onclick="this.closest('form').hidden = true;" class="px-2.5 py-1 text-[12px] text-on-surface-variant hover:text-on-surface">Hủy</button>
                    <button type="submit" class="px-3 py-1 rounded bg-primary-container text-on-primary text-[12px] font-medium">Lưu thay đổi</button>
                  </div>
                </form>

                <!-- Sub-rows: summary versions -->
                <?php if (!empty($doc['summaries'])): ?>
                  <div class="mt-3 pt-2.5 border-t border-outline-variant/60 space-y-2 pl-3 border-l-2 border-primary">
                    <?php foreach ($doc['summaries'] as $sum): ?>
                      <?php
                        $isApp = $sum['status'] === 'approved';
                        $isFail = $sum['status'] === 'failed';
                      ?>
                      <div class="flex items-center justify-between gap-2 flex-wrap text-[12px]">
                        <div class="flex items-center gap-2 flex-wrap">
                          <?php if ($isApp): ?>
                            <span class="inline-flex items-center gap-1.5 bg-surface-container-lowest border border-outline-variant px-2 py-0.5 rounded">
                              <span class="w-1.5 h-1.5 rounded-full bg-secondary"></span>
                              <span class="text-secondary font-medium">Đã duyệt</span>
                            </span>
                          <?php elseif ($isFail): ?>
                            <span class="inline-flex items-center gap-1.5 bg-error-container/30 border border-error/30 px-2 py-0.5 rounded">
                              <span class="w-1.5 h-1.5 rounded-full bg-error"></span>
                              <span class="text-error font-medium">Lỗi Python</span>
                            </span>
                          <?php else: ?>
                            <span class="inline-flex items-center gap-1.5 bg-surface-container-lowest border border-outline-variant px-2 py-0.5 rounded">
                              <span class="w-1.5 h-1.5 rounded-full bg-[#D97706]"></span>
                              <span class="text-[#B45309] font-medium"><?= $sum['origin'] === 'auto' ? 'Bản tự động (Gốc)' : 'Bản nháp' ?></span>
                            </span>
                          <?php endif; ?>
                          <span class="text-on-surface font-medium">
                            Phiên bản #<?= (int) $sum['id'] ?> (<?= $sum['origin'] === 'auto' ? 'TextRank tự động' : 'Hiệu đính' ?>)
                          </span>
                        </div>

                        <div class="flex items-center gap-3 text-[12px]">
                          <a href="?page=summary&id=<?= (int) $sum['id'] ?>" class="text-on-surface-variant hover:text-primary inline-flex items-center gap-1">
                            <span class="material-symbols-outlined text-[15px]">edit</span> Hiệu đính
                          </a>
                          <a href="?page=compare&id=<?= (int) $sum['id'] ?>" class="text-on-surface-variant hover:text-primary inline-flex items-center gap-1">
                            <span class="material-symbols-outlined text-[15px]">compare_arrows</span> So sánh
                          </a>
                          <?php if ($isApp && !empty($sum['share_token'])): ?>
                            <a href="?page=share&token=<?= h($sum['share_token']) ?>" class="text-primary hover:underline inline-flex items-center gap-1 font-medium">
                              <span class="material-symbols-outlined text-[15px]">share</span> Chia sẻ
                            </a>
                          <?php endif; ?>
                          <?php if ($isFail): ?>
                            <form method="post" action="?action=summarize" style="display:inline;" data-loading-text="Đang thử lại...">
                              <input type="hidden" name="document_id" value="<?= (int) $doc['id'] ?>"/>
                              <input type="hidden" name="request_id" value="<?= h($sum['request_id']) ?>"/>
                              <input type="hidden" name="max_items" value="4"/>
                              <button type="submit" class="text-primary font-medium inline-flex items-center gap-1">
                                <span class="material-symbols-outlined text-[15px]">refresh</span> Thử lại
                              </button>
                            </form>
                          <?php endif; ?>
                          <form method="post" action="?action=delete_summary" style="display:inline;" onsubmit="return confirm('Xóa bản tóm tắt #<?= (int) $sum['id'] ?>?');">
                            <input type="hidden" name="summary_id" value="<?= (int) $sum['id'] ?>"/>
                            <button type="submit" class="text-outline hover:text-error inline-flex items-center" title="Xóa bản tóm tắt">
                              <span class="material-symbols-outlined text-[15px]">delete_outline</span>
                            </button>
                          </form>
                        </div>
                      </div>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>
              </article>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>

    </div>
  </div>
</div>
