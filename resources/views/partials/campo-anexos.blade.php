{{-- Escolher, arrastar ou colar (Ctrl+V) prints. Usa App\Livewire\Concerns\RecebeAnexos. --}}
<div x-data="{ arrastando: false }"
    @paste.window="if ($event.clipboardData && $event.clipboardData.files.length) { $wire.uploadMultiple('novos', $event.clipboardData.files) }"
    @dragover.prevent="arrastando = true" @dragleave.prevent="arrastando = false"
    @drop.prevent="arrastando = false; if ($event.dataTransfer.files.length) { $wire.uploadMultiple('novos', $event.dataTransfer.files) }">
    <label :class="arrastando ? 'border-blue-700 bg-blue-50 dark:bg-blue-950/30' : ''"
        class="flex cursor-pointer items-center gap-4 rounded-xl border border-dashed border-slate-300 bg-slate-50 p-4 hover:bg-slate-100 dark:border-grafite-800 dark:bg-grafite-950 dark:hover:bg-grafite-850">
        <span class="flex size-10 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white dark:border-grafite-800 dark:bg-grafite-900" aria-hidden="true">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
        </span>
        <span>
            <span class="block font-semibold">{{ $titulo ?? 'Anexar print ou arquivo' }}</span>
            <span class="block text-sm text-slate-500 dark:text-zinc-400">Clique, arraste ou cole um print (Ctrl+V). Imagens e PDF até 10 MB, até 5 arquivos.</span>
        </span>
        <input type="file" wire:model="novos" multiple accept="image/png,image/jpeg,image/gif,image/webp,application/pdf" class="sr-only">
    </label>
    <div wire:loading wire:target="novos" class="mt-1 hidden text-sm text-slate-500 dark:text-zinc-400">Enviando arquivo…</div>
    @error('novos.*') <p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
    @error('arquivos') <p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
    @error('arquivos.*') <p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p> @enderror

    @if ($arquivos)
        <ul class="mt-2 flex flex-wrap gap-2">
            @foreach ($arquivos as $i => $arquivo)
                <li wire:key="arquivo-{{ $i }}-{{ $arquivo->getFilename() }}" class="flex items-center gap-2 rounded-lg border border-slate-200 bg-white py-1 pr-1 pl-2 text-sm dark:border-grafite-800 dark:bg-grafite-900">
                    @if (str_starts_with((string) $arquivo->getMimeType(), 'image/') && $arquivo->isPreviewable())
                        <img src="{{ $arquivo->temporaryUrl() }}" alt="" class="size-8 rounded object-cover">
                    @endif
                    <span class="max-w-48 truncate">{{ $arquivo->getClientOriginalName() }}</span>
                    <button type="button" wire:click="removerArquivo({{ $i }})" class="rounded px-1.5 hover:bg-slate-100 dark:hover:bg-grafite-800" aria-label="Remover {{ $arquivo->getClientOriginalName() }}">×</button>
                </li>
            @endforeach
        </ul>
    @endif
</div>
