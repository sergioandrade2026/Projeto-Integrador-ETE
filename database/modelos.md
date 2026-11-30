# Modelos de dados - PI II

## Conceitual
USUARIO solicita AGENDAMENTO (1:N). USUARIO envia CHAMADO_AJUDA (1:N). Cada evento pertence a um usuario; a profissional responde pelo painel restrito.

## Logico
USUARIOS(id PK, nome, email UNIQUE, senha_hash, data_cadastro).
AGENDAMENTOS(id PK, usuario_id FK -> USUARIOS.id, nome_aluno, email_aluno, data_agendada, hora_agendada, status, aviso, status_agendamento).
CHAMADOS_AJUDA(id PK, usuario_id FK -> USUARIOS.id, email, pergunta, resposta, publica, status, data_envio, data_resposta).

Nome e email nos eventos sao instantaneos historicos mantidos por compatibilidade com o modulo I. usuario_id estabelece a integridade relacional.

## Fisico / MySQL Workbench
MySQL 8.4 LTS, InnoDB, utf8mb4. Abra database/schema.sql no Workbench e use Database > Reverse Engineer no banco existente. Conexao por SSH: admin@34.231.137.184, chave pi-redes local; MySQL 127.0.0.1:3306. O grupo deve salvar e revisar o arquivo nativo .mwb; a interface do Workbench nao foi operada nesta entrega.

## Demonstracao
database/demo.sql cria schema separado com exatamente 20 registros ficticios em cada uma das tres tabelas. Contas ficticias nao possuem senhas utilizaveis. database/exercicios.sql demonstra INSERT, UPDATE, DELETE, SELECT, INNER JOIN e LIKE; ROLLBACK preserva os 20 registros por tabela.
