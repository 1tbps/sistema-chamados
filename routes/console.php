<?php

use App\Enums\Perfil;
use App\Enums\SituacaoCadastro;
use App\Enums\TipoConta;
use App\Models\User;
use App\Support\DominiosCorporativos;
use Illuminate\Support\Facades\Artisan;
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
