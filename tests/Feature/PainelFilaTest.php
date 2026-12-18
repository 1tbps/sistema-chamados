<?php

namespace Tests\Feature;

use App\Enums\AcaoEvento;
use App\Enums\StatusChamado;
use App\Livewire\Painel\Fila;
use App\Models\Chamado;
use App\Models\Setor;
use App\Models\TipoChamado;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PainelFilaTest extends TestCase
{
    use RefreshDatabase;

    private User $carlos;

    private User $paula;

    private User $maria;

    protected function setUp(): void
    {
        parent::setUp();
        $ti = Setor::where('sigla', 'NGTI')->firstOrFail();
        $this->carlos = User::factory()->tecnico()->create(['nome' => 'Carlos Teixeira', 'setor_id' => $ti->id]);
        $this->paula = User::factory()->tecnico()->create(['nome' => 'Paula Ramos', 'setor_id' => $ti->id]);
        $this->maria = User::factory()->create(['nome' => 'Maria Souza', 'setor_id' => Setor::where('sigla', 'CAF')->value('id')]);
    }

    private function chamado(array $dados = []): Chamado
    {
        return Chamado::criarNumerado([
            'assunto' => 'Sem internet na sala de reuniões',
            'descricao' => 'Nenhum computador conecta.',
            'tipo_chamado_id' => TipoChamado::where('nome', 'Internet e rede')->value('id'),
            'solicitante_id' => $this->maria->id,
            'aberto_por_id' => $this->maria->id,
            'setor_id' => $this->maria->setor_id,
            'impede_trabalho' => 'sim',
            'prioridade_sugerida' => 'urgente',
            'prioridade' => 'urgente',
            'status' => 'aberto',
            'origem' => 'portal',
            ...$dados,
        ]);
    }

    public function test_funcionario_nao_acessa_o_painel(): void
    {
        $this->actingAs($this->maria)->get('/painel/fila')->assertForbidden();
        $this->actingAs($this->maria)->get('/painel')->assertForbidden();
    }

    public function test_fila_mostra_so_chamados_em_aberto(): void
    {
        $this->chamado();
        $this->chamado(['assunto' => 'Troca de mouse', 'status' => 'fechado']);

        $this->actingAs($this->carlos)->get('/painel')->assertOk()->assertSee('Fila: mais urgentes');
        $this->actingAs($this->carlos)->get('/painel/fila')->assertOk()
            ->assertSee('Fila de chamados')
            ->assertSee('Sem internet na sala de reuniões')
            ->assertSee('Maria Souza · CAF')
            ->assertSee('Assumir')
            ->assertDontSee('Troca de mouse');
    }

    public function test_fila_mostra_quando_o_chamado_foi_aberto(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 18)->setTime(15, 0));
        $chamado = $this->chamado();
        $chamado->forceFill(['created_at' => now()->setTime(10, 50)])->save();

        Livewire::actingAs($this->carlos)->test(Fila::class)
            ->assertSee('Aberto em')->assertSee('Hoje, 10h50')->assertSee('Aberto hoje, 10h50');

        $formatos = [
            [now()->subDay()->setTime(16, 0), 'Ontem, 16h'],
            [now()->setDate(2026, 3, 5)->setTime(9, 5), '05/03, 9h05'],
            [now()->setDate(2025, 11, 20), '20/11/2025'],
        ];
        foreach ($formatos as [$data, $texto]) {
            $chamado->created_at = $data;
            $this->assertSame($texto, Fila::aberto($chamado));
        }
    }

    public function test_assumir_chamado(): void
    {
        $chamado = $this->chamado();

        Livewire::actingAs($this->carlos)->test(Fila::class)
            ->call('assumir', $chamado->id)
            ->assertSee('Você assumiu o chamado #'.$chamado->numero)
            ->assertSee('Você (Carlos)');

        $chamado->refresh();
        $this->assertSame($this->carlos->id, $chamado->atendente_id);
        $this->assertSame(StatusChamado::EmAtendimento, $chamado->status);
        $this->assertNotNull($chamado->atribuido_em);
        $this->assertTrue($chamado->eventos()->where('acao', AcaoEvento::Assumido)->where('usuario_id', $this->carlos->id)->exists());

        // A Maria vê no portal quem assumiu.
        $this->actingAs($this->maria)->get('/meus-chamados/'.$chamado->numero)->assertSee('Carlos Teixeira, da TI, assumiu o seu chamado');
    }

    public function test_dois_tecnicos_ao_mesmo_tempo_so_o_primeiro_assume(): void
    {
        $chamado = $this->chamado();
        $telaDaPaula = Livewire::actingAs($this->paula)->test(Fila::class);

        Livewire::actingAs($this->carlos)->test(Fila::class)->call('assumir', $chamado->id);
        $telaDaPaula->call('assumir', $chamado->id)->assertSee('Carlos Teixeira já assumiu esse chamado.');

        $this->assertSame($this->carlos->id, $chamado->fresh()->atendente_id);
        $this->assertSame(1, $chamado->eventos()->where('acao', AcaoEvento::Assumido)->count());
    }

    public function test_abas_busca_e_contagens(): void
    {
        $semAtendente = $this->chamado(['assunto' => 'Senha bloqueada']);
        $doCarlos = $this->chamado(['assunto' => 'Monitor piscando', 'status' => 'em_atendimento', 'atendente_id' => $this->carlos->id, 'prioridade' => 'baixa']);
        $estourado = $this->chamado(['assunto' => 'Impressora parada', 'status' => 'em_atendimento', 'atendente_id' => $this->paula->id, 'solucao_ate' => now()->subMinutes(25)]);

        Livewire::actingAs($this->carlos)->test(Fila::class)
            ->assertSee('Todos (3)')->assertSee('Sem atendente (1)')->assertSee('Meus (1)')->assertSee('Prazo estourado (1)')
            ->set('aba', 'meus')->assertSee('Monitor piscando')->assertDontSee('Senha bloqueada')
            ->set('aba', 'sem_atendente')->assertSee('Senha bloqueada')->assertDontSee('Monitor piscando')
            ->set('aba', 'estourados')->assertSee('Impressora parada')->assertSee('Estourado há')
            ->set('aba', 'todos')->set('busca', 'maria')->assertSee('Senha bloqueada')->assertSee('Monitor piscando')
            ->set('busca', '#'.$doCarlos->numero)->assertSee('Monitor piscando')->assertDontSee('Senha bloqueada')
            ->set('aba', 'xyz')->assertSet('aba', 'todos');
    }

    public function test_situacao_mostra_resolvidos_e_todos_os_chamados(): void
    {
        $aberto = $this->chamado(['assunto' => 'Chamado ainda aberto']);
        $resolvido = $this->chamado(['assunto' => 'Chamado já resolvido', 'status' => 'resolvido', 'atendente_id' => $this->carlos->id, 'resolvido_em' => now()]);
        $fechado = $this->chamado(['assunto' => 'Chamado já fechado', 'status' => 'fechado', 'atendente_id' => $this->paula->id, 'fechado_em' => now()]);

        Livewire::actingAs($this->carlos)->test(Fila::class)
            ->assertSee('Chamado ainda aberto')->assertDontSee('Chamado já resolvido');

        Livewire::actingAs($this->carlos)->test(Fila::class)->set('situacao', 'encerrados')
            ->assertDontSee('Chamado ainda aberto')->assertSee('Chamado já resolvido')->assertSee('Chamado já fechado')
            ->assertSee('Resolvido em');

        Livewire::actingAs($this->carlos)->test(Fila::class)->set('situacao', 'todos')
            ->assertSee('Chamado ainda aberto')->assertSee('Chamado já resolvido')->assertSee('Chamado já fechado');

        // Meus atendimentos já resolvidos
        Livewire::actingAs($this->carlos)->test(Fila::class)->set('situacao', 'encerrados')->set('aba', 'meus')
            ->assertSee('Chamado já resolvido')->assertDontSee('Chamado já fechado');

        $this->actingAs($this->carlos)->get('/painel/fila?situacao=todos')->assertOk()->assertSee('Todos os chamados');
    }

    public function test_meus_atendimentos_mostra_so_os_meus_inclusive_resolvidos(): void
    {
        $this->chamado(['assunto' => 'Sem ninguém atendendo']);
        $this->chamado(['assunto' => 'Atendido pela Paula', 'status' => 'em_atendimento', 'atendente_id' => $this->paula->id]);
        $this->chamado(['assunto' => 'Meu em andamento', 'status' => 'em_atendimento', 'atendente_id' => $this->carlos->id]);
        $this->chamado(['assunto' => 'Meu já resolvido', 'status' => 'resolvido', 'atendente_id' => $this->carlos->id, 'resolvido_em' => now()]);

        $this->actingAs($this->carlos)->get('/painel/meus-atendimentos')->assertOk()->assertSee('Meus atendimentos');

        Livewire::actingAs($this->carlos)->test(Fila::class, ['soMeus' => true])
            ->assertSet('situacao', 'todos')
            ->assertSee('Meus (2)')->assertSee('Prazo estourado (0)')
            ->assertDontSee('Todos (')->assertDontSee('Sem atendente (')
            ->assertSee('Meu em andamento')->assertSee('Meu já resolvido')
            ->assertDontSee('Sem ninguém atendendo')->assertDontSee('Atendido pela Paula')
            ->set('situacao', 'abertos')->assertSee('Meu em andamento')->assertDontSee('Meu já resolvido')
            ->set('aba', 'sem_atendente')->assertSet('aba', 'todos');
    }
}
