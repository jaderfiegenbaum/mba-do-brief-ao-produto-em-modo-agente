<?php

namespace Database\Factories;

use App\Models\Evento;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Evento>
 */
class EventoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organizador_id' => User::factory()->organizador(),
            'nome' => 'Show '.fake()->unique()->lastName(),
            'inicio' => now()->addMonth()->startOfHour(),
            'local' => 'Bar do Centro',
            'lotacao' => 10,
            'preco_centavos' => 10000,
        ];
    }

    public function publicado(): static
    {
        return $this->state(['situacao' => Evento::PUBLICADO]);
    }

    public function cancelado(): static
    {
        return $this->state(['situacao' => Evento::CANCELADO]);
    }
}
