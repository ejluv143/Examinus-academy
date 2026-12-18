{{-- Every reviewer comment for the team (files and defense score sheets) as a printable page laid out like the official form. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Panel comments · {{ $team->alias }}</title>
    <style>
        @php $pdf = false; @endphp
        @include('student._panel-comments-style')
        .page { max-width: 860px; margin: 0 auto; padding: 32px; }
        .bar { margin-bottom: 20px; }
        .bar button, .bar a { margin-right: 8px; padding: 6px 16px; font: inherit; cursor: pointer; color: #111; border: 1px solid #111; border-radius: 4px; background: #fff; text-decoration: none; display: inline-block; }
        @media print { .page { padding: 0; max-width: none; } .bar { display: none; } @page { size: A4; margin: 14mm; } }
    </style>
</head>
<body>
<div class="page" @if ($embed ?? false) style="padding-top:12px" @endif>
    <div class="bar">
        <button type="button" onclick="window.print()">Print</button>
        <a href="{{ $downloadUrl ?? route('student.panel-comments', ['download' => 1]) }}">Download PDF</a>
    </div>
    @include('student._panel-comments-sheet', ['pdf' => false])
</div>
</body>
</html>
