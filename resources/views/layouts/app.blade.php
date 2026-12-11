@php
    try { $pendingAi = \Illuminate\Support\Facades\Schema::hasTable('ai_runs') ? \App\Models\AiRun::where('status', 'pending')->count() : 0; } catch (\Throwable) { $pendingAi = 0; }
@endphp
<!doctype html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'HirePilot' }} · HirePilot</title>
    <style>
        :root { color-scheme: light; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif; background: #f6f7f9; color: #17202a; }
        a { color: #0b5cad; }
        .topbar { background: #14202e; color: #fff; padding: 0 16px; display: flex; align-items: center; gap: 18px; flex-wrap: wrap; }
        .brand { font-weight: 700; font-size: 17px; padding: 12px 0; color: #fff; text-decoration: none; }
        .nav { display: flex; gap: 4px; flex-wrap: wrap; }
        .nav a { color: #c9d6e3; text-decoration: none; padding: 8px 10px; border-radius: 6px; font-size: 14px; }
        .nav a:hover { background: #1f3348; color: #fff; }
        .nav a.active { background: #0b5cad; color: #fff; }
        .badge-count { background: #e67e22; color: #fff; border-radius: 999px; padding: 0 6px; font-size: 12px; margin-left: 4px; }
        main { max-width: 1180px; margin: 0 auto; padding: 20px 16px 48px; }
        h1 { font-size: 22px; margin: 0 0 4px; }
        h2 { font-size: 17px; margin: 24px 0 8px; }
        h3 { font-size: 15px; margin: 16px 0 6px; }
        .muted { color: #5b6b7c; font-size: 13px; }
        .card { background: #fff; border: 1px solid #dde3ea; border-radius: 10px; padding: 16px; margin: 12px 0; }
        table { width: 100%; border-collapse: collapse; background: #fff; }
        th, td { text-align: left; padding: 8px 10px; border-bottom: 1px solid #e8edf2; font-size: 14px; vertical-align: top; }
        th { background: #f0f3f7; font-size: 12px; text-transform: uppercase; letter-spacing: .03em; color: #44566b; }
        input[type=text], input[type=url], input[type=number], input[type=email], select, textarea {
            width: 100%; padding: 7px 9px; border: 1px solid #c4cedb; border-radius: 6px; font: inherit; font-size: 14px; background: #fff;
        }
        textarea { min-height: 80px; }
        label { display: block; font-size: 13px; font-weight: 600; margin: 10px 0 3px; color: #33475e; }
        .btn { display: inline-block; background: #0b5cad; color: #fff; border: 0; border-radius: 6px; padding: 7px 13px; font-size: 14px; cursor: pointer; text-decoration: none; }
        .btn:hover { background: #094b8a; }
        .btn.secondary { background: #e8eef4; color: #17202a; }
        .btn.secondary:hover { background: #d7e2ec; }
        .btn.danger { background: #b03a2e; }
        .btn.small { padding: 4px 9px; font-size: 13px; }
        .score { font-weight: 700; white-space: nowrap; }
        .pill { display: inline-block; padding: 1px 8px; border-radius: 999px; font-size: 12px; background: #e8eef4; }
        .pill.worldwide { background: #d5f0dd; } .pill.excluded { background: #f8d7d5; }
        .pill.region_limited { background: #fef3cd; } .pill.unknown { background: #e8eef4; }
        .flash { background: #eaf6ee; border: 1px solid #9fd3ae; border-radius: 8px; padding: 10px 12px; margin: 12px 0; font-size: 14px; }
        .error-box { background: #fdecea; border: 1px solid #f0b3ad; border-radius: 8px; padding: 10px 12px; margin: 10px 0; font-size: 14px; }
        .grid2 { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        .grid3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; }
        .grid4 { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; }
        @media (max-width: 800px) { .grid2, .grid3, .grid4 { grid-template-columns: 1fr; } }
        .row { display: flex; gap: 8px; flex-wrap: wrap; align-items: end; margin: 10px 0; }
        .row > div { flex: 1 1 160px; }
        .inline { display: inline-flex; gap: 6px; flex-wrap: wrap; }
        pre.prompt { background: #0f1b29; color: #d6e4f0; padding: 12px; border-radius: 8px; white-space: pre-wrap; word-break: break-word; font-size: 12.5px; max-height: 320px; overflow: auto; }
        .diff-master { color: #5b6b7c; } .diff-tailored { color: #17202a; font-weight: 600; }
        details { margin: 8px 0; } summary { cursor: pointer; font-weight: 600; font-size: 14px; }
        .stat { font-size: 26px; font-weight: 700; }
    </style>
    @livewireStyles
</head>
<body>
<header class="topbar">
    <a class="brand" href="{{ route('jobs') }}">HirePilot</a>
    <nav class="nav">
        <a href="{{ route('profile') }}" class="{{ request()->is('profile') ? 'active' : '' }}">Profile</a>
        <a href="{{ route('sources') }}" class="{{ request()->is('sources') ? 'active' : '' }}">Sources</a>
        <a href="{{ route('jobs') }}" class="{{ request()->is('jobs*') ? 'active' : '' }}">Jobs</a>
        <a href="{{ route('applications') }}" class="{{ request()->is('applications*') ? 'active' : '' }}">Applications</a>
        <a href="{{ route('ai-tasks') }}" class="{{ request()->is('ai-tasks') ? 'active' : '' }}">AI Tasks @if(($pendingAi ?? 0) > 0)<span class="badge-count">{{ $pendingAi }}</span>@endif</a>
        <a href="{{ route('settings') }}" class="{{ request()->is('settings') ? 'active' : '' }}">Settings</a>
    </nav>
    <span style="margin-left:auto" class="muted">Single-user · legal sources only · no auto-apply</span>
</header>
<main>
    {{ $slot }}
</main>
@livewireScripts
</body>
</html>
