<?php

namespace Database\Factories;

use App\Models\Defense;
use Illuminate\Database\Eloquent\Factories\Factory;

class DefenseFactory extends Factory
{
    /**
     * @var string
     */
    protected $model = Defense::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'nivel' => $this->faker->randomElement(['Mestrado', 'Doutorado']),
            'programa' => 'Matemática',
            'sigla' => $this->faker->randomElement(['MAT', 'MAP', 'MAC']),
            'data' => $this->faker->dateTimeBetween('+1 day', '+1 month')->format('d/m/Y'),
            'horario' => $this->faker->time('H:i'),
            'link' => null,
            'localID' => LocationFactory::new(),
            'alunoID' => StudentFactory::new(),
        ];
    }
}
