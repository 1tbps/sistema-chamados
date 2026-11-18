<?php

namespace Tests\Feature;

use App\Enums\Origem;
use App\Enums\Prioridade;
use App\Enums\SituacaoCadastro;
use App\Enums\StatusChamado;
use App\Livewire\Painel\NovoChamado;
use App\Models\Chamado;
use App\Models\Setor;
use App\Models\TipoChamado;
use App\Models\User;
use App\Notifications\Aviso;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class NovoChamadoPelaTiTest extends TestCase
{
    use RefreshDatabase;

    private User $carlos;

    protected function setUp(): void
    {
        parent::setUp();
        $this->carlos = User::factory()->tecnico()->create(['nome' => 'Carlos Teixeira', 'setor_id' => Setor::where('sigla', 'NGTI')->value('id')]);
    }

    private function preencher($tela)
    {
        return $tela->set('tipoId', TipoChamado::where('nome', 'Computador')->value('id'))
            ->set('assunto', 'Computador não liga')->set('descricao', 'Ligou para o ramal da TI.');
    }

    public function test_abrir_para_pessoa_existente_e_assumir(): void
    {
        Notification::fake();
        $maria = User::factory()->create(['nome' => 'Maria Souza', 'setor_id' => Setor::where('sigla', 'CAF')->value('id'), 'ramal' => '2041']);

        $this->actingAs($this->carlos)->get('/painel/fila')->assertSee('Novo chamado');
        $this->actingAs($this->carlos)->get('/painel/chamados/novo')->assertOk();

        $tela = Livewire::actingAs($this->carlos)->test(NovoChamado::class)
            ->set('buscaPessoa', 'mari')->assertSee('Maria Souza')
            ->call('escolherPessoa', $maria->id)->assertSet('ramal', '2041')
            ->set('impede', 'sim')->assertSet('prioridade', 'urgente');
        $this->preencher($tela)->call('salvar')->assertHasNoErrors();

        $chamado = Chamado::firstOrFail();
        $tela->assertRedirect(route('painel.chamado', $chamado));
        $this->assertSame($maria->id, $chamado->solicitante_id);
        $this->assertSame($this->carlos->id, $chamado->aberto_por_id);
        $this->assertSame($this->carlos->id, $chamado->atendente_id);
        $this->assertSame(StatusChamado::EmAtendimento, $chamado->status);
        $this->assertSame(Prioridade::Urgente, $chamado->prioridade);
        $this->assertSame(Origem::Painel, $chamado->origem);
        $this->assertNotNull($chamado->solucao_ate);
        Notification::assertSentTo($maria, Aviso::class, fn ($a, $canais) => $a->tipo === 'aberto_pela_ti' && in_array('mail', $canais));

        $this->actingAs($maria)->get('/meus-chamados/'.$chamado->numero)->assertSee('da TI, abriu para você');
    }

    public function test_cadastrar_pessoa_nova_pelo_email(): void
    {
        $tela = Livewire::actingAs($this->carlos)->test(NovoChamado::class)
            ->set('buscaPessoa', 'joao.lima@gmail.com')->call('cadastrarPessoa')
            ->assertSet('novoEmail', 'joao.lima@gmail.com')
            ->set('novoNome', 'João Lima')->set('setorId', Setor::where('sigla', 'CAF')->value('id'))->set('assumir', false);
        $this->preencher($tela)->call('salvar')->assertHasNoErrors();

        $joao = User::firstWhere('email', 'joao.lima@gmail.com');
        $this->assertSame(SituacaoCadastro::Ativo, $joao->situacao);
        $this->assertSame($this->carlos->id, $joao->aprovado_por_id);
        $chamado = Chamado::firstOrFail();
        $this->assertNull($chamado->atendente_id);
        $this->assertSame(StatusChamado::Aberto, $chamado->status);
    }

    public function test_validacoes(): void
    {
        $existente = User::factory()->create(['email' => 'ja@existe.com']);

        Livewire::actingAs($this->carlos)->test(NovoChamado::class)->call('salvar')
            ->assertHasErrors(['solicitanteId', 'tipoId', 'assunto', 'descricao', 'setorId']);

        Livewire::actingAs($this->carlos)->test(NovoChamado::class)
            ->call('cadastrarPessoa')->set('novoNome', 'X')->set('novoEmail', 'ja@existe.com')->call('salvar')
            ->assertHasErrors('novoEmail');
    }

    public function test_funcionario_nao_abre_pelo_painel(): void
    {
        $func = User::factory()->create(['setor_id' => Setor::where('sigla', 'CAF')->value('id')]);
        $this->actingAs($func)->get('/painel/chamados/novo')->assertForbidden();
    }

    public function test_coordenador_atribui_a_outro_tecnico_na_abertura(): void
    {
        Notification::fake();
        $coord = User::factory()->create(['perfil' => \App\Enums\Perfil::Coordenador, 'setor_id' => Setor::where('sigla', 'NGTI')->value('id')]);
        $maria = User::factory()->create(['setor_id' => Setor::where('sigla', 'CAF')->value('id')]);

        $tela = Livewire::actingAs($coord)->test(NovoChamado::class)
            ->assertSet('atendenteId', (string) $coord->id)->assertSee('Quem vai atender')->assertSee('Carlos Teixeira')
            ->call('escolherPessoa', $maria->id)->set('atendenteId', (string) $this->carlos->id);
        $this->preencher($tela)->call('salvar')->assertHasNoErrors();

        $chamado = Chamado::firstOrFail();
        $this->assertSame($this->carlos->id, $chamado->atendente_id);
        $this->assertSame(StatusChamado::EmAtendimento, $chamado->status);
        $this->assertNotNull($chamado->atribuido_em);
        $this->assertDatabaseHas('eventos_chamado', ['chamado_id' => $chamado->id, 'acao' => 'transferido', 'para' => 'Carlos Teixeira']);
        Notification::assertSentTo($this->carlos, Aviso::class, fn ($a) => $a->tipo === 'atribuido');
    }

    public function test_administrador_deixa_na_fila_e_nao_atribui_a_funcionario(): void
    {
        $admin = User::factory()->administrador()->create();
        $maria = User::factory()->create(['setor_id' => Setor::where('sigla', 'CAF')->value('id')]);

        $tela = Livewire::actingAs($admin)->test(NovoChamado::class)->call('escolherPessoa', $maria->id)
            ->set('atendenteId', (string) $maria->id);
        $this->preencher($tela)->call('salvar')->assertHasErrors('atendenteId');

        $tela->set('atendenteId', '')->call('salvar')->assertHasNoErrors();
        $chamado = Chamado::firstOrFail();
        $this->assertNull($chamado->atendente_id);
        $this->assertSame(StatusChamado::Aberto, $chamado->status);
    }

    public function test_tecnico_nao_ve_escolha_de_atendente(): void
    {
        Livewire::actingAs($this->carlos)->test(NovoChamado::class)
            ->assertDontSee('Quem vai atender')->assertSee('Eu vou atender este chamado');
    }
}
