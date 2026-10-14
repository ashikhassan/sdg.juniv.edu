<!-- AI Generator Card & Modal Partial -->
<div class="ai-banner d-flex flex-wrap align-items-center gap-3 mb-4">
  <span class="ai-icon"><i class="bi bi-stars"></i></span>
  <div class="flex-grow-1" style="min-width: 220px;">
    <div class="fw-bold text-body-emphasis">Fill this form with AI</div>
    <div class="small text-secondary">Upload a report, photo or link and get a draft title, summary, description, types, tags and SDGs to review.</div>
  </div>
  <button type="button" class="btn btn-primary rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#aiGenerateModal">
    <i class="bi bi-magic me-1"></i> Auto-fill with AI
  </button>
</div>

<!-- Modal -->
<div class="modal fade" id="aiGenerateModal" tabindex="-1" aria-labelledby="aiGenerateModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content shadow border-0">
      <div class="modal-header bg-primary text-white py-3">
        <h5 class="modal-title fw-bold d-flex align-items-center gap-2" id="aiGenerateModalLabel">
          <i class="bi bi-stars text-warning"></i>
          <span>Generate Activity with AI</span>
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <div class="modal-body p-4">
        <p class="text-secondary small mb-3">
          Select an input source below. The system will analyze the source content, synthesize a professional title & description, identify relevant UN Sustainable Development Goals, and suggest activity classifications.
        </p>

        <!-- Source Tabs -->
        <ul class="nav nav-pills nav-fill mb-3" id="aiSourceTab" role="tablist">
          <li class="nav-item" role="presentation">
            <button class="nav-link active fw-semibold" id="tab-file-btn" data-bs-toggle="pill" data-bs-target="#tab-file" type="button" role="tab">
              <i class="bi bi-file-earmark-arrow-up me-1"></i> Upload File / Image
            </button>
          </li>
          <li class="nav-item" role="presentation">
            <button class="nav-link fw-semibold" id="tab-url-btn" data-bs-toggle="pill" data-bs-target="#tab-url" type="button" role="tab">
              <i class="bi bi-link-45deg me-1"></i> Web Link / URL
            </button>
          </li>
          <li class="nav-item" role="presentation">
            <button class="nav-link fw-semibold" id="tab-text-btn" data-bs-toggle="pill" data-bs-target="#tab-text" type="button" role="tab">
              <i class="bi bi-textarea-t me-1"></i> Paste Text / Notes
            </button>
          </li>
        </ul>

        <div class="tab-content border rounded p-3 bg-body-tertiary mb-3" id="aiSourceTabContent">
          <!-- File / Image Upload Tab -->
          <div class="tab-pane fade show active" id="tab-file" role="tabpanel">
            <div class="mb-3">
              <label for="aiSourceFile" class="form-label fw-semibold">
                Select Document or Media File <span class="text-danger">*</span>
              </label>
              <input
                type="file"
                class="form-control"
                id="aiSourceFile"
                accept=".pdf,.doc,.docx,.txt,.md,.png,.jpg,.jpeg,.webp,.gif"
              />
              <div class="form-text small mt-1">
                Supported formats: <strong>PDF, Word (.doc, .docx), Text (.txt, .md)</strong>, and <strong>Images (JPG, PNG, WebP)</strong> (Max 25MB).
              </div>
            </div>
            <div class="form-check">
              <input class="form-check-input" type="checkbox" id="aiAttachFileCheck" checked />
              <label class="form-check-label small" for="aiAttachFileCheck">
                Also attach this file into the form's <strong>Evidence Attachments</strong> list
              </label>
            </div>
          </div>

          <!-- Web Link / URL Tab -->
          <div class="tab-pane fade" id="tab-url" role="tabpanel">
            <div class="mb-2">
              <label for="aiSourceUrl" class="form-label fw-semibold">
                Web Page / News Article URL <span class="text-danger">*</span>
              </label>
              <div class="input-group">
                <span class="input-group-text"><i class="bi bi-globe"></i></span>
                <input
                  type="url"
                  class="form-control"
                  id="aiSourceUrl"
                  placeholder="https://juniv.edu/department/news/activity-seminar-2026"
                />
              </div>
              <div class="form-text small mt-1">
                The AI will fetch and parse the text content and metadata from the given public web link.
              </div>
            </div>
          </div>

          <!-- Raw Text / Notes Tab -->
          <div class="tab-pane fade" id="tab-text" role="tabpanel">
            <div class="mb-2">
              <label for="aiSourceRawText" class="form-label fw-semibold">
                Paste Notice, Minutes, or Rough Notes <span class="text-danger">*</span>
              </label>
              <textarea
                class="form-control"
                id="aiSourceRawText"
                rows="5"
                placeholder="Paste event circular, meeting minutes, press release, or outline of what took place..."
              ></textarea>
              <div class="form-text small mt-1">
                Provide as much raw context as available to generate high-fidelity title, description, and SDGs.
              </div>
            </div>
          </div>
        </div>

        <!-- Optional Hint Field -->
        <div class="mb-3">
          <label for="aiHintTitle" class="form-label fw-semibold small text-secondary">
            Optional Topic / Title Hint (Optional)
          </label>
          <input
            type="text"
            class="form-control form-control-sm"
            id="aiHintTitle"
            placeholder="e.g. World Health Day Camp by Department of Pharmacy"
          />
        </div>

        <!-- Status & Error Box -->
        <div id="aiModalAlert" class="alert alert-info py-2 px-3 small mb-0" style="display: none;" role="alert">
          <div class="d-flex align-items-center gap-2">
            <div class="spinner-border spinner-border-sm" id="aiModalSpinner" role="status" style="display: none;"></div>
            <i class="bi bi-info-circle-fill" id="aiModalAlertIcon"></i>
            <span id="aiModalAlertText"></span>
          </div>
        </div>
      </div>

      <div class="modal-footer bg-body-tertiary py-2">
        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-primary btn-sm px-4 fw-semibold" id="btnRunAiGenerate" onclick="executeAiActivityGeneration()">
          <i class="bi bi-stars me-1"></i> Generate & Apply
        </button>
      </div>
    </div>
  </div>
</div>

<script>
  async function executeAiActivityGeneration() {
    const activeTab = document.querySelector('#aiSourceTab .nav-link.active')?.id;
    const fileInput = document.getElementById('aiSourceFile');
    const urlInput = document.getElementById('aiSourceUrl');
    const textInput = document.getElementById('aiSourceRawText');
    const hintInput = document.getElementById('aiHintTitle');

    const alertBox = document.getElementById('aiModalAlert');
    const alertText = document.getElementById('aiModalAlertText');
    const spinner = document.getElementById('aiModalSpinner');
    const alertIcon = document.getElementById('aiModalAlertIcon');
    const btnRun = document.getElementById('btnRunAiGenerate');

    const formData = new FormData();
    let hasPayload = false;

    if (activeTab === 'tab-file-btn') {
      if (!fileInput || !fileInput.files || fileInput.files.length === 0) {
        showModalError('Please choose a file (PDF, Word, or Image) to upload.');
        return;
      }
      formData.append('file', fileInput.files[0]);
      hasPayload = true;
    } else if (activeTab === 'tab-url-btn') {
      const url = urlInput ? urlInput.value.trim() : '';
      if (!url) {
        showModalError('Please enter a valid web page or article URL.');
        return;
      }
      formData.append('url', url);
      hasPayload = true;
    } else if (activeTab === 'tab-text-btn') {
      const text = textInput ? textInput.value.trim() : '';
      if (!text) {
        showModalError('Please paste some text, notes, or circular content.');
        return;
      }
      formData.append('raw_text', text);
      hasPayload = true;
    }

    if (!hasPayload) {
      showModalError('Please provide content to analyze.');
      return;
    }

    if (hintInput && hintInput.value.trim()) {
      formData.append('hint_title', hintInput.value.trim());
    }

    // Set loading state
    btnRun.disabled = true;
    spinner.style.display = 'inline-block';
    alertIcon.style.display = 'none';
    alertBox.style.display = 'block';
    alertBox.className = 'alert alert-info py-2 px-3 small mb-0';
    alertText.innerHTML = 'Analyzing source content with AI Model and generating activity attributes...';

    try {
      const response = await fetch("{{ route('activities.ai-generate') }}", {
        method: 'POST',
        headers: {
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json'
        },
        body: formData
      });

      const data = await response.json();

      if (!response.ok || !data.success) {
        throw new Error(data.message || 'AI generation failed. Please try again.');
      }

      // 1. Populate Title
      const titleInput = document.getElementById('title');
      if (titleInput && data.title) {
        titleInput.value = data.title;
      }

      // 2. Populate Intro / Summary
      const introInput = document.getElementById('intro');
      if (introInput && data.intro) {
        introInput.value = data.intro;
      }

      // 3. Populate Description (Quill Editor & Hidden Textarea)
      if (data.description) {
        if (window.activityQuill) {
          // Quill's clipboard keeps only supported formats, so untrusted AI HTML cannot inject scripts.
          window.activityQuill.setContents([]);
          window.activityQuill.clipboard.dangerouslyPasteHTML(0, data.description);
        }
      }

      // 4. Populate Tags (Predefined & Custom)
      if (Array.isArray(data.tags) && data.tags.length > 0) {
        data.tags.forEach(tag => {
          let matched = false;
          document.querySelectorAll('.tag-checkbox').forEach(cb => {
            if (cb.value.toLowerCase() === tag.toLowerCase()) {
              cb.checked = true;
              if (typeof toggleTagPill === 'function') {
                toggleTagPill(cb);
              }
              matched = true;
            }
          });
          if (!matched && typeof addCustomTag === 'function') {
            addCustomTag(tag);
          }
        });
      }

      // 5. Add the source link as evidence when one was used
      if (data.evidence_url && typeof addDynamicAttachmentRow === 'function') {
        addDynamicAttachmentRow({ type: 'link', title: 'Source', url: data.evidence_url });
      }

      // 4. Populate Activity Types
      if (Array.isArray(data.activity_types) && data.activity_types.length > 0) {
        document.querySelectorAll('input[name="activity_types[]"]').forEach(cb => {
          cb.checked = data.activity_types.includes(cb.value);
        });
      }

      // 5. Populate SDGs
      if (Array.isArray(data.sdg_ids) && data.sdg_ids.length > 0) {
        // Uncheck all first
        document.querySelectorAll('.sdg-checkbox').forEach(cb => {
          cb.checked = false;
          if (typeof syncSdgCardState === 'function') {
            syncSdgCardState(cb.value);
          }
        });

        // Check recommended SDGs
        data.sdg_ids.forEach(id => {
          const cb = document.getElementById('sdg_input_' + id);
          if (cb) {
            cb.checked = true;
            if (typeof syncSdgCardState === 'function') {
              syncSdgCardState(id);
            }
          }
        });

        // Update notice on SDG card if available
        const sdgNotice = document.getElementById('aiSuggestionNotice');
        const sdgNoticeText = document.getElementById('aiNoticeText');
        if (sdgNotice && sdgNoticeText) {
          sdgNotice.style.display = 'block';
          sdgNotice.className = 'alert alert-success alert-dismissible fade show mb-3';
          const sdgBadges = data.sdg_ids.map(id => `<span class="badge bg-primary me-1">SDG ${id}</span>`).join(' ');
          sdgNoticeText.innerHTML = `<strong>AI suggested goals:</strong> ${sdgBadges}`;
        }
      }

      // 6. Keep the uploaded source file as evidence if requested
      const attachCheck = document.getElementById('aiAttachFileCheck');
      if (activeTab === 'tab-file-btn' && attachCheck?.checked && fileInput?.files.length && typeof attachFileToNewRow === 'function') {
        try {
          [...fileInput.files].forEach(file => attachFileToNewRow(file));
        } catch (e) {
          console.warn('Could not attach the source file:', e);
        }
      }

      // Close modal
      const modalEl = document.getElementById('aiGenerateModal');
      const modalInstance = bootstrap.Modal.getInstance(modalEl);
      if (modalInstance) {
        modalInstance.hide();
      }

      // Reset modal inputs
      if (fileInput) fileInput.value = '';
      if (urlInput) urlInput.value = '';
      if (textInput) textInput.value = '';
      if (hintInput) hintInput.value = '';
      alertBox.style.display = 'none';

      // Scroll smoothly to form top
      document.getElementById('activityForm')?.scrollIntoView({ behavior: 'smooth', block: 'start' });

      // Trigger temporary toast/alert on page
      renderFormSuccessNotification(data);

    } catch (err) {
      showModalError(err.message);
    } finally {
      spinner.style.display = 'none';
      btnRun.disabled = false;
    }
  }

  function showModalError(msg) {
    const alertBox = document.getElementById('aiModalAlert');
    const alertText = document.getElementById('aiModalAlertText');
    const spinner = document.getElementById('aiModalSpinner');
    const alertIcon = document.getElementById('aiModalAlertIcon');

    if (alertBox && alertText) {
      spinner.style.display = 'none';
      alertIcon.style.display = 'inline-block';
      alertBox.style.display = 'block';
      alertBox.className = 'alert alert-danger py-2 px-3 small mb-0';
      alertText.textContent = msg;
    }
  }

  function renderFormSuccessNotification(data) {
    const existingToast = document.getElementById('aiSuccessNotificationBanner');
    if (existingToast) {
      existingToast.remove();
    }

    const banner = document.createElement('div');
    banner.id = 'aiSuccessNotificationBanner';
    banner.className = 'alert alert-success alert-dismissible fade show shadow-sm mb-4';
    banner.role = 'alert';
    banner.innerHTML = `
      <div class="d-flex align-items-center gap-2">
        <i class="bi bi-check-circle-fill fs-4 text-success"></i>
        <div class="flex-grow-1">
          <strong>Draft filled by AI (${escapeHtml(data.provider || "AI")})</strong>
          <div class="small text-muted mt-1">
            Review the title, description, types, tags and SDGs before saving.
          </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    `;

    const form = document.getElementById('activityForm');
    if (form) {
      form.parentNode.insertBefore(banner, form);
    }
  }
</script>
