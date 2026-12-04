# Instruções para o agente (Claude Code)

Sistema de chamados em **PHP / Laravel + Livewire**, banco **MariaDB**, empacotado
em container **Docker**. Textos e interface em **português do Brasil**. Código
fechado e proprietário — ver `LICENSE`. Autor: Fernando José Ardezzoni.

As telas aprovadas estão em `design/telas/` (imagens). As decisões do projeto e o
SLA estão no documento do plano, linkado no `README.md`.

## Como rodar e testar

Tudo roda em Docker; não é preciso PHP, Composer ou Node instalados na máquina.

- Subir ou atualizar após mudanças: `docker compose up -d --build`. No servidor, para
  trazer código do GitHub e atualizar com backup, use `./atualizar.sh`.
- **Neste servidor (produção, com Caddy e usuários reais, pasta `/root/sistema-chamados`)** o `.env` tem
  `COMPOSE_FILE=docker-compose.yml:docker-compose.prod.yml`, então `docker compose` já usa
  os dois arquivos. Sem isso, passe `-f docker-compose.yml -f docker-compose.prod.yml`:
  só com o arquivo base o Caddy fica preso na rede antiga e o app não sobe. Aqui nunca rode `migrate:fresh` (apaga o banco real).
- A imagem de produção não tem as dependências de desenvolvimento (sem phpunit). Para
  testar, use uma imagem à parte, sem rede (os testes usam SQLite em memória):
  `docker build --build-arg COMPOSER_FLAGS= -t chamados-teste .` e
  `docker run --rm --network none --entrypoint php chamados-teste artisan test`
- Logs: `docker compose logs -f app` (e `agendador`, que roda as tarefas agendadas, como `chamados:verificar-sla`, e `fila`, que envia os e-mails)
- Artisan, Composer e testes: `docker compose exec app php artisan ...`,
  `docker compose exec app composer ...`, `docker compose exec app php artisan test`
- Dados de exemplo (só desenvolvimento, apaga o banco): `docker compose exec app php artisan migrate:fresh --seed`
- O endereço principal (http://localhost:8080) leva ao login. A verificação do ambiente (app e banco ok) fica em `/status`, só para administradores.
- Só os artigos de exemplo da base e as respostas prontas de exemplo (não apaga nada):
  `docker compose exec app php artisan db:seed --class=BaseConhecimentoSeeder`
- Login: http://localhost:8080/login (Google; credenciais `GOOGLE_*` no `.env`).
  - Tornar alguém administrador (antes ou depois do 1º login):
    `docker compose exec app php artisan chamados:admin email@exemplo.com`
  - Domínios corporativos (entram sem aprovação): `docker compose exec app php artisan chamados:dominio dominio.gov.br`
- Backup: diário às 2h na pasta `backups/`; na hora: `docker compose exec -u www-data agendador php artisan chamados:backup`. Restauração em `docs/backup.md`.
- Os testes usam SQLite em memória; o `phpunit.xml` força isso com `force="true"` e
  `<server>`, porque o container já define `DB_*` do banco real. Não remova, ou os
  testes apagam o banco de desenvolvimento.

O modelo do banco está em `docs/banco-de-dados.md`; ao mudar tabelas, atualize-o
junto. Valores fixos (status, prioridade, perfil) ficam em `app/Enums`.

O código fica dentro da imagem, então mudanças no código só aparecem depois de
`docker compose up -d --build`. Ao adicionar pacotes com Composer ou npm, atualize
`composer.json`/`package.json` e reconstrua a imagem.

## Acompanhamento do progresso

A fonte única da verdade do progresso é **`progresso/dados.json`**. A partir dele,
`progresso/gerar.py` gera dois arquivos (não edite estes dois à mão):

- `ROADMAP.md` — checklist legível, na raiz, que abre no GitHub.
- `progresso/index.html` — painel visual com a porcentagem concluída, que o
  Fernando abre no navegador para acompanhar.

Cada tarefa em `dados.json` tem um estado: `a_fazer`, `fazendo` ou `feito`.

## Fluxo de trabalho em loop (/loop)

Quando o Fernando acionar **/loop**, trabalhe assim, repetindo o ciclo até acabar
a fase atual ou ele pedir para parar:

1. Leia `progresso/dados.json` e escolha a próxima tarefa `a_fazer` (respeitando a
   ordem das fases). Se já houver uma `fazendo`, continue essa.
2. Marque-a como `fazendo` em `dados.json` e rode `python3 progresso/gerar.py`.
3. Implemente a tarefa por completo e, quando der, teste.
4. Só então marque-a como `feito` em `dados.json` e rode `python3 progresso/gerar.py` de novo.
5. Faça um commit com mensagem curta descrevendo o que foi feito e envie para o
   GitHub (`git pull --rebase` e depois `git push`), para o repositório não divergir
   do que o Fernando ou outros agentes enviam de fora.
6. Volte ao passo 1.

Regras:

- Só **uma** tarefa `fazendo` por vez.
- Nunca marque `feito` sem a tarefa realmente pronta. Se travar, deixe como
  `fazendo`, explique o que faltou e pare — não marque como concluída.
- Se descobrir uma tarefa nova necessária, acrescente-a em `dados.json` na fase
  certa como `a_fazer`, em vez de fazer sem registrar.
- Comece sempre deixando o progresso atualizado, para o Fernando ver de onde parou.
