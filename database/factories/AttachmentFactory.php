<?php

namespace Database\Factories;

use App\Models\Attachment;
use Illuminate\Database\Eloquent\Factories\Factory;

class AttachmentFactory extends Factory
{
    /**
     * @var string
     */
    protected $model = Attachment::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'nome' => $this->faker->word().'.pdf',
            'caminhoArquivo' => 'public/attachments/'.$this->faker->uuid().'.pdf',
            'link' => null,
            'eventoID' => EventFactory::new(),
        ];
    }
}
