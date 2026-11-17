<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Confere usuário e senha no Active Directory (bind LDAP com a própria conta da
 * pessoa) e lê nome, e-mail e grupos. Não usa conta de serviço.
 *
 * A senha só sai daqui criptografada (StartTLS ou LDAPS), conferindo o certificado
 * do AD com a raiz guardada por `chamados:ad-certificado`.
 */
class ActiveDirectory
{
    /** Código LDAP de usuário ou senha inválidos. */
    private const CREDENCIAIS_INVALIDAS = 49;

    public function ativo(): bool
    {
        return (bool) config('chamados.ad.ativo') && config('chamados.ad.servidores') !== [];
    }

    /**
     * "d692509", "REDE\d692509" ou "d692509@rede.sp" → "d692509@rede.sp".
     * Devolve null se não parece um usuário da rede (ex.: e-mail de outro domínio).
     */
    public function nomeCompleto(string $usuario): ?string
    {
        $usuario = Str::lower(trim($usuario));
        $dominio = Str::lower((string) config('chamados.ad.dominio'));
        if (str_contains($usuario, '\\')) {
            $usuario = Str::afterLast($usuario, '\\');
        }
        if (str_contains($usuario, '@')) {
            return $dominio !== '' && Str::after($usuario, '@') === $dominio ? $usuario : null;
        }
        if (! preg_match('/^[a-z0-9._-]{1,64}$/', $usuario)) {
            return null;
        }

        return $dominio !== '' ? "$usuario@$dominio" : null;
    }

    /**
     * Confere a senha. Devolve os dados da pessoa, ou null se usuário/senha não
     * conferem. Lança RuntimeException se nenhum servidor do AD respondeu.
     *
     * @return array{usuario: string, nome: string, email: ?string, grupos: list<string>, acesso: bool, ti: bool}|null
     */
    public function autenticar(string $usuario, string $senha): ?array
    {
        $upn = $this->nomeCompleto($usuario);
        // Senha vazia faria um bind anônimo, que o AD aceita: nunca tentar.
        if ($upn === null || $senha === '') {
            return null;
        }

        $falhas = [];
        foreach (config('chamados.ad.servidores') as $servidor) {
            try {
                $conexao = $this->conectar($servidor);
            } catch (RuntimeException $e) {
                $falhas[] = "$servidor: ".$e->getMessage();

                continue;
            }

            try {
                if (! @ldap_bind($conexao, $upn, $senha)) {
                    $codigo = ldap_errno($conexao);
                    if ($codigo === self::CREDENCIAIS_INVALIDAS) {
                        return null;
                    }
                    $falhas[] = "$servidor: ".ldap_err2str($codigo);

                    continue;
                }

                return $this->lerPessoa($conexao, $upn);
            } finally {
                @ldap_unbind($conexao);
            }
        }

        Log::error('Nenhum servidor do AD respondeu', ['falhas' => $falhas]);
        throw new RuntimeException('Nenhum servidor do AD respondeu: '.implode('; ', $falhas));
    }

    /**
     * Abre a conexão já protegida (StartTLS/LDAPS).
     *
     * @param  bool  $conferirCertificado  false só para buscar a raiz pela primeira vez
     * @return \LDAP\Connection
     */
    public function conectar(string $servidor, bool $conferirCertificado = true)
    {
        if (! function_exists('ldap_connect')) {
            throw new RuntimeException('Extensão LDAP do PHP não instalada.');
        }

        $seguranca = config('chamados.ad.seguranca');
        $certificado = (string) config('chamados.ad.certificado');
        $tls = $seguranca !== 'nenhum';

        if ($tls && $conferirCertificado && ! is_readable($certificado)) {
            throw new RuntimeException("certificado do AD não encontrado em $certificado (rode chamados:ad-certificado)");
        }
        if ($tls) {
            // Opções globais, antes de conectar: o OpenLDAP monta o contexto TLS uma vez
            // por processo com elas (por isso a conferência no chamados:ad-certificado
            // roda num processo separado).
            ldap_set_option(null, LDAP_OPT_X_TLS_REQUIRE_CERT, $conferirCertificado ? LDAP_OPT_X_TLS_HARD : LDAP_OPT_X_TLS_NEVER);
            if ($conferirCertificado) {
                ldap_set_option(null, LDAP_OPT_X_TLS_CACERTFILE, $certificado);
            }
        }

        $protocolo = $seguranca === 'ldaps' ? 'ldaps' : 'ldap';
        $porta = $seguranca === 'ldaps' && config('chamados.ad.porta') === 389 ? 636 : config('chamados.ad.porta');
        $conexao = @ldap_connect("$protocolo://$servidor:$porta");
        if ($conexao === false) {
            throw new RuntimeException('endereço inválido');
        }

        ldap_set_option($conexao, LDAP_OPT_PROTOCOL_VERSION, 3);
        ldap_set_option($conexao, LDAP_OPT_REFERRALS, 0);
        ldap_set_option($conexao, LDAP_OPT_NETWORK_TIMEOUT, config('chamados.ad.tempo_limite'));
        ldap_set_option($conexao, LDAP_OPT_TIMELIMIT, config('chamados.ad.tempo_limite'));

        if ($seguranca === 'starttls' && ! @ldap_start_tls($conexao)) {
            $erro = ldap_error($conexao);
            ldap_get_option($conexao, LDAP_OPT_DIAGNOSTIC_MESSAGE, $detalhe);
            @ldap_unbind($conexao);
            throw new RuntimeException('StartTLS falhou: '.$erro.($detalhe ? " ($detalhe)" : ''));
        }

        return $conexao;
    }

    /** @return array{usuario: string, nome: string, email: ?string, grupos: list<string>, acesso: bool, ti: bool} */
    private function lerPessoa($conexao, string $upn): array
    {
        $base = (string) config('chamados.ad.base_dn');
        $filtro = '(&(objectClass=user)(userPrincipalName='.ldap_escape($upn, '', LDAP_ESCAPE_FILTER).'))';
        $busca = @ldap_search($conexao, $base, $filtro, ['displayName', 'cn', 'mail', 'memberOf']);
        $item = $busca ? (ldap_get_entries($conexao, $busca)[0] ?? null) : null;

        $grupos = [];
        foreach ($item['memberof'] ?? [] as $chave => $dn) {
            if ($chave !== 'count') {
                $grupos[] = (string) $dn;
            }
        }

        $email = $item['mail'][0] ?? null;

        return [
            'usuario' => $upn,
            'nome' => (string) ($item['displayname'][0] ?? $item['cn'][0] ?? Str::before($upn, '@')),
            'email' => $email ? Str::lower($email) : null,
            'grupos' => $grupos,
            'acesso' => self::pertence($grupos, (string) config('chamados.ad.grupo_acesso'), vazioPermite: true),
            'ti' => self::pertence($grupos, (string) config('chamados.ad.grupo_ti'), vazioPermite: false),
        ];
    }

    /** O grupo pode ser o DN completo ou só o nome (CN). Sem grupo configurado, vale $vazioPermite. */
    public static function pertence(array $grupos, string $grupo, bool $vazioPermite): bool
    {
        $grupo = Str::lower(trim($grupo));
        if ($grupo === '') {
            return $vazioPermite;
        }
        foreach ($grupos as $dn) {
            $dn = Str::lower($dn);
            if ($dn === $grupo || Str::before(Str::after($dn, 'cn='), ',') === $grupo) {
                return true;
            }
        }

        return false;
    }
}
