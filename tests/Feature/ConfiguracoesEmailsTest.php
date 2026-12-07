<?php

namespace Tests\Feature;

use App\Livewire\Painel\Configuracoes\Emails;
use App\Models\Configuracao;
use App\Models\Setor;
use App\Models\User;
use App\Support\Email;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ConfiguracoesEmailsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->administrador()->create(['setor_id' => Setor::where('sigla', 'NGTI')->value('id')]);
    }

    public function test_so_administrador(): void
    {
        $tecnico = User::factory()->tecnico()->create(['setor_id' => $this->admin->setor_id]);
        $this->actingAs($tecnico)->get('/painel/configuracoes/emails')->assertForbidden();
        $this->actingAs($this->admin)->get('/painel/configuracoes/emails')->assertOk()->assertSee('Conta que envia os e-mails');
    }

    public function test_salva_com_senha_criptografada_e_aplica(): void
    {
        $this->assertFalse(Email::ligado());

        Livewire::actingAs($this->admin)->test(Emails::class)
            ->set('ligado', true)->call('salvar')->assertHasErrors(['host', 'deEmail'])
            ->call('usarProvedor', 'google')->assertSet('host', 'smtp.gmail.com')->assertSet('porta', 587)
            ->set('usuario', 'ti@exemplo.sp.gov.br')->set('senha', 'abcd efgh ijkl mnop')
            ->set('deEmail', 'ti@exemplo.sp.gov.br')->set('deNome', 'TI da Subprefeitura')
            ->call('salvar')->assertHasNoErrors()->assertSet('senha', '')->assertSet('temSenha', true);

        $guardado = Configuracao::valor(Email::CHAVE);
        $this->assertNotSame('abcd efgh ijkl mnop', $guardado['senha']);
        $this->assertSame('abcd efgh ijkl mnop', Email::senha());
        $this->assertTrue(Email::ligado());

        Email::aplicar();
        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('smtp.gmail.com', config('mail.mailers.smtp.host'));
        $this->assertSame('abcd efgh ijkl mnop', config('mail.mailers.smtp.password'));
        $this->assertSame('TI da Subprefeitura', config('mail.from.name'));

        // Salvar de novo com a senha em branco mantém a anterior.
        Livewire::actingAs($this->admin)->test(Emails::class)->assertSet('senha', '')->set('deNome', 'TI')->call('salvar');
        $this->assertSame('abcd efgh ijkl mnop', Email::senha());
    }

    public function test_teste_de_envio_mostra_erro_compreensivel(): void
    {
        Livewire::actingAs($this->admin)->test(Emails::class)
            ->set('ligado', true)->set('host', 'servidor-que-nao-existe.invalid')->set('porta', 2525)
            ->set('deEmail', 'ti@exemplo.sp.gov.br')
            ->call('testar')
            ->assertSee('Não foi possível enviar');
    }

    public function test_teste_vai_para_o_email_para_avisos(): void
    {
        $ad = User::factory()->administrador()->create(['email' => 'd5@rede.sp', 'usuario_ad' => 'd5@rede.sp', 'tipo_conta' => \App\Enums\TipoConta::Ad]);
        Livewire::actingAs($ad)->test(Emails::class)
            ->set('ligado', true)->set('host', 'smtp.gmail.com')->set('deEmail', 'ti@exemplo.sp.gov.br')
            ->call('testar')->assertSee('não tem um e-mail que receba mensagens');

        $ad->update(['email_aviso' => 'd5@smsub.prefeitura.sp.gov.br']);
        // Com o e-mail preenchido ele tenta enviar (sem rede no teste, o envio falha).
        Livewire::actingAs($ad->fresh())->test(Emails::class)->set('host', 'servidor-que-nao-existe.invalid')->call('testar')
            ->assertDontSee('não tem um e-mail que receba mensagens')->assertSee('Não foi possível enviar');
    }

    public function test_desligado_nao_muda_o_envio(): void
    {
        Configuracao::definir(Email::CHAVE, ['ligado' => false, 'host' => 'smtp.gmail.com', 'de_email' => 'ti@x.com']);
        $antes = config('mail.default');
        Email::aplicar();
        $this->assertSame($antes, config('mail.default'));
    }

    public function test_erros_do_google_traduzidos(): void
    {
        $this->assertStringContainsString('senha de app', Emails::explicar('Expected response code "235" but got code "534", with message "534-5.7.9 Application-specific password required.'));
        $this->assertStringContainsString('usuário ou senha recusados', Emails::explicar('Failed to authenticate on SMTP server with username "x"'));
    }
}
