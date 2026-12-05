<?php

namespace App\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('list_comments')]
#[Description('List the review comment threads already on a document version, so you do not repeat them.')]
class ListCommentsTool extends ExaminusTool
{
    public function handle(Request $request): Response
    {
        $id = (string) $request->get('version_id');

        return $this->run($request, function ($user) use ($id) {
            $version = $this->version($user, $id);
            $threads = $version->comments()->whereNull('parent_id')->with(['author', 'replies.author'])->orderBy('page')->orderBy('id')->get();

            if ($threads->isEmpty()) {
                return 'No comments yet.';
            }

            return $threads->map(function ($t) {
                $head = '['.($t->page ? 'Page '.$t->page : 'General').' · '.$t->status.'] '.$t->author->name.': '.$t->body;
                $replies = $t->replies->map(fn ($r) => '    ↳ '.$r->author->name.': '.$r->body)->implode("\n");

                return trim($head."\n".$replies);
            })->implode("\n");
        });
    }

    public function schema(JsonSchema $schema): array
    {
        return ['version_id' => $schema->string()->description('Document version id from team_overview.')->required()];
    }
}
