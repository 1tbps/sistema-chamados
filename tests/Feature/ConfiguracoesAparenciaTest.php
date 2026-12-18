<?php

namespace Tests\Feature;

use App\Livewire\Painel\Configuracoes\Aparencia;
use App\Models\Configuracao;
use App\Models\Setor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ConfiguracoesAparenciaTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->administrador()->create(['setor_id' => Setor::where('sigla', 'NGTI')->value('id')]);
    }

    public function test_so_administrador_acessa(): void
    {
        $tecnico = User::factory()->tecnico()->create(['setor_id' => $this->admin->setor_id]);
        $this->actingAs($tecnico)->get('/painel/configuracoes')->assertForbidden();
        $this->actingAs($tecnico)->get('/painel/fila')->assertOk()->assertDontSee(route('painel.configuracoes'));
        $this->actingAs($this->admin)->get('/painel/configuracoes')->assertOk()->assertSee('Identidade visual')->assertSee('Prévia ao vivo do portal');
    }

    public function test_salvar_aparencia_vale_para_o_sistema(): void
    {
        Livewire::actingAs($this->admin)->test(Aparencia::class)
            ->set('nome', 'Suporte SMSUB')
            ->set('cor', '#0F766E')
            ->set('tema', 'escuro')
            ->set('boasVindas', 'Fale com a TI por aqui.')
            ->assertSee('Suporte SMSUB')
            ->call('salvar')
            ->assertHasNoErrors()
            ->assertRedirect(route('painel.configuracoes'));

        $this->assertSame('Suporte SMSUB', Configuracao::valor('aparencia.nome'));

        $funcionario = User::factory()->create(['setor_id' => Setor::where('sigla', 'CAF')->value('id')]);
        $this->actingAs($funcionario)->get('/portal')
            ->assertSee('<title>Abrir chamado · Suporte SMSUB</title>', false)
            ->assertSee('Fale com a TI por aqui.')
            ->assertSee('--color-blue-700:#0F766E', false)
            ->assertSee('--color-marinho:color-mix(in oklab, #0F766E 38%, #060b16)', false)
            ->assertSee('"dark"', false);
        $this->get('/sair');
    }

    public function test_cor_fora_da_lista_e_svg_sao_recusados(): void
    {
        Storage::fake('public');

        Livewire::actingAs($this->admin)->test(Aparencia::class)
            ->set('cor', '#000000')
            ->set('logo', UploadedFile::fake()->create('logo.svg', 5, 'image/svg+xml'))
            ->call('salvar')
            ->assertHasErrors(['cor', 'logo']);
    }

    public function test_marca_dagua_do_login(): void
    {
        Storage::fake('public');
        $this->get('/login')->assertOk()->assertDontSee('marca-dagua-', false);

        Livewire::actingAs($this->admin)->test(Aparencia::class)
            ->set('marcaDagua', UploadedFile::fake()->image('brasao.png', 300, 300))
            ->call('salvar')->assertHasNoErrors();
        $caminho = Configuracao::valor('aparencia.marca_dagua');
        Storage::disk('public')->assertExists($caminho);
        auth()->forgetGuards();
        $this->get('/login')->assertSee($caminho, false);

        Livewire::actingAs($this->admin)->test(Aparencia::class)
            ->set('removerMarcaDagua', true)->call('salvar');
        $this->assertNull(Configuracao::valor('aparencia.marca_dagua'));
        Storage::disk('public')->assertMissing($caminho);
    }

    public function test_enviar_e_remover_logotipo(): void
    {
        Storage::fake('public');

        Livewire::actingAs($this->admin)->test(Aparencia::class)
            ->set('logo', UploadedFile::fake()->image('logo.png', 120, 120))
            ->call('salvar')->assertHasNoErrors();

        $caminho = Configuracao::valor('aparencia.logo');
        Storage::disk('public')->assertExists($caminho);
        $this->actingAs($this->admin)->get('/painel/fila')->assertSee('/storage/'.$caminho, false);

        Livewire::actingAs($this->admin)->test(Aparencia::class)
            ->set('removerLogo', true)->call('salvar');
        $this->assertNull(Configuracao::valor('aparencia.logo'));
        Storage::disk('public')->assertMissing($caminho);
    }

    public function test_restaurar_padrao(): void
    {
        Configuracao::definir('aparencia.nome', 'Outro nome');

        Livewire::actingAs($this->admin)->test(Aparencia::class)
            ->assertSet('nome', 'Outro nome')
            ->call('restaurarPadrao')
            ->assertSet('nome', 'Central de Chamados')
            ->assertSet('cor', '#1D4ED8');
    }
}
