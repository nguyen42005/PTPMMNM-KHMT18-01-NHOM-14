document.addEventListener('DOMContentLoaded', () => {
  // 1. Highlight source segment & scroll smoothly
  const highlightSegment = (segmentId, triggerEl) => {
    document.querySelectorAll('.seg-row.is-highlighted').forEach((el) => {
      el.classList.remove('is-highlighted');
    });
    document.querySelectorAll('.item-block.is-active').forEach((el) => {
      el.classList.remove('is-active');
    });

    if (triggerEl) {
      const block = triggerEl.closest('.item-block');
      if (block) block.classList.add('is-active');
    }

    if (!segmentId) return;
    const target = document.getElementById('seg-' + segmentId);
    if (target) {
      target.classList.add('is-highlighted');
      target.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
  };

  document.querySelectorAll('[data-highlight-segment]').forEach((btn) => {
    btn.addEventListener('click', () => {
      highlightSegment(btn.getAttribute('data-highlight-segment'), btn);
    });
  });

  // 2. Input mode tabs on home page (Dán văn bản vs Tải tệp)
  const tabBtns = document.querySelectorAll('[data-tab-target]');
  tabBtns.forEach((btn) => {
    btn.addEventListener('click', () => {
      const targetId = btn.getAttribute('data-tab-target');
      tabBtns.forEach((b) => {
        b.classList.remove('bg-surface-container-lowest', 'text-primary', 'shadow-sm');
        b.classList.add('text-on-surface-variant');
        b.setAttribute('aria-selected', 'false');
      });
      btn.classList.add('bg-surface-container-lowest', 'text-primary', 'shadow-sm');
      btn.classList.remove('text-on-surface-variant');
      btn.setAttribute('aria-selected', 'true');

      document.querySelectorAll('[data-tab-panel]').forEach((panel) => {
        panel.hidden = panel.getAttribute('data-tab-panel') !== targetId;
      });
    });
  });

  // 3. Stepper (- / +) for max_items (empty = auto)
  const maxItemsInput = document.getElementById('max-items-input');
  document.querySelectorAll('[data-stepper]').forEach((btn) => {
    btn.addEventListener('click', () => {
      if (!maxItemsInput) return;
      const delta = parseInt(btn.getAttribute('data-stepper') || '0', 10);
      const max = parseInt(maxItemsInput.max || '30', 10);
      const raw = maxItemsInput.value.trim();
      if (raw === '') {
        maxItemsInput.value = delta > 0 ? '1' : '';
        return;
      }
      const next = parseInt(raw, 10) + delta;
      maxItemsInput.value = next < 1 ? '' : String(Math.min(max, next));
    });
  });

  // 4. Live character & word count for textarea
  const docTextarea = document.getElementById('doc-content');
  const charCountEl = document.getElementById('doc-char-count');
  if (docTextarea && charCountEl) {
    const updateStats = () => {
      const val = docTextarea.value.trim();
      const chars = docTextarea.value.length;
      const words = val ? val.split(/\s+/).length : 0;
      charCountEl.textContent = `${chars.toLocaleString('vi-VN')} ký tự • ~${words.toLocaleString('vi-VN')} từ`;
    };
    docTextarea.addEventListener('input', updateStats);
    updateStats();
  }

  // 5. Live inline document search filter
  const docSearch = document.getElementById('doc-search-input');
  if (docSearch) {
    docSearch.addEventListener('input', () => {
      const q = docSearch.value.trim().toLowerCase();
      document.querySelectorAll('[data-doc-row]').forEach((row) => {
        const text = (row.getAttribute('data-doc-title') || row.textContent || '').toLowerCase();
        const hide = q !== '' && !text.includes(q);
        row.style.display = hide ? 'none' : '';
      });
    });
  }

  // 6. Loading status indicator on form submit
  document.querySelectorAll('form[data-loading-text]').forEach((form) => {
    form.addEventListener('submit', () => {
      const msg = form.getAttribute('data-loading-text') || 'Đang xử lý...';
      const statusBox = document.getElementById('global-status');
      if (statusBox) {
        statusBox.textContent = msg;
        statusBox.hidden = false;
      }
    });
  });

  // 7. Add new summary item in editor
  const addItemBtn = document.getElementById('add-summary-item');
  const itemsContainer = document.getElementById('editable-items');
  const segmentOptionsTemplate = document.getElementById('segment-options-template');
  if (addItemBtn && itemsContainer && segmentOptionsTemplate) {
    addItemBtn.addEventListener('click', () => {
      const idx = itemsContainer.querySelectorAll('.item-block').length;
      const block = document.createElement('div');
      block.className = 'item-block py-3 border-b border-outline-variant';
      block.innerHTML = `
        <div class="flex items-center justify-between gap-2 mb-2">
          <span class="font-mono text-[11px] font-semibold text-primary uppercase">Ý #${idx + 1} (mới)</span>
          <button type="button" class="text-outline hover:text-error text-[12px]" onclick="this.closest('.item-block').remove()">Xóa</button>
        </div>
        <textarea name="items[${idx}][content]" rows="2" class="w-full bg-surface-container-lowest border border-outline-variant rounded p-2 text-[13.5px] text-on-surface focus:outline-none focus:border-primary-container mb-2" placeholder="Nhập nội dung ý tóm tắt..."></textarea>
        <select name="items[${idx}][segment_id]" class="w-full bg-surface-container-low border border-outline-variant rounded px-2.5 py-1.5 text-[12.5px] text-on-surface">${segmentOptionsTemplate.innerHTML}</select>
      `;
      itemsContainer.appendChild(block);
      block.querySelector('textarea')?.focus();
    });
  }

  // 8. Copy share link button
  document.querySelectorAll('[data-copy-url]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const rel = btn.getAttribute('data-copy-url');
      const fullUrl = new URL(rel, window.location.href).toString();
      try {
        await navigator.clipboard.writeText(fullUrl);
        const old = btn.innerHTML;
        btn.textContent = 'Đã sao chép';
        setTimeout(() => { btn.innerHTML = old; }, 1800);
      } catch {
        prompt('Sao chép đường dẫn chia sẻ:', fullUrl);
      }
    });
  });
});
