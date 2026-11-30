CREATE DATABASE IF NOT EXISTS ponto_de_escuta CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ponto_de_escuta;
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
