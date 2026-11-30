<?php

namespace Database\Factories;

use App\Models\Advisor;
use Illuminate\Database\Eloquent\Factories\Factory;

class AdvisorFactory extends Factory
{
    /**
     * @var string
     */
    protected $model = Advisor::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'tipo' => $this->faker->randomElement(['Orientador', 'Coorientador']),
            'nome' => $this->faker->name(),
            'codpes' => $this->faker->unique()->numberBetween(100000, 99999999),
            'sexo' => $this->faker->randomElement(['M', 'F']),
        ];
    }
}
