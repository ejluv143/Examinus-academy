<?php

namespace App\Mcp\Tools;

use App\Services\ReviewService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('add_review_comment')]
#[Description('POST a revision comment on a document version. This writes a real comment the team will see, so only call it when the teacher asked you to post it.')]
class AddReviewCommentTool extends ExaminusTool
{
    public function handle(Request $request, ReviewService $reviews): Response
    {
        $id = (string) $request->get('version_id');
        $body = (string) $request->get('comment');
        $page = $request->get('page');

        return $this->run($request, function ($user) use ($id, $body, $page, $reviews) {
            $version = $this->version($user, $id);
            if (mb_strlen($body) > 3000) {
                return 'The comment is too long (3000 characters at most).';
            }

            $comment = $reviews->comment($version, $user, $body, is_numeric($page) && (int) $page >= 1 ? min((int) $page, 9999) : null);

            return 'Posted comment #'.$comment->id.($comment->page ? ' on page '.$comment->page : '').'.';
        });
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'version_id' => $schema->string()->description('Document version id from team_overview.')->required(),
            'comment' => $schema->string()->description('The revision request, written for the students.')->required(),
            'page' => $schema->integer()->description('PDF page the comment is about (optional).'),
        ];
    }
}
