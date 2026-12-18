<?php

namespace Tests\Feature;

use App\Models\Configuracao;
use App\Models\PushInscricao;
use App\Models\User;
use App\Notifications\Aviso;
use App\Notifications\Canais\PushCanal;
use App\Support\WebPushChaves;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;
use Minishlink\WebPush\WebPush;
use Tests\TestCase;

class NotificacoesCelularTest extends TestCase
{
    use RefreshDatabase;

    private function inscrever(User $user, string $endpoint = 'https://fcm.googleapis.com/fcm/send/abc'): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($user)->postJson('/push/inscricao', [
            'endpoint' => $endpoint,
            'keys' => ['p256dh' => 'BNcRdreALRFXTkOOUHK1EtK2wtaz5Ry4YfYCA_0QTpQtUbVlUls0VJXg7A8u-Ts1XbjhazAkj7I99e8QcYP7DkM', 'auth' => 'tBHItJI5svbpez7KI4CCXg'],
        ]);
    }

    public function test_chaves_vapid_sao_geradas_uma_vez_e_a_privada_fica_cifrada(): void
    {
        $user = User::factory()->create();
        $chave = $this->actingAs($user)->getJson('/push/chave')->assertOk()->json('chave');

        $this->assertNotEmpty($chave);
        $this->assertSame($chave, $this->getJson('/push/chave')->json('chave'));
        $salvas = Configuracao::valor('push.vapid');
        $this->assertNotSame(WebPushChaves::chaves()['privada'], $salvas['privada']);
    }

    public function test_ativar_e_desativar_neste_aparelho(): void
    {
        $maria = User::factory()->create();
        $joao = User::factory()->create();

        $this->inscrever($maria)->assertNoContent();
        $this->inscrever($maria)->assertNoContent();   // repetir não duplica
        $this->assertSame(1, $maria->pushInscricoes()->count());

        // Mesmo aparelho, outra conta: passa a ser do João
        $this->inscrever($joao)->assertNoContent();
        $this->assertSame(0, $maria->pushInscricoes()->count());
        $this->assertSame(1, $joao->pushInscricoes()->count());

        $this->inscrever($maria, 'http://inseguro.test/x')->assertUnprocessable();

        // Só apaga o próprio aparelho
        $this->actingAs($maria)->deleteJson('/push/inscricao', ['endpoint' => 'https://fcm.googleapis.com/fcm/send/abc'])->assertNoContent();
        $this->assertSame(1, PushInscricao::count());
        $this->actingAs($joao)->deleteJson('/push/inscricao', ['endpoint' => 'https://fcm.googleapis.com/fcm/send/abc'])->assertNoContent();
        $this->assertSame(0, PushInscricao::count());
    }

    public function test_aviso_vai_ao_celular_so_de_quem_ativou(): void
    {
        $com = User::factory()->create();
        $sem = User::factory()->create();
        $this->inscrever($com);

        $aviso = new Aviso('Chamado resolvido', 'Seu chamado foi resolvido.', route('inicio'), prioridade: 'urgente');
        $this->assertContains(PushCanal::class, $aviso->via($com));
        $this->assertNotContains(PushCanal::class, $aviso->via($sem));

        $aviso->id = 'b6f1c0de-0000-4000-8000-000000000001';
        $dados = $aviso->toPush($com);
        $this->assertSame('Chamado resolvido', $dados['titulo']);
        $this->assertSame(route('avisos.abrir', $aviso->id), $dados['url']);
        $this->assertTrue($dados['urgente']);
    }

    public function test_teste_de_notificacao(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/push/teste')->assertNoContent();
        Notification::assertSentTo($user, Aviso::class, fn ($aviso) => $aviso->titulo === 'Notificações no celular ativadas');
    }

    public function test_sem_internet_tenta_de_novo_e_devolve_erro_para_a_fila(): void
    {
        $user = User::factory()->create();
        $this->inscrever($user);
        $canal = new class extends PushCanal
        {
            public int $envios = 0;

            protected function espera(): int
            {
                return 0;
            }

            protected function enviar(WebPush $push, Collection $inscricoes, string $conteudo): Collection
            {
                $this->envios++;

                return $inscricoes;   // nenhum aparelho respondeu
            }
        };

        try {
            $canal->send($user, new Aviso('Teste', 'Texto', route('inicio')));
            $this->fail('Deveria devolver o erro para a fila');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('Sem conexão', $e->getMessage());
        }
        $this->assertSame(PushCanal::TENTATIVAS, $canal->envios);
    }

    public function test_service_worker_mostra_a_notificacao_e_abre_o_aviso(): void
    {
        $sw = file_get_contents(public_path('sw.js'));
        $this->assertStringContainsString("addEventListener('push'", $sw);
        $this->assertStringContainsString("addEventListener('notificationclick'", $sw);
    }
}
