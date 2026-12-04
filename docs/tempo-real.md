# Avisos em tempo real

Decisão do Fernando (04/12/2026): as telas da equipe de TI **não devem se atualizar
por tempo** (`wire:poll`). Elas se atualizam **quando algo muda** — chamado novo,
assumido, transferido, respondido, resolvido, mesclado — e o chamado novo dispara
um alerta com **notificação na tela, título da aba piscando e som**.

## Como funciona

O servidor avisa os navegadores no instante da mudança, por WebSocket, usando o
**Laravel Reverb** (servidor WebSocket oficial do Laravel) e o **Laravel Echo** no
navegador. Nada fica perguntando ao servidor de tempos em tempos.

```
Chamado muda no banco ──► evento Laravel ──► Reverb ──► navegadores conectados
                                                         ├─ Livewire atualiza a fila, o painel e o sininho
                                                         └─ chamado novo: som, notificação e título piscando
```

## Infraestrutura

- **Serviço novo `tempo-real`** no `docker-compose.yml`, com a mesma imagem do app,
  rodando `php artisan reverb:start --host=0.0.0.0 --port=8080` como `www-data`
  (igual aos serviços `agendador` e `fila`). No `docker-compose.prod.yml`, usar a
  imagem de produção.
- **Caddy** (os dois arquivos: `docker/Caddyfile` e `docker/Caddyfile.interno`):
  rotear `/app/*` e `/apps/*` para `tempo-real:8080` antes do `reverse_proxy app:80`.
  Assim o WebSocket usa o mesmo endereço e a mesma porta da página, funcionando em
  `http://` (ws) e `https://` (wss), pelo nome ou pelo IP, sem abrir porta nova.
- **Desenvolvimento** (sem Caddy): expor o Reverb em uma porta própria, por exemplo
  `8081:8080`.
- **Configuração no navegador em tempo de execução, não em tempo de build.** A chave
  pública do Reverb e a porta vão para a página por uma `<meta>` no
  `layouts/base.blade.php` (a imagem é compilada sem `.env`, então variáveis
  `VITE_REVERB_*` não servem). O Echo usa `window.location.hostname`, a porta da
  página (ou a da meta, no desenvolvimento) e `forceTLS` conforme `location.protocol`.
- `.env`: `BROADCAST_CONNECTION=reverb`, `REVERB_APP_ID`, `REVERB_APP_KEY`,
  `REVERB_APP_SECRET` (gerar no `entrypoint.sh` e guardar no volume, como a
  `APP_KEY`, se estiverem vazios), `REVERB_HOST=tempo-real`, `REVERB_PORT=8080`,
  `REVERB_SCHEME=http` (o app fala com o Reverb pela rede interna do Docker).
- Atualizar `docs/implantacao.md`, o modo sem Docker e o `AGENTS.md` (logs do
  serviço `tempo-real`).

## Canais e eventos

| Canal (privado) | Quem pode ouvir | Uso |
| --- | --- | --- |
| `equipe-ti` | Perfil diferente de funcionário, cadastro ativo | Fila, painel, cadastros pendentes e alertas de chamado novo |
| `App.Models.User.{id}` | O próprio usuário | Sininho (notificações do Laravel) |
| `chamado.{id}` | Equipe de TI e o solicitante do chamado | Tela do chamado da TI e acompanhamento no portal |

- **`FilaAlterada`** — disparado por um *observer* do `Chamado` quando muda o que
  aparece na fila (criação, situação, atendente, prioridade, mesclagem, exclusão).
  Envia só o necessário (id, número, tipo da mudança). Despachar **depois do commit**
  (`ShouldDispatchAfterCommit`) e de forma imediata (`ShouldBroadcastNow`), para não
  depender do serviço `fila`.
- **`ChamadoAberto`** — chamado novo: número, assunto, prioridade, setor, solicitante
  e link. É ele que toca o som e mostra a notificação.
- **`ChamadoAtualizado`** no canal `chamado.{id}` — nova mensagem, mudança de
  situação ou de atendente naquele chamado.
- **Sininho:** acrescentar `broadcast` ao `via()` da notificação `Aviso`, para o
  sininho atualizar na hora.
- **Cadastro pendente:** evento no `equipe-ti` para a tela de cadastros.

## Telas

- Trocar os `wire:poll` por ouvintes do Livewire (`#[On('echo-private:...')]`) que
  dão `$refresh` no componente: `livewire/sininho`, `painel/fila`, `painel/dashboard`,
  `painel/cadastros`, `painel/atendimento-chamado` (canal do chamado) e
  `portal/acompanhar-chamado` (canal do chamado).
- **Atualizar o componente, não recarregar a página inteira.** Um recarregamento
  apagaria o texto que o técnico estiver digitando numa resposta.
- **Reconexão:** se a conexão cair (reinício do servidor, rede, portal de
  autenticação) e voltar, atualizar uma vez todos os componentes da tela, para
  recuperar o que mudou nesse intervalo. Mostrar um indicador discreto no cabeçalho
  ("ao vivo" / "reconectando…").

## Alertas de chamado novo (só para a equipe de TI)

- **Botão "Ativar alertas"** no cabeçalho do painel. Um clique libera o som (o
  navegador bloqueia áudio antes de uma interação) e pede a permissão de notificação.
  Preferência guardada no navegador.
- **Som** gerado pela Web Audio API (sem arquivo de áudio): duas notas curtas para
  baixa, normal e alta; toque insistente, repetido três vezes, para urgente.
- **Notificação do sistema** (Notification API) com número, assunto, prioridade e
  setor; o clique abre o chamado. Só funciona em `https://` ou `localhost`: em
  `http://`, pular sem erro e manter som e título.
- **Título da aba piscando** entre o nome do sistema e "🔔 (N) Novo chamado" até a
  janela ganhar foco.
- **Destaque** da linha do chamado novo na fila por alguns segundos.
- **Quem fez a ação não é alertado** (como já faz `App\Support\Avisos`): usar
  `->toOthers()` e o `X-Socket-ID` do Echo.
- **Ajustes por técnico:** som liga/desliga, prioridade mínima para alertar e não
  alertar sobre chamados já assumidos por outro técnico.

## Testes

- Testes automatizados: eventos disparados nas mudanças certas (`Event::fake()`),
  autorização dos canais (funcionário não ouve `equipe-ti`; solicitante só ouve o
  próprio chamado).
- Teste manual: dois navegadores, um no portal e outro no painel da TI. Abrir um
  chamado no portal precisa atualizar a fila e tocar o alerta no painel na hora,
  pelo `http://` e pelo `https://`, por nome e por IP.
