// Botão "Claro / Escuro": troca o tema e lembra a escolha neste navegador.
document.addEventListener('click', (evento) => {
    const botao = evento.target.closest('[data-alternar-tema]');
    if (!botao) return;
    const html = document.documentElement;
    const novo = html.dataset.theme === 'dark' ? 'light' : 'dark';
    html.dataset.theme = novo;
    try { localStorage.setItem('tema', novo); } catch (e) { /* navegação privada */ }
});
