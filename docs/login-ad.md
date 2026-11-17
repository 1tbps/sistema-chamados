# Login pelo Active Directory

Quem tem usuário na rede entra com o **mesmo usuário e senha do Windows**, no campo
"usuário da rede e senha" da tela de login (ex.: `d692509` ou `d692509@rede.sp`). Funciona
junto com o Google e com os acessos com senha criados pela TI.

Como funciona: o sistema tenta entrar no AD com o usuário e a senha digitados (bind LDAP).
Não precisa de conta de serviço. A senha vai criptografada (StartTLS na porta 389) e o
certificado do servidor é conferido. No 1º acesso a pessoa é cadastrada com o nome e o
e-mail do AD e escolhe o setor; depois a TI pode mudar o perfil em Configurações › Pessoas.

## Ligar

1. No `.env` (use os **nomes** dos controladores de domínio, não os IPs):
   ```
   AD_ATIVO=true
   AD_SERVIDORES=c71s91i.rede.sp,c68v47i.rede.sp
   AD_DOMINIO=rede.sp
   AD_BASE_DN=DC=rede,DC=sp
   AD_SEGURANCA=starttls
   ```
   e aplique: `docker compose -f docker-compose.yml -f docker-compose.prod.yml up -d`
2. Busque os certificados do AD (pede a sua senha da rede; só precisa uma vez):
   ```
   docker compose exec app php artisan chamados:ad-certificado d692509
   ```
   Eles ficam em `storage/app/ad-ca.pem` (volume `arquivos`, entra no backup).
3. Teste um usuário sem entrar no sistema:
   ```
   docker compose exec app php artisan chamados:ad-teste d692509
   ```

## Restringir quem entra (opcional)

- `AD_GRUPO_ACESSO=GG-Chamados`: só membros desse grupo entram (vazio = todos do domínio).
- `AD_GRUPO_TI=GG-TI`: membros entram como **técnico** no 1º acesso.

Pode ser o nome do grupo ou o DN completo. Vale só a participação direta no grupo (grupos
dentro de grupos não contam).

## Problemas

- "Não foi possível falar com o servidor da rede": veja `docker compose logs app` e rode o
  `chamados:ad-teste`. Causas comuns: certificado ausente ou vencido (rode o
  `chamados:ad-certificado` de novo), nome do servidor que não resolve no DNS, porta 389
  bloqueada.
- Senha certa e "usuário ou senha incorretos": o usuário pode estar bloqueado ou com a
  senha expirada no AD.
