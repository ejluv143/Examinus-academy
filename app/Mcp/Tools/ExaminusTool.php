<?php

namespace App\Mcp\Tools;

use App\Enums\UserRole;
use App\Exceptions\RuleViolation;
use App\Models\DocumentVersion;
use App\Models\McpToken;
use App\Models\Team;
use App\Models\Term;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;

/**
 * Shared rules for every tool: who is calling, and that the same policies as the web app apply.
 * Only faculty use this connector, and only on teams they advise or sit on the panel of.
 */
abstract class ExaminusTool extends Tool
{
    /** The caller: an authenticated request (remote door) or the personal token in the environment (local door). */
    protected function caller(Request $request): User
    {
        $user = $request->user() ?? McpToken::userFor(getenv('EXAMINUS_MCP_TOKEN') ?: null);

        if (! $user) {
            throw new RuleViolation('Not signed in. Create a token in Examinus under Settings → Claude connector.');
        }
        if (! $user->hasRole(UserRole::Faculty)) {
            throw new RuleViolation('This connector is for faculty accounts.');
        }

        return $user;
    }

    protected function team(User $user, string $alias): Team
    {
        $term = Term::current() ?? throw new RuleViolation('No term is open.');
        $team = Team::query()->where('term_id', $term->id)->where('alias', $alias)->first();

        // A team you cannot see looks the same as one that does not exist.
        if (! $team || ! Gate::forUser($user)->allows('view', $team)) {
            throw new RuleViolation('No team "'.$alias.'" among your teams.');
        }

        return $team;
    }

    protected function version(User $user, string $id): DocumentVersion
    {
        $version = DocumentVersion::with('document.project.team')->find($id);

        if (! $version || ! Gate::forUser($user)->allows('view', $version)) {
            throw new RuleViolation('No document version '.$id.' among your teams.');
        }

        return $version;
    }

    protected function run(Request $request, callable $fn): Response
    {
        try {
            return Response::text($fn($this->caller($request)));
        } catch (RuleViolation $e) {
            return Response::error($e->getMessage());
        }
    }
}
