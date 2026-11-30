<?php

namespace Database\Factories;

use App\Models\Kind;
use Illuminate\Database\Eloquent\Factories\Factory;

class KindFactory extends Factory
{
    /**
     * @var string
     */
    protected $model = Kind::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'nome' => $this->faker->unique()->word(),
        ];
    }
}
