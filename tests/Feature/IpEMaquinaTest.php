<?php

namespace Tests\Feature;

use App\Jobs\DescobrirNomeDaMaquina;
use App\Livewire\Portal\AbrirChamado;
use App\Models\Chamado;
use App\Models\Setor;
use App\Models\TipoChamado;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

class IpEMaquinaTest extends TestCase
{
    use RefreshDatabase;

    private User $maria;

    protected function setUp(): void
    {
        parent::setUp();
        $this->maria = User::factory()->create(['nome' => 'Maria Souza', 'setor_id' => Setor::where('sigla', 'CAF')->value('id')]);
    }

    private function abrir(): Chamado
    {
        Livewire::actingAs($this->maria)->test(AbrirChamado::class)
            ->call('escolherTipo', TipoChamado::where('nome', 'Computador')->value('id'))
            ->set('assunto', 'Computador lento')->set('descricao', 'Demora para abrir os programas.')
            ->call('escolherImpede', 'nao')->call('enviar')->assertHasNoErrors();

        return Chamado::latest('id')->firstOrFail();
    }

    public function test_guarda_ip_e_descobre_o_nome_em_segundo_plano(): void
    {
        Queue::fake();
        $chamado = $this->abrir();

        $this->assertSame('127.0.0.1', $chamado->ip_origem);
        Queue::assertPushed(DescobrirNomeDaMaquina::class, fn ($job) => $job->chamadoId === $chamado->id);
    }

    public function test_nome_da_maquina_aparece_so_para_a_ti(): void
    {
        $chamado = $this->abrir(); // fila síncrona nos testes: o job já rodou
        $this->assertSame('localhost', $chamado->fresh()->maquina); // DNS reverso de 127.0.0.1

        $tecnico = User::factory()->tecnico()->create(['setor_id' => Setor::where('sigla', 'NGTI')->value('id')]);
        $this->actingAs($tecnico)->get('/painel/chamados/'.$chamado->numero)
            ->assertSee('Computador')->assertSee('localhost · 127.0.0.1');

        $this->actingAs($this->maria)->get('/meus-chamados/'.$chamado->numero)->assertDontSee('127.0.0.1');
    }

    public function test_resolver_ignora_ip_invalido_e_sem_registro(): void
    {
        $this->assertNull(DescobrirNomeDaMaquina::resolver('não é ip'));
        $this->assertNull(DescobrirNomeDaMaquina::resolver('192.0.2.123')); // faixa de documentação, sem registro reverso
    }
}
