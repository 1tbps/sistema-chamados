<?php

namespace App\Livewire\Painel\Configuracoes;

use App\Enums\Perfil;
use App\Enums\SituacaoCadastro;
use App\Models\Configuracao;
use App\Models\User;
use App\Support\DominiosCorporativos;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Configurações > Pessoas e acesso: perfis (promover a técnico etc.), desativar
 * contas, domínios corporativos e ramal da TI mostrado no login.
 */
class Pessoas extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $busca = '';

    #[Url(except: 'equipe')]
    public string $filtro = 'equipe';

    public string $novoDominio = '';

    public string $ramalTi = '';

    public ?string $aviso = null;

    public bool $avisoErro = false;

    public function mount(): void
    {
        Gate::authorize('administrar');
        $this->ramalTi = (string) Configuracao::valor('contato.ramal_ti', '');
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
            ->when($this->filtro === 'equipe', fn ($q) => $q->where('perfil', '!=', Perfil::Funcionario))
            ->when($this->filtro === 'desativados', fn ($q) => $q->whereIn('situacao', [SituacaoCadastro::Desativado, SituacaoCadastro::Recusado]))
            ->when($busca !== '', fn ($q) => $q->where(fn ($q) => $q->where('nome', 'like', "%$busca%")->orWhere('email', 'like', "%$busca%")))
            ->orderBy('nome')
            ->paginate(25);

        return view('livewire.painel.configuracoes.pessoas', [
            'pessoas' => $pessoas,
            'dominios' => DominiosCorporativos::todos(),
        ]);
    }
}
