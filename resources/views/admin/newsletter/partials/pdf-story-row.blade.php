@php
  $activityUrl = route('frontend.activities.show', $activity);
  $image = $coverImages[$activity->id] ?? null;
  $caption = $activity->tags->first()?->name ?? 'SDG Story';
@endphp
<div class="story" style="margin-bottom: 16pt;">
  <table width="100%">
    <tr>
      @if ($imageFirst && $image)
        <td style="width: 48%;">
          <img src="{{ $image }}" style="width: 100%;" alt="">
          <div class="caption-bar">{{ $caption }}</div>
        </td>
        <td style="width: 4%;"></td>
      @endif
      <td style="width: {{ $image ? '48%' : '100%' }};">
        <div class="byline">Written By: {{ $activity->user?->name ?? 'SDG Portal' }}</div>
        <div class="story-title navy"><a href="{{ $activityUrl }}">{{ $activity->title }}</a></div>
        <div style="margin-bottom: 6pt;">{{ $activity->summary(420) }}</div>
        <div style="margin-bottom: 6pt;">
          @foreach ($activity->sdgGoalsDetails() as $goal)
            <span class="chip" style="background: {{ $goal['color'] }};">SDG {{ $goal['number'] }}</span>
          @endforeach
        </div>
        <a class="read-more" href="{{ $activityUrl }}">Read More on our website</a>
      </td>
      @if (! $imageFirst && $image)
        <td style="width: 4%;"></td>
        <td style="width: 48%;">
          <img src="{{ $image }}" style="width: 100%;" alt="">
          <div class="caption-bar">{{ $caption }}</div>
        </td>
      @endif
    </tr>
  </table>
</div>
