@extends('admin.master')

@section('title', 'AI Model & Credential Settings')

@php
  $currentProvider = old('ai_provider', $settings['ai_provider'] ?? 'gemini');
  $providerMeta = [
    'gemini' => [
      'icon' => 'bi-stars', 'color' => 'warning', 'models' => 'Gemini 1.5 / 2.x', 'secret' => 'gemini_api_key',
      'fields' => [
        ['gemini_api_key', 'API key', 'secret', 'AIzaSy…', 'Create one in Google AI Studio.'],
        ['gemini_model', 'Model', 'text', 'gemini-1.5-flash', null],
      ],
    ],
    'openai' => [
      'icon' => 'bi-cpu', 'color' => 'success', 'models' => 'GPT-4o / 4o-mini', 'secret' => 'openai_api_key',
      'fields' => [
        ['openai_api_key', 'API key', 'secret', 'sk-proj-…', 'From platform.openai.com → API keys.'],
        ['openai_model', 'Model', 'text', 'gpt-4o-mini', null],
      ],
    ],
    'claude' => [
      'icon' => 'bi-chat-square-quote', 'color' => 'danger', 'models' => 'Claude Sonnet / Haiku', 'secret' => 'claude_api_key',
      'fields' => [
        ['claude_api_key', 'API key', 'secret', 'sk-ant-…', 'From console.anthropic.com → API keys.'],
        ['claude_model', 'Model', 'text', 'claude-3-5-haiku-latest', null],
      ],
    ],
    'local_llm' => [
      'icon' => 'bi-hdd-network', 'color' => 'info', 'models' => 'Ollama / vLLM / LM Studio', 'secret' => null,
      'fields' => [
        ['local_llm_url', 'OpenAI-compatible endpoint', 'url', 'http://127.0.0.1:11434/v1', 'Ollama serves this at http://127.0.0.1:11434/v1'],
        ['local_llm_model', 'Model', 'text', 'llama3.2', 'Installed model tag, e.g. llama3.2 or mistral.'],
        ['local_llm_api_key', 'API key', 'secret', 'optional', 'Only if your server requires one.'],
      ],
    ],
  ];
  $isConfigured = fn (string $provider): bool => $provider === 'local_llm'
    ? filled($settings['local_llm_url'] ?? null)
    : filled($secretHints[$providerMeta[$provider]['secret']] ?? null);
@endphp

@section('main')
<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="form-shell d-flex flex-wrap justify-content-between align-items-end gap-2">
        <div>
          <h1 class="mb-0 fs-3">AI Model &amp; Credential Settings</h1>
          <p class="page-subtitle">
            Provider used for SDG suggestions and AI auto-fill, plus login bot protection.
            @if ($lastUpdate)
              Last changed {{ $lastUpdate->created_at->diffForHumans() }} by {{ $lastUpdate->user?->name ?? 'System' }}.
            @endif
          </p>
        </div>
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item active" aria-current="page">AI Settings</li>
          </ol>
        </nav>
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid">
      <div class="form-shell">

        @if (session('success'))
          <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
          </div>
        @endif

        @if ($errors->any())
          <div class="alert alert-danger border-0 shadow-sm" role="alert">
            <ul class="mb-0">
              @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div>
        @endif

        <form action="{{ route('settings.update') }}" method="POST" id="settingsForm" autocomplete="off">
          @csrf

          {{-- 1. Provider --}}
          <section class="form-section">
            <div class="form-section-header">
              <span class="step-badge"><i class="bi bi-robot"></i></span>
              <div>
                <h2 class="section-title">Active AI provider</h2>
                <p class="section-help">If the provider is unreachable or has no key, the portal falls back to keyword matching.</p>
              </div>
            </div>
            <div class="form-section-body">
              <div class="row g-3">
                @foreach ($providers as $code => $label)
                  @php($meta = $providerMeta[$code])
                  <div class="col-sm-6 col-lg-3">
                    <input class="choice-chip-input" type="radio" name="ai_provider" id="provider_{{ $code }}" value="{{ $code }}" @checked($currentProvider === $code) onchange="showProviderPanel('{{ $code }}')">
                    <label class="provider-option" for="provider_{{ $code }}">
                      <span class="provider-icon text-{{ $meta['color'] }} bg-{{ $meta['color'] }}-subtle"><i class="bi {{ $meta['icon'] }}"></i></span>
                      <span class="fw-semibold text-body-emphasis">{{ Str::before($label, ' (') }}</span>
                      <small class="text-secondary">{{ $meta['models'] }}</small>
                      <span class="mt-2 small {{ $isConfigured($code) ? 'text-success' : 'text-secondary' }}">
                        <i class="bi {{ $isConfigured($code) ? 'bi-check-circle-fill' : 'bi-dash-circle' }} me-1"></i>{{ $isConfigured($code) ? 'Configured' : 'Not configured' }}
                      </span>
                    </label>
                  </div>
                @endforeach
              </div>
            </div>
          </section>

          {{-- 2. Credentials for the selected provider --}}
          <section class="form-section">
            <div class="form-section-header">
              <span class="step-badge"><i class="bi bi-key"></i></span>
              <div class="flex-grow-1">
                <h2 class="section-title">Credentials</h2>
                <p class="section-help">Keys are stored encrypted and are never shown again. Leave a key field blank to keep the saved one.</p>
              </div>
              <button type="button" class="btn btn-sm btn-outline-primary rounded-pill" id="btnTestConnection" onclick="testConnection()">
                <i class="bi bi-lightning-charge me-1"></i>Test connection
              </button>
            </div>
            <div class="form-section-body">
              <div id="testResultArea" class="mb-3" style="display: none;" role="status"></div>

              @foreach ($providerMeta as $code => $meta)
                <div class="provider-panel" data-provider-panel="{{ $code }}" @if ($currentProvider !== $code) hidden @endif>
                  <div class="row g-3">
                    @foreach ($meta['fields'] as [$field, $fieldLabel, $type, $placeholder, $help])
                      <div class="{{ $type === 'secret' ? 'col-md-7' : 'col-md-5' }}">
                        <label for="{{ $field }}" class="form-label form-label-strong">{{ $fieldLabel }}</label>
                        @if ($type === 'secret')
                          <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-shield-lock"></i></span>
                            <input
                              type="password"
                              class="form-control @error($field) is-invalid @enderror"
                              id="{{ $field }}"
                              name="{{ $field }}"
                              autocomplete="new-password"
                              placeholder="{{ $secretHints[$field] ? 'Saved '.$secretHints[$field].' · type to replace' : $placeholder }}"
                            >
                            <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('{{ $field }}', this)" aria-label="Show or hide key"><i class="bi bi-eye"></i></button>
                          </div>
                          <div class="d-flex flex-wrap justify-content-between gap-2 mt-1">
                            <small class="text-secondary">{{ $help }}</small>
                            @if ($secretHints[$field])
                              <div class="form-check form-check-inline m-0 small">
                                <input class="form-check-input" type="checkbox" name="clear_secrets[]" value="{{ $field }}" id="clear_{{ $field }}">
                                <label class="form-check-label text-danger" for="clear_{{ $field }}">Remove saved key</label>
                              </div>
                            @endif
                          </div>
                        @else
                          <input
                            type="{{ $type }}"
                            class="form-control @error($field) is-invalid @enderror"
                            id="{{ $field }}"
                            name="{{ $field }}"
                            value="{{ old($field, $settings[$field] ?? '') }}"
                            placeholder="{{ $placeholder }}"
                          >
                          @if ($help)
                            <small class="text-secondary">{{ $help }}</small>
                          @endif
                        @endif
                        @error($field)
                          <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                      </div>
                    @endforeach
                  </div>
                </div>
              @endforeach
            </div>
          </section>

          {{-- 3. Turnstile --}}
          <section class="form-section">
            <div class="form-section-header">
              <span class="step-badge"><i class="bi bi-shield-check"></i></span>
              <div class="flex-grow-1">
                <h2 class="section-title">Cloudflare Turnstile</h2>
                <p class="section-help">Bot protection on login and registration. Keys from the <a href="https://dash.cloudflare.com/?to=/:account/turnstile" target="_blank" rel="noopener noreferrer">Cloudflare dashboard</a>.</p>
              </div>
              <div class="form-check form-switch m-0">
                <input class="form-check-input" type="checkbox" role="switch" id="turnstile_enabled" name="turnstile_enabled" value="1" @checked(old('turnstile_enabled', $turnstileEnabled))>
                <label class="form-check-label small fw-semibold" for="turnstile_enabled">Enabled</label>
              </div>
            </div>
            <div class="form-section-body">
              <div class="row g-3">
                <div class="col-md-5">
                  <label for="turnstile_site_key" class="form-label form-label-strong">Site key <span class="text-secondary fw-normal">· public</span></label>
                  <input type="text" class="form-control @error('turnstile_site_key') is-invalid @enderror" id="turnstile_site_key" name="turnstile_site_key" value="{{ old('turnstile_site_key', $settings['turnstile_site_key'] ?? '') }}" placeholder="{{ config('services.turnstile.key') ? 'Using .env value' : '0x4AAAA…' }}">
                </div>
                <div class="col-md-7">
                  <label for="turnstile_secret_key" class="form-label form-label-strong">Secret key</label>
                  <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-shield-lock"></i></span>
                    <input
                      type="password"
                      class="form-control"
                      id="turnstile_secret_key"
                      name="turnstile_secret_key"
                      autocomplete="new-password"
                      placeholder="{{ $secretHints['turnstile_secret_key'] ? 'Saved '.$secretHints['turnstile_secret_key'].' · type to replace' : (config('services.turnstile.secret') ? 'Using .env value' : '0x4AAAA…') }}"
                    >
                    <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('turnstile_secret_key', this)" aria-label="Show or hide key"><i class="bi bi-eye"></i></button>
                  </div>
                  @if ($secretHints['turnstile_secret_key'])
                    <div class="form-check mt-1 small">
                      <input class="form-check-input" type="checkbox" name="clear_secrets[]" value="turnstile_secret_key" id="clear_turnstile_secret_key">
                      <label class="form-check-label text-danger" for="clear_turnstile_secret_key">Remove saved secret (falls back to .env)</label>
                    </div>
                  @endif
                </div>
              </div>
              <div class="alert alert-warning border-0 small mt-3 mb-0">
                <i class="bi bi-exclamation-triangle me-1"></i>
                Wrong keys block every login, including yours. Test them in a private window before closing this session.
              </div>
            </div>
          </section>

          <div class="form-action-bar d-flex justify-content-end gap-2">
            <a href="{{ route('dashboard') }}" class="btn btn-light">Cancel</a>
            <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-1"></i>Save settings</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</main>
@endsection

@push('scripts')
<script>
  function showProviderPanel(provider) {
    document.querySelectorAll('[data-provider-panel]').forEach(panel => {
      panel.hidden = panel.dataset.providerPanel !== provider;
    });
    document.getElementById('testResultArea').style.display = 'none';
  }

  function togglePassword(id, button) {
    const input = document.getElementById(id);
    const reveal = input.type === 'password';
    input.type = reveal ? 'text' : 'password';
    button.innerHTML = `<i class="bi ${reveal ? 'bi-eye-slash' : 'bi-eye'}"></i>`;
  }

  function escapeText(text) {
    const div = document.createElement('div');
    div.textContent = text ?? '';
    return div.innerHTML;
  }

  async function testConnection() {
    const btn = document.getElementById('btnTestConnection');
    const resultArea = document.getElementById('testResultArea');
    const provider = document.querySelector('input[name="ai_provider"]:checked')?.value ?? 'gemini';

    // Send the visible panel's unsaved values; blank ones fall back to saved settings.
    const payload = { provider };
    document.querySelectorAll(`[data-provider-panel="${provider}"] input[name]`).forEach(input => {
      if (input.type !== 'checkbox' && input.value.trim()) {
        payload[input.name] = input.value.trim();
      }
    });

    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Testing…';

    try {
      const response = await fetch("{{ route('settings.test-ai') }}", {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
        body: JSON.stringify(payload),
      });
      const data = await response.json();
      const tone = data.success ? 'success' : 'warning';
      const icon = data.success ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill';
      resultArea.innerHTML = `<div class="alert alert-${tone} border-0 mb-0"><i class="bi ${icon} me-2"></i>${escapeText(data.message)}</div>`;
    } catch (err) {
      resultArea.innerHTML = `<div class="alert alert-danger border-0 mb-0"><i class="bi bi-x-circle-fill me-2"></i>Request failed: ${escapeText(err.message)}</div>`;
    } finally {
      resultArea.style.display = 'block';
      btn.disabled = false;
      btn.innerHTML = '<i class="bi bi-lightning-charge me-1"></i>Test connection';
    }
  }
</script>
@endpush
