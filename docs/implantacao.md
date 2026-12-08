# Implantação

O sistema roda em qualquer máquina com Docker (Proxmox, servidor do site) e, se preciso, também
sem Docker, numa hospedagem com PHP e MySQL/MariaDB. Os dados passam de um lugar para o outro
pelo backup (`docs/backup.md`).

| Onde | Como | HTTPS |
| --- | --- | --- |
| **Proxmox** (início) | Docker numa VM ou num container LXC | Caddy automático (público ou só interno) |
| **Servidor do site com Docker** (VPS) | Igual ao Proxmox | Caddy automático |
| **Hospedagem compartilhada** (sem Docker) | PHP 8.4 + cron | O da própria hospedagem |

## 1. Proxmox

### A máquina

- **Recomendado: uma VM** Debian 12 ou Ubuntu 24.04 com 2 vCPU, 4 GB de RAM e 30 GB de disco.
  Docker em VM é o caminho que o próprio Proxmox recomenda.
- **Ou um container LXC** (mais leve): Debian 12, **não privilegiado**, com as opções
  `nesting=1` e `keyctl=1` ligadas (Opções › Recursos/Features). Sem elas o Docker não roda
  dentro do LXC.
- Dê à máquina um **IP fixo** na rede (reserva no DHCP ou IP estático).

### Instalar o Docker

```bash
apt update && apt install -y docker.io docker-compose-v2 git
```

### Copiar o sistema

O repositório é privado. Na máquina nova, crie uma chave e cadastre-a como *deploy key* (só
leitura) no GitHub, ou copie a pasta do projeto pronta:

```bash
git clone git@github.com:SEU-USUARIO/sistema-chamados.git /opt/central-chamados
cd /opt/central-chamados
cp .env.producao.example .env
nano .env   # preencha: APP_URL, DOMINIO, senhas do banco, Google
```

### Escolher o tipo de endereço

**A) Endereço público** (ex.: `chamados.seudominio.com.br`), acessível de fora:
1. No DNS do domínio, crie um registro **A** apontando para o IP público que chega até a VM.
2. No roteador/firewall, encaminhe as portas **80 e 443** para a VM.
3. No `.env`: `DOMINIO=chamados.seudominio.com.br` e `CADDYFILE=Caddyfile`.
   O certificado do Let's Encrypt é obtido e renovado sozinho.

**B) Só na rede interna:**
1. Crie um nome no DNS interno (ou use o IP) apontando para a VM.
2. No `.env`: `DOMINIO=<nome ou IP>` e `CADDYFILE=Caddyfile.interno`.
   Para o sistema responder também pelo nome do servidor, informe os nomes em
   `OUTROS_NOMES` (ex.: `OUTROS_NOMES="SMSPMPC002 SMSPMPC002.rede.sp"`) e crie o registro
   no DNS do AD, para os outros computadores acharem o nome. Num servidor DNS do Windows:
   ```powershell
   Add-DnsServerResourceRecordA -ZoneName rede.sp -Name SMSPMPC002 -IPv4Address 10.21.176.8 -CreatePtr
   ```
   Sem acesso ao DNS do AD, o próprio servidor pode anunciar o nome na rede local
   (só para computadores da mesma rede/faixa de IP; é o que está ligado no SMSPMPC002):
   - LLMNR e mDNS pelo systemd-resolved: `/etc/systemd/resolved.conf.d/anunciar-nome.conf`
     e `/etc/systemd/network/eth0.network.d/anunciar-nome.conf` (`LLMNR=yes`,
     `MulticastDNS=yes`; arquivos à parte porque o `eth0.network` é gerado pelo Proxmox).
   - NetBIOS pelo Samba, só o `nmbd` (`netbios name = SMSPMPC002` em `/etc/samba/smb.conf`);
     o compartilhamento de arquivos fica desligado: `systemctl mask smbd samba-ad-dc`.
   - Teste a partir de outra máquina Linux: `nmblookup SMSPMPC002`; no Windows, abra
     `http://SMSPMPC002`.
3. O Caddy gera um certificado próprio. Para os navegadores não avisarem, instale a raiz nos
   computadores (por política de grupo, se houver):
   ```bash
   docker compose cp caddy:/data/caddy/pki/authorities/local/root.crt ./raiz-central-chamados.crt
   ```
4. O sistema responde em `http://` e em `https://`, sem redirecionar um para o outro.
   Pelo `http://` não há aviso de certificado, mas a senha (inclusive a do AD) passa
   sem criptografia pela rede; prefira o `https://` com a raiz instalada. Para aceitar
   o login pelo `http://`, o `.env` precisa de `SESSION_SECURE_COOKIE=false`.

**C) Só na rede interna, com a CA própria da TI** (a mesma do Proxmox e do PBS; é o que
está em uso no SMSPMPC002). Assim os computadores instalam uma única raiz para tudo:
1. No servidor onde fica a CA, emita o certificado com o IP e **todos** os nomes usados
   (`DOMINIO` e `OUTROS_NOMES`) em `subjectAltName`, por exemplo
   `IP:10.21.176.8,DNS:SMSPMPC002,DNS:SMSPMPC002.rede.sp`.
2. Copie para a pasta `certs/` do projeto (fora do Git) com os nomes `chamados.crt` e
   `chamados.key`, e proteja a chave: `chmod 600 certs/chamados.key`.
3. No `.env`: `CADDYFILE=Caddyfile.ca-propria` e `docker compose up -d caddy`.
4. Nos computadores, instale só a raiz da CA (`certutil -addstore -f Root raiz.crt`).
5. Ao renovar o certificado, troque os dois arquivos e rode `docker compose restart caddy`.
   O Caddy não lê o arquivo novo sozinho.
6. Como no B, responde em `http://` e `https://`. Quando a raiz estiver em todos os
   computadores, tire o `auto_https disable_redirects` e o bloco `http://` do
   `Caddyfile.ca-propria` para levar todos ao HTTPS (e use `SESSION_SECURE_COOKIE=true`).

**Atenção ao IP e ao nome da máquina** dos chamados: só funcionam se os computadores acessarem o
sistema **pela rede interna**. Pela internet, todos aparecem com o IP público da rede.

### Google (login)

No Google Cloud › Credenciais › o ID do cliente OAuth do sistema:
- **Origens JavaScript autorizadas:** `https://<seu endereço>`
- **URIs de redirecionamento autorizados:** `https://<seu endereço>/auth/google/callback`

Pode manter os de `localhost` para o desenvolvimento junto.

### Subir

```bash
docker compose -f docker-compose.yml -f docker-compose.prod.yml up -d --build
```

Na primeira vez:

```bash
# Seu acesso de administrador (entre depois com essa conta Google)
docker compose exec app php artisan chamados:admin seu-email@dominio
```

Depois, pelo sistema: Configurações › E-mails (conta que envia), Pessoas e acesso (domínios
corporativos, ramal da TI), Aparência, Prazos (SLA) e feriados.

**Não rode** `migrate:fresh --seed` em produção: ele apaga o banco e coloca dados de exemplo.

### Backup

Automático todo dia às 2h em `backups/`. Copie essa pasta para fora da máquina com frequência
(veja `docs/backup.md`). Guarde também o `.env` num lugar seguro.

### Atualizar para uma versão nova

Rode na pasta do projeto. No SMSPMPC002 ela é **`/root/sistema-chamados`**; em outra
máquina, descubra com `docker compose ls` (coluna CONFIG FILES).

O jeito mais simples é o script, que faz tudo em ordem e para sem mexer no sistema
se algo der errado:

```bash
cd /root/sistema-chamados
./atualizar.sh
```

Ele confere a internet (e abre o portal da rede se ela estiver bloqueada, quando
`PORTAL_INTERNET=<endereço do portal>` estiver no `.env`), faz o backup, baixa o
código novo com `git pull --rebase`, envia ao GitHub os commits feitos no servidor,
monta a nova versão e mostra a situação dos serviços.

Os mesmos passos, à mão:

```bash
cd /root/sistema-chamados
docker compose exec -u www-data agendador php artisan chamados:backup   # antes de tudo
git pull
docker compose -f docker-compose.yml -f docker-compose.prod.yml up -d --build
```

As migrations rodam sozinhas ao subir.

## 2. Servidor do site com Docker (VPS)

Mesmos passos do Proxmox, com o endereço público (opção A). Para **mudar do Proxmox para o
site**: faça um backup no Proxmox, suba o sistema no servidor novo com o mesmo `.env` (a
`APP_KEY` precisa ser a mesma) e restaure o backup (`docs/backup.md`). Depois aponte o DNS para o
servidor novo e atualize o endereço no Google.

## 3. Hospedagem compartilhada (sem Docker)

Funciona, com algumas limitações. A hospedagem precisa ter:

- PHP **8.4** com as extensões `pdo_mysql`, `intl`, `gd`, `zip`, `bcmath`, `exif`, `mbstring`;
- MariaDB 10.6+ ou MySQL 8 (a busca usa índice FULLTEXT);
- acesso por SSH com Composer, ou envio da pasta `vendor` pronta;
- **cron a cada minuto**;
- poder apontar o domínio (ou subdomínio) para a pasta `public/`.

Passos:

1. Envie o projeto para fora da pasta pública (ex.: `~/central-chamados`) e aponte o
   (sub)domínio para `~/central-chamados/public`.
2. `composer install --no-dev --optimize-autoloader`
3. Os arquivos de tela já compilados (`public/build`) precisam ir junto: gere com
   `npm ci && npm run build` no seu computador e envie a pasta.
4. `.env` a partir do `.env.producao.example`, com `DB_HOST` da hospedagem,
   `FILA_PELO_AGENDADOR=true` e `BACKUP_DIR` numa pasta sua fora do `public`. Depois
   `php artisan key:generate`.
5. `php artisan migrate --force` e `php artisan storage:link`
6. Cron (painel da hospedagem):
   ```
   * * * * * cd ~/central-chamados && php artisan schedule:run >> /dev/null 2>&1
   ```
   Ele cuida do SLA, dos e-mails (fila) e do backup das 2h.
7. Use o HTTPS da própria hospedagem. Se ela tiver um proxy na frente, informe os IPs dele em
   `TRUSTED_PROXIES`.

Limitações: o backup depende de a hospedagem ter `mysqldump` e `tar` (se não tiver, use o backup
da própria hospedagem); os e-mails saem com até 1 minuto de atraso; o IP/nome da máquina de quem
abre o chamado não serve para nada fora da rede interna.
