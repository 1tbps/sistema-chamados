<?php

use App\Enums\Perfil;
use App\Enums\SituacaoCadastro;
use App\Enums\TipoConta;
use App\Models\User;
use App\Support\DominiosCorporativos;
use App\Enums\AcaoEvento;
use App\Enums\StatusChamado as Status;
use App\Models\Chamado;
use App\Models\EventoChamado;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Str;

// Define (ou cadastra antes do primeiro login) um administrador pelo e-mail.
// Ex.: php artisan chamados:admin fulano@gmail.com
Artisan::command('chamados:admin {email}', function (string $email) {
    $email = Str::lower(trim($email));
    $user = User::firstOrNew(['email' => $email]);

    if (! $user->exists) {
        $user->nome = Str::before($email, '@');
        $user->tipo_conta = DominiosCorporativos::contem($email) ? TipoConta::Corporativa : TipoConta::Pessoal;
    }
    $user->perfil = Perfil::Administrador;
    $user->situacao = SituacaoCadastro::Ativo;
    $user->aprovado_em ??= now();
    $user->save();

    $this->info("$email agora é administrador. Basta entrar com essa conta Google.");
})->purpose('Torna um e-mail administrador do sistema');

// Domínios corporativos: contas com esse e-mail entram direto, sem aprovação.
// Ex.: php artisan chamados:dominio prefeitura.sp.gov.br   (sem argumento: lista)
Artisan::command('chamados:dominio {dominio?}', function (?string $dominio = null) {
    if ($dominio) {
        DominiosCorporativos::adicionar($dominio);
    }
    $lista = DominiosCorporativos::todos();
    $this->info($lista ? 'Domínios corporativos: '.implode(', ', $lista) : 'Nenhum domínio corporativo definido: toda conta nova precisa de aprovação.');
})->purpose('Lista ou acrescenta domínios de e-mail corporativo');

// Registra no histórico os chamados cujo prazo de solução estourou (uma vez por chamado).
// Roda a cada minuto pelo serviço "agendador" do docker compose.
Artisan::command('chamados:verificar-sla', function () {
    $estourados = Chamado::whereIn('status', [Status::Aberto, Status::EmAtendimento])
        ->whereNotNull('solucao_ate')->where('solucao_ate', '<', now())
        ->whereDoesntHave('eventos', fn ($q) => $q->where('acao', AcaoEvento::SlaEstourado))
        ->get();

    foreach ($estourados as $chamado) {
        EventoChamado::create([
            'chamado_id' => $chamado->id, 'usuario_id' => null, 'acao' => AcaoEvento::SlaEstourado,
            'dados' => ['prazo' => $chamado->solucao_ate->toIso8601String()],
        ]);
        \App\Support\Avisos::slaEstourado($chamado);
    }

    $this->info(count($estourados).' chamado(s) com prazo estourado registrados.');
})->purpose('Marca no histórico os chamados com prazo de solução estourado');

Schedule::command('chamados:verificar-sla')->everyMinute()->withoutOverlapping();
