<?php

namespace App\Http\Middleware;

use App\Enums\Perfil;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restringe a rota a alguns perfis.
 * Uso: ->middleware('perfil:tecnico,coordenador,administrador').
 */
class ExigePerfil
{
    public function handle(Request $request, Closure $next, string ...$perfis): Response
    {
        $permitidos = array_map(fn ($p) => Perfil::from($p), $perfis);

        abort_unless(in_array($request->user()?->perfil, $permitidos, true), 403, 'Você não tem acesso a esta área.');

        return $next($request);
    }
}
