<?php

namespace App\Http\Controllers;

use App\Enums\TipoConta;
use App\Models\Setor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * "Meus dados": a própria pessoa corrige nome, setor, ramal e o e-mail para avisos. O nome de conta da
 * rede (AD) vem do AD a cada login, então ali ele só aparece, sem edição.
 */
class MeusDadosController extends Controller
{
    public function formulario(Request $request): View
    {
        return view('auth.meus-dados', [
            'user' => $request->user()->load('setor'),
            'setores' => Setor::where('ativo', true)->orderBy('sigla')->get(['id', 'sigla', 'nome']),
        ]);
    }

    public function salvar(Request $request): RedirectResponse
    {
        $user = $request->user();
        $nomeEditavel = $user->tipo_conta !== TipoConta::Ad;

        $dados = $request->validate([
            'nome' => [$nomeEditavel ? 'required' : 'prohibited', 'string', 'max:150'],
            // Aceita o setor atual mesmo que a TI o tenha desativado depois.
            'setor_id' => ['required', Rule::exists('setores', 'id')->where(fn ($q) => $q->where('ativo', true)->orWhere('id', $user->setor_id))],
            'ramal' => ['nullable', 'string', 'max:20'],
            'email_aviso' => ['nullable', 'email', 'max:255'],
        ], [], ['nome' => 'nome', 'setor_id' => 'setor', 'ramal' => 'ramal', 'email_aviso' => 'e-mail para avisos']);

        if ($nomeEditavel) {
            $dados['nome'] = trim($dados['nome']);
        }
        $dados['ramal'] = trim((string) ($dados['ramal'] ?? '')) ?: null;
        $dados['email_aviso'] = strtolower(trim((string) ($dados['email_aviso'] ?? ''))) ?: null;
        $user->update($dados);

        return redirect()->route('meus-dados')->with('aviso', 'Dados salvos.');
    }
}
