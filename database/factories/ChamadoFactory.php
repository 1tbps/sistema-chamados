<?php

namespace Database\Factories;

use App\Enums\ImpedeTrabalho;
use App\Enums\Origem;
use App\Enums\StatusChamado;
use App\Models\Chamado;
use App\Models\TipoChamado;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Chamado>
 */
class ChamadoFactory extends Factory
{
    public function definition(): array
    {
        $impede = fake()->randomElement(ImpedeTrabalho::cases());
        $ano = (int) now()->format('Y');
        $sequencial = fake()->unique()->numberBetween(1, 9999);
        $solicitante = User::factory();

        return [
            'numero' => sprintf('%d-%04d', $ano, $sequencial),
            'ano' => $ano,
            'sequencial' => $sequencial,
            'assunto' => fake('pt_BR')->sentence(4),
            'descricao' => fake('pt_BR')->paragraph(),
            'tipo_chamado_id' => fn () => TipoChamado::query()->inRandomOrder()->value('id'),
            'solicitante_id' => $solicitante,
            'aberto_por_id' => fn (array $atributos) => $atributos['solicitante_id'],
            'impede_trabalho' => $impede,
            'prioridade_sugerida' => $impede->prioridadeSugerida(),
            'prioridade' => $impede->prioridadeSugerida(),
            'status' => StatusChamado::Aberto,
            'origem' => Origem::Portal,
        ];
    }
}
