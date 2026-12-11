<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><title>Cover Letter</title>
<style>
  body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11pt; line-height: 1.5; color: #111; }
  p { margin: 0 0 10pt; white-space: pre-wrap; }
</style></head>
<body>
@foreach(preg_split("/\n\s*\n/", $cover_letter) ?: [] as $paragraph)
  @if(trim($paragraph) !== '')<p>{{ trim($paragraph) }}</p>@endif
@endforeach
</body>
</html>
