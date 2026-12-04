// Alertas de aviso novo: toast na tela, som e título da aba piscando.
// O sininho (App\Livewire\Sininho) confere a cada 15 s e dispara "avisos-novos"
// com os avisos que chegaram. Som: Web Audio (sem arquivo); o navegador só deixa
// tocar depois que a pessoa clica ou digita algo na página.

const CHAVE_SOM = 'avisos-som';

function somLigado() {
    try { return localStorage.getItem(CHAVE_SOM) !== 'nao'; } catch (e) { return true; }
}

function ligarSom(ligado) {
    try { localStorage.setItem(CHAVE_SOM, ligado ? 'sim' : 'nao'); } catch (e) { /* navegação privada */ }
    if (ligado) tocar('normal');
}

// ---- Som ----

let audio = null;

function contexto() {
    const Ctx = window.AudioContext || window.webkitAudioContext;
    if (!Ctx) return null;
    audio ??= new Ctx();
    if (audio.state === 'suspended') audio.resume().catch(() => {});
    return audio;
}

// Libera o áudio na primeira interação (regra dos navegadores).
['pointerdown', 'keydown'].forEach((evento) =>
    window.addEventListener(evento, () => contexto(), { once: true, capture: true }));

function nota(ctx, frequencia, inicio, duracao, volume = 0.18) {
    const osc = ctx.createOscillator();
    const ganho = ctx.createGain();
    osc.type = 'sine';
    osc.frequency.value = frequencia;
    ganho.gain.setValueAtTime(0.0001, inicio);
    ganho.gain.exponentialRampToValueAtTime(volume, inicio + 0.02);
    ganho.gain.exponentialRampToValueAtTime(0.0001, inicio + duracao);
    osc.connect(ganho).connect(ctx.destination);
    osc.start(inicio);
    osc.stop(inicio + duracao + 0.05);
}

/** "urgente": toque insistente (3 vezes); demais: duas notas curtas, subindo. */
function tocar(tipo) {
    if (!somLigado()) return;
    const ctx = contexto();
    if (!ctx || ctx.state !== 'running') return;
    const t = ctx.currentTime + 0.02;
    if (tipo === 'urgente') {
        for (let i = 0; i < 3; i++) {
            nota(ctx, 988, t + i * 0.45, 0.14, 0.25);
            nota(ctx, 1319, t + i * 0.45 + 0.16, 0.2, 0.25);
        }
    } else {
        nota(ctx, 660, t, 0.16);
        nota(ctx, 880, t + 0.17, 0.26);
    }
}

// ---- Título da aba piscando ----

let tituloOriginal = document.title;
let pendentes = 0;
let pisca = null;

function piscarTitulo(quantos) {
    if (document.visibilityState === 'visible' && document.hasFocus()) return;
    if (!pisca) tituloOriginal = document.title;
    pendentes += quantos;
    clearInterval(pisca);
    let alterna = true;
    const texto = () => `🔔 (${pendentes}) ${pendentes === 1 ? 'Novo aviso' : 'Novos avisos'}`;
    document.title = texto();
    pisca = setInterval(() => {
        alterna = !alterna;
        document.title = alterna ? texto() : tituloOriginal;
    }, 1000);
}

function pararTitulo() {
    if (!pisca) return;
    clearInterval(pisca);
    pisca = null;
    pendentes = 0;
    document.title = tituloOriginal;
}

window.addEventListener('focus', pararTitulo);
document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'visible' && document.hasFocus()) pararTitulo();
});

// ---- Toast ----

const ICONES = {
    chamado_aberto: '<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.5 5.1 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.5-6.9A2 2 0 0 0 16.8 4H7.2a2 2 0 0 0-1.7 1.1z"/>',
    sla_estourado: '<circle cx="12" cy="13" r="8"/><path d="M12 9v4l2 2"/><path d="M5 3 2 6"/><path d="m22 6-3-3"/>',
    padrao: '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.9 1.9 0 0 0 3.4 0"/>',
};

function caixaDeToasts() {
    let caixa = document.getElementById('toasts');
    if (!caixa) {
        caixa = document.createElement('div');
        caixa.id = 'toasts';
        caixa.setAttribute('aria-live', 'polite');
        caixa.className = 'pointer-events-none fixed inset-x-4 bottom-4 z-50 flex flex-col items-end gap-3 sm:inset-x-auto sm:right-6 sm:bottom-6';
        document.body.appendChild(caixa);
    }
    return caixa;
}

function mostrarToast(aviso) {
    const urgente = aviso.prioridade === 'urgente' || aviso.tipo === 'sla_estourado';
    const toast = document.createElement('div');
    toast.setAttribute('role', urgente ? 'alert' : 'status');
    toast.className = 'pointer-events-auto flex w-full max-w-sm translate-y-2 items-start gap-3 rounded-xl border bg-white p-4 text-slate-900 opacity-0 shadow-xl transition duration-300 dark:bg-grafite-850 dark:text-zinc-100 '
        + (urgente ? 'border-orange-300 dark:border-orange-800' : 'border-slate-200 dark:border-grafite-800');

    const icone = document.createElement('span');
    icone.className = 'flex size-9 shrink-0 items-center justify-center rounded-lg '
        + (urgente ? 'bg-orange-100 text-orange-700 dark:bg-orange-950/60 dark:text-orange-300' : 'bg-blue-50 text-blue-700 dark:bg-blue-950/50 dark:text-blue-300');
    icone.innerHTML = `<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${ICONES[aviso.tipo] ?? ICONES.padrao}</svg>`;

    const link = document.createElement('a');
    link.href = aviso.url;
    link.className = 'min-w-0 flex-1';
    const titulo = document.createElement('span');
    titulo.className = 'block text-sm font-semibold';
    titulo.textContent = aviso.titulo;
    const texto = document.createElement('span');
    texto.className = 'mt-0.5 line-clamp-3 block text-sm text-slate-600 dark:text-zinc-400';
    texto.textContent = aviso.texto;
    link.append(titulo, texto);

    const fechar = document.createElement('button');
    fechar.type = 'button';
    fechar.className = 'shrink-0 rounded-md p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-grafite-800 dark:hover:text-zinc-200';
    fechar.setAttribute('aria-label', 'Fechar aviso');
    fechar.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>';

    toast.append(icone, link, fechar);
    caixaDeToasts().appendChild(toast);
    requestAnimationFrame(() => toast.classList.remove('translate-y-2', 'opacity-0'));

    const remover = () => {
        toast.classList.add('opacity-0');
        setTimeout(() => toast.remove(), 300);
    };
    fechar.addEventListener('click', remover);

    // Some sozinho depois de um tempo (urgente fica mais); pausa com o mouse em cima.
    let restante = urgente ? 30000 : 10000;
    let inicio = Date.now();
    let timer = setTimeout(remover, restante);
    toast.addEventListener('mouseenter', () => { clearTimeout(timer); restante -= Date.now() - inicio; });
    toast.addEventListener('mouseleave', () => { inicio = Date.now(); timer = setTimeout(remover, Math.max(restante, 3000)); });
}

// ---- Ligação com o sininho ----

window.addEventListener('avisos-novos', (evento) => {
    const avisos = evento.detail?.avisos ?? [];
    if (!avisos.length) return;
    avisos.forEach(mostrarToast);
    tocar(avisos.some((a) => a.prioridade === 'urgente' || a.tipo === 'sla_estourado') ? 'urgente' : 'normal');
    piscarTitulo(avisos.length);
});

window.alertas = { somLigado, ligarSom, tocar, mostrarToast };
