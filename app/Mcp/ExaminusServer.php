<?php

namespace App\Mcp;

use App\Mcp\Tools\AddReviewCommentTool;
use App\Mcp\Tools\ListCommentsTool;
use App\Mcp\Tools\MyTeamsTool;
use App\Mcp\Tools\ReadManuscriptTool;
use App\Mcp\Tools\TeamOverviewTool;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Examinus Academy')]
#[Version('1.0.0')]
#[Instructions('Review capstone manuscripts for the teams the signed-in teacher advises or sits on the panel of. Start with my_teams, then team_overview, then read_manuscript. Never post a comment unless the teacher asked for it; add_review_comment writes a real comment the team will see.')]
class ExaminusServer extends Server
{
    protected array $tools = [
        MyTeamsTool::class,
        TeamOverviewTool::class,
        ReadManuscriptTool::class,
        ListCommentsTool::class,
        AddReviewCommentTool::class,
    ];
}
