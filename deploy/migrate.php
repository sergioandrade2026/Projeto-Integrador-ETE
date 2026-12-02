<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
require __DIR__.'/../conexao.php';
require __DIR__.'/../passwords.php';
$pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
function col(PDO $p,string $table,string $name,string $definition): void {
 $s=$p->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?');$s->execute([$table,$name]);
 if(!$s->fetchColumn()) $p->exec("ALTER TABLE `$table` ADD COLUMN `$name` $definition");
}
if(!(int)$pdo->query("SELECT GET_LOCK('ponto_platform_migration',30)")->fetchColumn()) throw new RuntimeException('Migration lock unavailable');
try {
 $pdo->exec("CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(100) PRIMARY KEY,applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB");
 $done=$pdo->query("SELECT COUNT(*) FROM schema_migrations WHERE version='002-platform'")->fetchColumn();
 if(!$done) {
  col($pdo,'usuarios','login','VARCHAR(64) NULL UNIQUE');
  col($pdo,'usuarios','perfil',"ENUM('aluno','psicologa') NOT NULL DEFAULT 'aluno'");
  col($pdo,'usuarios','vinculo',"ENUM('aluno','servidor') NOT NULL DEFAULT 'aluno'");
  col($pdo,'usuarios','ativo','TINYINT(1) NOT NULL DEFAULT 1');
  col($pdo,'usuarios','trocar_senha','TINYINT(1) NOT NULL DEFAULT 0');
  col($pdo,'usuarios','consentimento_em','DATETIME NULL');
  $pdo->exec("CREATE TABLE IF NOT EXISTS disponibilidades (
   id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,dia DATE NOT NULL,hora TIME NOT NULL,duracao SMALLINT UNSIGNED NOT NULL DEFAULT 50,
   local_atendimento VARCHAR(160) NOT NULL,ativo TINYINT(1) NOT NULL DEFAULT 1,criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
   UNIQUE KEY uq_disponibilidade(dia,hora),INDEX ix_agenda_data_ativa(dia,ativo)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
  col($pdo,'agendamentos','disponibilidade_id','INT UNSIGNED NULL');
  col($pdo,'agendamentos','motivo','TEXT NULL');
  col($pdo,'agendamentos','nota_interna','TEXT NULL');
  col($pdo,'agendamentos','prioridade',"ENUM('normal','alta') NOT NULL DEFAULT 'normal'");
  col($pdo,'agendamentos','solicita_prioridade','TINYINT(1) NOT NULL DEFAULT 0');
  col($pdo,'agendamentos','atendimento_status',"ENUM('aguardando','realizado','nao_compareceu') NOT NULL DEFAULT 'aguardando'");
  col($pdo,'agendamentos','atualizado_em','DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP');
  col($pdo,'agendamentos','reserva_ativa',"INT UNSIGNED GENERATED ALWAYS AS (CASE WHEN status IN ('pendente','confirmado') THEN disponibilidade_id ELSE NULL END) STORED");
  $exists=$pdo->query("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='agendamentos' AND INDEX_NAME='uq_reserva_ativa'")->fetchColumn();
  if(!$exists) $pdo->exec('ALTER TABLE agendamentos ADD UNIQUE INDEX uq_reserva_ativa(reserva_ativa)');
  $exists=$pdo->query("SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE() AND CONSTRAINT_NAME='fk_agendamento_disponibilidade'")->fetchColumn();
  if(!$exists) $pdo->exec('ALTER TABLE agendamentos ADD CONSTRAINT fk_agendamento_disponibilidade FOREIGN KEY(disponibilidade_id) REFERENCES disponibilidades(id) ON DELETE RESTRICT');
  col($pdo,'chamados_ajuda','titulo',"VARCHAR(120) NOT NULL DEFAULT 'Mensagem de acolhimento'");
  col($pdo,'chamados_ajuda','prioridade',"ENUM('normal','alta') NOT NULL DEFAULT 'normal'");
  col($pdo,'chamados_ajuda','solicita_prioridade','TINYINT(1) NOT NULL DEFAULT 0');
  col($pdo,'chamados_ajuda','ultimo_aluno_leu','DATETIME NULL');
  col($pdo,'chamados_ajuda','ultimo_profissional_leu','DATETIME NULL');
  $pdo->exec("CREATE TABLE IF NOT EXISTS mensagens (
   id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,chamado_id INT UNSIGNED NOT NULL,autor_id INT UNSIGNED NOT NULL,conteudo TEXT NOT NULL,
   criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
   FOREIGN KEY(chamado_id) REFERENCES chamados_ajuda(id) ON DELETE CASCADE,
   FOREIGN KEY(autor_id) REFERENCES usuarios(id) ON DELETE RESTRICT,
   INDEX ix_conversa_criada(chamado_id,criado_em,id)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
  $pdo->exec("CREATE TABLE IF NOT EXISTS auditoria (
   id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,usuario_id INT UNSIGNED NULL,acao VARCHAR(64) NOT NULL,entidade VARCHAR(40) NOT NULL DEFAULT '',
   entidade_id INT UNSIGNED NULL,criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
   FOREIGN KEY(usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL,INDEX ix_auditoria_criada(criado_em)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
  $pdo->exec("CREATE TABLE IF NOT EXISTS login_tentativas (
   chave CHAR(64) PRIMARY KEY,falhas INT UNSIGNED NOT NULL DEFAULT 0,janela DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,bloqueado_ate DATETIME NULL
  ) ENGINE=InnoDB");
  $pdo->exec("INSERT INTO schema_migrations(version) VALUES('002-platform')");
 }
 // Bootstrap only on the production host; never store a plaintext password in Git.
 $file='/run/professional-bootstrap';
 if(is_file($file)) {
  $lines=file($file,FILE_IGNORE_NEW_LINES);
  $password='';
  foreach($lines as $line) if(preg_match('/^Senha:\\s*(.+)$/u',$line,$m)) $password=$m[1];
  $s=$pdo->prepare("SELECT id FROM usuarios WHERE perfil='psicologa' LIMIT 1");$s->execute();
  if(!$s->fetchColumn()) {
   if($password==='') throw new RuntimeException('Credencial de bootstrap profissional indisponivel.');
   $email='psicologa@example.invalid';$suffix=0;
   $check=$pdo->prepare('SELECT id FROM usuarios WHERE email=?');$check->execute([$email]);
   while($check->fetchColumn()){$email='psicologa.'.(++$suffix).'@example.invalid';$check->execute([$email]);}
   $s=$pdo->prepare("INSERT INTO usuarios(nome,email,senha,login,perfil,trocar_senha) VALUES('Psicóloga escolar',?,?,'psicologa','psicologa',1)");
   $s->execute([$email,hash_password($password)]);
   echo "Conta profissional criada. O login e psicologa. Troca de senha exigida no primeiro acesso.\n";
  }
 }

 $professional=$pdo->query("SELECT id FROM usuarios WHERE perfil='psicologa' ORDER BY id LIMIT 1")->fetchColumn();
 if($professional) {
  $copy=$pdo->prepare("INSERT INTO mensagens(chamado_id,autor_id,conteudo,criado_em) SELECT c.id,?,c.resposta,COALESCE(c.data_resposta,c.data_envio) FROM chamados_ajuda c WHERE c.resposta IS NOT NULL AND c.resposta<>'' AND NOT EXISTS(SELECT 1 FROM mensagens m WHERE m.chamado_id=c.id)");
  $copy->execute([$professional]);
 }
 echo "Migration 002-platform OK\n";
} finally { $pdo->query("SELECT RELEASE_LOCK('ponto_platform_migration')"); }
