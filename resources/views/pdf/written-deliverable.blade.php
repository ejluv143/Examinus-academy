<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        @page { margin: 60px 56px 60px 56px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 11pt; line-height: 1.55; color: #111; }
        .meta { font-size: 8.5pt; color: #666; border-bottom: 1px solid #ccc; padding-bottom: 8px; margin-bottom: 18px; }
        h1 { font-size: 20pt; margin: 0 0 4px; } h2 { font-size: 15pt; margin: 20px 0 6px; } h3 { font-size: 12.5pt; margin: 16px 0 4px; }
        p { margin: 0 0 9px; } ul, ol { margin: 0 0 9px; padding-left: 22px; }
        table { border-collapse: collapse; width: 100%; margin: 8px 0 12px; } th, td { border: 1px solid #999; padding: 4px 6px; text-align: left; font-size: 10pt; }
        th { background: #eee; } code { background: #f1f1f1; font-size: 9.5pt; } pre { background: #f1f1f1; padding: 8px; font-size: 9pt; white-space: pre-wrap; }
        blockquote { margin: 0 0 9px; padding-left: 10px; border-left: 3px solid #bbb; color: #444; }
    </style>
</head>
<body>
    @if ($code)<div class="meta">{{ $code }}</div>@endif
    {!! $body !!}
</body>
</html>
