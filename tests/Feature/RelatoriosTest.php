<?php

namespace Tests\Feature;

use App\Livewire\Painel\Relatorios;
use App\Models\Chamado;
use App\Models\Setor;
use App\Models\TipoChamado;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class RelatoriosTest extends TestCase
{
    use RefreshDatabase;

    private User $carlos;

    private User $maria;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-11-18 16:00', config('app.timezone'))); // quarta
        $this->carlos = User::factory()->tecnico()->create(['nome' => 'Carlos Teixeira', 'setor_id' => Setor::where('sigla', 'NGTI')->value('id')]);
        $this->maria = User::factory()->create(['nome' => 'Maria Souza', 'setor_id' => Setor::where('sigla', 'CAF')->value('id')]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** Chamado aberto às 10h de hoje, 1ª resposta às 10h20, resolvido às 12h. */
    private function resolvido(string $assunto, string $prioridade = 'alta'): Chamado
    {
        Carbon::setTestNow(Carbon::parse('2026-11-18 10:00', config('app.timezone')));
        $c = Chamado::criarNumerado([
            'assunto' => $assunto, 'descricao' => 'x', 'tipo_chamado_id' => TipoChamado::where('nome', 'Impressora')->value('id'),
            'solicitante_id' => $this->maria->id, 'aberto_por_id' => $this->maria->id, 'setor_id' => $this->maria->setor_id,
            'impede_trabalho' => 'nao', 'prioridade_sugerida' => $prioridade, 'prioridade' => $prioridade, 'status' => 'em_atendimento',
            'atendente_id' => $this->carlos->id, 'origem' => 'portal',
        ]);
        $c->forceFill(['primeira_resposta_em' => Carbon::parse('2026-11-18 10:20'), 'resolvido_em' => Carbon::parse('2026-11-18 12:00'), 'status' => 'fechado'])->saveQuietly();
        Carbon::setTestNow(Carbon::parse('2026-11-18 16:00', config('app.timezone')));

        return $c;
    }

    public function test_numeros_do_periodo(): void
    {
        $this->resolvido('=SOMA(A1)'); // alta: prazo 4h → no prazo
        $this->resolvido('Urgente fora do prazo', 'urgente'); // urgente: prazo 2h → resolvido em 2h, no limite = no prazo

        $this->actingAs($this->maria)->get('/painel/relatorios')->assertForbidden();
        $this->actingAs($this->carlos)->get('/painel/relatorios')->assertOk()->assertSee('Desempenho por técnico');

        Livewire::actingAs($this->carlos)->test(Relatorios::class)
            ->assertSee('20 min')        // 1ª resposta média
            ->assertSee('2 horas')       // solução média
            ->assertSee('100%')
            ->assertSee('Carlos Teixeira')
            ->set('dias', 7)->assertSee('Chamados abertos por dia')
            ->set('dias', 999)->assertSet('dias', 30);
    }

    public function test_planilha_csv_para_excel(): void
    {
        $this->resolvido('=SOMA(A1)');

        $resposta = $this->actingAs($this->carlos)->get('/painel/relatorios/planilha?dias=30');
        $resposta->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $csv = $resposta->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('Número;"Aberto em";Assunto', $csv);
        $this->assertStringContainsString("'=SOMA(A1)", $csv); // não vira fórmula
        $this->assertStringContainsString('Carlos Teixeira', $csv);
        $this->assertStringContainsString(';20;120;Sim;Portal', $csv);
    }
}
