<?php

namespace Tests\Feature;

use App\Enums\AcaoEvento;
use App\Enums\ImpedeTrabalho;
use App\Enums\Origem;
use App\Enums\Prioridade;
use App\Enums\StatusChamado;
use App\Livewire\Portal\AbrirChamado;
use App\Models\Artigo;
use App\Models\Chamado;
use App\Models\Setor;
use App\Models\TipoChamado;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PortalAbrirChamadoTest extends TestCase
{
    use RefreshDatabase;

    private User $maria;

    private TipoChamado $impressora;

    protected function setUp(): void
    {
        parent::setUp();
        $setor = Setor::where('sigla', 'CAF')->firstOrFail();
        $this->maria = User::factory()->create(['nome' => 'Maria Souza', 'setor_id' => $setor->id, 'ramal' => '2041']);
        $this->impressora = TipoChamado::where('nome', 'Impressora')->firstOrFail();
    }

    private function artigo(array $dados = []): Artigo
    {
        return Artigo::create([
            'titulo' => 'Impressora não imprime ou fila travada',
            'slug' => 'impressora-nao-imprime-'.uniqid(),
            'conteudo' => "1. Confira se a impressora está ligada.\n2. Cancele os documentos parados na fila.",
            'visibilidade' => 'publico',
            'situacao' => 'publicado',
            'tipo_chamado_id' => $this->impressora->id,
            'autor_id' => $this->maria->id,
            ...$dados,
        ]);
    }

    public function test_portal_abre_com_o_formulario_vazio(): void
    {
        $this->actingAs($this->maria)->get('/portal')
            ->assertOk()
            ->assertSee('Olá, Maria. Como podemos ajudar?')
            ->assertSee('Abrir novo chamado')
            ->assertSee('Nenhum chamado por aqui')
            ->assertSee('Impressora');
    }

    public function test_abre_chamado_com_numero_prioridade_sugerida_e_historico(): void
    {
        Livewire::actingAs($this->maria)->test(AbrirChamado::class)
            ->assertSet('setorId', $this->maria->setor_id)
            ->assertSet('ramal', '2041')
            ->call('escolherTipo', $this->impressora->id)
            ->set('assunto', 'Impressora não imprime')
            ->set('descricao', 'Desde hoje cedo a impressora do 2º andar não imprime nada.')
            ->call('escolherImpede', 'sim')
            ->call('enviar')
            ->assertHasNoErrors()
            ->assertSet('abertoNumero', now()->year.'-0001')
            ->assertSee('Chamado #'.now()->year.'-0001 aberto')
            ->assertDispatched('chamado-aberto');

        $chamado = Chamado::firstOrFail();
        $this->assertSame($this->maria->id, $chamado->solicitante_id);
        $this->assertSame($this->maria->id, $chamado->aberto_por_id);
        $this->assertSame(ImpedeTrabalho::Sim, $chamado->impede_trabalho);
        $this->assertSame(Prioridade::Urgente, $chamado->prioridade_sugerida);
        $this->assertSame(Prioridade::Urgente, $chamado->prioridade);
        $this->assertSame(StatusChamado::Aberto, $chamado->status);
        $this->assertSame(Origem::Portal, $chamado->origem);
        $this->assertSame(AcaoEvento::Aberto, $chamado->eventos()->first()->acao);

        $this->actingAs($this->maria)->get('/portal')->assertSee('#'.$chamado->numero)->assertSee('Impressora não imprime');
    }

    public function test_campos_obrigatorios_em_portugues(): void
    {
        Livewire::actingAs($this->maria)->test(AbrirChamado::class)
            ->call('enviar')
            ->assertHasErrors(['tipoId' => 'required', 'assunto' => 'required', 'descricao' => 'required', 'impede' => 'required'])
            ->assertSee('Preencha o campo assunto.');

        $this->assertSame(0, Chamado::count());
    }

    public function test_sugere_artigo_da_base_enquanto_digita(): void
    {
        $this->artigo();
        $this->artigo(['titulo' => 'Rascunho sobre impressora', 'situacao' => 'rascunho']);
        $this->artigo(['titulo' => 'Impressora: nota interna da TI', 'visibilidade' => 'interno']);

        Livewire::actingAs($this->maria)->test(AbrirChamado::class)
            ->set('assunto', 'Impressora não imprime')
            ->assertSee('Solução conhecida da base de conhecimento')
            ->assertSee('Impressora não imprime ou fila travada')
            ->assertDontSee('Rascunho sobre impressora')
            ->assertDontSee('nota interna da TI');
    }

    public function test_resolveu_pela_base_nao_abre_chamado(): void
    {
        $artigo = $this->artigo();

        Livewire::actingAs($this->maria)->test(AbrirChamado::class)
            ->set('assunto', 'impressora travada')
            ->call('resolveu', $artigo->id)
            ->assertSet('resolvidoPelaBase', true)
            ->assertSee('Que bom que resolveu!');

        $this->assertSame(1, $artigo->fresh()->resolveu_sem_chamado);
        $this->assertSame(0, Chamado::count());
    }

    public function test_nao_resolveu_esconde_a_sugestao(): void
    {
        $artigo = $this->artigo();

        Livewire::actingAs($this->maria)->test(AbrirChamado::class)
            ->set('assunto', 'impressora travada')
            ->assertSee($artigo->titulo)
            ->call('naoResolveu', $artigo->id)
            ->assertDontSee($artigo->titulo);
    }

    public function test_conteudo_do_artigo_nao_executa_html(): void
    {
        $this->artigo(['conteudo' => 'Impressora <script>alert(1)</script> **reiniciar**']);

        Livewire::actingAs($this->maria)->test(AbrirChamado::class)
            ->set('assunto', 'impressora')
            ->assertDontSeeHtml('<script>alert(1)</script>')
            ->assertSeeHtml('<strong>reiniciar</strong>');
    }

    public function test_cor_escolhida_vale_so_para_a_pessoa(): void
    {
        $this->actingAs($this->maria)->get('/portal')->assertSee('Cor da sua tela')->assertDontSee('--color-blue-700:#0F766E', false);

        $this->actingAs($this->maria)->from('/portal')->post('/cor', ['cor' => '#0F766E'])->assertRedirect('/portal');
        $this->assertSame('#0F766E', $this->maria->fresh()->cor);
        $this->actingAs($this->maria->fresh())->get('/portal')->assertSee('--color-blue-700:#0F766E', false);

        $outra = \App\Models\User::factory()->create(['setor_id' => $this->maria->setor_id]);
        $this->actingAs($outra)->get('/portal')->assertDontSee('--color-blue-700:#0F766E', false);

        $this->actingAs($this->maria)->post('/cor', ['cor' => '#123456'])->assertSessionHasErrors('cor');
        $this->actingAs($this->maria)->post('/cor', ['cor' => 'padrao']);
        $this->assertNull($this->maria->fresh()->cor);
    }

    public function test_tema_fica_salvo_na_conta(): void
    {
        $this->actingAs($this->maria)->postJson('/tema', ['tema' => 'escuro'])->assertNoContent();
        $this->assertSame('escuro', $this->maria->fresh()->tema);
        $this->get('/portal')->assertSee('data-theme="dark"', false);
    }

    public function test_mostra_a_prioridade_sugerida_ao_responder_a_pergunta(): void
    {
        Livewire::actingAs($this->maria)->test(AbrirChamado::class)
            ->assertDontSee('A TI vai receber o chamado')
            ->call('escolherImpede', 'em_parte')->assertSee('prioridade <strong>alta</strong>', false)
            ->call('escolherImpede', 'sim')->assertSee('prioridade <strong>urgente</strong>', false)->assertSee('atendidos primeiro')
            ->call('escolherImpede', 'nao')->assertSee('prioridade <strong>normal</strong>', false);
    }

    public function test_administrador_escolhe_o_tecnico_pelo_portal(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        $admin = User::factory()->administrador()->create(['setor_id' => $this->maria->setor_id]);
        $carlos = User::factory()->tecnico()->create(['nome' => 'Carlos Teixeira']);

        Livewire::actingAs($this->maria)->test(AbrirChamado::class)->assertDontSee('Quem vai atender');

        Livewire::actingAs($admin)->test(AbrirChamado::class)
            ->assertSee('Quem vai atender')->assertSee('Carlos Teixeira')->assertSet('atendenteId', '')
            ->call('escolherTipo', $this->impressora->id)
            ->set('assunto', 'Impressora não imprime')
            ->set('descricao', 'Desde hoje cedo a impressora do 2º andar não imprime nada.')
            ->call('escolherImpede', 'nao')
            ->set('atendenteId', (string) $this->maria->id)->call('enviar')->assertHasErrors('atendenteId')
            ->set('atendenteId', (string) $carlos->id)->call('enviar')->assertHasNoErrors();

        $chamado = Chamado::firstOrFail();
        $this->assertSame($carlos->id, $chamado->atendente_id);
        $this->assertSame(StatusChamado::EmAtendimento, $chamado->status);
        $this->assertSame(1, $chamado->eventos()->where('acao', AcaoEvento::Transferido)->count());
        \Illuminate\Support\Facades\Notification::assertSentTo($carlos, \App\Notifications\Aviso::class, fn ($a) => $a->tipo === 'atribuido');
    }

    public function test_funcionario_nao_consegue_escolher_tecnico(): void
    {
        $carlos = User::factory()->tecnico()->create();
        Livewire::actingAs($this->maria)->test(AbrirChamado::class)
            ->call('escolherTipo', $this->impressora->id)
            ->set('assunto', 'Impressora não imprime')
            ->set('descricao', 'Desde hoje cedo a impressora do 2º andar não imprime nada.')
            ->call('escolherImpede', 'nao')
            ->set('atendenteId', (string) $carlos->id)->call('enviar')->assertHasNoErrors();

        $chamado = Chamado::firstOrFail();
        $this->assertNull($chamado->atendente_id);
        $this->assertSame(StatusChamado::Aberto, $chamado->status);
    }
}
