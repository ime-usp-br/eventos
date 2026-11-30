<?php

namespace Database\Factories;

use App\Models\CommitteeMember;
use Illuminate\Database\Eloquent\Factories\Factory;

class CommitteeMemberFactory extends Factory
{
    /**
     * @var string
     */
    protected $model = CommitteeMember::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'bancaID' => CommitteeFactory::new(),
            'instituicaoID' => InstitutionFactory::new(),
            'vinculo' => $this->faker->randomElement(['Presidente', 'Titular', 'Suplente']),
            'nome' => $this->faker->name(),
            'codpes' => $this->faker->unique()->numberBetween(100000, 99999999),
            'sexo' => $this->faker->randomElement(['M', 'F']),
            'staptp' => false,
        ];
    }
}
