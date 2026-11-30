<?php

namespace Database\Factories;

use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;

class EventFactory extends Factory
{
    /**
     * @var string
     */
    protected $model = Event::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'titulo' => $this->faker->sentence(6),
            'cadastradorID' => UserFactory::new(),
            'dataInicial' => $this->faker->dateTimeBetween('+1 day', '+1 month')->format('d/m/Y'),
            'dataFinal' => null,
            'horarioInicial' => '10:00',
            'horarioFinal' => null,
            'localID' => LocationFactory::new(),
            'exigeInscricao' => false,
            'gratuito' => true,
            'emiteCertificado' => false,
            'idiomaID' => LanguageFactory::new(),
            'nomeOrganizador' => $this->faker->name(),
            'descricao' => $this->faker->paragraph(),
            'aprovado' => false,
            'moderadorID' => null,
            'dataAprovacao' => null,
            'modalidadeID' => ModalityFactory::new(),
            'tipoID' => KindFactory::new(),
            'googleAgendaId' => null,
            'googleEventoId' => null,
            'inscricaoPeloSistema' => false,
            'dataInicioInscricoes' => null,
            'dataFimInscricoes' => null,
            'linkInscricao' => null,
        ];
    }
}
