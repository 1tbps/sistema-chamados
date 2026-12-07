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

// Define (ou cadastra antes do primeiro login) um administrador pelo e-mail ou pelo
// usuário da rede (AD). Ex.: php artisan chamados:admin fulano@gmail.com · chamados:admin d692509
Artisan::command('chamados:admin {email : E-mail ou usuário da rede}', function (\App\Support\ActiveDirectory $ad, string $email) {
    $email = Str::lower(trim($email));
    $usuarioAd = config('chamados.ad.ativo') ? $ad->nomeCompleto($email) : null;
    if ($usuarioAd) {
        $user = User::where('usuario_ad', $usuarioAd)->first() ?? User::firstOrNew(['email' => $usuarioAd]);
        if (! $user->exists) {
            // Nome e e-mail de verdade vêm do AD no primeiro login.
            $user->fill(['nome' => Str::before($usuarioAd, '@'), 'usuario_ad' => $usuarioAd, 'tipo_conta' => TipoConta::Ad]);
        }
        $user->fill(['perfil' => Perfil::Administrador, 'situacao' => SituacaoCadastro::Ativo]);
        $user->aprovado_em ??= now();
        $user->save();
        $this->info("$usuarioAd agora é administrador. Basta entrar com o usuário e a senha da rede.");

        return 0;
    }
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

    // Técnico escolhido pelo funcionário sem primeira resposta no prazo: o chamado
    // volta para a fila geral (docs/escolha-do-tecnico.md). Só enquanto continua com
    // quem foi escolhido: se o chamado foi transferido, a escolha já não vale.
    $parados = Chamado::where('escolhido_pelo_solicitante', true)
        ->whereNotNull('atendente_id')->whereNull('primeira_resposta_em')
        ->whereNotNull('primeira_resposta_ate')->where('primeira_resposta_ate', '<', now())
        ->whereIn('status', [Status::Aberto, Status::EmAtendimento])
        ->whereDoesntHave('eventos', fn ($q) => $q->whereIn('acao', [AcaoEvento::Transferido, AcaoEvento::VoltouParaFila]))
        ->with(['atendente', 'eventos' => fn ($q) => $q->where('acao', AcaoEvento::Escolhido)])->get()
        ->filter(fn ($c) => (int) ($c->eventos->first()?->dados['tecnico_id'] ?? 0) === $c->atendente_id);

    foreach ($parados as $chamado) {
        $tecnico = $chamado->atendente;
        $chamado->update(['atendente_id' => null, 'atribuido_em' => null, 'status' => Status::Aberto]);
        EventoChamado::create([
            'chamado_id' => $chamado->id, 'usuario_id' => null, 'acao' => AcaoEvento::VoltouParaFila,
            'de' => $tecnico?->nome,
        ]);
        if ($tecnico) {
            \App\Support\Avisos::voltouParaFila($chamado, $tecnico);
        }
    }
    if ($parados->isNotEmpty()) {
        $this->info($parados->count().' chamado(s) sem resposta do técnico escolhido voltaram para a fila.');
    }
})->purpose('Marca os prazos estourados e devolve à fila os chamados sem resposta do técnico escolhido');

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

// Login pelo AD (docs/login-ad.md). Busca no próprio AD os certificados das autoridades
// certificadoras e guarda em AD_CERTIFICADO, para o sistema conferir o servidor no StartTLS.
// Ex.: php artisan chamados:ad-certificado d692509   (pede a senha da rede)
Artisan::command('chamados:ad-certificado {usuario : Seu usuário da rede}', function (\App\Support\ActiveDirectory $ad, string $usuario) {
    $upn = $ad->nomeCompleto($usuario);
    if (! $upn || config('chamados.ad.servidores') === []) {
        $this->error('Configure AD_SERVIDORES, AD_DOMINIO e AD_BASE_DN no .env antes.');

        return 1;
    }
    $senha = (string) $this->secret("Senha da rede de $upn");
    if ($senha === '') {
        return 1;
    }

    $servidor = config('chamados.ad.servidores')[0];
    // Só desta vez a conexão não confere o certificado (ainda não o temos); continua criptografada.
    $conexao = $ad->conectar($servidor, conferirCertificado: false);
    if (! @ldap_bind($conexao, $upn, $senha)) {
        $this->error('Usuário ou senha não conferem: '.ldap_error($conexao));

        return 1;
    }

    $base = 'CN=AIA,CN=Public Key Services,CN=Services,CN=Configuration,'.config('chamados.ad.base_dn');
    $busca = @ldap_list($conexao, $base, '(objectClass=certificationAuthority)', ['cn', 'cACertificate;binary']);
    $pem = '';
    $nomes = [];
    if ($busca) {
        for ($item = ldap_first_entry($conexao, $busca); $item; $item = ldap_next_entry($conexao, $item)) {
            $nomes[] = ldap_get_values($conexao, $item, 'cn')[0] ?? '?';
            foreach (ldap_get_values_len($conexao, $item, 'cACertificate;binary') ?: [] as $chave => $der) {
                if ($chave !== 'count') {
                    $pem .= "-----BEGIN CERTIFICATE-----\n".chunk_split(base64_encode($der), 64, "\n")."-----END CERTIFICATE-----\n";
                }
            }
        }
    }
    @ldap_unbind($conexao);
    if ($pem === '') {
        $this->error("Nenhum certificado encontrado em $base.");

        return 1;
    }

    $arquivo = config('chamados.ad.certificado');
    @mkdir(dirname($arquivo), 0755, true);
    file_put_contents($arquivo, $pem);
    $this->info('Certificados guardados em '.$arquivo.': '.implode(', ', array_unique($nomes)));

    // Confere em outro processo (o contexto TLS deste já foi montado sem conferir).
    $conferencia = \Illuminate\Support\Facades\Process::path(base_path())->run(['php', 'artisan', 'chamados:ad-conferir']);
    $this->getOutput()->write($conferencia->output().$conferencia->errorOutput());
    if ($conferencia->failed()) {
        return 1;
    }
    if (! is_writable($arquivo) || fileowner($arquivo) !== @fileowner(dirname($arquivo))) {
        @chown($arquivo, fileowner(dirname($arquivo)));
    }
    $this->line('Se o sistema já estava no ar, reinicie o app para usar o certificado novo: docker compose restart app');

    return 0;
})->purpose('Busca no AD os certificados para o login pela rede (StartTLS)');

// Confere se o StartTLS com cada servidor do AD valida o certificado guardado.
Artisan::command('chamados:ad-conferir', function (\App\Support\ActiveDirectory $ad) {
    $ok = true;
    foreach (config('chamados.ad.servidores') as $servidor) {
        try {
            @ldap_unbind($ad->conectar($servidor));
            $this->info("$servidor: conexão segura conferida.");
        } catch (\RuntimeException $e) {
            $this->error("$servidor: ".$e->getMessage());
            $ok = false;
        }
    }

    return $ok ? 0 : 1;
})->purpose('Confere a conexão segura com os servidores do AD');

// Testa o login de um usuário da rede e mostra o que o sistema leu do AD (não entra no sistema).
Artisan::command('chamados:ad-teste {usuario : Usuário da rede}', function (\App\Support\ActiveDirectory $ad, string $usuario) {
    $senha = (string) $this->secret('Senha da rede');
    try {
        $pessoa = $ad->autenticar($usuario, $senha);
    } catch (\RuntimeException $e) {
        $this->error($e->getMessage());

        return 1;
    }
    if (! $pessoa) {
        $this->error('Usuário ou senha não conferem.');

        return 1;
    }

    $this->info('Usuário e senha conferidos no AD.');
    $this->line('  Usuário:  '.$pessoa['usuario']);
    $this->line('  Nome:     '.$pessoa['nome']);
    $this->line('  E-mail:   '.($pessoa['email'] ?? '(sem e-mail no AD; será usado o usuário)'));
    $this->line('  Pode entrar: '.($pessoa['acesso'] ? 'sim' : 'não (fora do grupo AD_GRUPO_ACESSO)'));
    $this->line('  Entra como técnico: '.($pessoa['ti'] ? 'sim' : 'não'));
    $this->line('  Grupos:');
    foreach ($pessoa['grupos'] as $g) {
        $this->line('    '.$g);
    }

    return 0;
})->purpose('Testa usuário e senha da rede no AD');

// Simula um aviso para conferir sininho, toast, som e título piscando na tela da pessoa
// (aparece em até ~15 s). Ex.: php artisan chamados:testar-aviso fulano@gmail.com --urgente
Artisan::command('chamados:testar-aviso {email : E-mail ou usuário da rede} {--urgente : Simula um chamado urgente (toque insistente)}', function (string $email) {
    $email = Str::lower(trim($email));
    $user = User::where('email', $email)->orWhere('usuario_ad', $email)->orWhere('usuario_ad', 'like', $email.'@%')->first();
    if (! $user) {
        $this->error("Ninguém encontrado com \"$email\".");

        return 1;
    }
    $user->notifyNow(\App\Notifications\Aviso::teste((bool) $this->option('urgente')));
    $this->info("Aviso de teste enviado para {$user->nome}. Aparece na tela em até 15 segundos.");

    return 0;
})->purpose('Envia um aviso de teste (sininho, toast e som)');
