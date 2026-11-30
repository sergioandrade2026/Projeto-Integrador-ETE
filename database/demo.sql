CREATE DATABASE IF NOT EXISTS ponto_de_escuta_demo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ponto_de_escuta_demo;
CREATE TABLE usuarios (
 id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 nome VARCHAR(255) NOT NULL, email VARCHAR(255) NOT NULL, senha VARCHAR(255) NOT NULL,
 data_cadastro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT uq_usuarios_email UNIQUE(email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE agendamentos (
 id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, usuario_id INT UNSIGNED NOT NULL,
 nome_aluno VARCHAR(100) NOT NULL, email_aluno VARCHAR(255) NOT NULL,
 data_agendada DATE NOT NULL, hora_agendada TIME NOT NULL,
 status ENUM('pendente','confirmado','cancelado') NOT NULL DEFAULT 'pendente',
 aviso TEXT NULL, status_agendamento ENUM('pendente','confirmado','cancelado') NOT NULL DEFAULT 'pendente',
 CONSTRAINT fk_agendamento_usuario FOREIGN KEY(usuario_id) REFERENCES usuarios(id) ON DELETE RESTRICT,
 INDEX ix_agendamento_usuario_data(usuario_id,data_agendada),
 INDEX ix_agendamento_data_hora_status(data_agendada,hora_agendada,status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE chamados_ajuda (
 id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, usuario_id INT UNSIGNED NOT NULL,
 email VARCHAR(255) NOT NULL, pergunta TEXT NOT NULL, resposta TEXT NULL,
 publica TINYINT(1) NOT NULL DEFAULT 0, status ENUM('pendente','respondido') NOT NULL DEFAULT 'pendente',
 data_envio DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, data_resposta DATETIME NULL,
 CONSTRAINT fk_chamado_usuario FOREIGN KEY(usuario_id) REFERENCES usuarios(id) ON DELETE RESTRICT,
 CONSTRAINT ck_chamado_publica CHECK(publica IN (0,1)),
 INDEX ix_chamado_usuario_data(usuario_id,data_envio), INDEX ix_chamado_status_data(status,data_envio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO usuarios(id,nome,email,senha) VALUES(1,'Aluno Ficticio 01','aluno01@example.invalid','!CONTA_DEMO_SEM_LOGIN');
INSERT INTO agendamentos(usuario_id,nome_aluno,email_aluno,data_agendada,hora_agendada) VALUES(1,'Aluno Ficticio 01','aluno01@example.invalid','2026-12-01','14:00:00');
INSERT INTO chamados_ajuda(usuario_id,email,pergunta) VALUES(1,'aluno01@example.invalid','Pergunta ficticia 01');
INSERT INTO usuarios(id,nome,email,senha) VALUES(2,'Aluno Ficticio 02','aluno02@example.invalid','!CONTA_DEMO_SEM_LOGIN');
INSERT INTO agendamentos(usuario_id,nome_aluno,email_aluno,data_agendada,hora_agendada) VALUES(2,'Aluno Ficticio 02','aluno02@example.invalid','2026-12-02','14:00:00');
INSERT INTO chamados_ajuda(usuario_id,email,pergunta) VALUES(2,'aluno02@example.invalid','Pergunta ficticia 02');
INSERT INTO usuarios(id,nome,email,senha) VALUES(3,'Aluno Ficticio 03','aluno03@example.invalid','!CONTA_DEMO_SEM_LOGIN');
INSERT INTO agendamentos(usuario_id,nome_aluno,email_aluno,data_agendada,hora_agendada) VALUES(3,'Aluno Ficticio 03','aluno03@example.invalid','2026-12-03','14:00:00');
INSERT INTO chamados_ajuda(usuario_id,email,pergunta) VALUES(3,'aluno03@example.invalid','Pergunta ficticia 03');
INSERT INTO usuarios(id,nome,email,senha) VALUES(4,'Aluno Ficticio 04','aluno04@example.invalid','!CONTA_DEMO_SEM_LOGIN');
INSERT INTO agendamentos(usuario_id,nome_aluno,email_aluno,data_agendada,hora_agendada) VALUES(4,'Aluno Ficticio 04','aluno04@example.invalid','2026-12-04','14:00:00');
INSERT INTO chamados_ajuda(usuario_id,email,pergunta) VALUES(4,'aluno04@example.invalid','Pergunta ficticia 04');
INSERT INTO usuarios(id,nome,email,senha) VALUES(5,'Aluno Ficticio 05','aluno05@example.invalid','!CONTA_DEMO_SEM_LOGIN');
INSERT INTO agendamentos(usuario_id,nome_aluno,email_aluno,data_agendada,hora_agendada) VALUES(5,'Aluno Ficticio 05','aluno05@example.invalid','2026-12-05','14:00:00');
INSERT INTO chamados_ajuda(usuario_id,email,pergunta) VALUES(5,'aluno05@example.invalid','Pergunta ficticia 05');
INSERT INTO usuarios(id,nome,email,senha) VALUES(6,'Aluno Ficticio 06','aluno06@example.invalid','!CONTA_DEMO_SEM_LOGIN');
INSERT INTO agendamentos(usuario_id,nome_aluno,email_aluno,data_agendada,hora_agendada) VALUES(6,'Aluno Ficticio 06','aluno06@example.invalid','2026-12-06','14:00:00');
INSERT INTO chamados_ajuda(usuario_id,email,pergunta) VALUES(6,'aluno06@example.invalid','Pergunta ficticia 06');
INSERT INTO usuarios(id,nome,email,senha) VALUES(7,'Aluno Ficticio 07','aluno07@example.invalid','!CONTA_DEMO_SEM_LOGIN');
INSERT INTO agendamentos(usuario_id,nome_aluno,email_aluno,data_agendada,hora_agendada) VALUES(7,'Aluno Ficticio 07','aluno07@example.invalid','2026-12-07','14:00:00');
INSERT INTO chamados_ajuda(usuario_id,email,pergunta) VALUES(7,'aluno07@example.invalid','Pergunta ficticia 07');
INSERT INTO usuarios(id,nome,email,senha) VALUES(8,'Aluno Ficticio 08','aluno08@example.invalid','!CONTA_DEMO_SEM_LOGIN');
INSERT INTO agendamentos(usuario_id,nome_aluno,email_aluno,data_agendada,hora_agendada) VALUES(8,'Aluno Ficticio 08','aluno08@example.invalid','2026-12-08','14:00:00');
INSERT INTO chamados_ajuda(usuario_id,email,pergunta) VALUES(8,'aluno08@example.invalid','Pergunta ficticia 08');
INSERT INTO usuarios(id,nome,email,senha) VALUES(9,'Aluno Ficticio 09','aluno09@example.invalid','!CONTA_DEMO_SEM_LOGIN');
INSERT INTO agendamentos(usuario_id,nome_aluno,email_aluno,data_agendada,hora_agendada) VALUES(9,'Aluno Ficticio 09','aluno09@example.invalid','2026-12-09','14:00:00');
INSERT INTO chamados_ajuda(usuario_id,email,pergunta) VALUES(9,'aluno09@example.invalid','Pergunta ficticia 09');
INSERT INTO usuarios(id,nome,email,senha) VALUES(10,'Aluno Ficticio 10','aluno10@example.invalid','!CONTA_DEMO_SEM_LOGIN');
INSERT INTO agendamentos(usuario_id,nome_aluno,email_aluno,data_agendada,hora_agendada) VALUES(10,'Aluno Ficticio 10','aluno10@example.invalid','2026-12-10','14:00:00');
INSERT INTO chamados_ajuda(usuario_id,email,pergunta) VALUES(10,'aluno10@example.invalid','Pergunta ficticia 10');
INSERT INTO usuarios(id,nome,email,senha) VALUES(11,'Aluno Ficticio 11','aluno11@example.invalid','!CONTA_DEMO_SEM_LOGIN');
INSERT INTO agendamentos(usuario_id,nome_aluno,email_aluno,data_agendada,hora_agendada) VALUES(11,'Aluno Ficticio 11','aluno11@example.invalid','2026-12-11','14:00:00');
INSERT INTO chamados_ajuda(usuario_id,email,pergunta) VALUES(11,'aluno11@example.invalid','Pergunta ficticia 11');
INSERT INTO usuarios(id,nome,email,senha) VALUES(12,'Aluno Ficticio 12','aluno12@example.invalid','!CONTA_DEMO_SEM_LOGIN');
INSERT INTO agendamentos(usuario_id,nome_aluno,email_aluno,data_agendada,hora_agendada) VALUES(12,'Aluno Ficticio 12','aluno12@example.invalid','2026-12-12','14:00:00');
INSERT INTO chamados_ajuda(usuario_id,email,pergunta) VALUES(12,'aluno12@example.invalid','Pergunta ficticia 12');
INSERT INTO usuarios(id,nome,email,senha) VALUES(13,'Aluno Ficticio 13','aluno13@example.invalid','!CONTA_DEMO_SEM_LOGIN');
INSERT INTO agendamentos(usuario_id,nome_aluno,email_aluno,data_agendada,hora_agendada) VALUES(13,'Aluno Ficticio 13','aluno13@example.invalid','2026-12-13','14:00:00');
INSERT INTO chamados_ajuda(usuario_id,email,pergunta) VALUES(13,'aluno13@example.invalid','Pergunta ficticia 13');
INSERT INTO usuarios(id,nome,email,senha) VALUES(14,'Aluno Ficticio 14','aluno14@example.invalid','!CONTA_DEMO_SEM_LOGIN');
INSERT INTO agendamentos(usuario_id,nome_aluno,email_aluno,data_agendada,hora_agendada) VALUES(14,'Aluno Ficticio 14','aluno14@example.invalid','2026-12-14','14:00:00');
INSERT INTO chamados_ajuda(usuario_id,email,pergunta) VALUES(14,'aluno14@example.invalid','Pergunta ficticia 14');
INSERT INTO usuarios(id,nome,email,senha) VALUES(15,'Aluno Ficticio 15','aluno15@example.invalid','!CONTA_DEMO_SEM_LOGIN');
INSERT INTO agendamentos(usuario_id,nome_aluno,email_aluno,data_agendada,hora_agendada) VALUES(15,'Aluno Ficticio 15','aluno15@example.invalid','2026-12-15','14:00:00');
INSERT INTO chamados_ajuda(usuario_id,email,pergunta) VALUES(15,'aluno15@example.invalid','Pergunta ficticia 15');
INSERT INTO usuarios(id,nome,email,senha) VALUES(16,'Aluno Ficticio 16','aluno16@example.invalid','!CONTA_DEMO_SEM_LOGIN');
INSERT INTO agendamentos(usuario_id,nome_aluno,email_aluno,data_agendada,hora_agendada) VALUES(16,'Aluno Ficticio 16','aluno16@example.invalid','2026-12-16','14:00:00');
INSERT INTO chamados_ajuda(usuario_id,email,pergunta) VALUES(16,'aluno16@example.invalid','Pergunta ficticia 16');
INSERT INTO usuarios(id,nome,email,senha) VALUES(17,'Aluno Ficticio 17','aluno17@example.invalid','!CONTA_DEMO_SEM_LOGIN');
INSERT INTO agendamentos(usuario_id,nome_aluno,email_aluno,data_agendada,hora_agendada) VALUES(17,'Aluno Ficticio 17','aluno17@example.invalid','2026-12-17','14:00:00');
INSERT INTO chamados_ajuda(usuario_id,email,pergunta) VALUES(17,'aluno17@example.invalid','Pergunta ficticia 17');
INSERT INTO usuarios(id,nome,email,senha) VALUES(18,'Aluno Ficticio 18','aluno18@example.invalid','!CONTA_DEMO_SEM_LOGIN');
INSERT INTO agendamentos(usuario_id,nome_aluno,email_aluno,data_agendada,hora_agendada) VALUES(18,'Aluno Ficticio 18','aluno18@example.invalid','2026-12-18','14:00:00');
INSERT INTO chamados_ajuda(usuario_id,email,pergunta) VALUES(18,'aluno18@example.invalid','Pergunta ficticia 18');
INSERT INTO usuarios(id,nome,email,senha) VALUES(19,'Aluno Ficticio 19','aluno19@example.invalid','!CONTA_DEMO_SEM_LOGIN');
INSERT INTO agendamentos(usuario_id,nome_aluno,email_aluno,data_agendada,hora_agendada) VALUES(19,'Aluno Ficticio 19','aluno19@example.invalid','2026-12-19','14:00:00');
INSERT INTO chamados_ajuda(usuario_id,email,pergunta) VALUES(19,'aluno19@example.invalid','Pergunta ficticia 19');
INSERT INTO usuarios(id,nome,email,senha) VALUES(20,'Aluno Ficticio 20','aluno20@example.invalid','!CONTA_DEMO_SEM_LOGIN');
INSERT INTO agendamentos(usuario_id,nome_aluno,email_aluno,data_agendada,hora_agendada) VALUES(20,'Aluno Ficticio 20','aluno20@example.invalid','2026-12-20','14:00:00');
INSERT INTO chamados_ajuda(usuario_id,email,pergunta) VALUES(20,'aluno20@example.invalid','Pergunta ficticia 20');
