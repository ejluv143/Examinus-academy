<?php

namespace App\Services;

use App\Models\Consultation;
use App\Models\Team;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Date;

/** A team's consultation log, shaped for the page, the CSV and the PDF. Open sessions are left out. */
class ConsultationLog
{
    public function __construct(public readonly Team $team) {}

    /** @return Collection<int, array<string, mixed>> oldest first */
    public function sessions(): Collection
    {
        return $this->sessions ??= $this->buildSessions();
    }

    private ?Collection $sessions = null;

    private function buildSessions(): Collection
    {
        $members = $this->team->activeMembers()->with('user')->get();
        $tz = config('academy.timezone');

        return $this->team->project->consultations()->counted()->with('attendances')->reorder()->orderBy('held_on')->orderBy('started_at')->orderBy('id')->get()
            ->map(function (Consultation $c) use ($members, $tz) {
                $ids = collect($c->attendee_ids ?? []);
                $present = $members->filter(fn ($m) => $ids->contains($m->id));
                $checkedIn = $c->attendances->keyBy('team_member_id');

                return [
                    'date' => $c->held_on->format('M j, Y'),
                    'start' => $c->started_at?->timezone($tz)->format('g:i:s A'),
                    'end' => $c->ended_at?->timezone($tz)->format('g:i:s A'),
                    'minutes' => $c->durationMinutes(),
                    'duration' => Consultation::formatMinutes($c->durationMinutes()),
                    'topic' => $c->topic,
                    'mode' => $c->isTimed() ? 'Recorded live by the team' : 'Logged by the adviser',
                    'present' => $present->map(fn ($m) => $m->user->name.($checkedIn->has($m->id) ? ' ('.$checkedIn[$m->id]->checked_in_at->timezone($tz)->format('g:i A').')' : ''))->values()->all(),
                    'absent' => $members->reject(fn ($m) => $ids->contains($m->id))->map(fn ($m) => $m->user->name)->values()->all(),
                    'present_ids' => $ids->all(),
                    'notes' => $c->notes,
                ];
            });
    }

    /** One line per member: sessions attended, of how many, and minutes in the room. */
    public function summary(): Collection
    {
        $sessions = $this->sessions();

        return $this->team->activeMembers()->with('user')->get()->map(function ($m) use ($sessions) {
            $mine = $sessions->filter(fn ($s) => in_array($m->id, $s['present_ids'], true));

            return [
                'name' => $m->user->name,
                'role' => $m->role->label(),
                'attended' => $mine->count(),
                'total' => $sessions->count(),
                'percent' => $sessions->isEmpty() ? 0 : (int) round($mine->count() / $sessions->count() * 100),
                'minutes' => (int) $mine->sum('minutes'),
            ];
        });
    }

    public function totalMinutes(): int
    {
        return (int) $this->sessions()->sum('minutes');
    }

    public function fileName(string $extension): string
    {
        return 'consultation-log-'.str($this->team->alias)->slug().'-'.Date::now()->timezone(config('academy.timezone'))->format('Ymd').'.'.$extension;
    }

    /** The CSV, as rows. Cells that would run as a spreadsheet formula get a leading quote. */
    public function csvRows(): array
    {
        $project = $this->team->project;
        $rows = [
            ['Consultation log'],
            ['Team', $this->team->alias],
            ['Project', $project->title ?: 'Untitled proposal'],
            ['Adviser', $project->staff()->where('type', 'adviser')->first()?->user?->name ?? ''],
            ['Time zone', config('academy.timezone')],
            ['Exported', Date::now()->timezone(config('academy.timezone'))->format('M j, Y g:i A')],
            [],
            ['Date', 'Start', 'End', 'Duration (minutes)', 'Topic', 'How recorded', 'Present', 'Absent', 'Notes'],
        ];

        foreach ($this->sessions() as $s) {
            $rows[] = [$s['date'], $s['start'], $s['end'], $s['minutes'], $s['topic'], $s['mode'], implode('; ', $s['present']), implode('; ', $s['absent']), $s['notes']];
        }

        $rows[] = [];
        $rows[] = ['Attendance summary'];
        $rows[] = ['Student', 'Role', 'Sessions attended', 'Sessions held', 'Attendance %', 'Minutes in consultation'];
        foreach ($this->summary() as $m) {
            $rows[] = [$m['name'], $m['role'], $m['attended'], $m['total'], $m['percent'], $m['minutes']];
        }

        return array_map(fn (array $row) => array_map(fn ($cell) => $this->safe($cell), $row), $rows);
    }

    private function safe(mixed $value): string
    {
        $text = (string) $value;

        return $text !== '' && in_array($text[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$text : $text;
    }
}
