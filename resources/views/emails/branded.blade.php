@php
    $steps = ['Team', 'Proposal', 'Adviser', 'Defense', 'Approval'];
@endphp
<!DOCTYPE html>
<html lang="en" xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<meta name="supported-color-schemes" content="light">
<title>{{ $heading }}</title>
<style>
@media only screen and (max-width: 620px) {
    .card { width: 100% !important; border-radius: 0 !important; }
    .pad { padding-left: 24px !important; padding-right: 24px !important; }
    .h1 { font-size: 26px !important; }
    .btn a { display: block !important; }
}
</style>
</head>
<body style="margin:0; padding:0; background-color:#e9eef7; -webkit-text-size-adjust:none;">
{{-- Preheader: the grey preview line in the inbox list --}}
<div style="display:none; max-height:0; overflow:hidden; opacity:0; color:transparent;">{{ $preheader }}&#8199;&#847;&#8199;&#847;&#8199;&#847;</div>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" bgcolor="#e9eef7" style="background-color:#e9eef7;">
<tr><td align="center" style="padding:32px 12px;">

<table role="presentation" class="card" width="600" cellpadding="0" cellspacing="0" bgcolor="#ffffff" style="width:600px; max-width:600px; background-color:#ffffff; border-radius:20px; overflow:hidden; box-shadow:0 8px 30px rgba(33,49,69,0.12);">

    {{-- Hero --}}
    <tr><td class="pad" bgcolor="#213145" style="background-color:#213145; background-image:linear-gradient(135deg,#213145 0%,#1e3a8a 100%); padding:34px 40px 30px;">
        <table role="presentation" cellpadding="0" cellspacing="0"><tr>
            <td width="44" height="44" align="center" valign="middle" bgcolor="#2563eb" style="width:44px; height:44px; background-color:#2563eb; border-radius:12px; color:#ffffff; font-family:Georgia,'Times New Roman',serif; font-size:24px; font-weight:bold; line-height:44px;">E</td>
            <td style="padding-left:12px; font-family:-apple-system,'Segoe UI',Roboto,Helvetica,Arial,sans-serif; line-height:1.15;">
                <span style="display:block; font-size:19px; font-weight:700; color:#ffffff; letter-spacing:-0.2px;">Examinus</span>
                <span style="display:block; font-size:11px; font-weight:600; color:#9fb3d1; letter-spacing:2.6px; text-transform:uppercase;">Academy</span>
            </td>
        </tr></table>

        <h1 class="h1" style="margin:30px 0 0; font-family:-apple-system,'Segoe UI',Roboto,Helvetica,Arial,sans-serif; font-size:30px; line-height:1.15; font-weight:700; letter-spacing:-0.6px; color:#ffffff;">
            Capstone, from first idea to <span style="color:#7dd3fc;">signed approval.</span>
        </h1>

        {{-- The road every team walks --}}
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:26px;">
            <tr>
                @foreach ($steps as $i => $step)
                    <td align="center" style="font-family:-apple-system,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;">
                        <table role="presentation" cellpadding="0" cellspacing="0"><tr>
                            <td align="center" width="24" height="24" bgcolor="{{ $i === 0 ? '#7dd3fc' : '#2c4160' }}" style="width:24px; height:24px; border-radius:12px; background-color:{{ $i === 0 ? '#7dd3fc' : '#2c4160' }}; color:{{ $i === 0 ? '#213145' : '#9fb3d1' }}; font-size:11px; font-weight:700; line-height:24px;">{{ $i + 1 }}</td>
                        </tr></table>
                        <div style="margin-top:6px; font-size:11px; color:{{ $i === 0 ? '#e0f2fe' : '#7f93b3' }};">{{ $step }}</div>
                    </td>
                @endforeach
            </tr>
        </table>
    </td></tr>

    {{-- Body --}}
    <tr><td class="pad" style="padding:38px 40px 8px; font-family:-apple-system,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;">
        <p style="margin:0 0 6px; font-size:12px; font-weight:700; letter-spacing:2px; text-transform:uppercase; color:#2563eb;">{{ $eyebrow }}</p>
        <h2 style="margin:0 0 16px; font-size:24px; line-height:1.25; font-weight:700; letter-spacing:-0.3px; color:#213145;">{{ $heading }}</h2>
        @foreach ($paragraphs as $p)
            <p style="margin:0 0 14px; font-size:16px; line-height:1.65; color:#475569;">{{ $p }}</p>
        @endforeach
    </td></tr>

    {{-- Button --}}
    <tr><td class="pad btn" align="left" style="padding:10px 40px 6px;">
        <table role="presentation" cellpadding="0" cellspacing="0"><tr>
            <td bgcolor="#2563eb" style="border-radius:12px; background-color:#2563eb;">
                <a href="{{ $url }}" target="_blank" style="display:inline-block; padding:16px 38px; font-family:-apple-system,'Segoe UI',Roboto,Helvetica,Arial,sans-serif; font-size:16px; font-weight:700; letter-spacing:0.2px; color:#ffffff; text-decoration:none; border-radius:12px;">{{ $button }} &rarr;</a>
            </td>
        </tr></table>
    </td></tr>

    {{-- Expiry chip + fallback link --}}
    <tr><td class="pad" style="padding:22px 40px 34px; font-family:-apple-system,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" bgcolor="#f1f5f9" style="background-color:#f1f5f9; border-radius:12px;">
            <tr><td style="padding:16px 18px;">
                <p style="margin:0 0 4px; font-size:13px; font-weight:700; color:#213145;">&#9201; {{ $expiry }}</p>
                <p style="margin:0 0 8px; font-size:12px; line-height:1.5; color:#64748b;">Button not working? Copy this link into your browser:</p>
                <p style="margin:0; font-size:12px; line-height:1.5; word-break:break-all;"><a href="{{ $url }}" style="color:#2563eb; text-decoration:underline;">{{ $url }}</a></p>
            </td></tr>
        </table>
    </td></tr>

    {{-- Footer --}}
    <tr><td class="pad" bgcolor="#f8fafc" style="padding:24px 40px 28px; background-color:#f8fafc; border-top:1px solid #e2e8f0; font-family:-apple-system,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;">
        <p style="margin:0 0 8px; font-size:12px; line-height:1.6; color:#64748b;">{{ $footnote }}</p>
        <p style="margin:0; font-size:12px; line-height:1.6; color:#94a3b8;">
            San Isidro College &middot; School of Information Technology<br>
            <a href="{{ route('legal.terms') }}" style="color:#94a3b8; text-decoration:underline;">Terms of Service</a> &nbsp;&middot;&nbsp;
            <a href="{{ route('legal.privacy') }}" style="color:#94a3b8; text-decoration:underline;">Privacy Policy</a>
        </p>
    </td></tr>
</table>

</td></tr>
</table>
</body>
</html>
