# Modelo de dados - plataforma Ponto de Escuta

## Conceitual
- Uma pessoa da comunidade possui agendamentos e conversas privadas (1:N).
- A profissional publica disponibilidades. Cada disponibilidade pode ter varias reservas historicas, mas apenas uma reserva ativa.
- Cada conversa possui mensagens (1:N), com autor vinculado a um usuario.
- A prioridade e definida pela profissional; pedidos de acolhimento breve sao informados separadamente.
- Auditoria e limitacao de login sao estruturas operacionais.

## Logico
USUARIOS: id PK, nome, email UNIQUE, senha_hash, login UNIQUE nullable, perfil, vinculo, ativo, trocar_senha, consentimento_em, data_cadastro.
DISPONIBILIDADES: id PK, dia, hora, duracao, local_atendimento, ativo; UNIQUE(dia,hora).
AGENDAMENTOS: id PK, usuario_id FK, disponibilidade_id FK nullable (legado), data/hora, status, prioridade, solicita_prioridade, atendimento_status, aviso, motivo, nota_interna, atualizado_em.
CHAMADOS_AJUDA: id PK, usuario_id FK, titulo, pergunta inicial, prioridade, solicita_prioridade, status, datas de leitura e resposta.
MENSAGENS: id PK, chamado_id FK, autor_id FK, conteudo, criado_em.
AUDITORIA: id PK, usuario_id FK nullable, acao, entidade, entidade_id, criado_em.
LOGIN_TENTATIVAS: chave de limitacao (hash), falhas, janela, bloqueado_ate.
SCHEMA_MIGRATIONS: versao e data de aplicacao.

## Integridade e compatibilidade
Reservas usam transacao, bloqueio do horario e indice unico sobre reserva_ativa, coluna gerada apenas para status pendente/confirmado. Horarios cancelados podem voltar a ser reservados. Reservas legadas sem disponibilidade_id tambem bloqueiam horarios conflitantes.
Nome/e-mail historicos em agendamentos e o campo status_agendamento sao mantidos para preservar o legado; novas operacoes usam usuario_id e sincronizam os status.
As respostas legadas continuam visiveis; novas mensagens usam a tabela de historico.

## Fisico na AWS
MySQL Community 8.4, InnoDB e utf8mb4. database/schema-v3.sql descreve o modelo atual para um ambiente vazio. Nunca o importe sobre producao existente: use deploy/migrate.php, que aplica mudancas aditivas e idempotentes.
O banco funciona na EC2, com administracao por SSH. Nao depende de Workbench ou de banco instalado no computador do usuario.
O schema demonstrativo original com 20 registros por tabela e separado da producao; os registros de teste da plataforma sao isolados e descartaveis.
