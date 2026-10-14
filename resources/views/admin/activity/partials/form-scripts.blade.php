@push('styles')
  <link href="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.snow.css" rel="stylesheet">
@endpush

@push('scripts')
  <script src="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.js"></script>
  <script>
    const ATTACHMENT_TYPES = {
      pdf: { label: 'PDF document', icon: 'bi-file-earmark-pdf', accept: '.pdf' },
      doc: { label: 'Word document', icon: 'bi-file-earmark-word', accept: '.doc,.docx' },
      image: { label: 'Image / photo', icon: 'bi-image', accept: 'image/png,image/jpeg,image/webp,image/gif' },
      link: { label: 'Web link', icon: 'bi-link-45deg', accept: null },
      report: { label: 'Report / publication', icon: 'bi-journal-text', accept: '.pdf,.doc,.docx,image/*' },
      other: { label: 'Other', icon: 'bi-paperclip', accept: '.pdf,.doc,.docx,image/*' },
    };
    let attachmentRowIndex = 0;

    document.addEventListener('DOMContentLoaded', function () {
      const form = document.getElementById('activityForm');
      const hiddenDescription = document.getElementById('description');
      const descriptionError = document.getElementById('descriptionError');

      const quill = new Quill('#quill-editor', {
        theme: 'snow',
        placeholder: 'Describe the objectives, participating departments, outcomes and impact…',
        modules: {
          toolbar: [
            [{ header: [2, 3, false] }],
            ['bold', 'italic', 'underline', 'strike'],
            [{ list: 'ordered' }, { list: 'bullet' }],
            ['link', 'blockquote'],
            ['clean'],
          ],
        },
      });
      window.activityQuill = quill;

      const syncDescription = () => {
        hiddenDescription.value = quill.getText().trim() ? quill.root.innerHTML : '';
      };
      quill.on('text-change', () => {
        syncDescription();
        if (hiddenDescription.value) {
          descriptionError.classList.add('d-none');
        }
      });

      form.addEventListener('submit', function (event) {
        syncDescription();
        if (!hiddenDescription.value) {
          event.preventDefault();
          descriptionError.classList.remove('d-none');
          document.getElementById('section-basics').scrollIntoView({ behavior: 'smooth', block: 'start' });
          quill.focus();
          return;
        }
        const button = document.getElementById('activitySubmitButton');
        button.disabled = true;
        button.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Saving…';
      });

      // Live character counters
      document.querySelectorAll('[data-counter-for]').forEach(counter => {
        const field = document.getElementById(counter.dataset.counterFor);
        const max = Number(counter.dataset.max);
        const update = () => {
          counter.textContent = `${field.value.length} / ${max}`;
          counter.classList.toggle('is-over', field.value.length > max * 0.9);
        };
        field.addEventListener('input', update);
        update();
      });

      // Start with one empty evidence row on new activities, the empty notice on edits
      if (document.querySelector('.existing-attachment')) {
        document.getElementById('noAttachmentsNotice').style.display = 'block';
      } else {
        addDynamicAttachmentRow();
      }
    });

    function escapeHtml(text) {
      const div = document.createElement('div');
      div.textContent = text ?? '';
      return div.innerHTML;
    }

    // Kept for the AI generator, which checks predefined tags programmatically; styling is pure CSS.
    function toggleTagPill() {}

    function addCustomTag(providedTag) {
      const input = document.getElementById('customTagInput');
      const tagText = (providedTag || input.value).trim().slice(0, 50);
      if (!tagText) {
        return;
      }

      const predefined = [...document.querySelectorAll('.tag-checkbox')]
        .find(cb => cb.value.toLowerCase() === tagText.toLowerCase());
      const duplicate = [...document.querySelectorAll('#customTagsList input[name="tags[]"]')]
        .some(item => item.value.toLowerCase() === tagText.toLowerCase());

      if (predefined) {
        predefined.checked = true;
      } else if (!duplicate) {
        const badge = document.createElement('span');
        badge.className = 'custom-tag-badge';
        badge.innerHTML = `
          <input type="hidden" name="tags[]" value="${escapeHtml(tagText)}" />
          <span>#${escapeHtml(tagText)}</span>
          <button type="button" class="btn-close" aria-label="Remove tag" onclick="this.closest('.custom-tag-badge').remove()"></button>
        `;
        document.getElementById('customTagsList').appendChild(badge);
      }

      if (!providedTag) {
        input.value = '';
      }
    }

    function toggleExistingAttachmentDelete(attId) {
      const checkbox = document.getElementById('del_att_' + attId);
      const row = document.getElementById('existing_att_row_' + attId);
      const btn = document.getElementById('del_att_btn_' + attId);
      checkbox.checked = !checkbox.checked;
      row.classList.toggle('is-removed', checkbox.checked);
      btn.className = checkbox.checked ? 'btn btn-sm btn-danger' : 'btn btn-sm btn-outline-danger';
      btn.innerHTML = checkbox.checked ? '<i class="bi bi-arrow-counterclockwise"></i>' : '<i class="bi bi-trash"></i>';
      btn.title = checkbox.checked ? 'Undo remove' : 'Remove on save';
    }

    function addDynamicAttachmentRow(defaults = {}) {
      const container = document.getElementById('dynamicAttachmentsContainer');
      document.getElementById('noAttachmentsNotice').style.display = 'none';

      const idx = attachmentRowIndex++;
      const type = ATTACHMENT_TYPES[defaults.type] ? defaults.type : 'pdf';
      const options = Object.entries(ATTACHMENT_TYPES)
        .map(([value, meta]) => `<option value="${value}" ${value === type ? 'selected' : ''}>${meta.label}</option>`)
        .join('');

      const row = document.createElement('div');
      row.className = 'attachment-row';
      row.id = `attachment_row_${idx}`;
      row.innerHTML = `
        <div class="row g-2 align-items-end">
          <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Type</label>
            <select name="attachments[${idx}][type]" class="form-select form-select-sm" onchange="handleAttachmentTypeChange(${idx}, this.value)">${options}</select>
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-semibold mb-1">Caption</label>
            <input type="text" name="attachments[${idx}][title]" maxlength="255" class="form-control form-control-sm" placeholder="e.g. Event photos, Final report" value="${escapeHtml(defaults.title || '')}" />
          </div>
          <div class="col-md-4" id="attachment_source_${idx}">${renderAttachmentSourceInput(idx, type, defaults.url || '')}</div>
          <div class="col-md-1 text-md-end">
            <button type="button" class="btn btn-sm btn-outline-danger w-100" title="Remove row" onclick="removeAttachmentRow('attachment_row_${idx}')">
              <i class="bi bi-x-lg"></i>
            </button>
          </div>
        </div>
      `;
      container.appendChild(row);

      return row;
    }

    function renderAttachmentSourceInput(idx, type, url = '') {
      const meta = ATTACHMENT_TYPES[type] ?? ATTACHMENT_TYPES.other;

      if (type === 'link') {
        return `
          <label class="form-label small fw-semibold mb-1">URL</label>
          <div class="input-group input-group-sm">
            <span class="input-group-text"><i class="bi bi-globe"></i></span>
            <input type="url" name="attachments[${idx}][url]" class="form-control" placeholder="https://…" value="${escapeHtml(url)}" />
          </div>
        `;
      }

      return `
        <label class="form-label small fw-semibold mb-1">File <span class="text-secondary fw-normal">· max 25 MB</span></label>
        <input type="file" name="attachments[${idx}][file]" class="form-control form-control-sm" accept="${meta.accept}" />
      `;
    }

    function handleAttachmentTypeChange(idx, newType) {
      document.getElementById(`attachment_source_${idx}`).innerHTML = renderAttachmentSourceInput(idx, newType);
    }

    function removeAttachmentRow(rowId) {
      document.getElementById(rowId)?.remove();
      if (!document.getElementById('dynamicAttachmentsContainer').children.length) {
        document.getElementById('noAttachmentsNotice').style.display = 'block';
      }
    }

    /**
     * Put an already chosen File into a new evidence row (used by the AI generator).
     */
    function attachFileToNewRow(file, title = '') {
      const type = file.type.startsWith('image/') ? 'image'
        : file.type === 'application/pdf' ? 'pdf'
        : /\.(docx?)$/i.test(file.name) ? 'doc' : 'other';
      const row = addDynamicAttachmentRow({ type, title: title || file.name });
      const input = row.querySelector('input[type="file"]');
      const transfer = new DataTransfer();
      transfer.items.add(file);
      input.files = transfer.files;
    }
  </script>
@endpush
