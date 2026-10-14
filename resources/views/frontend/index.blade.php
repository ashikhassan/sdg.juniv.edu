@extends('frontend.layouts.app')

@section('title', 'Jahangirnagar University SDG Portal | Commitment to a Sustainable Future')
@section('meta_description', "Jahangirnagar University's published work toward the 17 UN Sustainable Development Goals: {$stats['published']} ".Str::plural('activity', $stats['published'])." across {$stats['goals']} ".Str::plural('goal', $stats['goals']).'.')

@section('content')
{{-- Hero --}}
<section class="hero">
  <span class="sdg-ring hero-wheel d-none d-lg-block" aria-hidden="true"></span>
  <div class="container position-relative">
    <div class="row align-items-center g-5">
      <div class="col-lg-7">
        <span class="eyebrow">Jahangirnagar University · SDG Portal</span>
        <h1 class="mb-3">Commitment to a <span class="hero-accent">Sustainable Future</span></h1>
        <p class="fs-5 text-secondary mb-4" style="max-width: 600px;">
          A public record of the seminars, research, campus initiatives and community work through which Jahangirnagar University contributes to the UN Sustainable Development Goals.
        </p>
        <div class="d-flex flex-wrap gap-2">
          <a href="#goals" class="btn btn-ju"><i class="bi bi-bullseye me-1"></i> Explore the 17 goals</a>
          <a href="{{ route('frontend.activities') }}" class="btn btn-ju-outline"><i class="bi bi-collection me-1"></i> Browse activities</a>
        </div>
      </div>

      <div class="col-lg-5">
        <div class="row g-3">
          @foreach ([
            ['Published activities', $stats['published'], 'bi-collection', route('frontend.activities')],
            ['Goals with activity', $stats['goals'].' / 17', 'bi-bullseye', '#goals'],
            ['Research activities', $stats['research'], 'bi-journal-text', route('frontend.activities', ['type' => 'research activities'])],
            ['Evidence files & links', $stats['evidence'], 'bi-paperclip', route('frontend.activities')],
          ] as [$label, $value, $icon, $link])
            <div class="col-6">
              <a href="{{ $link }}" class="stat-tile d-block text-decoration-none text-reset">
                <i class="bi {{ $icon }} text-secondary"></i>
                <div class="value mt-1">{{ is_int($value) ? number_format($value) : $value }}</div>
                <div class="label">{{ $label }}</div>
              </a>
            </div>
          @endforeach
        </div>
        <p class="small text-secondary mt-3 mb-0">
          <i class="bi bi-info-circle me-1"></i>Live counts of activities approved by the portal's moderators{{ $stats['contributors'] ? ', submitted by '.$stats['contributors'].' '.Str::plural('contributor', $stats['contributors']) : '' }}.
        </p>
      </div>
    </div>
  </div>
</section>

{{-- The 17 goals --}}
<section id="goals" class="section" style="scroll-margin-top: 80px;">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
      <div>
        <span class="eyebrow">Global framework</span>
        <h2 class="section-title">The 17 Sustainable Development Goals</h2>
        <p class="section-lead mb-0">Choose a goal to see the university activities aligned with it.</p>
      </div>
      <div class="d-flex flex-wrap gap-2" role="group" aria-label="Filter goals by theme" id="pillarFilters">
        @foreach ($pillars as $key => $label)
          <button type="button" class="pill-filter {{ $key === 'all' ? 'active' : '' }}" data-pillar="{{ $key }}" aria-pressed="{{ $key === 'all' ? 'true' : 'false' }}">
            {{ $key === 'all' ? 'All goals' : $label }}
          </button>
        @endforeach
      </div>
    </div>

    <div class="goal-grid" id="goalGrid">
      @foreach ($allSdgs as $id => $sdg)
        @php($count = $sdgCounts[$id] ?? 0)
        <a href="{{ route('goals.show', $id) }}" class="goal-tile {{ $count === 0 ? 'is-empty' : '' }}" style="--goal: {{ $sdg['color'] }};" data-pillar="{{ $sdg['pillar'] }}">
          <span class="goal-number">{{ $id }}</span>
          <span>
            <span class="goal-name d-block">{{ $sdg['title'] }}</span>
            <span class="goal-count d-block mt-1">{{ $count ? $count.' '.Str::plural('activity', $count) : 'No activities yet' }}</span>
          </span>
          <i class="bi {{ $sdg['icon'] }}" aria-hidden="true"></i>
        </a>
      @endforeach
    </div>
  </div>
</section>

{{-- Latest activities --}}
<section class="section bg-white border-top border-bottom">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
      <div>
        <span class="eyebrow">Latest from campus</span>
        <h2 class="section-title">Recent activities</h2>
        <p class="section-lead mb-0">Newly published work from across Jahangirnagar University's faculties and offices.</p>
      </div>
      <a href="{{ route('frontend.activities') }}" class="btn btn-ju-outline">See all {{ number_format($stats['published']) }} <i class="bi bi-arrow-right ms-1"></i></a>
    </div>

    @if ($featured->isEmpty())
      <div class="empty-panel">
        <i class="bi bi-hourglass d-block mb-2"></i>
        The first activities are being reviewed and will appear here soon.
      </div>
    @else
      <div class="row g-4">
        @foreach ($featured as $activity)
          <div class="col-md-6 col-lg-4">
            @include('frontend.partials.story-card', ['activity' => $activity])
          </div>
        @endforeach
      </div>
    @endif
  </div>
</section>

{{-- Research + themes --}}
<section class="section">
  <div class="container">
    <div class="row g-5">
      <div class="col-lg-8">
        <span class="eyebrow">Research</span>
        <h2 class="section-title">Recent research activities</h2>
        <p class="section-lead mb-4">Studies, field work and conferences recorded by JU researchers.</p>

        @forelse ($research as $activity)
          <a href="{{ route('frontend.activities.show', $activity) }}" class="panel d-flex gap-3 text-decoration-none text-reset mb-3">
            @php($cover = $activity->coverImage())
            @if ($cover)
              <img src="{{ $cover->targetUrl() }}" alt="" loading="lazy" class="rounded-3 flex-shrink-0 d-none d-sm-block" style="width: 140px; height: 90px; object-fit: cover;">
            @endif
            <div style="min-width: 0;">
              <div class="d-flex flex-wrap gap-1 mb-1">
                @foreach ($activity->sdgGoalsDetails() as $sdg)
                  <span class="goal-dot" style="background: {{ $sdg['color'] }}; min-width: 22px; height: 22px; font-size: 0.65rem;">{{ $sdg['id'] }}</span>
                @endforeach
              </div>
              <h3 class="h5 fw-bold mb-1">{{ $activity->title }}</h3>
              <p class="small text-secondary mb-0">{{ $activity->summary(160) }}</p>
            </div>
          </a>
        @empty
          <div class="empty-panel">
            <i class="bi bi-journal-text d-block mb-2"></i>
            No research activities have been published yet.
          </div>
        @endforelse

        @if ($research->isNotEmpty())
          <a href="{{ route('frontend.activities', ['type' => 'research activities']) }}" class="fw-semibold text-decoration-none">All research activities <i class="bi bi-arrow-right"></i></a>
        @endif
      </div>

      <div class="col-lg-4">
        <div class="panel">
          <div class="panel-title">Popular themes</div>
          @if ($popularTags->isEmpty())
            <p class="small text-secondary mb-0">Themes appear as activities are tagged.</p>
          @else
            <div class="d-flex flex-wrap gap-2">
              @foreach ($popularTags as $tag)
                <a href="{{ route('frontend.activities', ['tag' => $tag->name]) }}" class="pill-filter">
                  #{{ $tag->name }} <span class="count">{{ $tag->activities_count }}</span>
                </a>
              @endforeach
            </div>
          @endif
        </div>

        <div class="panel mt-4">
          <div class="panel-title">Browse by type</div>
          <ul class="list-unstyled mb-0 d-flex flex-column gap-2">
            @foreach ($activityTypes as $key => $label)
              <li>
                <a href="{{ route('frontend.activities', ['type' => $key]) }}" class="d-flex justify-content-between text-decoration-none text-reset">
                  <span>{{ $label }}</span><i class="bi bi-chevron-right text-secondary"></i>
                </a>
              </li>
            @endforeach
          </ul>
        </div>
      </div>
    </div>
  </div>
</section>
@endsection

@push('scripts')
<script>
  document.querySelectorAll('#pillarFilters [data-pillar]').forEach(button => {
    button.addEventListener('click', () => {
      const pillar = button.dataset.pillar;
      document.querySelectorAll('#pillarFilters [data-pillar]').forEach(b => {
        b.classList.toggle('active', b === button);
        b.setAttribute('aria-pressed', b === button ? 'true' : 'false');
      });
      document.querySelectorAll('#goalGrid .goal-tile').forEach(tile => {
        tile.hidden = pillar !== 'all' && tile.dataset.pillar !== pillar;
      });
    });
  });
</script>
@endpush
