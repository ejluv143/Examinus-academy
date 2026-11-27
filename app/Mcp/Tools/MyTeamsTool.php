<?php

namespace App\Mcp\Tools;

use App\Models\Team;
use App\Models\Term;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Gate;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('my_teams')]
#[Description('List the teams you advise or sit on the panel of this term, with each project title and status.')]
class MyTeamsTool extends ExaminusTool
{
    public function handle(Request $request): Response
    {
        return $this->run($request, function ($user) {
            $term = Term::current();
            if (! $term) {
                return 'No term is open.';
            }

            $rows = Team::query()->where('term_id', $term->id)->with('project')->orderBy('alias')->get()
                ->filter(fn (Team $t) => Gate::forUser($user)->allows('view', $t))
                ->map(fn (Team $t) => '- '.$t->alias.' · '.($t->project?->title ?? 'no proposal yet').' · '.($t->project?->status->value ?? 'no project'));

            return $rows->isEmpty() ? 'You have no teams this term.' : $term->label."\n".$rows->implode("\n");
        });
    }

    public function schema(JsonSchema $schema): array
    {
        return [];
    }
}
