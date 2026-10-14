@php
  $leftUrl = route('frontend.activities.show', $left);
  $leftImage = $coverImages[$left->id] ?? null;
@endphp
<div class="story" style="margin-bottom: 16pt;">
  <table width="100%">
    <tr>
      <td class="navy-box" style="width: 40%;">
        @if ($leftImage)
          <img src="{{ $leftImage }}" style="width: 100%; margin-bottom: 10pt;" alt="">
        @endif
        <div class="byline">{{ $left->tags->first()?->name ?? 'Activity' }} · {{ ($left->reviewed_at ?? $left->created_at)->format('d M Y') }}</div>
        <div class="story-title" style="font-size: 13pt;"><a href="{{ $leftUrl }}">{{ $left->title }}</a></div>
        <div style="margin-bottom: 8pt;">{{ $left->summary(260) }}</div>
        <a class="read-more" href="{{ $leftUrl }}">Read More on our website</a>
      </td>
      <td style="width: 4%;"></td>
      <td style="width: 56%;">
        @if ($right)
          @php
            $rightUrl = route('frontend.activities.show', $right);
            $rightImage = $coverImages[$right->id] ?? null;
          @endphp
          @if ($rightImage)
            <img src="{{ $rightImage }}" style="width: 100%;" alt="">
          @endif
          <div class="bullet-title" style="margin-top: 10pt;"><span>●</span> <a href="{{ $rightUrl }}" style="color: #111827;">{{ $right->title }}</a></div>
          <div class="byline" style="color: #6b7280;">Written By: {{ $right->user?->name ?? 'SDG Portal' }} · {{ ($right->reviewed_at ?? $right->created_at)->format('d M Y') }}</div>
          <div style="margin-bottom: 8pt;">{{ $right->summary(420) }}</div>
          <a class="read-more" href="{{ $rightUrl }}">Read More on our website</a>
        @endif
      </td>
    </tr>
  </table>
</div>
