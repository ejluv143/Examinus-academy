@php
    $box = fn ($on) => $on ? '☒' : '☐';
    $nl = fn ($text) => new \Illuminate\Support\HtmlString(nl2br(e((string) $text)));
    $mean2 = fn ($v) => $v === null ? '–' : number_format((float) $v, 2);
    $dash = fn ($v, $suffix = '') => ($v === null || $v === '') ? '–' : $v.$suffix;
    $date = function ($v) { try { return $v ? \Illuminate\Support\Carbon::parse($v)->format('F j, Y') : ''; } catch (\Throwable) { return (string) $v; } };
    $footer = $instrument->typeLabel();
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $instrument->title }}</title>
    <style>
        @page { size: A4; margin: 20mm 18mm 22mm; @bottom-center { content: "{{ $footer }} | Page " counter(page); font: 9pt 'Times New Roman', serif; color: #444; } }
        * { box-sizing: border-box; }
        body { margin: 0; background: #e5e7eb; color: #000; font: 11pt/1.4 'Times New Roman', Times, serif; }
        .bar { position: sticky; top: 0; z-index: 5; display: flex; gap: 12px; align-items: center; padding: 10px 16px; background: #1f2937; color: #fff; font: 14px/1 system-ui, sans-serif; }
        .bar a, .bar button { color: #fff; background: #2563eb; border: 0; border-radius: 8px; padding: 8px 14px; font: 600 14px system-ui, sans-serif; text-decoration: none; cursor: pointer; }
        .bar a.plain { background: transparent; padding-left: 0; font-weight: 500; }
        .bar span { margin-left: auto; opacity: .75; }
        .sheet { width: 210mm; min-height: 297mm; margin: 16px auto; padding: 20mm 18mm; background: #fff; box-shadow: 0 2px 12px rgba(0,0,0,.2); }
        h1 { margin: 0 0 4pt; text-align: center; font-size: 17pt; }
        h2 { margin: 14pt 0 5pt; font-size: 13pt; }
        h3 { margin: 12pt 0 4pt; font-size: 11.5pt; }
        p { margin: 0 0 6pt; }
        .center { text-align: center; }
        .muted { color: #333; }
        table { width: 100%; border-collapse: collapse; margin: 4pt 0 8pt; }
        th, td { border: 1px solid #000; padding: 3pt 5pt; vertical-align: top; text-align: left; font-size: 10pt; }
        th { background: #e7e9ee; font-weight: bold; }
        td.c, th.c { text-align: center; }
        td.k { width: 28%; font-weight: bold; background: #f4f5f8; }
        tr.group td { background: #eef0f5; font-weight: bold; }
        tr { page-break-inside: avoid; }
        table.case { page-break-inside: avoid; }
        .caption { margin: -2pt 0 8pt; font-size: 9.5pt; font-style: italic; text-align: center; }
        .sig td { height: 26pt; }
        ol, ul { margin: 2pt 0 6pt 18pt; padding: 0; }
        .formula { margin: 6pt 0; padding: 5pt 8pt; border: 1px solid #000; background: #f7f7f9; font-size: 10pt; }
        @media print {
            body { background: #fff; }
            .bar { display: none; }
            .sheet { width: auto; min-height: 0; margin: 0; padding: 0; box-shadow: none; }
        }
    </style>
</head>
<body>
    <div class="bar">
        <a class="plain" href="{{ auth()->user()->isStudent() ? route('student.instruments.index') : route('projects.show', $team) }}">← Back</a>
        <button type="button" onclick="window.print()">Print / Save as PDF</button>
        <span>Choose “Save as PDF” as the printer to keep a copy. A4, margins set for you.</span>
    </div>

    <main class="sheet">
        @include('student.instruments.print-'.$instrument->type)
        @include('student.instruments.print-review')
    </main>

    @if (request()->boolean('autoprint'))<script>window.addEventListener('load', () => window.print());</script>@endif
</body>
</html>
