<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'liberado' => \App\Http\Middleware\ContaLiberada::class,
            'perfil' => \App\Http\Middleware\ExigePerfil::class,
        ]);
        // Atrás de um proxy reverso (HTTPS na implantação), o IP real vem do
        // cabeçalho X-Forwarded-For; só confia nos proxies listados em TRUSTED_PROXIES.
        if ($proxies = env('TRUSTED_PROXIES')) {
            $middleware->trustProxies(at: $proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('inicio'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        // 419 (formulário velho: a página ficou aberta enquanto a sessão mudou, por
        // exemplo ao entrar ou sair em outra aba). Em vez da página "Page Expired":
        // no Sair, sai mesmo; nos outros formulários, volta com um aviso para tentar de novo.
        // Pedidos do Livewire (JSON) seguem o tratamento dele.
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, Request $request) {
            if ($e->getStatusCode() !== 419 || $request->expectsJson()) {
                return null;
            }
            if ($request->routeIs('sair')) {
                \Illuminate\Support\Facades\Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login');
            }

            return redirect()->back(fallback: route('login'))
                ->withInput($request->except(['_token', 'senha', 'senha_atual', 'senha_confirmation', 'password']))
                ->with('erro', 'A página estava aberta havia algum tempo e expirou. Tente de novo.');
        });
    })->create();
