<?php

namespace Tests\Feature;

use App\Models\Artigo;
use App\Models\Chamado;
use App\Models\Setor;
use App\Models\TipoChamado;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function chamado(User $quem, string $setor, string $tipo, array $dados = []): Chamado
    {
        return Chamado::criarNumerado([
            'assunto' => "$tipo em $setor", 'descricao' => 'x', 'tipo_chamado_id' => TipoChamado::where('nome', $tipo)->value('id'),
            'solicitante_id' => $quem->id, 'aberto_por_id' => $quem->id, 'setor_id' => Setor::where('sigla', $setor)->value('id'),
            'impede_trabalho' => 'nao', 'prioridade_sugerida' => 'normal', 'prioridade' => 'normal', 'status' => 'aberto', 'origem' => 'portal',
            ...$dados,
        ]);
    }

    public function test_indicadores(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-18 14:00', config('app.timezone'))); // quarta-feira, dentro do expediente
        $tec = User::factory()->tecnico()->create(['nome' => 'Carlos Teixeira', 'setor_id' => Setor::where('sigla', 'NGTI')->value('id')]);
        $maria = User::factory()->create(['setor_id' => Setor::where('sigla', 'CAF')->value('id')]);

        $this->chamado($maria, 'CAF', 'Impressora', ['prioridade' => 'urgente', 'solucao_ate' => now()->subMinutes(30)]);
        $this->chamado($maria, 'CAF', 'Impressora', ['status' => 'em_atendimento', 'atendente_id' => $tec->id, 'prioridade' => 'alta']);
        $this->chamado($maria, 'CPDU', 'Sistemas');
        $resolvido = $this->chamado($maria, 'CAF', 'Computador', ['status' => 'resolvido']);
        $resolvido->forceFill(['created_at' => now()->subHours(2), 'resolvido_em' => now()])->saveQuietly();
        Artigo::create(['titulo' => 'A', 'slug' => 'a', 'conteudo' => 'x', 'autor_id' => $tec->id, 'situacao' => 'publicado', 'resolveu_sem_chamado' => 7]);

        $this->actingAs($maria)->get('/painel')->assertForbidden();
        $this->actingAs($tec)->get('/painel')->assertOk()
            ->assertSee('1 chamado estourou o prazo')
            ->assertSee('4 novos hoje')
            ->assertSee('1 técnico atendendo agora')
            ->assertSee('Tempo médio: 2 horas')
            ->assertSeeInOrder(['Chamados por setor', 'CAF', 'CPDU'])
            ->assertSee('Impressora')->assertSee('50%')
            ->assertSee('Fila por prioridade: Urgente 1, Alta 1, Normal 1, Baixa 0')
            ->assertSee('já resolveu <strong>7 problemas</strong>', false)
            ->assertSeeInOrder(['Fila: mais urgentes', 'Impressora em CAF']);
    }

    public function test_painel_vazio(): void
    {
        $tec = User::factory()->tecnico()->create(['setor_id' => Setor::where('sigla', 'NGTI')->value('id')]);
        $this->actingAs($tec)->get('/painel')->assertOk()->assertSee('Fila vazia.')->assertSee('Nenhum chamado em aberto.')->assertDontSee('estourou');
    }
}
