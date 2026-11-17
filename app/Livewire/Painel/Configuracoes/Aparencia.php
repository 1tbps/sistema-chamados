<?php

namespace App\Livewire\Painel\Configuracoes;

use App\Models\Configuracao;
use App\Support\Aparencia as AparenciaAtual;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/** Configurações > Aparência: nome, logotipo, cor, tema padrão e boas-vindas. */
class Aparencia extends Component
{
    use WithFileUploads;

    public string $nome = '';

    public string $cor = '';

    public string $tema = 'claro';

    public string $boasVindas = '';

    /** @var TemporaryUploadedFile|null */
    public $logo = null;

    public bool $removerLogo = false;

    /** @var TemporaryUploadedFile|null Imagem de marca d'água da tela de login. */
    public $marcaDagua = null;

    public bool $removerMarcaDagua = false;

    public bool $salvo = false;

    public function mount(): void
    {
        Gate::authorize('administrar');
        $this->carregar();
    }

    private function carregar(): void
    {
        $this->nome = AparenciaAtual::nome();
        $this->cor = AparenciaAtual::cor();
        $this->tema = AparenciaAtual::temaPadrao();
        $this->boasVindas = AparenciaAtual::boasVindas();
        $this->reset('logo', 'removerLogo', 'marcaDagua', 'removerMarcaDagua');
    }

    public function updated(): void
    {
        $this->salvo = false;
    }

    /** Volta os campos ao padrão de fábrica (só grava ao clicar em Salvar). */
    public function restaurarPadrao(): void
    {
        $this->nome = AparenciaAtual::NOME_PADRAO;
        $this->cor = array_key_first(AparenciaAtual::CORES);
        $this->tema = 'claro';
        $this->boasVindas = AparenciaAtual::BOAS_VINDAS_PADRAO;
        $this->logo = null;
        $this->removerLogo = AparenciaAtual::logo() !== null;
        $this->marcaDagua = null;
        $this->removerMarcaDagua = AparenciaAtual::marcaDagua() !== null;
        $this->salvo = false;
    }

    public function salvar(): void
    {
        Gate::authorize('administrar');
        $this->validate([
            'nome' => ['required', 'string', 'max:60'],
            'cor' => ['required', Rule::in(array_keys(AparenciaAtual::CORES))],
            'tema' => ['required', Rule::in(['claro', 'escuro'])],
            'boasVindas' => ['required', 'string', 'max:300'],
            // Só imagens rasterizadas: SVG pode carregar script.
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:1024'],
            'marcaDagua' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ], [], ['marcaDagua' => "imagem de marca d'água", 'nome' => 'nome do sistema', 'cor' => 'cor principal', 'tema' => 'tema padrão', 'boasVindas' => 'mensagem de boas-vindas', 'logo' => 'logotipo']);

        Configuracao::definir('aparencia.nome', trim($this->nome));
        Configuracao::definir('aparencia.cor_principal', $this->cor);
        Configuracao::definir('aparencia.tema_padrao', $this->tema);
        Configuracao::definir('aparencia.boas_vindas', trim($this->boasVindas));

        $antigo = AparenciaAtual::logo();
        if ($this->logo) {
            $novo = $this->logo->storePubliclyAs('aparencia', 'logo-'.now()->format('YmdHis').'.'.$this->logo->extension(), 'public');
            Configuracao::definir('aparencia.logo', $novo);
            $antigo && Storage::disk('public')->delete($antigo);
        } elseif ($this->removerLogo && $antigo) {
            Configuracao::definir('aparencia.logo', null);
            Storage::disk('public')->delete($antigo);
        }

        $antiga = AparenciaAtual::marcaDagua();
        if ($this->marcaDagua) {
            $nova = $this->marcaDagua->storePubliclyAs('aparencia', 'marca-dagua-'.now()->format('YmdHis').'.'.$this->marcaDagua->extension(), 'public');
            Configuracao::definir('aparencia.marca_dagua', $nova);
            $antiga && Storage::disk('public')->delete($antiga);
        } elseif ($this->removerMarcaDagua && $antiga) {
            Configuracao::definir('aparencia.marca_dagua', null);
            Storage::disk('public')->delete($antiga);
        }

        // Recarrega a página para o menu e as cores refletirem a mudança.
        session()->flash('configuracoes-salvas', true);
        $this->redirectRoute('painel.configuracoes');
    }

    public function render()
    {
        return view('livewire.painel.configuracoes.aparencia', [
            'logoAtual' => $this->removerLogo ? null : AparenciaAtual::logoUrl(),
            'marcaDaguaAtual' => $this->removerMarcaDagua ? null : AparenciaAtual::marcaDaguaUrl(),
        ]);
    }
}
