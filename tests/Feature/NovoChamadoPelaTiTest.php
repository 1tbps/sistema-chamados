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
}
