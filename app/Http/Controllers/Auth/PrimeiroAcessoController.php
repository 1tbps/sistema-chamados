<?php

namespace App\Http\Controllers\Auth;

use App\Enums\SituacaoCadastro;
use App\Http\Controllers\Controller;
use App\Models\Setor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Primeiro acesso: a pessoa informa o setor e o ramal; depois, cadastro pendente se for Gmail pessoal. */
class PrimeiroAcessoController extends Controller
{
    public function formulario(Request $request): View|RedirectResponse
    {
        if ($request->user()->setor_id) {
            return redirect()->route('inicio');
        }

        return view('auth.primeiro-acesso', [
            'setores' => Setor::where('ativo', true)->orderBy('sigla')->get(),
        ]);
    }

    public function salvar(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'setor_id' => ['required', Rule::exists('setores', 'id')->where('ativo', true)],
            'ramal' => ['nullable', 'string', 'max:20'],
        ], [], ['setor_id' => 'setor', 'ramal' => 'ramal']);

        $user = $request->user();
        $eraPrimeiroAcesso = ! $user->setor_id;
        $user->update($dados);
        if ($eraPrimeiroAcesso && $user->situacao === SituacaoCadastro::Pendente) {
            \App\Support\Avisos::cadastroPendente($user);
        }

        return redirect()->route('inicio');
    }

    public function pendente(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if ($user->situacao !== SituacaoCadastro::Pendente) {
            return redirect()->route('inicio');
        }
        if (! $user->setor_id) {
            return redirect()->route('primeiro-acesso');
        }

        return view('auth.cadastro-pendente', ['user' => $user->load('setor')]);
    }
}
