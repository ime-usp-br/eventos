<?php

namespace Database\Factories;

use App\Models\Thesis;
use Illuminate\Database\Eloquent\Factories\Factory;

class ThesisFactory extends Factory
{
    /**
     * @var string
     */
    protected $model = Thesis::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'titulo' => $this->faker->sentence(8),
            'title' => $this->faker->sentence(8),
            'resumo' => $this->faker->paragraph(),
            'abstract' => $this->faker->paragraph(),
            'palavrasChave' => implode(', ', $this->faker->words(4)),
            'keyWords' => implode(', ', $this->faker->words(4)),
            'alunoID' => StudentFactory::new(),
            'defesaID' => DefenseFactory::new(),
        ];
    }
}
