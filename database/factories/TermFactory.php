<?php

namespace Database\Factories;

use App\Models\Term;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Term>
 */
class TermFactory extends Factory
{
    public function definition(): array
    {
        $year = fake()->unique()->numberBetween(2030, 2090);
        $semester = fake()->randomElement([1, 2]);

        return [
            'school_year' => $year.'-'.($year + 1),
            'semester' => $semester,
            'label' => 'AY '.$year.'–'.($year + 1).' • Term '.$semester,
            'is_current' => false,
        ];
    }

    public function current(): static
    {
        return $this->state(fn () => ['is_current' => true]);
    }
}
