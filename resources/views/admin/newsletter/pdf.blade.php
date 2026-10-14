<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>{{ $newsletter->title }}</title>
  <style>
    @page { margin: 28mm 16mm 20mm 16mm; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 10.5pt; color: #1f2937; line-height: 1.5; }
    a { color: #0b5f3a; text-decoration: none; }
    header.page-header { position: fixed; top: -20mm; left: 0; right: 0; height: 12mm; border-bottom: 1.5pt solid #0b5f3a; }
    header.page-header td { font-size: 8.5pt; color: #4b5563; vertical-align: bottom; padding-bottom: 2mm; }
    footer.page-footer { position: fixed; bottom: -13mm; left: 0; right: 0; height: 8mm; font-size: 8pt; color: #6b7280; text-align: center; border-top: 0.5pt solid #d1d5db; padding-top: 2mm; }
    .masthead { background: #0b5f3a; color: #fff; padding: 18pt 20pt; border-radius: 6pt; }
    .masthead .kicker { font-size: 8.5pt; letter-spacing: 2pt; text-transform: uppercase; color: #bfe6cf; }
    .masthead h1 { font-size: 21pt; margin: 4pt 0 2pt; line-height: 1.2; }
    .masthead .month { font-size: 11pt; color: #e5f5ec; }
    .editor-note { margin: 12pt 0 4pt; padding: 10pt 14pt; background: #f3f8f5; border-left: 3pt solid #0b5f3a; font-style: italic; color: #374151; }
    h2.section { font-size: 13pt; color: #0b5f3a; margin: 18pt 0 8pt; padding-bottom: 3pt; border-bottom: 1pt solid #d1e7dc; text-transform: uppercase; letter-spacing: 1pt; }
    .feature { page-break-inside: avoid; margin-bottom: 16pt; border: 0.75pt solid #e5e7eb; border-radius: 6pt; }
    .feature img.hero { width: 100%; border-top-left-radius: 6pt; border-top-right-radius: 6pt; }
    .feature table.compact { width: 100%; border-collapse: collapse; }
    .feature table.compact td { vertical-align: top; }
    .feature table.compact td.thumb { width: 38%; padding: 10pt 0 10pt 10pt; }
    .feature table.compact td.thumb img { width: 100%; border-radius: 4pt; }
    .feature table.compact h3 { font-size: 12pt; }
    .feature .body { padding: 10pt 14pt 12pt; }
    .feature .number { display: inline-block; background: #f59e0b; color: #fff; font-weight: bold; font-size: 9pt; padding: 1pt 6pt; border-radius: 3pt; }
    .feature h3 { font-size: 14pt; margin: 5pt 0 3pt; line-height: 1.25; }
    .feature h3 a { color: #111827; }
    .meta { font-size: 8.5pt; color: #6b7280; margin-bottom: 5pt; }
    .chip { display: inline-block; color: #fff; font-size: 7.5pt; font-weight: bold; padding: 1pt 5pt; border-radius: 3pt; margin-right: 3pt; }
    .tag { display: inline-block; font-size: 7.5pt; color: #374151; background: #f3f4f6; padding: 1pt 5pt; border-radius: 3pt; margin-right: 3pt; }
    .summary { margin: 6pt 0; }
    .read-more { font-size: 9pt; font-weight: bold; }
    table.links { width: 100%; border-collapse: collapse; }
    table.links td { padding: 5pt 4pt; border-bottom: 0.5pt solid #e5e7eb; vertical-align: top; }
    table.links td.date { width: 22%; font-size: 8.5pt; color: #6b7280; white-space: nowrap; }
    table.links .url { font-size: 7.5pt; color: #9ca3af; }
    .empty { color: #6b7280; font-style: italic; }
  </style>
</head>
<body>
  <header class="page-header">
    <table width="100%">
      <tr>
        <td><strong>Jahangirnagar University</strong> · SDG Portal</td>
        <td style="text-align: right;">{{ $newsletter->month->format('F Y') }} Newsletter</td>
      </tr>
    </table>
  </header>

  <footer class="page-footer">
    {{ $newsletter->title }} · {{ route('home') }}
  </footer>

  <div class="masthead">
    <div class="kicker">Monthly SDG Newsletter</div>
    <h1>{{ $newsletter->title }}</h1>
    <div class="month">{{ $newsletter->month->format('F Y') }} · Sustainable Development Goals at Jahangirnagar University</div>
  </div>

  @if (filled($newsletter->intro))
    <div class="editor-note">{{ $newsletter->intro }}</div>
  @endif

  <h2 class="section">Featured This Month</h2>

  @forelse ($featured as $activity)
    @php
      $publishedOn = $activity->reviewed_at ?? $activity->created_at;
      $activityUrl = route('frontend.activities.show', $activity);
    @endphp
    <div class="feature">
      @if ($loop->first)
        @if ($coverImages[$activity->id] ?? null)
          <img class="hero" src="{{ $coverImages[$activity->id] }}" alt="">
        @endif
        <div class="body">
          @include('admin.newsletter.partials.pdf-feature-body', ['summaryLength' => 420, 'position' => $loop->iteration])
        </div>
      @else
        <table class="compact">
          <tr>
            @if ($coverImages[$activity->id] ?? null)
              <td class="thumb"><img src="{{ $coverImages[$activity->id] }}" alt=""></td>
            @endif
            <td class="body">
              @include('admin.newsletter.partials.pdf-feature-body', ['summaryLength' => 240, 'position' => $loop->iteration])
            </td>
          </tr>
        </table>
      @endif
    </div>
  @empty
    <p class="empty">No featured activities selected.</p>
  @endforelse

  <h2 class="section">More from {{ $newsletter->month->format('F Y') }}</h2>

  @if ($others->isEmpty())
    <p class="empty">No other activities were published this month.</p>
  @else
    <table class="links">
      @foreach ($others as $activity)
        @php($activityUrl = route('frontend.activities.show', $activity))
        <tr>
          <td class="date">{{ ($activity->reviewed_at ?? $activity->created_at)->format('d M Y') }}</td>
          <td>
            <a href="{{ $activityUrl }}">{{ $activity->title }}</a><br>
            <span class="url">{{ $activityUrl }}</span>
          </td>
        </tr>
      @endforeach
    </table>
  @endif
</body>
</html>
