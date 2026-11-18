<?php

namespace Tests\Feature;

use App\Enums\SituacaoCadastro;
use App\Enums\TipoConta;
use App\Livewire\Painel\Configuracoes\Pessoas;
use App\Models\Setor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class LoginSenhaTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->administrador()->create(['setor_id' => Setor::where('sigla', 'NGTI')->value('id')]);
    }

    /** Cria o acesso pela tela de Pessoas e devolve a senha provisória mostrada. */
    private function criarAcesso(string $email = 'ana@exemplo.com.br'): string
    {
        $tela = Livewire::actingAs($this->admin)->test(Pessoas::class)
            ->set('novoNome', 'Ana Paula')->set('novoEmail', ' Ana@Exemplo.com.br ')
            ->set('novoSetor', (string) Setor::where('sigla', 'CAF')->value('id'))
            ->call('criarAcesso')->assertHasNoErrors();
        auth()->forgetGuards(); // o login a seguir é de quem recebeu o acesso, não do admin

        return $tela->get('senhaGerada')['senha'];
    }

    public function test_admin_cria_acesso_e_senha_fica_so_como_hash(): void
    {
        $senha = $this->criarAcesso();
        $ana = User::firstWhere('email', 'ana@exemplo.com.br');

        $this->assertSame(TipoConta::Local, $ana->tipo_conta);
        $this->assertSame(SituacaoCadastro::Ativo, $ana->situacao);
        $this->assertTrue($ana->trocar_senha);
        $this->assertSame('CAF', $ana->setor->sigla);
        $this->assertNotSame($senha, $ana->password);
        $this->assertTrue(Hash::check($senha, $ana->password));
        $this->assertMatchesRegularExpression('/^[a-z]{4}-[2-9]{4}-[a-z]{4}$/', $senha);

        Livewire::actingAs($this->admin)->test(Pessoas::class)
            ->set('novoNome', 'Outra')->set('novoEmail', 'ana@exemplo.com.br')->set('novoSetor', (string) $ana->setor_id)
            ->call('criarAcesso')->assertHasErrors('novoEmail');
    }

    public function test_acesso_criado_so_com_usuario_sem_email(): void
    {
        $setor = (string) Setor::where('sigla', 'CAF')->value('id');
        $tela = Livewire::actingAs($this->admin)->test(Pessoas::class)
            ->set('novoNome', 'José Silva')->set('novoEmail', ' JSilva ')->set('novoSetor', $setor)
            ->call('criarAcesso')->assertHasNoErrors();
        $senha = $tela->get('senhaGerada')['senha'];
        $this->assertSame('jsilva', User::where('nome', 'José Silva')->value('email'));

        Livewire::actingAs($this->admin)->test(Pessoas::class)
            ->set('novoNome', 'X')->set('novoEmail', 'com espaço')->set('novoSetor', $setor)
            ->call('criarAcesso')->assertHasErrors('novoEmail');
        auth()->forgetGuards();

        $this->post('/login', ['email' => 'jsilva', 'senha' => $senha])->assertRedirect(route('senha'));
        $this->assertAuthenticated();
    }

    public function test_primeiro_acesso_obriga_a_trocar_a_senha(): void
    {
        $provisoria = $this->criarAcesso();
        $this->get('/login')->assertSee('name="senha"', false);

        $this->post('/login', ['email' => 'ANA@exemplo.com.br', 'senha' => $provisoria])->assertRedirect(route('senha'));
        $this->assertAuthenticated();
        $this->get('/inicio')->assertRedirect(route('senha'));
        $this->get('/senha')->assertOk()->assertSee('Crie a sua senha');

        $this->post('/senha', ['senha_atual' => 'errada', 'senha' => 'NovaSenha123', 'senha_confirmation' => 'NovaSenha123'])->assertSessionHasErrors('senha_atual');
        $this->post('/senha', ['senha_atual' => $provisoria, 'senha' => 'curta1', 'senha_confirmation' => 'curta1'])->assertSessionHasErrors('senha');
        $this->post('/senha', ['senha_atual' => $provisoria, 'senha' => 'NovaSenha123', 'senha_confirmation' => 'NovaSenha123'])->assertRedirect(route('inicio'));

        $ana = User::firstWhere('email', 'ana@exemplo.com.br');
        $this->assertFalse($ana->trocar_senha);
        $this->get('/inicio')->assertRedirect(route('portal'));

        $this->post('/sair');
        $this->post('/login', ['email' => 'ana@exemplo.com.br', 'senha' => $provisoria])->assertSessionHas('erro', 'E-mail ou senha incorretos.');
        $this->post('/login', ['email' => 'ana@exemplo.com.br', 'senha' => 'NovaSenha123'])->assertRedirect(route('inicio'));
    }

    public function test_conta_google_e_conta_desativada_nao_entram_por_senha(): void
    {
        User::factory()->create(['email' => 'fulano@exemplo.com.br', 'password' => 'Segredo123']);
        $this->post('/login', ['email' => 'fulano@exemplo.com.br', 'senha' => 'Segredo123'])->assertSessionHas('erro');
        $this->assertGuest();

        $senha = $this->criarAcesso();
        User::where('email', 'ana@exemplo.com.br')->update(['situacao' => SituacaoCadastro::Desativado]);
        $this->post('/login', ['email' => 'ana@exemplo.com.br', 'senha' => $senha])->assertSessionHas('erro', 'O seu acesso está desativado. Fale com a TI.');
        $this->assertGuest();
    }

    public function test_limite_de_tentativas(): void
    {
        $senha = $this->criarAcesso();
        foreach (range(1, 5) as $i) {
            $this->from('/login')->post('/login', ['email' => 'ana@exemplo.com.br', 'senha' => 'errada'.$i])->assertSessionHas('erro', 'E-mail ou senha incorretos.');
        }
        $this->from('/login')->post('/login', ['email' => 'ana@exemplo.com.br', 'senha' => $senha])
            ->assertSessionHas('erro', fn ($m) => str_starts_with($m, 'Muitas tentativas'));
        $this->assertGuest();
    }

    public function test_admin_gera_nova_senha_e_a_antiga_deixa_de_valer(): void
    {
        $antiga = $this->criarAcesso();
        $ana = User::firstWhere('email', 'ana@exemplo.com.br');
        $ana->update(['trocar_senha' => false]);

        $nova = Livewire::actingAs($this->admin)->test(Pessoas::class)->call('novaSenha', $ana->id)->get('senhaGerada')['senha'];
        auth()->forgetGuards();
        $this->assertNotSame($antiga, $nova);
        $this->assertTrue($ana->fresh()->trocar_senha);

        $this->post('/login', ['email' => 'ana@exemplo.com.br', 'senha' => $antiga])->assertSessionHas('erro');
        $this->post('/login', ['email' => 'ana@exemplo.com.br', 'senha' => $nova])->assertRedirect(route('senha'));
    }

    public function test_so_admin_cria_acesso_e_conta_google_nao_tem_tela_de_senha(): void
    {
        $tecnico = User::factory()->tecnico()->create(['setor_id' => $this->admin->setor_id]);
        Livewire::actingAs($tecnico)->test(Pessoas::class)->assertForbidden();

        $this->actingAs($tecnico)->get('/senha')->assertNotFound();
    }

    public function test_formulario_velho_volta_com_aviso_em_vez_de_419(): void
    {
        // Simula o token de um formulário que ficou aberto enquanto a sessão mudou.
        // Nos testes o Laravel não confere o CSRF; fora do ambiente "testing" confere.
        $this->app['env'] = 'local';
        $this->get('/login');
        $this->from('/login')->post('/login', ['_token' => 'velho', 'email' => 'fulano', 'senha' => 'x'])
            ->assertRedirect('/login')->assertSessionHas('erro', fn ($m) => str_contains($m, 'expirou'))
            ->assertSessionHasInput('email', 'fulano')->assertSessionMissing('_old_input.senha');

        $ana = User::factory()->create();
        $this->actingAs($ana)->post('/sair', ['_token' => 'velho'])->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
