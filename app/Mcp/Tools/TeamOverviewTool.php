<?php

namespace App\Mcp\Tools;

use App\Models\Comment;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('team_overview')]
#[Description('Show a team: project, status, members, and each uploaded document with its latest version id and open comments. Use the version id with read_manuscript.')]
class TeamOverviewTool extends ExaminusTool
{
    public function handle(Request $request): Response
    {
        $alias = (string) $request->get('team');

        return $this->run($request, function ($user) use ($alias) {
            $team = $this->team($user, $alias);
            $project = $team->project?->load('documents.versions');
            $lines = ['Team '.$team->alias, 'Members: '.$team->activeMembers()->with('user')->get()->map(fn ($m) => $m->user->name)->implode(', ')];

            if (! $project) {
                return implode("\n", $lines)."\nNo proposal yet.";
            }

            $lines[] = 'Project: '.$project->title.' ('.$project->status->value.')';
            foreach ($project->documents as $doc) {
                $latest = $doc->versions->first();
                if (! $latest) {
                    continue;
                }
                $open = Comment::whereIn('document_version_id', $doc->versions->pluck('id'))->whereNull('parent_id')->where('status', 'open')->count();
                $lines[] = '- '.$doc->deliverable->value.' · version id '.$latest->id.' (v'.$latest->number.') · '.$latest->original_name.' · '.$open.' open comments';
            }

            return implode("\n", $lines);
        });
    }

    public function schema(JsonSchema $schema): array
    {
        return ['team' => $schema->string()->description('Team alias, e.g. "Synapse Core".')->required()];
    }
}
