{{-- Reviewer comments as one PDF: a banner, a summary strip, then each file's comments as cards. Tables and plain CSS only, because dompdf has no flexbox. --}}
@php
    $all = $sections->flatMap(fn ($s) => $s['comments']);
    $open = $all->filter(fn ($c) => ! $c->isResolved())->count();
    $tz = config('academy.timezone');
@endphp
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Review comments, Team {{ $team->alias }}</title>
    <style>
        @page { margin: 0; }
        body { margin: 0; font-family: 'DejaVu Sans', sans-serif; font-size: 9.5pt; color: #1b1f2a; }
        .banner { background: #0b4fc4; color: #fff; padding: 30px 44px 24px; }
        .banner .kicker { font-size: 8pt; letter-spacing: 2px; text-transform: uppercase; color: #cfe0ff; }
        .banner h1 { margin: 6px 0 4px; font-size: 21pt; }
        .banner .sub { color: #dbe7ff; font-size: 9.5pt; }
        .body { padding: 18px 44px 30px; }
        .stats { width: 100%; border-collapse: separate; border-spacing: 8px 0; margin: 0 -8px 6px; }
        .stats td { background: #f1f5fd; border-radius: 8px; padding: 10px 12px; width: 25%; }
        .stats .n { font-size: 17pt; font-weight: bold; color: #0b4fc4; }
        .stats .l { font-size: 7.5pt; text-transform: uppercase; letter-spacing: 1px; color: #5b6478; }
        .file { margin: 22px 0 8px; padding-bottom: 5px; border-bottom: 2px solid #0b4fc4; }
        .file .code { display: inline-block; background: #0b4fc4; color: #fff; border-radius: 10px; padding: 1px 9px; font-size: 8.5pt; font-weight: bold; }
        .file .title { font-size: 12pt; font-weight: bold; margin-left: 6px; }
        .file .meta { color: #5b6478; font-size: 8.5pt; margin-top: 3px; }
        .who { margin: 12px 0 5px; font-size: 9.5pt; font-weight: bold; color: #0b4fc4; }
        .card { border: 1px solid #dfe5f2; border-left: 4px solid #0b4fc4; border-radius: 6px; padding: 7px 11px; margin: 0 0 7px; page-break-inside: avoid; }
        .card.done { border-left-color: #1a8a4a; background: #f6fbf8; }
        .chip { display: inline-block; border-radius: 9px; padding: 0 7px; font-size: 7.5pt; font-weight: bold; background: #e4ecfb; color: #0b4fc4; }
        .chip.ok { background: #d7f0e0; color: #14663a; }
        .chip.todo { background: #fdeccd; color: #8a5a00; }
        .date { color: #8a92a5; font-size: 8pt; margin-left: 4px; }
        .quote { margin: 5px 0 0; padding: 3px 8px; border-left: 3px solid #e0a800; background: #fff9e2; font-style: italic; color: #4a4330; }
        .text { margin: 5px 0 0; line-height: 1.45; }
        .empty { color: #5b6478; margin-top: 18px; }
        .foot { margin-top: 26px; color: #8a92a5; font-size: 8pt; border-top: 1px solid #dfe5f2; padding-top: 6px; }
    </style>
</head>
<body>
    <div class="banner">
        <div class="kicker">Review comments</div>
        <h1>{{ $project->title ?: 'Untitled proposal' }}</h1>
        <div class="sub">Team {{ $team->alias }}@if ($project->code) · {{ $project->code }}@endif · {{ $scope }} · Exported {{ now()->timezone($tz)->format('M j, Y') }}</div>
    </div>
    <div class="body">
        <table class="stats"><tr>
            <td><div class="n">{{ $all->count() }}</div><div class="l">Comments</div></td>
            <td><div class="n">{{ $open }}</div><div class="l">Still open</div></td>
            <td><div class="n">{{ $all->count() - $open }}</div><div class="l">Resolved</div></td>
            <td><div class="n">{{ $sections->count() }}</div><div class="l">{{ \Illuminate\Support\Str::plural('File', $sections->count()) }}</div></td>
        </tr></table>

        @forelse ($sections as $sec)
            @php($v = $sec['version'])
            <div class="file">
                <span class="code">{{ $sec['document']->deliverable->value }}</span><span class="title">{{ $sec['document']->deliverable->title() }}</span>
                <div class="meta">{{ $v->original_name }} · version {{ $v->number }} · {{ $sec['comments']->count() }} {{ \Illuminate\Support\Str::plural('comment', $sec['comments']->count()) }}</div>
            </div>
            @foreach ($sec['comments']->groupBy(fn ($c) => $c->author->name ?? 'Unknown') as $name => $items)
                <div class="who">{{ $name }}</div>
                @foreach ($items as $c)
                    <div class="card {{ $c->isResolved() ? 'done' : '' }}">
                        <span class="chip">{{ $c->page && $v->isPdf() ? 'Page '.$c->page : 'General' }}</span>
                        <span class="chip {{ $c->isResolved() ? 'ok' : 'todo' }}">{{ $c->isResolved() ? 'Resolved' : 'Open' }}</span>
                        <span class="date">{{ $c->created_at->timezone($tz)->format('M j, Y') }}</span>
                        @if ($c->anchor)<div class="quote">“{{ $c->anchor['quote'] }}”</div>@endif
                        <div class="text">{!! nl2br(e($c->body)) !!}</div>
                    </div>
                @endforeach
            @endforeach
        @empty
            <p class="empty">No review comments yet.</p>
        @endforelse

        <div class="foot">{{ config('app.name') }} · Team {{ $team->alias }} · review comments</div>
    </div>
</body>
</html>
