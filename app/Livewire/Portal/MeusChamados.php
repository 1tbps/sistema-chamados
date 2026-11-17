<?php

namespace App\Livewire\Portal;

use App\Enums\StatusChamado;
use App\Models\Chamado;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Lista "Meus chamados" do portal, com abas e busca por assunto ou número. */
class MeusChamados extends Component
{
    use WithPagination;

    public const FILTROS = [
        'todos' => 'Todos',
        'abertos' => 'Abertos',
        'aguardando' => 'Aguardando você',
        'resolvidos' => 'Resolvidos',
    ];

    #[Url(as: 'filtro', except: 'todos')]
    public string $filtro = 'todos';

    #[Url(as: 'busca', except: '')]
    public string $busca = '';

    public function updatedFiltro(): void
    {
        if (! array_key_exists($this->filtro, self::FILTROS)) {
            $this->filtro = 'todos';
        }
        $this->resetPage();
    }

    public function updatedBusca(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $status = match ($this->filtro) {
            'abertos' => [StatusChamado::Aberto, StatusChamado::EmAtendimento],
            'aguardando' => [StatusChamado::AguardandoFuncionario],
            'resolvidos' => [StatusChamado::Resolvido, StatusChamado::Fechado],
            default => null,
        };
        $busca = trim(ltrim($this->busca, '#'));

        $chamados = Chamado::query()
            ->where('solicitante_id', Auth::id())
            ->when($status, fn ($q) => $q->whereIn('status', $status))
            ->when($busca !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('assunto', 'like', '%'.$busca.'%')
                ->orWhere('numero', 'like', '%'.$busca.'%')))
            ->with(['tipoChamado', 'atendente', 'ultimaResposta.autor'])
            ->latest('updated_at')
            ->paginate(20);

        return view('livewire.portal.meus-chamados', compact('chamados'));
    }

    /** Linha de apoio da lista ("Carlos, da TI, respondeu há 5 min"). */
    public static function resumo(Chamado $chamado): string
    {
        $resposta = $chamado->ultimaResposta;
        $daTi = $resposta && $resposta->autor_id !== $chamado->solicitante_id;

        return match (true) {
            $chamado->status === StatusChamado::Fechado => 'Fechado em '.($chamado->fechado_em ?? $chamado->updated_at)->format('d/m'),
            $chamado->status === StatusChamado::Resolvido => 'Resolvido em '.($chamado->resolvido_em ?? $chamado->updated_at)->format('d/m').' · confirme se funcionou',
            $daTi => \Illuminate\Support\Str::before($resposta->autor->nome, ' ').', da TI, respondeu '.\App\Support\Datas::relativa($resposta->created_at),
            $chamado->atendente !== null => \Illuminate\Support\Str::before($chamado->atendente->nome, ' ').', da TI, está atendendo',
            default => 'Na fila, aguardando um técnico',
        };
    }
}
