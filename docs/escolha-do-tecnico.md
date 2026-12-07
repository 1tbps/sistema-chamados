# Funcionário escolhe o técnico ao abrir o chamado

Pedido do Fernando (04/12/2026): no portal, ao abrir o chamado, o funcionário pode
escolher qual técnico vai atender.

## Como funciona

- No formulário do portal, campo **"Quem você prefere que atenda?"**, **opcional**,
  com o padrão **"Qualquer técnico disponível"** (o comportamento de hoje: o chamado
  cai na fila geral).
- A lista mostra nome e as iniciais com a cor da pessoa (a mesma do resto do
  sistema). Não mostra carga de trabalho nem outros dados internos.
- Escolhendo alguém, o chamado já nasce **atribuído** a esse técnico
  (`atendente_id` e `atribuido_em` preenchidos, situação `Aberto`). Para o resto da
  equipe, ele aparece na fila com o nome do técnico, como um chamado assumido.
- O técnico escolhido recebe o aviso de chamado novo dizendo que foi escolhido pelo
  funcionário (sininho e, quando existir, o alerta em tempo real de
  `docs/tempo-real.md`). A equipe também recebe o aviso de chamado novo, como hoje.
- Na tela do chamado e nos relatórios, marcar quando o técnico foi escolhido pelo
  funcionário.

Coordenador e administrador, ao abrir pelo portal, continuam com o campo "Quem vai
atender" (que já assume o chamado); a escolha acima é a do funcionário.

## Cuidados (para o chamado não ficar parado)

1. **Volta para a fila geral sem resposta no prazo.** Se o técnico escolhido não der
   a primeira resposta dentro do prazo de primeira resposta do SLA, o chamado é
   liberado (`atendente_id` volta a nulo), fica registrado no histórico e a equipe e o
   técnico são avisados. Verificação no comando `chamados:verificar-sla`, que já roda
   a cada minuto.
2. **Ausência.** O técnico pode se marcar como **ausente** (férias, folga, curso),
   com data de volta opcional, em "Meus dados"; o administrador também pode marcar.
   Quem está ausente não aparece na lista do portal. A ausência termina sozinha na
   data de volta.
3. **Quem aparece na lista.** Por padrão, toda a equipe da TI ativa (técnicos,
   coordenadores e administradores). Em Configurações › Pessoas e acesso › Editar, o
   administrador pode tirar alguém da lista ("Aparece na lista para o funcionário
   escolher").
4. **Liga e desliga.** Em Configurações › Pessoas e acesso › "Escolha do técnico", o
   administrador ativa ou desativa o recurso (padrão: ligado). Desativado, o campo
   some do portal.
5. **Transferência continua livre.** O técnico escolhido pode transferir o chamado
   normalmente.

## Banco de dados

- `users`: `aparece_na_escolha` (booleano, padrão verdadeiro) e `ausente_ate` (data,
  nula), ou equivalente.
- `chamados`: `escolhido_pelo_solicitante` (booleano, padrão falso).
- Configuração `portal_escolher_tecnico` (ligado/desligado), onde já ficam as outras
  configurações.
- Atualizar `docs/banco-de-dados.md` junto.

## Testes

- Abrir chamado sem escolher: comportamento igual ao atual.
- Escolhendo um técnico: chamado atribuído, marcado como escolhido, técnico avisado.
- Funcionário não consegue escolher alguém fora da lista (ausente, fora da lista,
  funcionário comum, conta desativada) nem forjando o formulário: validar no servidor.
- Sem primeira resposta no prazo: o chamado volta para a fila geral e os avisos saem.
- Recurso desligado: o campo não aparece e o valor enviado é ignorado.
