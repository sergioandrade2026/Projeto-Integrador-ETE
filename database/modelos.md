# Modelos de dados - PI II na nuvem

## Conceitual
USUARIO solicita AGENDAMENTO (1:N). USUARIO envia CHAMADO_AJUDA (1:N). Cada evento pertence a um usuario; a profissional responde pelo painel restrito.

## Logico
USUARIOS(id PK, nome, email UNIQUE, senha_hash, data_cadastro).
AGENDAMENTOS(id PK, usuario_id FK -> USUARIOS.id, nome_aluno, email_aluno, data_agendada, hora_agendada, status, aviso, status_agendamento).
CHAMADOS_AJUDA(id PK, usuario_id FK -> USUARIOS.id, email, pergunta, resposta, publica, status, data_envio, data_resposta).

Nome e email nos eventos sao instantaneos historicos mantidos por compatibilidade com o modulo I. usuario_id estabelece a integridade relacional.

## Fisico na AWS
MySQL Community 8.4, InnoDB, utf8mb4. O banco e executado na mesma EC2 do site, em container com volume persistente. A aplicacao usa a rede Docker backend; 3306 so e publicada em 127.0.0.1 para administracao por SSH. Os arquivos schema.sql e init/01-production.sql definem o modelo fisico. Nao e necessario instalar Workbench no computador local para executar ou manter este ambiente.

## Demonstracao
O schema ponto_de_escuta_demo na EC2 contem 20 registros ficticios em cada uma das tres tabelas. database/exercicios.sql demonstra INSERT, UPDATE, DELETE, SELECT, INNER JOIN e LIKE com ROLLBACK.
