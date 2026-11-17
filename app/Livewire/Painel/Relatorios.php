<?php

namespace App\Livewire\Painel;

use App\Support\Relatorio;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Relatórios da TI por período, com exportação. Ver design/telas (10-relatorios.png). */
class Relatorios extends Component
{
    #[Url(except: 30)]
    public int $dias = 30;

    public function mount(): void
    {
        abort_unless(Auth::user()->ehEquipeTi(), 403);
        if (! in_array($this->dias, Relatorio::PERIODOS, true)) {
            $this->dias = 30;
        }
    }

    public function updatedDias(): void
    {
        if (! in_array($this->dias, Relatorio::PERIODOS, true)) {
            $this->dias = 30;
        }
    }

    public function render()
    {
        $r = new Relatorio($this->dias);

        return view('livewire.painel.relatorios', [
            'r' => $r,
            'resumo' => $r->resumo(),
            'periodo' => $r->porPeriodo(),
            'setores' => $r->porSetor(),
            'tecnicos' => $r->porTecnico(),
            'base' => $r->base(),
        ]);
    }
}
