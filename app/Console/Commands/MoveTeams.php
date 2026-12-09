<?php

namespace App\Console\Commands;

use App\Models\Defense;
use App\Models\Event;
use App\Models\Project;
use App\Models\Team;
use App\Models\Term;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class MoveTeams extends Command
{
    protected $signature = 'academy:move-teams
        {term : The id of the term to move the teams into (see the Terms page)}
        {aliases* : The team names (aliases) to move}
        {--from= : The id of the term they are in now. Needed when the same name exists in more than one term}
        {--dry-run : Only list what would move}';

    protected $description = 'Move teams, with their project and defenses, to another term (for example from the capstone term into the System Defense term).';

    public function handle(): int
    {
        $to = Term::find($this->argument('term'));
        if (! $to) {
            $this->error('There is no term with that id.');

            return self::FAILURE;
        }

        $moves = [];
        foreach ($this->argument('aliases') as $alias) {
            $found = Team::query()->where('alias', $alias)->when($this->option('from'), fn ($q, $from) => $q->where('term_id', $from))->get();

            if ($found->count() !== 1) {
                $this->error($found->isEmpty() ? 'No team named "'.$alias.'".' : 'More than one team is named "'.$alias.'": pass --from with the id of its current term.');

                return self::FAILURE;
            }
            $team = $found->first();

            if ($team->term_id === $to->id) {
                $this->error('"'.$alias.'" is already in '.$to->fullLabel().'.');

                return self::FAILURE;
            }
            if (Team::withTrashed()->where('term_id', $to->id)->where('alias', $alias)->exists()) {
                $this->error($to->fullLabel().' already has a team named "'.$alias.'".');

                return self::FAILURE;
            }
            // A student is in one team per term: refuse when a member already has a team there.
            $busy = $team->activeMembers()->get()->first(fn ($m) => $m->user->currentTeam($to));
            if ($busy) {
                $this->error($busy->user->name.' is already in a team in '.$to->fullLabel().'.');

                return self::FAILURE;
            }

            $moves[] = $team;
            $this->line('• '.$team->alias.': '.$team->term->fullLabel().' → '.$to->fullLabel().' ('.Defense::query()->where('team_id', $team->id)->count().' defense(s))');
        }

        if ($this->option('dry-run')) {
            $this->info('Dry run: nothing was changed.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($moves, $to) {
            foreach ($moves as $team) {
                $from = $team->term_id;
                Team::query()->whereKey($team->id)->update(['term_id' => $to->id]);
                Project::query()->where('team_id', $team->id)->update(['term_id' => $to->id]);
                Defense::query()->where('team_id', $team->id)->update(['term_id' => $to->id]);
                Event::record('team.moved', $team, null, ['term_id' => $from], ['term_id' => $to->id]);
            }
        });

        $this->info('Moved '.count($moves).' team(s) into '.$to->fullLabel().'.');

        return self::SUCCESS;
    }
}
