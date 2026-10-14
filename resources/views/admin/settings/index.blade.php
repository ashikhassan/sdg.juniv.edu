@extends('admin.master')

@section('title', 'AI Model & SDG Settings')

@section('main')
<main class="app-main">
  <!-- Content Header -->
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row">
        <div class="col-sm-6">
          <h3 class="mb-0">AI Model & Credential Settings</h3>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-end">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
            <li class="breadcrumb-item active" aria-current="page">AI Settings</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid">
      @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
          <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      @endif

      @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <ul class="mb-0">
            @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      @endif

      <div class="card card-primary card-outline mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h5 class="card-title mb-0">
            <i class="bi bi-robot me-2 text-primary"></i>AI Provider for Automated SDG Goal Tagging
          </h5>
          <span class="badge bg-info-subtle text-info border border-info">
            Active Provider: <strong>{{ strtoupper(str_replace('_', ' ', $settings['ai_provider'] ?? 'gemini')) }}</strong>
          </span>
        </div>
        <form action="{{ route('settings.update') }}" method="POST">
          @csrf
          <div class="card-body">
            <div class="alert alert-light border mb-4">
              <div class="d-flex align-items-center gap-2">
                <i class="bi bi-info-circle-fill text-primary fs-5"></i>
                <div>
                  Select which AI model provider to use when suggesting SDG goals during event creation.
                  Enter the API credentials for your chosen provider. If no API key is provided or the connection fails, the system automatically falls back to an intelligent keyword-matching heuristic.
                </div>
              </div>
            </div>

            <!-- Provider Selection -->
            <div class="mb-4">
              <label class="form-label fw-bold">Select Active AI Provider</label>
              <div class="row g-3">
                @php
                  $currentProvider = old('ai_provider', $settings['ai_provider'] ?? 'gemini');
                @endphp
                <div class="col-md-3">
                  <div class="card h-100 provider-card border {{ $currentProvider === 'gemini' ? 'border-primary shadow-sm bg-primary-subtle' : '' }}" style="cursor: pointer;" onclick="document.getElementById('provider_gemini').checked = true; selectProvider('gemini');">
                    <div class="card-body text-center p-3">
                      <input class="form-check-input" type="radio" name="ai_provider" id="provider_gemini" value="gemini" {{ $currentProvider === 'gemini' ? 'checked' : '' }} onchange="selectProvider('gemini')">
                      <div class="mt-2 fw-semibold fs-5"><i class="bi bi-stars text-warning me-1"></i> Google Gemini</div>
                      <small class="text-muted d-block mt-1">Gemini 1.5 Pro / Flash</small>
                    </div>
                  </div>
                </div>

                <div class="col-md-3">
                  <div class="card h-100 provider-card border {{ $currentProvider === 'openai' ? 'border-primary shadow-sm bg-primary-subtle' : '' }}" style="cursor: pointer;" onclick="document.getElementById('provider_openai').checked = true; selectProvider('openai');">
                    <div class="card-body text-center p-3">
                      <input class="form-check-input" type="radio" name="ai_provider" id="provider_openai" value="openai" {{ $currentProvider === 'openai' ? 'checked' : '' }} onchange="selectProvider('openai')">
                      <div class="mt-2 fw-semibold fs-5"><i class="bi bi-cpu text-success me-1"></i> OpenAI</div>
                      <small class="text-muted d-block mt-1">GPT-4o / GPT-4o-mini</small>
                    </div>
                  </div>
                </div>

                <div class="col-md-3">
                  <div class="card h-100 provider-card border {{ $currentProvider === 'claude' ? 'border-primary shadow-sm bg-primary-subtle' : '' }}" style="cursor: pointer;" onclick="document.getElementById('provider_claude').checked = true; selectProvider('claude');">
                    <div class="card-body text-center p-3">
                      <input class="form-check-input" type="radio" name="ai_provider" id="provider_claude" value="claude" {{ $currentProvider === 'claude' ? 'checked' : '' }} onchange="selectProvider('claude')">
                      <div class="mt-2 fw-semibold fs-5"><i class="bi bi-chat-square-quote text-danger me-1"></i> Anthropic Claude</div>
                      <small class="text-muted d-block mt-1">Claude 3.5 Sonnet / Haiku</small>
                    </div>
                  </div>
                </div>

                <div class="col-md-3">
                  <div class="card h-100 provider-card border {{ $currentProvider === 'local_llm' ? 'border-primary shadow-sm bg-primary-subtle' : '' }}" style="cursor: pointer;" onclick="document.getElementById('provider_local_llm').checked = true; selectProvider('local_llm');">
                    <div class="card-body text-center p-3">
                      <input class="form-check-input" type="radio" name="ai_provider" id="provider_local_llm" value="local_llm" {{ $currentProvider === 'local_llm' ? 'checked' : '' }} onchange="selectProvider('local_llm')">
                      <div class="mt-2 fw-semibold fs-5"><i class="bi bi-hdd-network text-info me-1"></i> Local LLM</div>
                      <small class="text-muted d-block mt-1">Ollama / Localhost API</small>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <hr class="my-4">

            <!-- Credentials Sections -->
            <div class="accordion" id="credentialsAccordion">
              <!-- Gemini Config -->
              <div class="accordion-item" id="accordion_gemini">
                <h2 class="accordion-header">
                  <button class="accordion-button {{ $currentProvider === 'gemini' ? '' : 'collapsed' }}" type="button" data-bs-toggle="collapse" data-bs-target="#collapseGemini">
                    <i class="bi bi-stars text-warning me-2"></i> Google Gemini Configuration
                  </button>
                </h2>
                <div id="collapseGemini" class="accordion-collapse collapse {{ $currentProvider === 'gemini' ? 'show' : '' }}" data-bs-parent="#credentialsAccordion">
                  <div class="accordion-body">
                    <div class="row g-3">
                      <div class="col-md-8">
                        <label for="gemini_api_key" class="form-label">Gemini API Key</label>
                        <div class="input-group">
                          <input type="password" class="form-control" id="gemini_api_key" name="gemini_api_key" value="{{ old('gemini_api_key', $settings['gemini_api_key'] ?? '') }}" placeholder="AIzaSy...">
                          <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('gemini_api_key')"><i class="bi bi-eye"></i></button>
                        </div>
                        <small class="text-muted">Get your key from Google AI Studio (aistudio.google.com).</small>
                      </div>
                      <div class="col-md-4">
                        <label for="gemini_model" class="form-label">Model Name</label>
                        <input type="text" class="form-control" id="gemini_model" name="gemini_model" value="{{ old('gemini_model', $settings['gemini_model'] ?? 'gemini-1.5-flash') }}">
                        <small class="text-muted">Default: <code>gemini-1.5-flash</code></small>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <!-- OpenAI Config -->
              <div class="accordion-item" id="accordion_openai">
                <h2 class="accordion-header">
                  <button class="accordion-button {{ $currentProvider === 'openai' ? '' : 'collapsed' }}" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOpenAI">
                    <i class="bi bi-cpu text-success me-2"></i> OpenAI Configuration
                  </button>
                </h2>
                <div id="collapseOpenAI" class="accordion-collapse collapse {{ $currentProvider === 'openai' ? 'show' : '' }}" data-bs-parent="#credentialsAccordion">
                  <div class="accordion-body">
                    <div class="row g-3">
                      <div class="col-md-8">
                        <label for="openai_api_key" class="form-label">OpenAI API Key</label>
                        <div class="input-group">
                          <input type="password" class="form-control" id="openai_api_key" name="openai_api_key" value="{{ old('openai_api_key', $settings['openai_api_key'] ?? '') }}" placeholder="sk-proj-...">
                          <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('openai_api_key')"><i class="bi bi-eye"></i></button>
                        </div>
                        <small class="text-muted">From platform.openai.com/api-keys.</small>
                      </div>
                      <div class="col-md-4">
                        <label for="openai_model" class="form-label">Model Name</label>
                        <input type="text" class="form-control" id="openai_model" name="openai_model" value="{{ old('openai_model', $settings['openai_model'] ?? 'gpt-4o-mini') }}">
                        <small class="text-muted">Default: <code>gpt-4o-mini</code></small>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Claude Config -->
              <div class="accordion-item" id="accordion_claude">
                <h2 class="accordion-header">
                  <button class="accordion-button {{ $currentProvider === 'claude' ? '' : 'collapsed' }}" type="button" data-bs-toggle="collapse" data-bs-target="#collapseClaude">
                    <i class="bi bi-chat-square-quote text-danger me-2"></i> Anthropic Claude Configuration
                  </button>
                </h2>
                <div id="collapseClaude" class="accordion-collapse collapse {{ $currentProvider === 'claude' ? 'show' : '' }}" data-bs-parent="#credentialsAccordion">
                  <div class="accordion-body">
                    <div class="row g-3">
                      <div class="col-md-8">
                        <label for="claude_api_key" class="form-label">Claude API Key</label>
                        <div class="input-group">
                          <input type="password" class="form-control" id="claude_api_key" name="claude_api_key" value="{{ old('claude_api_key', $settings['claude_api_key'] ?? '') }}" placeholder="sk-ant-...">
                          <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('claude_api_key')"><i class="bi bi-eye"></i></button>
                        </div>
                        <small class="text-muted">From console.anthropic.com.</small>
                      </div>
                      <div class="col-md-4">
                        <label for="claude_model" class="form-label">Model Name</label>
                        <input type="text" class="form-control" id="claude_model" name="claude_model" value="{{ old('claude_model', $settings['claude_model'] ?? 'claude-3-5-haiku-20241022') }}">
                        <small class="text-muted">Default: <code>claude-3-5-haiku-20241022</code></small>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Local LLM Config -->
              <div class="accordion-item" id="accordion_local_llm">
                <h2 class="accordion-header">
                  <button class="accordion-button {{ $currentProvider === 'local_llm' ? '' : 'collapsed' }}" type="button" data-bs-toggle="collapse" data-bs-target="#collapseLocalLlm">
                    <i class="bi bi-hdd-network text-info me-2"></i> Local LLM (Ollama / Local Server) Configuration
                  </button>
                </h2>
                <div id="collapseLocalLlm" class="accordion-collapse collapse {{ $currentProvider === 'local_llm' ? 'show' : '' }}" data-bs-parent="#credentialsAccordion">
                  <div class="accordion-body">
                    <div class="row g-3">
                      <div class="col-md-8">
                        <label for="local_llm_url" class="form-label">Ollama / Local Endpoint URL</label>
                        <input type="url" class="form-control" id="local_llm_url" name="local_llm_url" value="{{ old('local_llm_url', $settings['local_llm_url'] ?? 'http://127.0.0.1:11434') }}" placeholder="http://127.0.0.1:11434">
                        <small class="text-muted">Default Ollama endpoint is <code>http://127.0.0.1:11434</code></small>
                      </div>
                      <div class="col-md-4">
                        <label for="local_llm_model" class="form-label">Model Tag</label>
                        <input type="text" class="form-control" id="local_llm_model" name="local_llm_model" value="{{ old('local_llm_model', $settings['local_llm_model'] ?? 'llama3.2') }}" placeholder="llama3.2">
                        <small class="text-muted">Installed model name (e.g. <code>llama3.2</code>, <code>mistral</code>)</small>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            <!-- Cloudflare Turnstile Settings -->
            <div class="card border mt-4 shadow-sm">
              <div class="card-header bg-body-tertiary d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold">
                  <i class="bi bi-shield-check text-warning me-2"></i>Cloudflare Turnstile (Bot Protection)
                </h6>
                <div class="form-check form-switch m-0">
                  <input
                    class="form-check-input"
                    type="checkbox"
                    role="switch"
                    id="turnstile_enabled"
                    name="turnstile_enabled"
                    value="1"
                    {{ filter_var(old('turnstile_enabled', $settings['turnstile_enabled'] ?? config('services.turnstile.enabled')), FILTER_VALIDATE_BOOLEAN) ? 'checked' : '' }}
                  >
                  <label class="form-check-label small fw-semibold" for="turnstile_enabled">Enable on Login & Register</label>
                </div>
              </div>
              <div class="card-body">
                <p class="text-muted small mb-3">
                  Protect user authentication and registration forms from bots and credential stuffing using Cloudflare Turnstile.
                  Obtain your site and secret keys from the <a href="https://dash.cloudflare.com/?to=/:account/turnstile" target="_blank" rel="noopener noreferrer">Cloudflare Dashboard</a>.
                </p>
                <div class="row g-3">
                  <div class="col-md-6">
                    <label for="turnstile_site_key" class="form-label fw-semibold">Turnstile Site Key</label>
                    <input
                      type="text"
                      class="form-control"
                      id="turnstile_site_key"
                      name="turnstile_site_key"
                      value="{{ old('turnstile_site_key', $settings['turnstile_site_key'] ?? config('services.turnstile.key')) }}"
                      placeholder="0x4AAAAAA..."
                    >
                    <small class="text-muted">Public client-side widget site key.</small>
                  </div>
                  <div class="col-md-6">
                    <label for="turnstile_secret_key" class="form-label fw-semibold">Turnstile Secret Key</label>
                    <input
                      type="password"
                      class="form-control"
                      id="turnstile_secret_key"
                      name="turnstile_secret_key"
                      value="{{ old('turnstile_secret_key', $settings['turnstile_secret_key'] ?? config('services.turnstile.secret')) }}"
                      placeholder="0x4AAAAAA..."
                    >
                    <small class="text-muted">Private secret key used to verify challenge responses on backend.</small>
                  </div>
                </div>
              </div>
            </div>

            <!-- Test Connection Result Container -->
            <div id="testResultArea" class="mt-4" style="display: none;"></div>
          </div>
          <div class="card-footer d-flex justify-content-between align-items-center">
            <button type="button" class="btn btn-outline-secondary" id="btnTestConnection" onclick="testConnection()">
              <i class="bi bi-lightning-charge me-1"></i> Test Active Connection
            </button>
            <button type="submit" class="btn btn-primary px-4">
              <i class="bi bi-save me-1"></i> Save Settings
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</main>
@endsection

@stack('scripts')
@section('scripts')
@endsection

@push('scripts')
<script>
  function selectProvider(provider) {
    document.querySelectorAll('.provider-card').forEach(el => {
      el.classList.remove('border-primary', 'shadow-sm', 'bg-primary-subtle');
    });
    const selectedInput = document.getElementById('provider_' + provider);
    if (selectedInput) {
      selectedInput.checked = true;
      selectedInput.closest('.provider-card').classList.add('border-primary', 'shadow-sm', 'bg-primary-subtle');
    }

    const accordionCollapse = {
      'gemini': '#collapseGemini',
      'openai': '#collapseOpenAI',
      'claude': '#collapseClaude',
      'local_llm': '#collapseLocalLlm'
    }[provider];

    if (accordionCollapse) {
      const collapseEl = document.querySelector(accordionCollapse);
      if (collapseEl && window.bootstrap) {
        const bsCollapse = bootstrap.Collapse.getOrCreateInstance(collapseEl);
        bsCollapse.show();
      }
    }
  }

  function togglePassword(id) {
    const input = document.getElementById(id);
    if (input.type === 'password') {
      input.type = 'text';
    } else {
      input.type = 'password';
    }
  }

  async function testConnection() {
    const btn = document.getElementById('btnTestConnection');
    const resultArea = document.getElementById('testResultArea');
    const activeRadio = document.querySelector('input[name="ai_provider"]:checked');
    const provider = activeRadio ? activeRadio.value : 'gemini';

    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Testing...';
    resultArea.style.display = 'none';

    try {
      const response = await fetch("{{ route('settings.test-ai') }}", {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json'
        },
        body: JSON.stringify({ provider: provider })
      });

      const data = await response.json();
      resultArea.style.display = 'block';
      if (data.success) {
        resultArea.innerHTML = `
          <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i><strong>Success:</strong> ${data.message}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
          </div>
        `;
      } else {
        resultArea.innerHTML = `
          <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i><strong>Connection Test Note:</strong> ${data.message}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
          </div>
        `;
      }
    } catch (err) {
      resultArea.style.display = 'block';
      resultArea.innerHTML = `
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <i class="bi bi-x-circle-fill me-2"></i><strong>Error:</strong> Request failed: ${err.message}
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      `;
    } finally {
      btn.disabled = false;
      btn.innerHTML = '<i class="bi bi-lightning-charge me-1"></i> Test Active Connection';
    }
  }
</script>
@endpush
