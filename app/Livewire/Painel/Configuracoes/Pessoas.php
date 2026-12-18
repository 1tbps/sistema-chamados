<?php

namespace App\Livewire\Painel\Configuracoes;

use App\Enums\Perfil;
use App\Enums\SituacaoCadastro;
use App\Enums\TipoConta;
use App\Models\Configuracao;
use App\Models\Setor;
use App\Models\User;
use App\Support\ActiveDirectory;
use App\Support\DominiosCorporativos;
use App\Support\EscolhaDoTecnico;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Configurações > Pessoas e acesso: perfis (promover a técnico etc.), desativar
 * contas, acessos com usuário e senha, domínios corporativos e ramal da TI.
 */
class Pessoas extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $busca = '';

    #[Url(except: 'equipe')]
    public string $filtro = 'equipe';

    public string $novoDominio = '';

    /** Formulário "Criar acesso com usuário e senha". */
    public string $novoNome = '';

    public string $novoEmail = '';

    public string $novoSetor = '';

    /** Senha provisória recém-gerada: mostrada uma única vez. */
    public ?array $senhaGerada = null;

    public string $ramalTi = '';

    /** Edição do cadastro de uma pessoa (null = nenhuma aberta). */
    public ?int $editandoId = null;

    public string $editNome = '';

    public string $editEmail = '';

    public string $editEmailAviso = '';

    /** Usuário da rede (AD) da conta; muda quando a prefeitura troca o login da pessoa. */
    public string $editUsuarioAd = '';

    public string $editSetor = '';

    public string $editRamal = '';

    public bool $editApareceNaEscolha = true;

    public bool $editAusente = false;

    public string $editAusenteAte = '';

    /** Funcionário escolhe o técnico ao abrir o chamado (liga/desliga). */
    public bool $escolhaLigada = true;

    public ?string $aviso = null;

    public bool $avisoErro = false;

    public function mount(): void
    {
        Gate::authorize('administrar');
        $this->ramalTi = (string) Configuracao::valor('contato.ramal_ti', '');
        $this->escolhaLigada = EscolhaDoTecnico::ligada();
    }

    public function updatedBusca(): void
    {
        $this->resetPage();
    }

    public function updatedFiltro(): void
    {
        $this->resetPage();
    }

    private function avisar(string $texto, bool $erro = false): void
    {
        $this->aviso = $texto;
        $this->avisoErro = $erro;
    }

    /** Não deixa o sistema ficar sem nenhum administrador ativo. */
    private function ehUltimoAdmin(User $user): bool
    {
        return $user->perfil === Perfil::Administrador
            && User::where('perfil', Perfil::Administrador)->where('situacao', SituacaoCadastro::Ativo)->count() <= 1;
    }

    public function mudarPerfil(int $id, string $perfil): void
    {
        Gate::authorize('administrar');
        $novo = Perfil::from($perfil);
        $user = User::findOrFail($id);

        if ($user->id === Auth::id()) {
            $this->avisar('Você não pode mudar o seu próprio perfil. Peça a outro administrador.', true);

            return;
        }
        if ($novo !== Perfil::Administrador && $this->ehUltimoAdmin($user)) {
            $this->avisar('É preciso ter pelo menos um administrador.', true);

            return;
        }

        $user->update(['perfil' => $novo]);
        $this->avisar("{$user->nome} agora é {$novo->rotulo()}.");
    }

    public function alternarAtivo(int $id): void
    {
        Gate::authorize('administrar');
        $user = User::findOrFail($id);

        if ($user->id === Auth::id()) {
            $this->avisar('Você não pode desativar a sua própria conta.', true);

            return;
        }

        if ($user->situacao === SituacaoCadastro::Desativado) {
            $user->update(['situacao' => SituacaoCadastro::Ativo]);
            $this->avisar("Acesso de {$user->nome} reativado.");
        } else {
            if ($this->ehUltimoAdmin($user)) {
                $this->avisar('É preciso ter pelo menos um administrador ativo.', true);

                return;
            }
            $user->update(['situacao' => SituacaoCadastro::Desativado]);
            // Encerra as sessões abertas da pessoa.
            \Illuminate\Support\Facades\DB::table('sessions')->where('user_id', $user->id)->delete();
            $this->avisar("Acesso de {$user->nome} desativado. Os chamados abertos por essa conta continuam no histórico.");
        }
    }

    public function criarAcesso(): void
    {
        Gate::authorize('administrar');
        $this->novoEmail = Str::lower(trim($this->novoEmail));
        $this->validate([
            'novoNome' => ['required', 'string', 'max:150'],
            'novoEmail' => ['required', 'max:255', Rule::unique('users', 'email'), self::regraUsuario()],
            'novoSetor' => ['required', Rule::exists('setores', 'id')->where('ativo', true)],
        ], ['novoEmail.unique' => 'Já existe uma conta com este e-mail ou usuário.'],
            ['novoNome' => 'nome', 'novoEmail' => 'e-mail ou usuário', 'novoSetor' => 'setor']);

        $user = new User([
            'nome' => trim($this->novoNome),
            'email' => $this->novoEmail,
            'tipo_conta' => TipoConta::Local,
            'perfil' => Perfil::Funcionario,
            'situacao' => SituacaoCadastro::Ativo,
            'setor_id' => (int) $this->novoSetor,
            'aprovado_por_id' => Auth::id(),
            'aprovado_em' => now(),
        ]);
        $this->mostrarSenha($user, 'Acesso criado');
        $this->reset('novoNome', 'novoEmail', 'novoSetor');
    }

    /** E-mail ou só um usuário (ex.: jsilva), para quem não tem e-mail. */
    private static function regraUsuario(): \Closure
    {
        return function ($campo, $valor, $falha) {
            if (! filter_var($valor, FILTER_VALIDATE_EMAIL) && ! preg_match('/^[a-z0-9][a-z0-9._-]{2,63}$/', $valor)) {
                $falha('Digite um e-mail ou um usuário só com letras, números, ponto, hífen ou _ (mínimo 3 caracteres, sem espaços).');
            }
        };
    }

    public function editar(int $id): void
    {
        Gate::authorize('administrar');
        $user = User::findOrFail($id);
        $this->resetValidation();
        $this->editandoId = $user->id;
        $this->editNome = $user->nome;
        $this->editEmail = $user->email;
        $this->editEmailAviso = (string) $user->email_aviso;
        $this->editUsuarioAd = (string) $user->usuario_ad;
        $this->editSetor = (string) $user->setor_id;
        $this->editRamal = (string) $user->ramal;
        $this->editApareceNaEscolha = $user->aparece_na_escolha;
        $this->editAusente = $user->estaAusente();
        $this->editAusenteAte = $user->estaAusente() ? (string) $user->ausente_ate?->toDateString() : '';
        $this->aviso = null;
    }

    public function cancelarEdicao(): void
    {
        $this->reset('editandoId', 'editNome', 'editEmail', 'editEmailAviso', 'editUsuarioAd', 'editSetor', 'editRamal', 'editApareceNaEscolha', 'editAusente', 'editAusenteAte');
        $this->resetValidation();
    }

    /**
     * Salva o cadastro. O nome de conta da rede vem do AD a cada login, e o e-mail
     * só muda em conta com usuário e senha (nas outras é a identidade da conta).
     * Na conta da rede, o usuário da rede pode ser trocado (a prefeitura troca os
     * logins, ex.: x562757 → d959888): sem isso, o login novo criaria outra conta.
     */
    public function salvarEdicao(): void
    {
        Gate::authorize('administrar');
        $user = User::findOrFail($this->editandoId);
        $local = $user->tipo_conta === TipoConta::Local;
        $nomeEditavel = $user->tipo_conta !== TipoConta::Ad;
        $this->editEmail = Str::lower(trim($this->editEmail));
        $this->editEmailAviso = Str::lower(trim($this->editEmailAviso));

        $regras = [
            'editEmailAviso' => ['nullable', 'email', 'max:255'],
            'editAusenteAte' => ['nullable', 'date', 'after_or_equal:today'],
            'editSetor' => ['required', Rule::exists('setores', 'id')->where(fn ($q) => $q->where('ativo', true)->orWhere('id', $user->setor_id))],
            'editRamal' => ['nullable', 'string', 'max:20'],
        ];
        if ($nomeEditavel) {
            $regras['editNome'] = ['required', 'string', 'max:150'];
        }
        if ($local) {
            $regras['editEmail'] = ['required', 'max:255', Rule::unique('users', 'email')->ignore($user->id), self::regraUsuario()];
        }
        $usuarioAd = null;
        // (conta da rede ainda sem usuário gravado e campo em branco: fica como está)
        if ($user->tipo_conta === TipoConta::Ad && ($user->usuario_ad !== null || trim($this->editUsuarioAd) !== '')) {
            // "d959888", "REDE\d959888" ou "d959888@rede.sp" → "d959888@rede.sp"
            $usuarioAd = app(ActiveDirectory::class)->nomeCompleto($this->editUsuarioAd)
                ?? Str::lower(trim($this->editUsuarioAd));
            $this->editUsuarioAd = $usuarioAd;
            $regras['editUsuarioAd'] = ['required', 'max:255', 'regex:/^[a-z0-9._-]+(@[a-z0-9.-]+)?$/',
                Rule::unique('users', 'usuario_ad')->ignore($user->id),
                // o e-mail da conta acompanha o usuário quando era o próprio login
                Rule::unique('users', 'email')->ignore($user->id)];
        }
        $this->validate($regras, ['editEmail.unique' => 'Já existe uma conta com este e-mail ou usuário.', 'editUsuarioAd.unique' => 'Já existe uma conta com este usuário da rede.', 'editUsuarioAd.regex' => 'Digite o usuário da rede, como d959888 ou d959888@rede.sp.', 'editAusenteAte.after_or_equal' => 'A data de volta não pode ser no passado.'],
            ['editNome' => 'nome', 'editEmail' => 'e-mail ou usuário', 'editEmailAviso' => 'e-mail para avisos', 'editAusenteAte' => 'data de volta', 'editSetor' => 'setor', 'editRamal' => 'ramal', 'editUsuarioAd' => 'usuário da rede']);

        $user->setor_id = (int) $this->editSetor;
        $user->ramal = trim($this->editRamal) ?: null;
        $user->email_aviso = $this->editEmailAviso ?: null;
        if ($user->ehEquipeTi()) {
            $user->aparece_na_escolha = $this->editApareceNaEscolha;
            $user->ausente = $this->editAusente;
            $user->ausente_ate = $this->editAusente && $this->editAusenteAte !== '' ? $this->editAusenteAte : null;
        }
        if ($nomeEditavel) {
            $user->nome = trim($this->editNome);
        }
        if ($local) {
            $user->email = $this->editEmail;
        }
        if ($usuarioAd !== null && $usuarioAd !== $user->usuario_ad) {
            if ($user->email === null || $user->email === $user->usuario_ad) {
                $user->email = $usuarioAd;
            }
            $user->usuario_ad = $usuarioAd;
        }
        $user->save();

        $this->cancelarEdicao();
        $this->avisar("Cadastro de {$user->nome} salvo.");
    }

    /** Esqueceu a senha: gera uma provisória nova (a anterior deixa de valer). */
    public function novaSenha(int $id): void
    {
        Gate::authorize('administrar');
        $user = User::where('tipo_conta', TipoConta::Local)->findOrFail($id);
        if ($user->id === Auth::id()) {
            $this->avisar('Para trocar a sua própria senha, use o link Senha no menu.', true);

            return;
        }
        $this->mostrarSenha($user, 'Nova senha gerada');
        \Illuminate\Support\Facades\DB::table('sessions')->where('user_id', $user->id)->delete();
    }

    private function mostrarSenha(User $user, string $titulo): void
    {
        $senha = self::senhaProvisoria();
        $user->password = $senha; // o modelo guarda só o hash
        $user->trocar_senha = true;
        $user->save();
        $this->aviso = null;
        $this->senhaGerada = ['titulo' => $titulo, 'nome' => $user->nome, 'email' => $user->email, 'senha' => $senha];
    }

    /** Fácil de ditar por telefone: sem letras parecidas (0/O, 1/l/I). */
    public static function senhaProvisoria(): string
    {
        $letras = 'abcdefghjkmnpqrstuvwxyz';
        $numeros = '23456789';
        $sorteia = fn (string $de, int $n) => implode('', array_map(fn () => $de[random_int(0, strlen($de) - 1)], range(1, $n)));

        return $sorteia($letras, 4).'-'.$sorteia($numeros, 4).'-'.$sorteia($letras, 4);
    }

    public function fecharSenha(): void
    {
        $this->senhaGerada = null;
    }

    public function adicionarDominio(): void
    {
        Gate::authorize('administrar');
        $this->novoDominio = strtolower(trim(ltrim($this->novoDominio, '@')));
        $this->validate(['novoDominio' => ['required', 'max:120', 'regex:/^[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)+$/',
            Rule::notIn(['gmail.com', 'googlemail.com', 'hotmail.com', 'outlook.com', 'yahoo.com', 'yahoo.com.br'])]],
            ['novoDominio.regex' => 'Digite só o domínio, ex.: smsub.prefeitura.sp.gov.br', 'novoDominio.not_in' => 'Domínio de e-mail pessoal não pode entrar direto.'],
            ['novoDominio' => 'domínio']);
        DominiosCorporativos::adicionar($this->novoDominio);
        $this->reset('novoDominio');
    }

    public function removerDominio(string $dominio): void
    {
        Gate::authorize('administrar');
        DominiosCorporativos::remover($dominio);
    }

    public function updatedEscolhaLigada(): void
    {
        Gate::authorize('administrar');
        EscolhaDoTecnico::definir($this->escolhaLigada);
        $this->avisar($this->escolhaLigada
            ? 'Escolha do técnico ligada: os funcionários já podem escolher quem atende.'
            : 'Escolha do técnico desligada: os chamados novos vão para a fila geral.');
    }

    public function salvarRamal(): void
    {
        Gate::authorize('administrar');
        $this->validate(['ramalTi' => ['nullable', 'string', 'max:40']], [], ['ramalTi' => 'ramal da TI']);
        Configuracao::definir('contato.ramal_ti', trim($this->ramalTi) ?: null);
        $this->avisar('Ramal da TI salvo.');
    }

    public function render()
    {
        $busca = trim($this->busca);
        $pessoas = User::query()
            ->with('setor')
            // Buscando, procura em todo mundo: quem acabou de entrar é funcionário e o
            // filtro padrão (equipe da TI) o esconderia.
            ->when($this->filtro === 'equipe' && $busca === '', fn ($q) => $q->where('perfil', '!=', Perfil::Funcionario))
            ->when($this->filtro === 'desativados', fn ($q) => $q->whereIn('situacao', [SituacaoCadastro::Desativado, SituacaoCadastro::Recusado]))
            ->when($busca !== '', fn ($q) => $q->where(fn ($q) => $q->where('nome', 'like', "%$busca%")->orWhere('email', 'like', "%$busca%")->orWhere('email_aviso', 'like', "%$busca%")->orWhere('usuario_ad', 'like', "%$busca%")))
            ->orderBy('nome')
            ->paginate(8);

        return view('livewire.painel.configuracoes.pessoas', [
            'pessoas' => $pessoas,
            'dominios' => DominiosCorporativos::todos(),
            'setores' => Setor::where('ativo', true)->orderBy('sigla')->get(['id', 'sigla', 'nome']),
        ]);
    }
}
