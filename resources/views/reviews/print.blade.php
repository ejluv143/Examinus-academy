{{-- A printable report of the review comments on one file. Plain HTML and CSS so it prints the same everywhere. --}}
@php
    $open = $comments->where('status', 'open')->count();
    $groups = $comments->groupBy(fn ($c) => $c->author->name ?? 'Unknown');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Comments · {{ $document->deliverable->value }} · {{ $team->alias }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 32px; font: 14px/1.5 Arial, Helvetica, sans-serif; color: #111; background: #fff; }
        .sheet { max-width: 800px; margin: 0 auto; }
        h1 { margin: 0 0 2px; font-size: 20px; }
        h2 { margin: 24px 0 8px; padding-bottom: 4px; border-bottom: 2px solid #111; font-size: 15px; }
        .meta { margin: 0; color: #444; }
        .summary { margin: 16px 0 0; padding: 8px 12px; background: #f2f2f2; border-radius: 4px; }
        .comment { margin: 0 0 10px; padding: 8px 12px; border: 1px solid #bbb; border-radius: 4px; page-break-inside: avoid; }
        .tag { display: inline-block; margin-right: 8px; padding: 0 8px; border: 1px solid #111; border-radius: 10px; font-size: 12px; font-weight: bold; }
        .done { color: #1a6b3a; font-size: 12px; }
        .body { margin: 4px 0 0; white-space: pre-line; }
        .quote { margin: 6px 0 0; padding: 2px 8px; border-left: 4px solid #d4a017; background: #fffbe6; font-style: italic; }
        .empty { margin-top: 24px; color: #444; }
        .sign { margin-top: 48px; display: flex; gap: 40px; page-break-inside: avoid; }
        .sign div { flex: 1; padding-top: 4px; border-top: 1px solid #111; font-size: 12px; color: #444; }
        .bar { margin-bottom: 20px; }
        .bar button { padding: 6px 16px; font: inherit; cursor: pointer; }
        @media print { body { padding: 0; } .bar { display: none; } }
    </style>
</head>
<body>
<div class="sheet">
    <div class="bar"><button type="button" onclick="window.print()">Print or save as PDF</button></div>

    <h1>Review comments</h1>
    <p class="meta"><strong>{{ $document->deliverable->value }} · {{ $document->deliverable->title() }}</strong></p>
    <p class="meta">Team {{ $team->alias }}@if ($document->project->code) · {{ $document->project->code }}@endif · File: {{ $version->original_name }} (version {{ $version->number }})</p>
    <p class="meta">{{ $own ? 'Comments by '.$viewer->name : 'All reviewers' }} · Printed {{ now()->format('M j, Y') }}</p>

    <p class="summary">{{ $comments->count() }} {{ \Illuminate\Support\Str::plural('comment', $comments->count()) }} · {{ $open }} open · {{ $comments->count() - $open }} resolved</p>

    @forelse ($groups as $name => $items)
        <h2>{{ $name }}</h2>
        @foreach ($items as $c)
            <div class="comment">
                <span class="tag">{{ $c->page && $version->isPdf() ? 'PDF page '.$c->page : 'General' }}</span>
                @if ($c->isResolved())<span class="done">Resolved</span>@endif
                <span class="meta">{{ $c->created_at->format('M j, Y') }}</span>
                @if ($c->anchor)<p class="quote">“{{ $c->anchor['quote'] }}”</p>@endif
                <p class="body">{{ $c->body }}</p>
            </div>
        @endforeach
    @empty
        <p class="empty">No comments{{ $own ? ' from you' : '' }} on this file yet.</p>
    @endforelse

    <div class="sign">
        <div>{{ $own ? $viewer->name : 'Reviewer' }} · signature over printed name</div>
        <div>Date</div>
    </div>
</div>
</body>
</html>
