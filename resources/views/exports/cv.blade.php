<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><title>CV</title>
<style>
  body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11pt; line-height: 1.45; color: #111; }
  h1 { font-size: 18pt; margin: 0 0 2pt; }
  h2 { font-size: 12pt; margin: 16pt 0 4pt; border-bottom: 1px solid #999; padding-bottom: 2pt; }
  p { margin: 2pt 0; }
  ul { margin: 2pt 0 2pt 16pt; padding: 0; }
  .meta { color: #444; font-size: 10pt; }
</style></head>
<body>
  <h1>{{ $name }}</h1>
  @if($headline)<p>{{ $headline }}</p>@endif
  <p class="meta">{{ collect([$email, $phone, $location])->filter()->implode(' | ') }}</p>
  @foreach($links as $link)<p class="meta">{{ is_string($link) ? $link : ($link['url'] ?? '') }}</p>@endforeach

  @if($summary)<h2>Summary</h2><p>{{ $summary }}</p>@endif
  @if($skills)<h2>Skills</h2><p>{{ implode(', ', $skills) }}</p>@endif
  @if($experience)
    <h2>Experience</h2>
    @foreach($experience as $exp)
      <p><strong>{{ trim(($exp['title'] ?? '').' — '.($exp['company'] ?? ''), ' —') }}</strong>
      @if($exp['start'] || $exp['end']) ({{ trim(($exp['start'] ?? '').' - '.($exp['end'] ?? ''), ' -') }}) @endif</p>
      <ul>@foreach($exp['bullets'] as $bullet)<li>{{ $bullet }}</li>@endforeach</ul>
    @endforeach
  @endif
  @if($education)
    <h2>Education</h2>
    @foreach($education as $edu)<p>{{ trim(($edu['name'] ?? '').' '.($edu['year'] ?? '')) }}</p>@endforeach
  @endif
</body>
</html>
