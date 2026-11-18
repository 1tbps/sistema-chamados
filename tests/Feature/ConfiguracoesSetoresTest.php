<?php

namespace Tests\Feature;

use App\Livewire\Painel\Configuracoes\Setores;
use App\Models\Setor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ConfiguracoesSetoresTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->administrador()->create(['setor_id' => Setor::where('sigla', 'NGTI')->value('id')]);
    }

    public function test_so_admin_ve_a_tela(): void
    {
        $this->actingAs($this->admin)->get('/painel/configuracoes/setores')->assertOk()->assertSee('Novo setor')->assertSee('CONTR-SAS');
        $tecnico = User::factory()->tecnico()->create(['setor_id' => $this->admin->setor_id]);
        $this->actingAs($tecnico)->get('/painel/configuracoes/setores')->assertForbidden();
    }

    public function test_cadastra_e_edita_setor(): void
    {
        Livewire::actingAs($this->admin)->test(Setores::class)
            ->call('novo')->set('sigla', ' ouv ')->set('nome', 'Ouvidoria')->set('andar', 'Térreo')
            ->call('salvar')->assertHasNoErrors()->assertSet('editando', null)->assertSee('OUVIDORIA');
        $ouv = Setor::firstWhere('sigla', 'OUV');
        $this->assertSame(['OUVIDORIA', null, 'Térreo', true], [$ouv->nome, $ouv->codigo, $ouv->andar, $ouv->ativo]);

        // Sigla repetida, sigla com espaço e código de outro setor são recusados.
        Livewire::actingAs($this->admin)->test(Setores::class)
            ->call('novo')->set('sigla', 'CAF')->set('nome', 'X')->call('salvar')->assertHasErrors('sigla')
            ->set('sigla', 'A B')->call('salvar')->assertHasErrors('sigla')
            ->set('sigla', 'NOVO')->set('codigo', (string) Setor::where('sigla', 'CAF')->value('codigo'))->call('salvar')->assertHasErrors('codigo');

        Livewire::actingAs($this->admin)->test(Setores::class)
            ->call('editar', $ouv->id)->assertSet('sigla', 'OUV')
            ->set('sigla', 'OUVID')->set('codigo', '99')->call('salvar')->assertHasNoErrors();
        $this->assertSame(['OUVID', 99], [$ouv->fresh()->sigla, $ouv->fresh()->codigo]);
    }

    public function test_desativar_some_da_escolha_e_excluir_so_sem_uso(): void
    {
        $cgl = Setor::firstWhere('sigla', 'CGL');
        Livewire::actingAs($this->admin)->test(Setores::class)->call('alternarAtivo', $cgl->id);
        $this->assertFalse($cgl->fresh()->ativo);
        Livewire::actingAs($this->admin)->test(Setores::class)->assertDontSee('COORD. DE GOVERNO LOCAL')
            ->set('filtro', 'inativos')->assertSee('COORD. DE GOVERNO LOCAL');

        $maria = User::factory()->create(['setor_id' => $this->admin->setor_id]);
        $this->actingAs($maria)->get('/meus-dados')->assertDontSee('COORD. DE GOVERNO LOCAL');

        // Em uso: não exclui.
        $ngti = Setor::firstWhere('sigla', 'NGTI');
        Livewire::actingAs($this->admin)->test(Setores::class)->call('excluir', $ngti->id)->assertSee('Desative em vez de excluir');
        $this->assertNotNull($ngti->fresh());

        // Sem uso: exclui.
        Livewire::actingAs($this->admin)->test(Setores::class)->call('excluir', $cgl->id);
        $this->assertNull($cgl->fresh());
    }
}
