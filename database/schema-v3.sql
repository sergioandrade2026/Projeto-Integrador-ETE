-- Modelo atual para ambiente VAZIO. Em producao existente, use deploy/migrate.php.
CREATE DATABASE IF NOT EXISTS ponto_de_escuta CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ponto_de_escuta;

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `agendamentos` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `usuario_id` int unsigned NOT NULL,
  `nome_aluno` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_aluno` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `data_agendada` date NOT NULL,
  `hora_agendada` time NOT NULL,
  `status` enum('pendente','confirmado','cancelado') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pendente',
  `aviso` text COLLATE utf8mb4_unicode_ci,
  `status_agendamento` enum('pendente','confirmado','cancelado') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pendente',
  `disponibilidade_id` int unsigned DEFAULT NULL,
  `motivo` text COLLATE utf8mb4_unicode_ci,
  `nota_interna` text COLLATE utf8mb4_unicode_ci,
  `prioridade` enum('normal','alta') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'normal',
  `solicita_prioridade` tinyint(1) NOT NULL DEFAULT '0',
  `atendimento_status` enum('aguardando','realizado','nao_compareceu') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aguardando',
  `atualizado_em` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `reserva_ativa` int unsigned GENERATED ALWAYS AS ((case when (`status` in (_utf8mb4'pendente',_utf8mb4'confirmado')) then `disponibilidade_id` else NULL end)) STORED,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_reserva_ativa` (`reserva_ativa`),
  KEY `ix_agendamento_usuario_data` (`usuario_id`,`data_agendada`),
  KEY `ix_agendamento_data_hora_status` (`data_agendada`,`hora_agendada`,`status`),
  KEY `fk_agendamento_disponibilidade` (`disponibilidade_id`),
  CONSTRAINT `fk_agendamento_disponibilidade` FOREIGN KEY (`disponibilidade_id`) REFERENCES `disponibilidades` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_agendamento_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `auditoria` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `usuario_id` int unsigned DEFAULT NULL,
  `acao` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entidade` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `entidade_id` int unsigned DEFAULT NULL,
  `criado_em` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `ix_auditoria_criada` (`criado_em`),
  CONSTRAINT `auditoria_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `chamados_ajuda` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `usuario_id` int unsigned NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pergunta` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `resposta` text COLLATE utf8mb4_unicode_ci,
  `publica` tinyint(1) NOT NULL DEFAULT '0',
  `status` enum('pendente','respondido') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pendente',
  `data_envio` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `data_resposta` datetime DEFAULT NULL,
  `titulo` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Mensagem de acolhimento',
  `prioridade` enum('normal','alta') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'normal',
  `solicita_prioridade` tinyint(1) NOT NULL DEFAULT '0',
  `ultimo_aluno_leu` datetime DEFAULT NULL,
  `ultimo_profissional_leu` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ix_chamado_usuario_data` (`usuario_id`,`data_envio`),
  KEY `ix_chamado_status_data` (`status`,`data_envio`),
  CONSTRAINT `fk_chamado_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `ck_chamado_publica` CHECK ((`publica` in (0,1)))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `disponibilidades` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `dia` date NOT NULL,
  `hora` time NOT NULL,
  `duracao` smallint unsigned NOT NULL DEFAULT '50',
  `local_atendimento` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ativo` tinyint(1) NOT NULL DEFAULT '1',
  `criado_em` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_disponibilidade` (`dia`,`hora`),
  KEY `ix_agenda_data_ativa` (`dia`,`ativo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `login_tentativas` (
  `chave` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `falhas` int unsigned NOT NULL DEFAULT '0',
  `janela` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `bloqueado_ate` datetime DEFAULT NULL,
  PRIMARY KEY (`chave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `mensagens` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `chamado_id` int unsigned NOT NULL,
  `autor_id` int unsigned NOT NULL,
  `conteudo` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `criado_em` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `autor_id` (`autor_id`),
  KEY `ix_conversa_criada` (`chamado_id`,`criado_em`,`id`),
  CONSTRAINT `mensagens_ibfk_1` FOREIGN KEY (`chamado_id`) REFERENCES `chamados_ajuda` (`id`) ON DELETE CASCADE,
  CONSTRAINT `mensagens_ibfk_2` FOREIGN KEY (`autor_id`) REFERENCES `usuarios` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `schema_migrations` (
  `version` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `applied_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`version`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `usuarios` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `nome` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `senha` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `data_cadastro` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `login` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `perfil` enum('aluno','psicologa') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aluno',
  `vinculo` enum('aluno','servidor') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aluno',
  `ativo` tinyint(1) NOT NULL DEFAULT '1',
  `trocar_senha` tinyint(1) NOT NULL DEFAULT '0',
  `consentimento_em` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_usuarios_email` (`email`),
  UNIQUE KEY `login` (`login`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

