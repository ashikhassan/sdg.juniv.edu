<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>{{ $newsletter->title }}</title>
  <style>
    @page { margin: 30mm 16mm 22mm 26mm; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 9.5pt; color: #1f2937; line-height: 1.5; }
    a { text-decoration: none; }
    table { border-collapse: collapse; }
    td { vertical-align: top; }
    img { display: block; }

    /* Page frame repeated on every page */
    .corner-top { position: fixed; top: -30mm; left: -26mm; width: 13mm; height: 13mm; background: #1a2f8f; }
    .side-bar { position: fixed; top: -17mm; left: -26mm; width: 4mm; height: 290mm; background: #f28c38; }
    .corner-bottom { position: fixed; bottom: -22mm; right: -16mm; width: 13mm; height: 13mm; background: #1a2f8f; }
    .page-header { position: fixed; top: -19mm; left: 0; right: 0; height: 9mm; border-bottom: 2pt solid #f28c38; }
    .page-header td { font-size: 9pt; padding-bottom: 2mm; vertical-align: bottom; }
    .page-header .date { color: #1a2f8f; font-weight: bold; letter-spacing: 0.3pt; }
    .page-header .site { color: #1f2937; text-align: right; }

    /* Masthead */
    .kicker td { font-size: 10pt; font-weight: bold; letter-spacing: 4pt; color: #1f2937; white-space: nowrap; }
    .kicker td.rule, .section-heading td.rule { width: 100%; vertical-align: middle; }
    .rule-line { height: 2pt; background: #f28c38; }
    .masthead-title { font-size: 50pt; font-weight: bold; color: #1a2f8f; letter-spacing: 1pt; line-height: 1; margin: 4pt 0 2pt; }
    .masthead-sub { font-size: 10pt; color: #4b5563; margin-bottom: 12pt; }

    /* Shared story elements */
    .byline { font-size: 9pt; margin-bottom: 3pt; }
    .story-title { font-size: 15pt; font-weight: bold; line-height: 1.2; margin: 0 0 6pt; }
    .story-title a { color: inherit; }
    .navy { color: #1a2f8f; }
    .orange { color: #f28c38; }
    .read-more { font-style: italic; font-size: 9.5pt; color: #f28c38; }
    .bullet-title { font-size: 11pt; font-weight: bold; color: #111827; margin: 8pt 0 5pt; }
    .bullet-title span { color: #1a2f8f; font-size: 9pt; padding-right: 4pt; }
    .chip { display: inline-block; color: #fff; font-size: 7pt; font-weight: bold; padding: 1pt 4pt; margin: 0 2pt 3pt 0; }
    .story { page-break-inside: avoid; }

    /* Hero: image with navy box overlapping its lower-left corner */
    .hero-image td.strip { background: #1a2f8f; }
    .hero-row { position: relative; top: -72pt; margin-bottom: -60pt; }
    .navy-box { background: #1a2f8f; color: #fff; padding: 14pt 14pt 16pt; }
    .navy-box .story-title { color: #f28c38; }
    .hero-side { padding-top: 84pt; }

    /* Caption bar under an image */
    .caption-bar { background: #1a2f8f; color: #f28c38; font-size: 14pt; font-weight: bold; padding: 7pt 12pt; }

    /* More stories list */
    .section-heading td { font-size: 11pt; font-weight: bold; letter-spacing: 3pt; color: #1f2937; white-space: nowrap; padding-bottom: 2pt; }
    table.links td { padding: 6pt 0; border-bottom: 0.5pt solid #e5e7eb; }
    table.links td.num { width: 22pt; }
    table.links .num-box { background: #1a2f8f; color: #fff; font-size: 8pt; font-weight: bold; text-align: center; width: 16pt; padding: 2pt 0; }
    table.links .link-title { font-size: 10.5pt; font-weight: bold; color: #1a2f8f; }
    table.links .link-meta { font-size: 7.5pt; color: #6b7280; }
    .empty { color: #6b7280; font-style: italic; }
  </style>
</head>
<body>
  @php
    $siteHost = parse_url(route('home'), PHP_URL_HOST);
    $issueLabel = mb_strtoupper($newsletter->month->format('F Y'));
    $rest = $featured->slice(1)->values();
  @endphp

  <div class="corner-top"></div>
  <div class="side-bar"></div>
  <div class="corner-bottom"></div>
  <div class="page-header">
    <table width="100%">
      <tr>
        <td class="date">{{ $issueLabel }}</td>
        <td class="site">{{ $siteHost }}</td>
      </tr>
    </table>
  </div>

  {{-- Masthead --}}
  <table class="kicker" width="100%">
    <tr>
      <td>JAHANGIRNAGAR UNIVERSITY&nbsp;&nbsp;</td>
      <td class="rule"><div class="rule-line"></div></td>
    </tr>
  </table>
  <div class="masthead-title">NEWSLETTER</div>
  <div class="masthead-sub">{{ $newsletter->title }} · Sustainable Development Goals in action</div>

  {{-- Featured 1: hero --}}
  @if ($hero = $featured->first())
    @php
      $heroUrl = route('frontend.activities.show', $hero);
      $heroImage = $coverImages[$hero->id] ?? null;
    @endphp
    <div class="story">
      @if ($heroImage)
        <table class="hero-image" width="100%">
          <tr>
            <td style="width: 86%;"><img src="{{ $heroImage }}" style="width: 100%;" alt=""></td>
            <td style="width: 4%;"></td>
            <td class="strip" style="width: 10%;">&nbsp;</td>
          </tr>
        </table>
      @endif
      <table class="{{ $heroImage ? 'hero-row' : '' }}" width="100%">
        <tr>
          <td class="navy-box" style="width: 46%;">
            <div class="byline">Written By : {{ $hero->user?->name ?? 'SDG Portal' }}</div>
            <div class="story-title"><a href="{{ $heroUrl }}">{{ $hero->title }}</a></div>
            <div>{{ $hero->summary(380) }}</div>
          </td>
          <td style="width: 4%;"></td>
          <td class="{{ $heroImage ? 'hero-side' : '' }}" style="width: 50%;">
            @if (filled($newsletter->intro))
              <div class="bullet-title"><span>●</span> Editor's Note</div>
              <div style="margin-bottom: 6pt;">{{ $newsletter->intro }}</div>
            @endif
            <div class="bullet-title"><span>●</span> Goals in this story</div>
            <div>
              @foreach ($hero->sdgGoalsDetails() as $goal)
                <span class="chip" style="background: {{ $goal['color'] }};">SDG {{ $goal['number'] }} · {{ $goal['title'] }}</span>
              @endforeach
            </div>
            <div style="margin-top: 8pt;">
              Published {{ ($hero->reviewed_at ?? $hero->created_at)->format('d F Y') }}
              @if ($hero->tags->isNotEmpty())
                · {{ $hero->tags->pluck('name')->join(', ') }}
              @endif
            </div>
            <div style="margin-top: 8pt;"><a class="read-more" href="{{ $heroUrl }}">Read More on our website</a></div>
          </td>
        </tr>
      </table>
    </div>
  @else
    <p class="empty">No featured activities selected.</p>
  @endif

  {{-- Featured 2: text left, image with caption bar right --}}
  @if ($rest->get(0))
    <div style="page-break-before: always;"></div>
    @include('admin.newsletter.partials.pdf-story-row', ['activity' => $rest->get(0), 'imageFirst' => false])
  @endif

  {{-- Featured 3 & 4: navy card beside plain card --}}
  @if ($rest->get(1))
    @include('admin.newsletter.partials.pdf-story-pair', ['left' => $rest->get(1), 'right' => $rest->get(2)])
  @endif

  {{-- Featured 5: image left, text right --}}
  @if ($rest->get(3))
    @include('admin.newsletter.partials.pdf-story-row', ['activity' => $rest->get(3), 'imageFirst' => true])
  @endif

  {{-- Other published activities as links --}}
  <div class="story" style="margin-top: 18pt;">
    <table class="section-heading" width="100%">
      <tr>
        <td>MORE FROM {{ $issueLabel }}&nbsp;&nbsp;</td>
        <td class="rule"><div class="rule-line"></div></td>
      </tr>
    </table>

    @if ($others->isEmpty())
      <p class="empty">No other activities were published this month.</p>
    @else
      <table class="links" width="100%">
        @foreach ($others as $activity)
          @php($activityUrl = route('frontend.activities.show', $activity))
          <tr>
            <td class="num"><div class="num-box">{{ $loop->iteration }}</div></td>
            <td>
              <a class="link-title" href="{{ $activityUrl }}">{{ $activity->title }}</a><br>
              <span class="link-meta">{{ ($activity->reviewed_at ?? $activity->created_at)->format('d M Y') }} · <a class="orange" href="{{ $activityUrl }}">{{ $activityUrl }}</a></span>
            </td>
          </tr>
        @endforeach
      </table>
    @endif
  </div>
</body>
</html>
