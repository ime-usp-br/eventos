<?php

namespace Database\Factories;

use App\Models\Registration;
use Illuminate\Database\Eloquent\Factories\Factory;

class RegistrationFactory extends Factory
{
    /**
     * @var string
     */
    protected $model = Registration::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'eventoID' => EventFactory::new(),
            'fullName' => $this->faker->name(),
            'nickname' => $this->faker->firstName(),
            'email' => $this->faker->safeEmail(),
            'passport' => null,
            'rg' => $this->faker->numerify('##.###.###-#'),
            'phone' => $this->faker->phoneNumber(),
            'affiliation' => $this->faker->company(),
            'position' => $this->faker->jobTitle(),
            'department' => $this->faker->word(),
            'cep' => $this->faker->postcode(),
            'address' => $this->faker->streetAddress(),
            'city' => $this->faker->city(),
            'state' => $this->faker->stateAbbr(),
            'country' => 'Brasil',
        ];
    }
}
