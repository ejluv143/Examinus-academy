{{-- The reviewers' comments as a PDF. File-only exports (no score sheets) use the same official-form layout. --}}
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Panel comments, Team {{ $team->alias }}</title>
    <style>
        @page { margin: 36px 40px; }
        @php $pdf = true; @endphp
        @include('student._panel-comments-style')
    </style>
</head>
<body>
    @include('student._panel-comments-sheet', ['pdf' => true])
</body>
</html>
