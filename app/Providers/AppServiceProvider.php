<?php

namespace App\Providers;

use App\Enums\Perfil;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Datas relativas em português ("há 20 minutos").
        Carbon::setLocale(config('app.locale'));

        // E-mail pela conta da TI (Configurações > E-mails); sem isso, vai para o log.
        if (! $this->app->runningUnitTests()) {
            \App\Support\Email::aplicar();
        }

        // Permissões por perfil, usadas nas telas com @can e nos controllers.
        Gate::define('equipe-ti', fn (User $user) => $user->ehEquipeTi());
        Gate::define('coordenar', fn (User $user) => in_array($user->perfil, [Perfil::Coordenador, Perfil::Administrador], true));
        Gate::define('administrar', fn (User $user) => $user->perfil === Perfil::Administrador);
    }
}
