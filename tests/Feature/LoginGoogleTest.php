<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Enums\SituacaoCadastro;
use App\Enums\TipoConta;
use App\Models\Setor;
use App\Models\User;
use App\Support\DominiosCorporativos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as UsuarioGoogle;
use Mockery;
use Tests\TestCase;

class LoginGoogleTest extends TestCase
{
    use RefreshDatabase;

    private function googleDevolve(string $email, string $id = '111', bool $verificado = true, string $nome = 'Maria Souza'): void
    {
        $usuario = (new UsuarioGoogle)
            ->setRaw(['sub' => $id, 'email' => $email, 'email_verified' => $verificado])
            ->map(['id' => $id, 'name' => $nome, 'email' => $email, 'avatar' => 'https://exemplo.test/foto.jpg']);

        $provedor = Mockery::mock(\Laravel\Socialite\Two\GoogleProvider::class);
        $provedor->shouldReceive('user')->andReturn($usuario);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provedor);
    }

    private function setor(): Setor
    {
        return Setor::where('sigla', 'CAF')->firstOrFail();
    }

    public function test_tela_de_login_abre(): void
    {
        config(['services.google.client_id' => 'id-de-teste']);
        $this->get('/login')->assertOk()->assertSee('Entrar com Google');
    }

    public function test_sem_google_configurado_o_botao_some(): void
    {
        config(['services.google.client_id' => null]);
        $this->get('/login')->assertOk()->assertDontSee('Entrar com Google')->assertDontSee('Gmail pessoal');
        $this->get('/auth/google')->assertRedirect(route('login'))->assertSessionHas('erro');
    }

    public function test_quem_nao_entrou_vai_para_o_login(): void
    {
        $this->get('/portal')->assertRedirect('/login');
        $this->get('/painel')->assertRedirect('/login');
    }

    public function test_conta_corporativa_entra_direto_e_faz_o_primeiro_acesso(): void
    {
        DominiosCorporativos::adicionar('prefeitura.test');
        $this->googleDevolve('Maria.Souza@Prefeitura.test');

        $this->get('/auth/google/callback')->assertRedirect(route('inicio'));

        $user = User::firstWhere('email', 'maria.souza@prefeitura.test');
        $this->assertAuthenticatedAs($user);
        $this->assertSame(TipoConta::Corporativa, $user->tipo_conta);
        $this->assertSame(SituacaoCadastro::Ativo, $user->situacao);
        $this->assertSame(Perfil::Funcionario, $user->perfil);
        $this->assertSame('111', $user->google_id);

        // Sem setor ainda: precisa concluir o primeiro acesso.
        $this->get('/inicio')->assertRedirect(route('primeiro-acesso'));
        $setor = $this->setor();
        $this->post('/primeiro-acesso', ['setor_id' => $setor->id, 'ramal' => '2041'])->assertRedirect(route('inicio'));
        $this->get('/inicio')->assertRedirect(route('portal'));
        $this->get('/portal')->assertOk()->assertSee('Maria');
        $this->get('/painel/fila')->assertForbidden();
    }

    public function test_gmail_pessoal_fica_pendente(): void
    {
        $this->googleDevolve('maria.souza@gmail.com');
        $this->get('/auth/google/callback');

        $user = User::firstWhere('email', 'maria.souza@gmail.com');
        $this->assertSame(TipoConta::Pessoal, $user->tipo_conta);
        $this->assertSame(SituacaoCadastro::Pendente, $user->situacao);

        $this->post('/primeiro-acesso', ['setor_id' => $this->setor()->id, 'ramal' => '2041']);
        $this->get('/portal')->assertRedirect(route('cadastro-pendente'));
        $this->get('/cadastro-pendente')->assertOk()->assertSee('Cadastro aguardando aprovação')->assertSee('CAF · ramal 2041');
    }

    public function test_email_nao_verificado_nao_entra(): void
    {
        $this->googleDevolve('alguem@gmail.com', verificado: false);

        $this->get('/auth/google/callback')->assertRedirect(route('login'))->assertSessionHas('erro');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_conta_desativada_nao_entra(): void
    {
        User::factory()->create(['email' => 'ex@prefeitura.test', 'google_id' => '111', 'situacao' => SituacaoCadastro::Desativado]);
        $this->googleDevolve('ex@prefeitura.test');

        $this->get('/auth/google/callback')->assertRedirect(route('login'))->assertSessionHas('erro');
        $this->assertGuest();
    }

    public function test_admin_cadastrado_antes_liga_a_conta_google_no_primeiro_login(): void
    {
        $this->artisan('chamados:admin', ['email' => 'Chefe@gmail.com'])->assertSuccessful();
        $this->googleDevolve('chefe@gmail.com', id: '999', nome: 'Chefe da TI');

        $this->get('/auth/google/callback');

        $user = User::firstWhere('email', 'chefe@gmail.com');
        $this->assertSame('999', $user->google_id);
        $this->assertSame('Chefe da TI', $user->nome);
        $this->assertSame(Perfil::Administrador, $user->perfil);
        $this->assertSame(SituacaoCadastro::Ativo, $user->situacao);

        $this->post('/primeiro-acesso', ['setor_id' => $this->setor()->id]);
        $this->get('/inicio')->assertRedirect(route('painel'));
        $this->get('/painel/fila')->assertOk();
    }

    public function test_tecnico_acessa_o_painel_e_sair_encerra_a_sessao(): void
    {
        $tecnico = User::factory()->tecnico()->create(['setor_id' => $this->setor()->id]);

        $this->actingAs($tecnico)->get('/painel/fila')->assertOk();
        $this->post('/sair')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_permissoes_por_perfil(): void
    {
        $funcionario = User::factory()->create();
        $coordenador = User::factory()->create(['perfil' => Perfil::Coordenador]);
        $admin = User::factory()->administrador()->create();

        $this->assertFalse($funcionario->can('equipe-ti'));
        $this->assertTrue($coordenador->can('equipe-ti'));
        $this->assertTrue($coordenador->can('coordenar'));
        $this->assertFalse($coordenador->can('administrar'));
        $this->assertTrue($admin->can('administrar'));
    }
}
