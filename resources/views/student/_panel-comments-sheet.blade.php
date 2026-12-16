{{-- The panel-comments report laid out like the official evaluation form: seals and school name, the code/title table, the
     students, then the comments in bordered tables. Tables only (dompdf has no flexbox), shared by the print page and the PDF.
     $pdf = true switches the seals to file paths dompdf can read. --}}
@php
    $tz = config('academy.timezone');
    $students = $team->activeMembers()->with('user')->get()->values();
    $all = $sections->flatMap(fn ($s) => $s['comments']);
    $logo = fn ($f) => $pdf ? public_path('images/'.$f) : asset('images/'.$f);
@endphp
<table class="head">
    <tr>
        <td class="seal"><img src="{{ $logo('sic-logo.png') }}" alt="San Isidro College seal"></td>
        <td class="school">
            <div class="name">SAN ISIDRO COLLEGE</div>
            <div>CITY OF MALAYBALAY</div>
            <div>SCHOOL OF INFORMATION TECHNOLOGY</div>
        </td>
        <td class="seal"><img src="{{ $logo('bsit-logo.png') }}" alt="School of Information Technology seal"></td>
    </tr>
</table>

<h1>PANEL COMMENTS FOR CAPSTONE</h1>

<table class="grid">
    <tr>
        <td style="width:11%">CODE:</td><td style="width:14%">{{ $project->code }}</td>
        <td style="width:15%">DESCRIPTION:</td><td></td>
        <td style="width:7%">YEAR:</td><td style="width:8%"></td>
        <td style="width:7%">A.Y.:</td><td style="width:12%">{{ $team->term?->school_year }}</td>
    </tr>
    <tr><td colspan="2">CAPSTONE TITLE:</td><td colspan="6">{{ $project->title }}</td></tr>
</table>
<table class="grid" style="margin-top:6px">
    <tr><td class="c" style="width:62%">NAME OF STUDENTS</td><td class="c">STUDENT NO.</td></tr>
    @foreach (range(0, 4) as $i)
        <tr><td class="row">{{ $i + 1 }}. {{ $students[$i]->user->name ?? '' }}</td><td>{{ $students[$i]->user->student_no ?? '' }}</td></tr>
    @endforeach
</table>

<h2>COMMENTS ON THE FILES <span class="n">({{ $all->count() }})</span></h2>
@forelse ($sections as $sec)
    @php $v = $sec['version']; @endphp
    <table class="grid list">
        <tr><td class="c" colspan="4" style="background:#f2f2f2"><strong>{{ $sec['document']->deliverable->value }} · {{ $sec['document']->deliverable->title() }}</strong> ({{ $v->original_name }}, version {{ $v->number }})</td></tr>
        <tr class="th"><td style="width:11%">Page</td><td style="width:20%">Reviewer</td><td>Comment</td><td style="width:11%">Status</td></tr>
        @foreach ($sec['comments'] as $c)
            <tr>
                <td class="c">{{ $c->page && $v->isPdf() ? $c->page : 'General' }}</td>
                <td>{{ $c->author->name ?? 'Unknown' }}<div class="sm">{{ $c->created_at->timezone($tz)->format('M j, Y') }}</div></td>
                <td>@if ($c->anchor)<div class="quote">“{{ $c->anchor['quote'] }}”</div>@endif{!! nl2br(e($c->body)) !!}</td>
                <td class="c">{{ $c->isResolved() ? 'Resolved' : 'Open' }}</td>
            </tr>
        @endforeach
    </table>
@empty
    <p class="empty">No comments on the files yet.</p>
@endforelse

<h2>SCORE SHEET COMMENTS</h2>
@forelse ($defenses as $d)
    <table class="grid list">
        <tr><td class="c" colspan="6" style="background:#f2f2f2"><strong>{{ strtoupper($d->kindLabel()) }}</strong> · SCHEDULE OF ORAL DEFENSE</td></tr>
        <tr>
            <td class="r">DATE:</td><td>{{ $d->scheduled_at?->timezone($tz)->format('F j, Y') }}</td>
            <td class="r">TIME:</td><td>{{ $d->scheduled_at?->timezone($tz)->format('g:i A') }}</td>
            <td class="r">VENUE:</td><td>{{ $d->venue }}</td>
        </tr>
    </table>
    <table class="grid list" style="margin-top:-1px">
        <tr class="th"><td style="width:19%">Reviewer</td><td style="width:15%">Criterion</td><td style="width:10%">Severity</td><td>Comment and required action</td><td style="width:10%">Status</td></tr>
        @forelse ($d->findings as $f)
            <tr>
                <td>{{ $f->author->name ?? 'Panel' }}</td>
                <td>{{ $f->characteristic }}</td>
                <td class="c">{{ ucfirst($f->severity) }}</td>
                <td>{!! nl2br(e($f->finding)) !!}@if ($f->corrective_action)<div class="quote">Required: {!! nl2br(e($f->corrective_action)) !!}</div>@endif</td>
                <td class="c">{{ $f->isOpen() ? 'Open' : ucfirst($f->status) }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="c">No revision comments on this score sheet.</td></tr>
        @endforelse
    </table>
@empty
    <p class="empty">No score sheet yet. It shows here once the panel issues the verdict.</p>
@endforelse
