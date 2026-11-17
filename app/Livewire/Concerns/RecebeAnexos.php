<?php

namespace App\Livewire\Concerns;

use App\Support\Anexos;
use Livewire\WithFileUploads;

/**
 * Anexos num formulário Livewire: escolher, arrastar ou colar (Ctrl+V) prints.
 * Os arquivos escolhidos se acumulam em $arquivos (até 5).
 */
trait RecebeAnexos
{
    use WithFileUploads;

    /** Arquivos recém-escolhidos (cada seleção). */
    public array $novos = [];

    /** Arquivos que vão junto ao enviar. */
    public array $arquivos = [];

    public function updatedNovos(): void
    {
        $this->validate(['novos.*' => Anexos::regrasDoArquivo()], [
            'novos.*.max' => 'Cada arquivo pode ter no máximo 10 MB.',
            'novos.*.mimes' => 'Só imagens (PNG, JPG, GIF, WebP) e PDF.',
            'novos.*.file' => 'Não foi possível receber o arquivo.',
        ]);
        $this->arquivos = array_slice([...$this->arquivos, ...$this->novos], 0, Anexos::MAX_ARQUIVOS);
        $this->novos = [];
    }

    public function removerArquivo(int $indice): void
    {
        unset($this->arquivos[$indice]);
        $this->arquivos = array_values($this->arquivos);
    }

    protected function validarAnexos(): void
    {
        $this->validate([
            'arquivos' => ['array', 'max:'.Anexos::MAX_ARQUIVOS],
            'arquivos.*' => Anexos::regrasDoArquivo(),
        ], ['arquivos.max' => 'No máximo '.Anexos::MAX_ARQUIVOS.' arquivos.', 'arquivos.*.max' => 'Cada arquivo pode ter no máximo 10 MB.', 'arquivos.*.mimes' => 'Só imagens (PNG, JPG, GIF, WebP) e PDF.']);
    }
}
