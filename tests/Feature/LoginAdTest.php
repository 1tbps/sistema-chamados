<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Enums\TipoConta;
use App\Models\Setor;
use App\Models\User;
use App\Support\ActiveDirectory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class LoginAdTest extends TestCase
{
    use RefreshDatabase;

    /** AD de mentira: d692509 / Senha123 confere; "fora" não está no grupo; "caiu" simula servidor fora do ar. */
    private function fingirAd(bool $ti = false, ?string $email = 'fernando@rede.sp'): void
    {
        config(['chamados.ad.ativo' => true, 'chamados.ad.servidores' => ['dc.rede.sp'], 'chamados.ad.dominio' => 'rede.sp']);
        $this->app->instance(ActiveDirectory::class, new class($ti, $email) extends ActiveDirectory
        {
            public function __construct(private bool $ti, private ?string $email) {}

            public function autenticar(string $usuario, string $senha): ?array
            {
                $upn = $this->nomeCompleto($usuario);
                if ($upn === 'caiu@rede.sp') {
                    throw new RuntimeException('fora do ar');
                }
                if (! in_array($upn, ['d692509@rede.sp', 'fora@rede.sp'], true) || $senha !== 'Senha123') {
                    return null;
                }

                return ['usuario' => $upn, 'nome' => 'Fernando Ardezzoni', 'email' => $this->email,
                    'grupos' => ['CN=GG-TI,OU=Grupos,DC=rede,DC=sp'], 'acesso' => $upn !== 'fora@rede.sp', 'ti' => $this->ti];
            }
        });
    }

    public function test_sem_ad_ativo_o_login_mostra_so_email(): void
    {
        $this->get('/login')->assertSee('name="senha"', false)->assertDontSee('Usuário da rede');
        $this->post('/login', ['email' => 'd692509', 'senha' => 'Senha123'])->assertSessionHas('erro', 'E-mail ou senha incorretos.');
        $this->assertGuest();
    }

    public function test_primeiro_acesso_pelo_ad_cria_a_conta_e_pede_o_setor(): void
    {
        $this->fingirAd();
        $this->get('/login')->assertSee('Usuário da rede ou e-mail');

        $this->post('/login', ['email' => 'D692509', 'senha' => 'Senha123'])->assertRedirect(route('inicio'));
        $this->assertAuthenticated();

        $user = User::firstWhere('usuario_ad', 'd692509@rede.sp');
        $this->assertSame('Fernando Ardezzoni', $user->nome);
        $this->assertSame('fernando@rede.sp', $user->email);
        $this->assertSame(TipoConta::Ad, $user->tipo_conta);
        $this->assertSame(Perfil::Funcionario, $user->perfil);
        $this->assertNull($user->password);
        $this->get('/inicio')->assertRedirect(route('primeiro-acesso'));

        // Segunda vez, com outro formato do usuário: mesma conta.
        $this->post('/sair');
        $this->post('/login', ['email' => 'REDE\\d692509', 'senha' => 'Senha123'])->assertRedirect(route('inicio'));
        $this->assertSame(1, User::where('usuario_ad', 'd692509@rede.sp')->count());
    }

    public function test_grupo_da_ti_entra_como_tecnico_e_sem_email_usa_o_usuario(): void
    {
        $this->fingirAd(ti: true, email: null);
        $this->post('/login', ['email' => 'd692509@rede.sp', 'senha' => 'Senha123'])->assertRedirect(route('inicio'));

        $user = User::firstWhere('usuario_ad', 'd692509@rede.sp');
        $this->assertSame(Perfil::Tecnico, $user->perfil);
        $this->assertSame('d692509@rede.sp', $user->email);
    }

    public function test_senha_errada_fora_do_grupo_e_ad_fora_do_ar(): void
    {
        $this->fingirAd();
        $this->post('/login', ['email' => 'd692509', 'senha' => 'errada'])->assertSessionHas('erro', 'E-mail ou senha incorretos.');
        $this->post('/login', ['email' => 'fora', 'senha' => 'Senha123'])->assertSessionHas('erro', fn ($m) => str_contains($m, 'não tem permissão'));
        $this->post('/login', ['email' => 'caiu', 'senha' => 'Senha123'])->assertSessionHas('erro', fn ($m) => str_contains($m, 'servidor da rede'));
        $this->assertGuest();
        $this->assertSame(0, User::whereNotNull('usuario_ad')->count());
    }

    public function test_quem_ja_entrou_pelo_google_e_ligado_ao_ad(): void
    {
        $this->fingirAd();
        $google = User::factory()->create(['email' => 'fernando@rede.sp', 'setor_id' => Setor::value('id')]);

        $this->post('/login', ['email' => 'd692509', 'senha' => 'Senha123'])->assertRedirect(route('inicio'));
        $this->assertAuthenticatedAs($google);
        $this->assertSame('d692509@rede.sp', $google->fresh()->usuario_ad);
        $this->assertSame(TipoConta::Corporativa, $google->fresh()->tipo_conta);
    }

    public function test_conta_local_com_o_mesmo_email_nao_e_misturada(): void
    {
        $this->fingirAd();
        User::factory()->create(['email' => 'fernando@rede.sp', 'tipo_conta' => TipoConta::Local, 'password' => 'Outra1234']);

        $this->post('/login', ['email' => 'd692509', 'senha' => 'Senha123'])->assertSessionHas('erro', fn ($m) => str_contains($m, 'senha própria'));
        $this->assertGuest();
    }

    public function test_conta_local_continua_entrando_com_o_ad_ativo(): void
    {
        $this->fingirAd();
        User::factory()->create(['email' => 'ana@exemplo.com.br', 'tipo_conta' => TipoConta::Local, 'password' => 'Segredo123', 'setor_id' => Setor::value('id')]);

        $this->post('/login', ['email' => 'ana@exemplo.com.br', 'senha' => 'Segredo123'])->assertRedirect(route('inicio'));
        $this->assertAuthenticated();
    }

    public function test_nome_completo_e_grupos(): void
    {
        config(['chamados.ad.dominio' => 'rede.sp']);
        $ad = new ActiveDirectory;
        $this->assertSame('d692509@rede.sp', $ad->nomeCompleto(' D692509 '));
        $this->assertSame('d692509@rede.sp', $ad->nomeCompleto('REDE\\d692509'));
        $this->assertNull($ad->nomeCompleto('fulano@gmail.com'));
        $this->assertNull($ad->nomeCompleto('a*b'));
        $this->assertNull($ad->autenticar('d692509', ''), 'senha vazia nunca vai ao AD (bind anônimo)');

        $grupos = ['CN=GG-TI,OU=Grupos,DC=rede,DC=sp'];
        $this->assertTrue(ActiveDirectory::pertence($grupos, 'gg-ti', false));
        $this->assertTrue(ActiveDirectory::pertence($grupos, 'CN=GG-TI,OU=Grupos,DC=rede,DC=sp', false));
        $this->assertFalse(ActiveDirectory::pertence($grupos, 'GG', false));
        $this->assertTrue(ActiveDirectory::pertence($grupos, '', true));
        $this->assertFalse(ActiveDirectory::pertence($grupos, '', false));
    }

    public function test_admin_cadastrado_antes_pelo_usuario_da_rede(): void
    {
        $this->fingirAd();
        $this->artisan('chamados:admin', ['email' => 'D692509'])->assertSuccessful();
        $pre = User::firstWhere('usuario_ad', 'd692509@rede.sp');
        $this->assertSame(Perfil::Administrador, $pre->perfil);

        $this->post('/login', ['email' => 'd692509', 'senha' => 'Senha123'])->assertRedirect(route('inicio'));
        $this->assertAuthenticatedAs($pre);
        $pre->refresh();
        $this->assertSame('fernando@rede.sp', $pre->email);
        $this->assertSame('Fernando Ardezzoni', $pre->nome);
        $this->assertSame(Perfil::Administrador, $pre->perfil);
        $this->assertSame(1, User::count());
    }

    public function test_sem_email_no_ad_o_nome_do_pre_cadastro_e_atualizado(): void
    {
        $this->fingirAd(email: null);
        $this->artisan('chamados:admin', ['email' => 'd692509'])->assertSuccessful();

        $this->post('/login', ['email' => 'd692509', 'senha' => 'Senha123'])->assertRedirect(route('inicio'));
        $user = User::firstWhere('usuario_ad', 'd692509@rede.sp');
        $this->assertSame('Fernando Ardezzoni', $user->nome);
        $this->assertSame('d692509@rede.sp', $user->email);
    }
}
