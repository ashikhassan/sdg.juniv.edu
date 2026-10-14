@if ($turnstileEnabled)
  <div class="mb-3">
    <div class="cf-turnstile" data-sitekey="{{ $turnstileSiteKey }}" data-theme="auto" data-size="flexible"></div>
    @error('cf-turnstile-response')
      <div class="text-danger small mt-1">{{ $message }}</div>
    @enderror
  </div>
@endif
