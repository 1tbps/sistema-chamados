#!/bin/sh
# Prepara o container antes de ligar o servidor web.
set -e
cd /var/www/html

# Pastas de trabalho (o volume de dados pode vir vazio na primeira vez)
mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions \
         storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

# Chave de criptografia: usa a do .env; se estiver vazia, gera uma e guarda no volume
if [ -z "$APP_KEY" ]; then
  KEY_FILE=storage/app/.app_key
  if [ ! -s "$KEY_FILE" ]; then
    php -r 'echo "base64:".base64_encode(random_bytes(32));' > "$KEY_FILE"
    chown www-data:www-data "$KEY_FILE"
    chmod 600 "$KEY_FILE"
    echo "Chave da aplicação gerada e guardada em $KEY_FILE"
  fi
  APP_KEY=$(cat "$KEY_FILE")
  export APP_KEY
fi

# Banco de dados: espera ficar disponível e aplica as migrations
# (o serviço agendador pula esta parte; quem migra é o app)
if [ "$PULAR_MIGRATIONS" != "1" ]; then
tentativas=0
until runuser -u www-data -- php artisan migrate --force --no-interaction; do
  tentativas=$((tentativas + 1))
  if [ "$tentativas" -ge 30 ]; then
    echo "Não foi possível conectar ao banco de dados. Confira as variáveis DB_* do .env."
    exit 1
  fi
  echo "Aguardando o banco de dados... ($tentativas/30)"
  sleep 2
done
fi

# Pasta de backups (serviço agendador): escrita pelo www-data e legível pelo grupo
# do dono do servidor (BACKUP_GID, padrão 1000); setgid faz os arquivos herdarem o grupo.
if [ -d /backups ]; then
  chown www-data:"${BACKUP_GID:-1000}" /backups
  chmod 2750 /backups
fi

# Link público para anexos
[ -L public/storage ] || ln -s ../storage/app/public public/storage

exec "$@"
