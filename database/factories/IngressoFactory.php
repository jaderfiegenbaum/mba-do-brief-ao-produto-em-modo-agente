<?php

namespace Database\Factories;

use App\Enums\StatusIngresso;
use App\Models\Evento;
use App\Models\Ingresso;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ingresso>
 */
class IngressoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'evento_id' => Evento::factory()->publicado(),
            'comprador_id' => User::factory(),
            'comprador_email' => fn (array $dados) => User::find($dados['comprador_id'])?->email ?? fake()->safeEmail(),
            'preco_centavos' => fn (array $dados) => Evento::find($dados['evento_id'])->preco_centavos,
        ];
    }

    public function status(StatusIngresso $status): static
    {
        return $this->state(['status' => $status]);
    }

    public function confirmado(): static
    {
        return $this->status(StatusIngresso::Confirmado);
    }
}
