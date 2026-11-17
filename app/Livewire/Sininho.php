<?php

namespace App\Livewire;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/** Sininho do topo: avisos não lidos e os últimos recebidos. */
class Sininho extends Component
{
    public function marcarTodas(): void
    {
        Auth::user()->unreadNotifications->markAsRead();
    }

    public function render()
    {
        $user = Auth::user();

        return view('livewire.sininho', [
            'naoLidos' => $user->unreadNotifications()->count(),
            'avisos' => $user->notifications()->latest()->limit(10)->get(),
        ]);
    }
}
