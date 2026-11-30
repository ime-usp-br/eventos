<?php

namespace Database\Factories;

use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

class StudentFactory extends Factory
{
    /**
     * @var string
     */
    protected $model = Student::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'nome' => $this->faker->name(),
            'codpes' => $this->faker->unique()->numberBetween(100000, 99999999),
            'sexo' => $this->faker->randomElement(['M', 'F']),
        ];
    }
}
