// App no celular (PWA): deixa o sistema instalável e mostra uma página amigável sem conexão.
// Não guarda telas nem dados dos chamados: tudo vem sempre do servidor.
// Também recebe as notificações no celular (Web Push, ver resources/js/push.js).
// Ao mudar este arquivo, troque a VERSAO para o navegador apagar o cache antigo.
const VERSAO = 'chamados-v2';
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

// Notificação no celular: o servidor manda {titulo, texto, url, tag, urgente} (App\Notifications\Aviso::toPush).
self.addEventListener('push', (evento) => {
    let dados = {};
    try { dados = evento.data ? evento.data.json() : {}; } catch (e) { dados = { texto: evento.data?.text() }; }
    evento.waitUntil(self.registration.showNotification(dados.titulo || 'Central de Chamados', {
        body: dados.texto || '',
        icon: '/icones/app-192.png',
        badge: '/icones/app-192.png',
        tag: dados.tag || undefined,
        renotify: Boolean(dados.tag),
        requireInteraction: Boolean(dados.urgente),
        vibrate: dados.urgente ? [300, 120, 300, 120, 300] : [200],
        data: { url: dados.url || '/inicio' },
    }));
});

// Tocar na notificação: abre o aviso no app (reaproveita a janela aberta, se houver).
self.addEventListener('notificationclick', (evento) => {
    evento.notification.close();
    const url = new URL(evento.notification.data?.url || '/inicio', self.location.origin).href;
    evento.waitUntil((async () => {
        const janelas = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
        for (const janela of janelas) {
            if (new URL(janela.url).origin === self.location.origin && 'navigate' in janela) {
                await janela.focus();
                return janela.navigate(url);
            }
        }
        return self.clients.openWindow(url);
    })());
});
