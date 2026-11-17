<?php

namespace Database\Seeders;

use App\Enums\Perfil;
use App\Models\Chamado;
use App\Models\Setor;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Dados de exemplo para desenvolvimento (não usar em produção):
 * docker compose exec app php artisan db:seed
 * Tipos de chamado, prazos do SLA e configurações já vêm das migrations.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Setores oficiais vêm da migration (unidades administrativas); aqui só escolhemos alguns.
        $setores = Setor::whereIn('sigla', ['CAF', 'CPDU', 'G', 'AUTPRO', 'NGTI'])->get()->keyBy('sigla');
        $setores = collect(['CAF', 'CPDU', 'G', 'AUTPRO', 'NGTI'])->map(fn ($sigla) => $setores[$sigla]);

        $ti = $setores->firstWhere('sigla', 'NGTI');

        User::factory()->administrador()->create(['nome' => 'Administrador', 'email' => 'admin@exemplo.test', 'setor_id' => $ti->id]);
        $tecnicos = collect(['Carlos Teixeira', 'Paula Ramos', 'Diego Nunes'])
            ->map(fn ($nome) => User::factory()->tecnico()->create(['nome' => $nome, 'setor_id' => $ti->id]));

        $funcionarios = User::factory(8)->sequence(fn ($s) => ['setor_id' => $setores[$s->index % 4]->id])->create();
        User::factory()->pendente()->create(['nome' => 'Cadastro Pendente', 'setor_id' => $setores[0]->id]);

        $this->call(BaseConhecimentoSeeder::class);

        foreach (range(1, 12) as $i) {
            $pessoa = $funcionarios->random();
            $dados = Chamado::factory()->make(['solicitante_id' => $pessoa->id])->only([
                'assunto', 'descricao', 'tipo_chamado_id', 'impede_trabalho', 'prioridade_sugerida',
                'prioridade', 'status', 'origem',
            ]);
            $atendente = $i % 3 === 0 ? null : $tecnicos->random();

            Chamado::criarNumerado([
                ...$dados,
                'solicitante_id' => $pessoa->id,
                'aberto_por_id' => $pessoa->id,
                'setor_id' => $pessoa->setor_id,
                'ramal' => $pessoa->ramal,
                'atendente_id' => $atendente?->id,
                'atribuido_em' => $atendente ? now() : null,
                'status' => $atendente ? 'em_atendimento' : 'aberto',
            ]);
        }
    }
}
