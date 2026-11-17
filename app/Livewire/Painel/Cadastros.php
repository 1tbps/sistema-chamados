<?php

namespace App\Livewire\Painel;

use App\Enums\Perfil;
use App\Enums\SituacaoCadastro;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

/**
 * Cadastros pendentes: contas de Gmail pessoal que pediram acesso. Qualquer
 * pessoa da equipe da TI confere os dados e aprova ou recusa.
 */
class Cadastros extends Component
{
    public ?int $recusando = null;

    /** Perfil escolhido para cada pendente (id => perfil). Padrão: funcionário. */
    public array $perfis = [];

    public string $motivo = '';

    public ?string $aviso = null;

    public function mount(): void
    {
        abort_unless(Auth::user()->ehEquipeTi(), 403);
    }

    private function pendente(int $id): User
    {
        abort_unless(Auth::user()->ehEquipeTi(), 403);

        return User::where('situacao', SituacaoCadastro::Pendente)->findOrFail($id);
    }

    public function aprovar(int $id): void
    {
        $user = $this->pendente($id);
        $perfil = Perfil::tryFrom((string) ($this->perfis[$id] ?? '')) ?? Perfil::Funcionario;

        // Só administrador libera alguém já como equipe da TI.
        if ($perfil !== Perfil::Funcionario && ! Gate::allows('administrar')) {
            $this->aviso = 'Só um administrador pode aprovar alguém como '.mb_strtolower($perfil->rotulo()).'.';

            return;
        }

        $user->update([
            'perfil' => $perfil,
            'situacao' => SituacaoCadastro::Ativo,
            'aprovado_por_id' => Auth::id(),
            'aprovado_em' => now(),
            'motivo_recusa' => null,
        ]);
        \App\Support\Avisos::cadastroAprovado($user);
        unset($this->perfis[$id]);
        $this->aviso = "Acesso de {$user->nome} liberado como ".mb_strtolower($perfil->rotulo()).'.';
    }

    public function recusar(): void
    {
        $this->validate(['motivo' => ['required', 'string', 'max:255']], [], ['motivo' => 'motivo']);
        $user = $this->pendente((int) $this->recusando);
        $user->update([
            'situacao' => SituacaoCadastro::Recusado,
            'aprovado_por_id' => Auth::id(),
            'aprovado_em' => now(),
            'motivo_recusa' => trim($this->motivo),
        ]);
        $this->aviso = "Cadastro de {$user->nome} recusado.";
        $this->reset('recusando', 'motivo');
    }

    public function render()
    {
        return view('livewire.painel.cadastros', [
            'pendentes' => User::where('situacao', SituacaoCadastro::Pendente)->with('setor')->oldest()->get(),
            'recentes' => User::whereIn('situacao', [SituacaoCadastro::Ativo, SituacaoCadastro::Recusado])
                ->whereNotNull('aprovado_em')->where('tipo_conta', 'pessoal')
                ->with(['setor', 'aprovadoPor'])->latest('aprovado_em')->limit(10)->get(),
        ]);
    }
}
