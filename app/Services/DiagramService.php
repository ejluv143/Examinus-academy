<?php

namespace App\Services;

use App\Exceptions\RuleViolation;
use App\Models\Diagram;
use App\Models\Event;
use App\Models\Team;
use App\Models\User;
use App\Support\FlowGraph;
use Illuminate\Support\Facades\DB;

/** Team members keep Mermaid diagrams of their workflow. Everyone else reads them. */
class DiagramService
{
    /** @param  array|null  $graph  the visual editor's boxes and arrows; when given, the Mermaid text is generated from it */
    public function save(Team $team, User $user, ?string $id, string $title, ?string $source, ?array $graph = null): Diagram
    {
        if (! $team->hasMember($user)) {
            throw new RuleViolation('Only team members can change the team\'s diagrams.');
        }

        $title = trim($title);
        if ($graph !== null) {
            $graph = FlowGraph::clean($graph);
            $source = FlowGraph::toMermaid($graph);
        }
        $source = trim(str_replace("\r\n", "\n", (string) $source));

        if ($title === '' || mb_strlen($title) > 80) {
            throw new RuleViolation('Give the diagram a title of up to 80 characters.');
        }
        if ($source === '') {
            throw new RuleViolation('Write the diagram first.');
        }
        if (mb_strlen($source) > Diagram::MAX_SOURCE) {
            throw new RuleViolation('The diagram is too long (at most '.number_format(Diagram::MAX_SOURCE).' characters).');
        }

        return DB::transaction(function () use ($team, $user, $id, $title, $source, $graph) {
            if ($id !== null) {
                $diagram = Diagram::where('team_id', $team->id)->find($id) ?? throw new RuleViolation('That diagram is not in your team.');
                $before = ['title' => $diagram->title];
                $diagram->update(['title' => $title, 'source' => $source, 'graph' => $graph, 'updated_by' => $user->id]);
                Event::record('diagram.updated', $team, $user, $before, ['title' => $title]);

                return $diagram;
            }

            if (Diagram::where('team_id', $team->id)->count() >= Diagram::MAX_PER_TEAM) {
                throw new RuleViolation('A team can keep '.Diagram::MAX_PER_TEAM.' diagrams. Delete one first.');
            }

            $diagram = Diagram::create(['team_id' => $team->id, 'title' => $title, 'source' => $source, 'graph' => $graph, 'created_by' => $user->id, 'updated_by' => $user->id]);
            Event::record('diagram.created', $team, $user, null, ['title' => $title]);

            return $diagram;
        });
    }

    public function delete(Team $team, User $user, string $id): void
    {
        if (! $team->hasMember($user)) {
            throw new RuleViolation('Only team members can change the team\'s diagrams.');
        }

        $diagram = Diagram::where('team_id', $team->id)->find($id) ?? throw new RuleViolation('That diagram is not in your team.');
        DB::transaction(function () use ($diagram, $team, $user) {
            Event::record('diagram.deleted', $team, $user, ['title' => $diagram->title]);
            $diagram->delete();
        });
    }
}
