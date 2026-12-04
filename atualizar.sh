#!/usr/bin/env bash
# Atualiza a Central de Chamados neste servidor:
# internet liberada -> backup -> código novo do GitHub -> montagem -> conferência.
# Uso: ./atualizar.sh   (na pasta do projeto)
set -uo pipefail
cd "$(dirname "$0")"

erro() { echo; echo "ERRO: $*"; echo "Nada foi alterado no sistema em funcionamento."; exit 1; }

# Endereço do portal de autenticação da rede (opcional), no .env:
#   PORTAL_INTERNET=http://endereco-do-portal/login
PORTAL=$(grep -E '^PORTAL_INTERNET=' .env 2>/dev/null | head -1 | cut -d= -f2- | tr -d '"' || true)

internet_ok() {
  # Qualquer resposta do Docker Hub serve; erro de certificado ou timeout = bloqueado.
  curl -sS -o /dev/null --max-time 15 https://auth.docker.io/token 2>/dev/null
}

if [ -d .git/rebase-merge ] || [ -d .git/rebase-apply ]; then
  erro "há um 'git pull' parado no meio (rebase). Termine-o antes (git status mostra o que falta)."
fi

echo "1/5 Verificando a internet..."
if ! internet_ok; then
  echo "    A internet está bloqueada pelo portal da rede."
  if [ -n "$PORTAL" ]; then
    echo "    Abrindo o portal: faça o login e saia com a tecla q."
    sleep 2
    if command -v lynx >/dev/null; then lynx "$PORTAL"; else links "$PORTAL"; fi
  else
    echo "    Autentique o portal pelo lynx ou links e rode de novo."
    echo "    (Dica: coloque PORTAL_INTERNET=<endereço do portal> no .env para eu abrir sozinho.)"
    exit 1
  fi
  internet_ok || erro "a internet continua bloqueada. Autentique o portal e rode de novo."
fi
echo "    Internet liberada."

echo "2/5 Fazendo o backup..."
if ! docker compose exec -T -u www-data agendador php artisan chamados:backup; then
  echo "    Não foi possível fazer o backup (o sistema está desligado?)."
  read -r -p "    Continuar sem backup? (s/N) " resp
  [ "$resp" = "s" ] || [ "$resp" = "S" ] || erro "atualização cancelada."
fi

echo "3/5 Baixando o código novo do GitHub..."
git pull --rebase --autostash || erro "o 'git pull' parou em um conflito. Resolva (ou peça ao claude) e rode de novo."
git push -q || echo "    Aviso: não consegui enviar os commits deste servidor ao GitHub."

echo "4/5 Montando a nova versão (pode levar alguns minutos)..."
docker compose up -d --build || erro "a montagem falhou; o sistema continua na versão anterior. Veja a mensagem acima."

echo "5/5 Situação dos serviços:"
docker compose ps
echo
echo "Pronto. Confira no navegador e em /status (só administradores)."
