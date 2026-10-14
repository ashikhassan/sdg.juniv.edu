@php
  $cover = $activity->coverImage();
  $goals = $activity->sdgGoalsDetails();
  $accent = $goals[0]['color'] ?? '#7a0019';
@endphp
<article class="story-card">
  <div class="story-cover">
    @if ($cover)
      <img src="{{ $cover->targetUrl() }}" alt="" loading="lazy">
    @else
      <div class="placeholder" style="background: linear-gradient(135deg, {{ $accent }} 0%, color-mix(in srgb, {{ $accent }} 60%, #0b1324) 100%);">
        <i class="bi {{ $goals[0]['icon'] ?? 'bi-globe2' }}" aria-hidden="true"></i>
      </div>
    @endif
  </div>
  <div class="story-body">
    @if ($goals)
      <div class="d-flex flex-wrap gap-1">
        @foreach (array_slice($goals, 0, 4) as $sdg)
          <a href="{{ route('goals.show', $sdg['id']) }}" class="goal-dot" style="background: {{ $sdg['color'] }};" title="{{ $sdg['full_title'] }}">{{ $sdg['id'] }}</a>
        @endforeach
        @if (count($goals) > 4)
          <span class="goal-dot bg-secondary">+{{ count($goals) - 4 }}</span>
        @endif
      </div>
    @endif
    <a href="{{ route('frontend.activities.show', $activity) }}" class="story-title">{{ $activity->title }}</a>
    <p class="story-summary">{{ $activity->summary(220) }}</p>
    <div class="story-meta d-flex flex-wrap align-items-center gap-2">
      <span><i class="bi bi-calendar3 me-1"></i>{{ $activity->publishedAt()->format('M d, Y') }}</span>
      @if (is_array($activity->activity_types) && $activity->activity_types)
        <span>· {{ \App\Models\Activity::ACTIVITY_TYPES[$activity->activity_types[0]] ?? ucfirst($activity->activity_types[0]) }}</span>
      @endif
      @if ($activity->attachments->isNotEmpty())
        <span class="ms-auto" title="Evidence attached"><i class="bi bi-paperclip"></i> {{ $activity->attachments->count() }}</span>
      @endif
    </div>
  </div>
</article>
