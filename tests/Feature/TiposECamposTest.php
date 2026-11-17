<?php

namespace Tests\Feature;

use App\Livewire\Painel\Configuracoes\TiposECampos;
use App\Livewire\Portal\AbrirChamado;
use App\Models\CampoPersonalizado;
use App\Models\Chamado;
use App\Models\Configuracao;
use App\Models\Setor;
use App\Models\TipoChamado;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TiposECamposTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $maria;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->administrador()->create(['setor_id' => Setor::where('sigla', 'NGTI')->value('id')]);
        $this->maria = User::factory()->create(['nome' => 'Maria Souza', 'setor_id' => Setor::where('sigla', 'CAF')->value('id')]);
    }

    public function test_so_administrador(): void
    {
        $this->actingAs(User::factory()->tecnico()->create(['setor_id' => $this->admin->setor_id]))->get('/painel/configuracoes/tipos-e-campos')->assertForbidden();
        $this->actingAs($this->admin)->get('/painel/configuracoes/tipos-e-campos')->assertOk()->assertSee('Tipos de chamado')->assertSee('Campos personalizados');
    }

    public function test_criar_editar_e_desativar_tipo(): void
    {
        Livewire::actingAs($this->admin)->test(TiposECampos::class)
            ->call('novoTipo')->set('tipoNome', 'Telefonia')->set('tipoDescricao', 'Ramal mudo')->call('salvarTipo')->assertHasNoErrors()
            ->call('novoTipo')->set('tipoNome', 'Impressora')->call('salvarTipo')->assertHasErrors('tipoNome');

        $tipo = TipoChamado::firstWhere('nome', 'Telefonia');
        Livewire::actingAs($this->maria)->test(AbrirChamado::class)->assertSee('Telefonia');

        Livewire::actingAs($this->admin)->test(TiposECampos::class)->call('alternarTipo', $tipo->id);
        $this->assertFalse($tipo->fresh()->ativo);
        Livewire::actingAs($this->maria)->test(AbrirChamado::class)->assertDontSee('Telefonia');
    }

    public function test_campo_personalizado_aparece_valida_e_guarda_no_chamado(): void
    {
        $impressora = TipoChamado::where('nome', 'Impressora')->value('id');

        Livewire::actingAs($this->admin)->test(TiposECampos::class)
            ->call('novoCampo')->set('campoRotulo', 'Andar')->set('campoTipo', 'lista')->set('campoOpcoes', "Térreo\n1º andar\n2º andar")
            ->set('campoTipoChamado', $impressora)->set('campoObrigatorio', true)->call('salvarCampo')->assertHasNoErrors()
            ->call('novoCampo')->set('campoRotulo', 'Lista sem opções')->set('campoTipo', 'lista')->call('salvarCampo')->assertHasErrors('campoOpcoes');

        $andar = CampoPersonalizado::firstWhere('rotulo', 'Andar');
        $this->assertSame('andar', $andar->chave);
        $this->assertSame(['Térreo', '1º andar', '2º andar'], $andar->opcoes);

        $form = Livewire::actingAs($this->maria)->test(AbrirChamado::class)
            ->call('escolherTipo', TipoChamado::where('nome', 'Computador')->value('id'))->assertDontSee('Andar')
            ->call('escolherTipo', $impressora)->assertSee('Andar')
            ->set('assunto', 'Impressora não imprime')->set('descricao', 'Documentos parados desde cedo.')->call('escolherImpede', 'nao')
            ->call('enviar')->assertHasErrors('valores.'.$andar->id)
            ->set('valores.'.$andar->id, 'Subsolo')->call('enviar')->assertHasErrors('valores.'.$andar->id)
            ->set('valores.'.$andar->id, '2º andar')->call('enviar')->assertHasNoErrors();

        $chamado = Chamado::firstOrFail();
        $this->assertSame('2º andar', $chamado->valoresCampos()->first()->valor);

        $this->actingAs($this->admin)->get('/painel/chamados/'.$chamado->numero)->assertSee('Andar')->assertSee('2º andar');
        $this->actingAs($this->maria)->get('/meus-chamados/'.$chamado->numero)->assertSee('2º andar');

        // Com resposta guardada, o campo não pode ser excluído (só desativado).
        Livewire::actingAs($this->admin)->test(TiposECampos::class)->call('excluirCampo', $andar->id);
        $this->assertTrue(CampoPersonalizado::whereKey($andar->id)->exists());
    }

    public function test_ligar_e_desligar_ramal_e_equipamento(): void
    {
        $form = fn () => Livewire::actingAs($this->maria)->test(AbrirChamado::class);
        $form()->assertSee('Ramal para contato')->assertSee('Nº de patrimônio');

        Livewire::actingAs($this->admin)->test(TiposECampos::class)
            ->call('alternarOpcional', 'formulario.ramal')->call('alternarOpcional', 'formulario.equipamento');
        $this->assertFalse(Configuracao::valor('formulario.ramal'));

        $form()->assertDontSee('Ramal para contato')->assertDontSee('Nº de patrimônio');
    }

    public function test_equipamento_vai_para_o_chamado(): void
    {
        Livewire::actingAs($this->maria)->test(AbrirChamado::class)
            ->call('escolherTipo', TipoChamado::where('nome', 'Computador')->value('id'))
            ->set('assunto', 'Computador lento')->set('descricao', 'Demora muito para abrir.')->call('escolherImpede', 'nao')
            ->set('equipamento', 'SUBMPC001')->call('enviar')->assertHasNoErrors();

        $this->assertSame('SUBMPC001', Chamado::firstOrFail()->equipamento);
    }
}
