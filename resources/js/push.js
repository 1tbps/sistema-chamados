// Notificações no celular (Web Push): botão no sininho para ativar/desativar neste
// aparelho. O service worker (public/sw.js) mostra a notificação quando chega.
// No iPhone só funciona com o app instalado na tela inicial (iOS 16.4 ou mais novo).

const token = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

async function enviar(metodo, url, corpo) {
    const resposta = await fetch(url, {
        method: metodo,
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token() },
        body: corpo ? JSON.stringify(corpo) : undefined,
    });
    if (!resposta.ok) throw new Error('HTTP ' + resposta.status);
    return resposta;
}

// Chave do servidor (base64url) → bytes, como o navegador pede
function bytes(base64url) {
    const base64 = (base64url + '='.repeat((4 - (base64url.length % 4)) % 4)).replace(/-/g, '+').replace(/_/g, '/');
    return Uint8Array.from(atob(base64), (c) => c.charCodeAt(0));
}

const ehIphone = () => /iphone|ipad|ipod/i.test(navigator.userAgent);
const instalado = () => window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;

function pushCelular() {
    return {
        // carregando | sem-https | sem-app | sem-suporte | instalar | bloqueado | desligado | ligado
        estado: 'carregando',
        ocupado: false,
        mensagem: '',

        async init() {
            // Aberto por http://: o navegador não liga notificações nem o app
            if (!window.isSecureContext) { this.estado = 'sem-https'; return; }
            if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
                this.estado = ehIphone() && !instalado() ? 'instalar' : 'sem-suporte';
                return;
            }
            if (Notification.permission === 'denied') { this.estado = 'bloqueado'; return; }
            try {
                // Se o service worker não registrar (ex.: certificado não confiável), "ready" nunca termina
                const registro = await Promise.race([
                    navigator.serviceWorker.ready,
                    new Promise((_, falha) => setTimeout(() => falha(new Error('sem service worker')), 8000)),
                ]);
                const inscricao = await registro.pushManager.getSubscription();
                this.estado = inscricao ? 'ligado' : 'desligado';
                // Reenvia ao servidor (o aparelho pode ter sido apagado lá, ou trocado de conta)
                if (inscricao) enviar('POST', '/push/inscricao', inscricao.toJSON()).catch(() => {});
            } catch (e) {
                this.estado = 'sem-app';
            }
        },

        async ativar() {
            this.ocupado = true; this.mensagem = '';
            try {
                const permissao = await Notification.requestPermission();
                if (permissao !== 'granted') { this.estado = permissao === 'denied' ? 'bloqueado' : 'desligado'; return; }
                const { chave } = await (await enviar('GET', '/push/chave')).json();
                const registro = await navigator.serviceWorker.ready;
                const inscricao = await registro.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: bytes(chave) });
                await enviar('POST', '/push/inscricao', inscricao.toJSON());
                this.estado = 'ligado';
                await enviar('POST', '/push/teste');
                this.mensagem = 'Ativadas. Uma notificação de teste chega em alguns segundos.';
            } catch (e) {
                this.mensagem = 'Não foi possível ativar agora. Tente de novo.';
            } finally {
                this.ocupado = false;
            }
        },

        async desativar() {
            this.ocupado = true; this.mensagem = '';
            try {
                const registro = await navigator.serviceWorker.ready;
                const inscricao = await registro.pushManager.getSubscription();
                if (inscricao) {
                    await enviar('DELETE', '/push/inscricao', { endpoint: inscricao.endpoint }).catch(() => {});
                    await inscricao.unsubscribe();
                }
                this.estado = 'desligado';
            } finally {
                this.ocupado = false;
            }
        },
    };
}

window.pushCelular = pushCelular;
document.addEventListener('alpine:init', () => window.Alpine.data('pushCelular', pushCelular));
