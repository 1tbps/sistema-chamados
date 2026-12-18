import './alertas';
import './push';

// App no celular (PWA): o service worker deixa o sistema instalável na tela inicial
// e mostra a página "sem conexão" fora da rede. Só funciona em HTTPS (ou localhost).
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
}

// Botão "Claro / Escuro": troca o tema e lembra a escolha (no navegador e, se
// a pessoa estiver logada, na conta dela).
document.addEventListener('click', (evento) => {
    const botao = evento.target.closest('[data-alternar-tema]');
    if (!botao) return;
    const html = document.documentElement;
    const novo = html.dataset.theme === 'dark' ? 'light' : 'dark';
    html.dataset.theme = novo;
    try { localStorage.setItem('tema', novo); } catch (e) { /* navegação privada */ }

    const url = botao.dataset.salvarTema;
    const token = document.querySelector('meta[name="csrf-token"]')?.content;
    if (url && token) {
        fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, Accept: 'application/json' },
            body: JSON.stringify({ tema: novo === 'dark' ? 'escuro' : 'claro' }),
        }).catch(() => {});
    }
});
