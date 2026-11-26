<?php

namespace App\Console\Commands;

use App\Models\Term;
use Illuminate\Console\Command;

class OpenTerm extends Command
{
    protected $signature = 'academy:term {school_year : For example 2026-2027} {semester : 1 or 2}';

    protected $description = 'Create a term (or find it) and make it the current one. New teams are created in the current term.';

    public function handle(): int
    {
        $year = $this->argument('school_year');
        $semester = (int) $this->argument('semester');

        if (! preg_match('/^(\d{4})-(\d{4})$/', $year, $m) || (int) $m[2] !== (int) $m[1] + 1) {
            $this->error('The school year must look like 2026-2027.');

            return self::FAILURE;
        }

        if (! in_array($semester, [1, 2], true)) {
            $this->error('The semester must be 1 or 2.');

            return self::FAILURE;
        }

        $term = Term::firstOrCreate(
            ['school_year' => $year, 'semester' => $semester],
            ['label' => 'AY '.$m[1].'–'.$m[2].' • Term '.$semester],
        );
        $term->makeCurrent();

        $this->info('Current term: '.$term->label);

        return self::SUCCESS;
    }
}
