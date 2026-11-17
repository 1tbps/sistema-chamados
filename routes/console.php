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

// Conta de emergência: administrador com senha, para quando o login do Google falhar.
// Cria ou troca a senha. Ex.: php artisan chamados:emergencia   (mostra a senha uma única vez)
Artisan::command('chamados:emergencia {email=emergencia@chamados.local} {--desativar : Desativa a conta}', function (string $email) {
    $email = Str::lower(trim($email));
    $user = User::firstOrNew(['email' => $email]);

    if ($user->exists && $user->tipo_conta !== TipoConta::Local) {
        $this->error("$email é uma conta Google; use outro e-mail para a conta de emergência.");

        return 1;
    }

    if ($this->option('desativar')) {
        if ($user->exists) {
            $user->update(['situacao' => SituacaoCadastro::Desativado]);
        }
        $this->info('Conta de emergência desativada.');

        return 0;
    }

    $senha = Str::password(20, symbols: false);
    $user->fill([
        'nome' => $user->nome ?: 'Acesso de emergência',
        'tipo_conta' => TipoConta::Local,
        'perfil' => Perfil::Administrador,
        'situacao' => SituacaoCadastro::Ativo,
        'setor_id' => $user->setor_id ?? \App\Models\Setor::where('sigla', 'NGTI')->value('id'),
    ]);
    $user->password = $senha; // o modelo guarda só o hash
    $user->save();

    $this->info('Conta de emergência pronta. Guarde a senha em lugar seguro; ela não será mostrada de novo.');
    $this->line("  Endereço: ".route('emergencia'));
    $this->line("  E-mail:   $email");
    $this->line("  Senha:    $senha");

    return 0;
})->purpose('Cria a conta de emergência (ou gera uma nova senha)');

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

// Backup: banco + arquivos, todo dia às 2h; guarda os últimos BACKUP_MANTER (padrão 14).
// Na hora: php artisan chamados:backup   ·   listar: php artisan chamados:backup --listar
Artisan::command('chamados:backup {--listar : Só mostra os backups existentes}', function () {
    if ($this->option('listar')) {
        $lista = \App\Support\Backup::listar();
        if (! $lista) {
            $this->info('Nenhum backup ainda em '.\App\Support\Backup::pasta());
        }
        foreach ($lista as $b) {
            $this->line(sprintf('%s  %6.1f MB  %s', date('d/m/Y H:i', $b['data']), $b['tamanho'] / 1048576, $b['nome']));
        }

        return 0;
    }

    try {
        $arquivo = \App\Support\Backup::gerar();
    } catch (\Throwable $e) {
        \Illuminate\Support\Facades\Log::error('Backup falhou', ['erro' => $e->getMessage()]);
        $this->error('Backup falhou: '.$e->getMessage());

        return 1;
    }
    $apagados = \App\Support\Backup::limpar((int) config('chamados.backup.manter'));
    $this->info('Backup criado: '.$arquivo.' ('.round(filesize($arquivo) / 1048576, 1).' MB)');
    if ($apagados) {
        $this->line(count($apagados).' backup(s) antigo(s) apagado(s).');
    }

    return 0;
})->purpose('Faz o backup do banco e dos arquivos');

Schedule::command('chamados:backup')->dailyAt('02:00')->withoutOverlapping();

// Sem Docker (hospedagem compartilhada): o cron chama o agendador a cada minuto e
// ele esvazia a fila de e-mails. Com Docker quem faz isso é o serviço "fila".
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')
    ->everyMinute()->withoutOverlapping()
    ->when(fn () => config('chamados.fila_pelo_agendador'));
