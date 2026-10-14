<span class="number">FEATURED {{ $position }}</span>
<h3><a href="{{ $activityUrl }}">{{ $activity->title }}</a></h3>
<div class="meta">
  {{ $publishedOn->format('d F Y') }}
  @foreach ($activity->tags as $tag)
    &nbsp;<span class="tag">{{ $tag->name }}</span>
  @endforeach
</div>
@if (! empty($activity->sdg_goals))
  <div>
    @foreach ($activity->sdgGoalsDetails() as $goal)
      <span class="chip" style="background: {{ $goal['color'] }};">SDG {{ $goal['number'] }} · {{ $goal['title'] }}</span>
    @endforeach
  </div>
@endif
<p class="summary">{{ $activity->summary($summaryLength) }}</p>
<a class="read-more" href="{{ $activityUrl }}">Read the full story →</a>
