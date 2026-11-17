<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Enums\SituacaoCadastro;
use App\Enums\TipoConta;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EmergenciaTest extends TestCase
{
    use RefreshDatabase;

    private function criarConta(): string
    {
        Artisan::call('chamados:emergencia');
        preg_match('/Senha:\s+(\S+)/', Artisan::output(), $m);

        return $m[1];
    }

    public function test_comando_cria_admin_local_com_senha_guardada_so_como_hash(): void
    {
        $senha = $this->criarConta();
        $conta = User::firstWhere('email', 'emergencia@chamados.local');

        $this->assertSame(TipoConta::Local, $conta->tipo_conta);
        $this->assertSame(Perfil::Administrador, $conta->perfil);
        $this->assertSame('NGTI', $conta->setor->sigla);
        $this->assertNotSame($senha, $conta->password);
        $this->assertTrue(Hash::check($senha, $conta->password));
        $this->assertSame(20, strlen($senha));
    }

    public function test_entrar_com_a_senha_e_cair_no_painel(): void
    {
        $senha = $this->criarConta();
        $this->get('/login')->assertSee('Acesso de emergência da TI');

        $this->post('/login/emergencia', ['email' => 'emergencia@chamados.local', 'senha' => $senha])->assertRedirect(route('inicio'));
        $this->assertAuthenticated();
        $this->get('/inicio')->assertRedirect(route('painel'));
        $this->get('/painel/fila')->assertOk();
    }

    public function test_senha_errada_e_limite_de_tentativas(): void
    {
        $senha = $this->criarConta();

        foreach (range(1, 5) as $i) {
            $this->from('/login/emergencia')->post('/login/emergencia', ['email' => 'emergencia@chamados.local', 'senha' => 'errada'.$i])
                ->assertSessionHas('erro', 'E-mail ou senha incorretos.');
        }
        $this->from('/login/emergencia')->post('/login/emergencia', ['email' => 'emergencia@chamados.local', 'senha' => $senha])
            ->assertSessionHas('erro', fn ($m) => str_starts_with($m, 'Muitas tentativas'));
        $this->assertGuest();
    }

    public function test_conta_google_nao_entra_por_senha_e_conta_desativada_nao_entra(): void
    {
        $google = User::factory()->create(['email' => 'fulano@gmail.com', 'password' => 'segredo123']);
        $this->post('/login/emergencia', ['email' => 'fulano@gmail.com', 'senha' => 'segredo123'])->assertSessionHas('erro');
        $this->assertGuest();

        $senha = $this->criarConta();
        Artisan::call('chamados:emergencia', ['--desativar' => true]);
        $this->assertSame(SituacaoCadastro::Desativado, User::firstWhere('email', 'emergencia@chamados.local')->situacao);
        $this->post('/login/emergencia', ['email' => 'emergencia@chamados.local', 'senha' => $senha])->assertSessionHas('erro');
        $this->assertGuest();
    }

    public function test_nova_senha_invalida_a_anterior(): void
    {
        $antiga = $this->criarConta();
        $nova = $this->criarConta();

        $this->post('/login/emergencia', ['email' => 'emergencia@chamados.local', 'senha' => $antiga])->assertSessionHas('erro');
        $this->post('/login/emergencia', ['email' => 'emergencia@chamados.local', 'senha' => $nova])->assertRedirect(route('inicio'));
    }
}
