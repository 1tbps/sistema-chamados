<?php

namespace Database\Factories;

use App\Enums\Perfil;
use App\Enums\SituacaoCadastro;
use App\Enums\TipoConta;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nome' => fake('pt_BR')->name(),
            'email' => fake()->unique()->safeEmail(),
            'google_id' => (string) fake()->unique()->numerify('1##################'),
            'tipo_conta' => TipoConta::Corporativa,
            'perfil' => Perfil::Funcionario,
            'situacao' => SituacaoCadastro::Ativo,
            'ramal' => fake()->numerify('####'),
            'remember_token' => Str::random(10),
        ];
    }

    public function tecnico(): static
    {
        return $this->state(['perfil' => Perfil::Tecnico]);
    }

    public function administrador(): static
    {
        return $this->state(['perfil' => Perfil::Administrador]);
    }

    /** Gmail pessoal aguardando aprovação da TI. */
    public function pendente(): static
    {
        return $this->state(['tipo_conta' => TipoConta::Pessoal, 'situacao' => SituacaoCadastro::Pendente]);
    }
}
