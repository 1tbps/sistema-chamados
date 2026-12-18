// App no celular (PWA): deixa o sistema instalável e mostra uma página amigável sem conexão.
// Não guarda telas nem dados dos chamados: tudo vem sempre do servidor.
// Ao mudar este arquivo, troque a VERSAO para o navegador apagar o cache antigo.
const VERSAO = 'chamados-v1';
const OFFLINE = '/offline.html';
const PRECARREGAR = [OFFLINE, '/icones/app-192.png', '/favicon.svg'];

self.addEventListener('install', (evento) => {
    evento.waitUntil(caches.open(VERSAO).then((cache) => cache.addAll(PRECARREGAR)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (evento) => {
    evento.waitUntil(
        caches.keys()
            .then((nomes) => Promise.all(nomes.filter((nome) => nome !== VERSAO).map((nome) => caches.delete(nome))))
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (evento) => {
    const pedido = evento.request;
    if (pedido.method !== 'GET') return;
    const url = new URL(pedido.url);
    if (url.origin !== self.location.origin) return;

    // Telas: sempre do servidor; sem conexão, a página de aviso.
    if (pedido.mode === 'navigate') {
        evento.respondWith(fetch(pedido).catch(() => caches.match(OFFLINE)));
        return;
    }

    // CSS e JS montados pelo Vite têm o nome com hash (nunca mudam): podem ficar no cache.
    if (url.pathname.startsWith('/build/')) {
        evento.respondWith(
            caches.match(pedido).then((guardado) => guardado || fetch(pedido).then((resposta) => {
                if (resposta.ok) {
                    const copia = resposta.clone();
                    caches.open(VERSAO).then((cache) => cache.put(pedido, copia));
                }
                return resposta;
            })),
        );
    }
});
