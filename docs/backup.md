# Backup e restauração

## O que é feito

- **Quando:** todo dia às 2h, pelo serviço `agendador` (comando `chamados:backup`).
- **O quê:** um arquivo `chamados-AAAA-MM-DD-HHMMSS.tar.gz` com
  - `banco.sql`: o banco de dados inteiro (MariaDB, exportado com `--single-transaction`, sem parar o sistema);
  - `arquivos/`: anexos dos chamados e logotipo (`storage/app`);
  - `LEIA-ME.txt`.
- **Onde:** na pasta `backups/` ao lado do `docker-compose.yml` (ou em `BACKUP_PASTA_HOST` no `.env`).
  Os arquivos ficam legíveis só pelo dono do servidor (grupo `BACKUP_GID`).
- **Quantos:** os últimos 14 (`BACKUP_MANTER`); os mais antigos são apagados.

**Fora do backup, guarde à parte:** o arquivo `.env`. Ele tem a `APP_KEY` (sem ela a senha de
e-mail salva no sistema não pode ser lida), a credencial do Google e as senhas do banco.

## Comandos

```bash
# Backup na hora
docker compose exec -u www-data agendador php artisan chamados:backup

# Listar os backups
docker compose exec -u www-data agendador php artisan chamados:backup --listar
```

## Cópia fora do servidor

Um backup que fica só no mesmo servidor não protege contra perda do disco. Copie a pasta
`backups/` com frequência para outro lugar (um disco externo ou um armazenamento seu na nuvem).
Exemplo com um disco montado em `/media/backup`:

```bash
rsync -a --delete backups/ /media/backup/central-de-chamados/
```

## Restaurar

Testado em 16/11/2026: o backup restaurado num banco separado teve os mesmos números de chamados,
pessoas e setores do original.

1. Suba o sistema (com o `.env` original): `docker compose up -d --build`
2. Descompacte o backup:
   ```bash
   mkdir /tmp/restaurar && tar -xzf backups/chamados-AAAA-MM-DD-HHMMSS.tar.gz -C /tmp/restaurar
   ```
3. **Banco** (substitui os dados atuais):
   ```bash
   docker compose exec -T db sh -c 'mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" chamados' < /tmp/restaurar/banco.sql
   ```
4. **Arquivos** (anexos e logotipo):
   ```bash
   docker compose cp /tmp/restaurar/arquivos/. app:/var/www/html/storage/app/
   docker compose exec app chown -R www-data:www-data storage/app
   ```
5. Limpe o cache das configurações e reinicie: `docker compose exec app php artisan cache:clear && docker compose restart`
6. Apague a pasta temporária: `rm -rf /tmp/restaurar`
