<?php

namespace Tests\Feature;

use App\Enums\AcaoEvento;
use App\Enums\StatusChamado;
use App\Livewire\Painel\Configuracoes\Prazos;
use App\Models\Chamado;
use App\Models\Feriado;
use App\Models\PrazoSla;
use App\Models\Setor;
use App\Models\TipoChamado;
use App\Models\User;
use App\Support\Sla;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

/** Horário padrão: segunda a sexta, 9h às 17h. 16/11/2026 é uma segunda-feira. */
class SlaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Sla::esquecer();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        Sla::esquecer();
        parent::tearDown();
    }

    private function em(string $quando): Carbon
    {
        return Carbon::parse($quando, config('app.timezone'));
    }

    private function chamado(string $prioridade = 'alta'): Chamado
    {
        $maria = User::factory()->create(['setor_id' => Setor::where('sigla', 'CAF')->value('id')]);

        return Chamado::criarNumerado([
            'assunto' => 'Impressora', 'descricao' => 'Não imprime.', 'tipo_chamado_id' => TipoChamado::value('id'),
            'solicitante_id' => $maria->id, 'aberto_por_id' => $maria->id, 'setor_id' => $maria->setor_id,
            'impede_trabalho' => 'em_parte', 'prioridade_sugerida' => $prioridade, 'prioridade' => $prioridade,
            'status' => 'aberto', 'origem' => 'portal',
        ]);
    }

    public function test_soma_so_horario_de_atendimento(): void
    {
        $this->assertEquals($this->em('2026-11-16 12:00'), Sla::somar($this->em('2026-11-16 10:00'), 120));
        $this->assertEquals($this->em('2026-11-17 10:00'), Sla::somar($this->em('2026-11-16 16:00'), 120), 'passa para o dia seguinte');
        $this->assertEquals($this->em('2026-11-23 10:00'), Sla::somar($this->em('2026-11-20 16:00'), 120), 'pula o fim de semana');
        $this->assertEquals($this->em('2026-11-23 09:30'), Sla::somar($this->em('2026-11-21 10:00'), 30), 'aberto no sábado conta a partir de segunda');
        $this->assertEquals($this->em('2026-11-17 09:30'), Sla::somar($this->em('2026-11-16 20:00'), 30), 'aberto à noite');
        $this->assertSame(120, Sla::minutosEntre($this->em('2026-11-16 16:00'), $this->em('2026-11-17 10:00')));
    }

    public function test_feriado_nao_conta(): void
    {
        Feriado::create(['data' => '2026-11-20', 'descricao' => 'Consciência Negra']);
        Sla::esquecer();

        $this->assertEquals($this->em('2026-11-23 10:00'), Sla::somar($this->em('2026-11-19 16:00'), 120));
    }

    public function test_prazos_ao_abrir_pausa_e_mudanca_de_prioridade(): void
    {
        Carbon::setTestNow($this->em('2026-11-16 10:00'));
        $chamado = $this->chamado('alta'); // alta: 1ª resposta 60 min, solução 240 min
        $this->assertEquals($this->em('2026-11-16 11:00'), $chamado->primeira_resposta_ate);
        $this->assertEquals($this->em('2026-11-16 14:00'), $chamado->solucao_ate);

        // TI responde e aguarda o funcionário às 11h; ele responde no dia seguinte às 9h30.
        Carbon::setTestNow($this->em('2026-11-16 11:00'));
        $chamado->update(['status' => StatusChamado::AguardandoFuncionario, 'primeira_resposta_em' => now()]);
        $this->assertEquals($this->em('2026-11-16 11:00'), $chamado->fresh()->sla_pausado_desde);

        Carbon::setTestNow($this->em('2026-11-17 09:30'));
        $chamado->refresh()->update(['status' => StatusChamado::EmAtendimento]);
        $chamado->refresh();
        $this->assertSame(390, $chamado->sla_pausa_min); // 6h na segunda + 30 min na terça
        $this->assertNull($chamado->sla_pausado_desde);
        $this->assertEquals($this->em('2026-11-17 12:30'), $chamado->solucao_ate);

        // Vira urgente (solução 120 min): 120 + 390 de pausa, contados da abertura.
        $chamado->update(['prioridade' => 'urgente']);
        $this->assertEquals($this->em('2026-11-17 10:30'), $chamado->fresh()->solucao_ate);
    }

    public function test_verificar_sla_registra_estouro_uma_vez(): void
    {
        Carbon::setTestNow($this->em('2026-11-16 10:00'));
        $chamado = $this->chamado('urgente'); // solução até 12:00

        Carbon::setTestNow($this->em('2026-11-16 11:59'));
        $this->artisan('chamados:verificar-sla')->assertSuccessful();
        $this->assertSame(0, $chamado->eventos()->where('acao', AcaoEvento::SlaEstourado)->count());

        Carbon::setTestNow($this->em('2026-11-16 12:05'));
        $this->artisan('chamados:verificar-sla');
        $this->artisan('chamados:verificar-sla');
        $this->assertSame(1, $chamado->eventos()->where('acao', AcaoEvento::SlaEstourado)->count());
    }

    public function test_configurar_prazos_horario_e_feriados(): void
    {
        $admin = User::factory()->administrador()->create(['setor_id' => Setor::where('sigla', 'NGTI')->value('id')]);
        $this->actingAs($admin)->get('/painel/configuracoes/prazos')->assertOk()->assertSee('Prazos por prioridade');

        Livewire::actingAs($admin)->test(Prazos::class)
            ->set('prazos.urgente.resposta', 15)->set('prazos.urgente.solucao', 10)->call('salvar')->assertHasErrors('prazos.urgente.solucao')
            ->set('prazos.urgente.solucao', 60)->set('fim', '08:00')->call('salvar')->assertHasErrors('fim')
            ->set('fim', '18:00')->set('dias', ['1', '2', '3', '4', '5', '6'])->call('salvar')->assertHasNoErrors()->assertSee('Prazos salvos.')
            ->set('feriadoData', '2026-12-25')->set('feriadoDescricao', 'Natal')->call('adicionarFeriado')->assertSee('Natal')
            ->set('feriadoData', '2026-12-25')->set('feriadoDescricao', 'De novo')->call('adicionarFeriado')->assertHasErrors('feriadoData');

        $this->assertSame(60, PrazoSla::where('prioridade', 'urgente')->value('solucao_min'));
        Sla::esquecer();
        $this->assertSame(['dias' => [1, 2, 3, 4, 5, 6], 'inicio' => '09:00', 'fim' => '18:00'], Sla::horario());
    }

    public function test_tela_do_chamado_mostra_o_prazo(): void
    {
        Carbon::setTestNow($this->em('2026-11-16 10:00'));
        $chamado = $this->chamado('alta');
        $tecnico = User::factory()->tecnico()->create(['setor_id' => Setor::where('sigla', 'NGTI')->value('id')]);

        Carbon::setTestNow($this->em('2026-11-16 13:00'));
        $this->actingAs($tecnico)->get('/painel/chamados/'.$chamado->numero)
            ->assertSee('resolver em até 4 horas')
            ->assertSee('aria-valuenow="75"', false);
    }
}
