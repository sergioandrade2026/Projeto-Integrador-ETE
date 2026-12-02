<?php
declare(strict_types=1);
date_default_timezone_set('America/Fortaleza');
require_once __DIR__.'/conexao.php';
require_once __DIR__.'/passwords.php';
if (getenv('APP_PREVIEW')==='1') { session_name('PE_PREVIEW');session_set_cookie_params(['secure'=>false,'httponly'=>true,'samesite'=>'Lax','path'=>'/']); }
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; script-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'self'; object-src 'none'");
header('Cache-Control: no-store, private');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
function db(): PDO { global $pdo; return $pdo; }
function query(string $sql, array $params=[]): PDOStatement { $s=db()->prepare($sql); $s->execute($params); return $s; }
function one(string $sql, array $params=[]): ?array { return query($sql,$params)->fetch(PDO::FETCH_ASSOC) ?: null; }
function all(string $sql,array $params=[]): array { return query($sql,$params)->fetchAll(PDO::FETCH_ASSOC); }
function value(string $sql,array $params=[]): mixed { return query($sql,$params)->fetchColumn(); }
function e(mixed $s): string { return htmlspecialchars((string)($s??''),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
function go(string $path): never { header('Location: '.$path,true,303); exit; }
function flash(string $message,string $type='success'): void { $_SESSION['flash']=['message'=>$message,'type'=>$type]; }
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function token(): void { echo '<input type="hidden" name="csrf" value="'.e(csrf()).'">'; }
function check_csrf(): void { if (!is_string($_POST['csrf']??null)||!hash_equals(csrf(),$_POST['csrf'])) { http_response_code(403); exit('Sua sessão expirou. Atualize a página e tente novamente.'); } }
function input(string $name,int $max=255): string {
 $s=trim((string)($_POST[$name]??''));
 if (preg_match_all('/./us',$s)>$max || !preg_match('//u',$s)) throw new DomainException('Um dos campos ultrapassa o limite permitido.');
 return $s;
}
function user(): ?array {
 static $loaded=false,$u=null;
 if ($loaded) return $u; $loaded=true;
 if (isset($_SESSION['last_seen']) && time()-(int)$_SESSION['last_seen']>1800) { unset($_SESSION['usuario_id']); }
 if (isset($_SESSION['usuario_id'])) $u=one('SELECT id,nome,email,login,perfil,vinculo,trocar_senha FROM usuarios WHERE id=? AND ativo=1',[(int)$_SESSION['usuario_id']]);
 $_SESSION['last_seen']=time(); return $u;
}
function staff(): bool { return (user()['perfil']??'')==='psicologa'; }
function require_user(bool $professional=false): array {
 $u=user(); if (!$u) go('login.php');
 if ($professional && !staff()) { http_response_code(403); page_start('Acesso restrito','inicio'); echo '<section class="empty"><h2>Este espaço é da equipe de psicologia</h2><p>Você pode acompanhar seus próprios agendamentos e mensagens no seu espaço.</p><a class="button" href="inicio.php">Voltar ao meu espaço</a></section>'; page_end(); exit; }
 if ($u['trocar_senha'] && basename($_SERVER['SCRIPT_NAME'])!=='perfil.php' && basename($_SERVER['SCRIPT_NAME'])!=='acao.php' && basename($_SERVER['SCRIPT_NAME'])!=='logout.php') go('perfil.php');
 return $u;
}
function audit(string $action,string $entity='',?int $id=null): void {
 query('INSERT INTO auditoria(usuario_id,acao,entidade,entidade_id) VALUES(?,?,?,?)',[user()['id']??null,$action,$entity,$id]);
}
function form_start(string $action,string $back='inicio.php',string $class=''): void {
 echo '<form method="post" action="acao.php" class="'.e($class).'">';token();echo '<input type="hidden" name="acao" value="'.e($action).'"><input type="hidden" name="voltar" value="'.e($back).'">';
}
function date_br(string $date): string { return date('d/m/Y',strtotime($date)); }
function day_name(string $date): string { return ['Dom','Seg','Ter','Qua','Qui','Sex','Sáb'][(int)date('w',strtotime($date))]; }
function status_label(string $s): string { return ['pendente'=>'Aguardando confirmação','confirmado'=>'Confirmado','cancelado'=>'Cancelado','respondido'=>'Respondido','realizado'=>'Atendimento realizado','nao_compareceu'=>'Não compareceu','aguardando'=>'Aguardando','alta'=>'Prioridade alta','normal'=>'Regular'][$s]??$s; }
function badge(string $s): string { return '<span class="badge '.e($s).'">'.e(status_label($s)).'</span>'; }
function icon(string $name): string {
 $paths=['home'=>'<path d="m3 10 9-7 9 7v10H3Z"/><path d="M9 20v-7h6v7"/>','calendar'=>'<rect x="3" y="5" width="18" height="16" rx="3"/><path d="M7 3v4m10-4v4M3 11h18m-12 4h.01m6 0h.01"/>','message'=>'<path d="M21 11a8 8 0 0 1-8 8H7l-5 3 2-6a8 8 0 1 1 17-5Z"/><path d="M8 10h8m-8 4h5"/>','users'=>'<circle cx="9" cy="8" r="3"/><path d="M3 21v-3a6 6 0 0 1 12 0v3m2-16a3 3 0 0 1 0 6m1 4a5 5 0 0 1 3 5"/>','shield'=>'<path d="m12 2 9 4v6c0 5-9 10-9 10S3 17 3 12V6Z"/><path d="m8 12 3 3 5-6"/>','arrow'=>'<path d="M4 12h16m-6-6 6 6-6 6"/>','plus'=>'<path d="M12 4v16M4 12h16"/>','check'=>'<path d="m5 12 4 4L19 6"/>','settings'=>'<circle cx="12" cy="8" r="4"/><path d="M4 22v-3a8 8 0 0 1 16 0v3"/>'];
 return '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.($paths[$name]??$paths['shield']).'</svg>';
}
function brand(): string { return '<a class="brand" href="index.php"><span class="brand-mark">p<span>e</span></span><span>Ponto de Escuta<small>PSICOLOGIA ESCOLAR · ETEPLAP</small></span></a>'; }
function page_start(string $title,string $active='',bool $public=false): void {
 $u=user();$professional=staff();$GLOBALS['_app_layout']=!$public && (bool)$u;
 echo '<!doctype html><html lang="pt-BR"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#163f39"><link rel="icon" href="data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 40 40%22%3E%3Crect width=%2240%22 height=%2240%22 rx=%2212%22 fill=%22%23163f39%22/%3E%3Ctext x=%227%22 y=%2229%22 font-family=%22Georgia%22 font-size=%2226%22 fill=%22%23dce9ad%22%3Epe%3C/text%3E%3C/svg%3E"><title>'.e($title).' · Ponto de Escuta</title><link rel="stylesheet" href="style.css?v=3"></head><body>';
 if ($public||!$u) { echo '<header class="public-header">'.brand().'<nav aria-label="Menu principal"><a href="sobre.php">Sobre o projeto</a><a href="privacidade.php">Privacidade</a><a class="button small" href="login.php">Entrar '.icon('arrow').'</a></nav></header><main id="conteudo" class="public-main">'; }
 else {
 $nav=$professional?[['painel.php','home','Visão geral','inicio'],['painel.php?tab=agenda','calendar','Agenda e horários','agenda'],['painel.php?tab=mensagens','message','Caixa de acolhimento','mensagens'],['painel.php?tab=pessoas','users','Comunidade escolar','pessoas'],['painel.php?tab=atividade','shield','Atividade','atividade']]:[['inicio.php','home','Meu espaço','inicio'],['agendamento.php','calendar','Agendamentos','agenda'],['perguntas.php','message','Minhas mensagens','mensagens'],['apoio.php','shield','Rede de apoio','apoio']];
 echo '<a href="#conteudo" class="skip">Pular para o conteúdo</a><div class="app-shell"><aside class="sidebar">'.brand().'<div class="workspace-label">'.($professional?'ESPAÇO PROFISSIONAL':'SEU ESPAÇO DE ACOLHIMENTO').'</div><nav aria-label="Navegação">';
 foreach($nav as [$url,$ic,$label,$key]) echo '<a href="'.$url.'" class="'.($active===$key?'active':'').'" '.($active===$key?'aria-current="page"':'').'>'.icon($ic).'<span>'.$label.'</span></a>';
 echo '</nav><div class="sidebar-bottom"><div class="privacy-mini">'.icon('shield').'<p>Um espaço de confiança.<small>Suas mensagens são privadas.</small></p></div><a class="profile-link" href="perfil.php"><span class="avatar">'.e(strtoupper(substr($u['nome'],0,1))).'</span><span>'.e($u['nome']).'<small>'.($professional?'Psicóloga escolar':'Comunidade escolar').'</small></span></a>';
 form_start('logout');echo '<button class="link-button" type="submit">Sair da conta</button></form></div></aside><div class="main-shell"><header class="topbar"><span>'.($professional?'Portal da psicologia':'Portal do estudante e servidor').'</span><div><span class="live-dot"></span>Ambiente reservado<a href="perfil.php" aria-label="Meu perfil">'.icon('settings').'</a></div></header><main id="conteudo" class="main-content">';
 }
 if (isset($_SESSION['flash'])) { $f=$_SESSION['flash'];unset($_SESSION['flash']); echo '<div role="status" class="notice '.e($f['type']).'">'.e($f['message']).'</div>'; }
}
function page_end(): void { $u=user();echo '</main>'; if(!empty($GLOBALS['_app_layout'])) echo '</div></div>';echo '<footer class="site-footer">Ponto de Escuta · ETE Professor Lucilo Ávila Pessoa <span><a href="privacidade.php">Privacidade e cuidado com seus dados</a></span></footer></body></html>'; }
function heading(string $eyebrow,string $title,string $description,string $action=''): void { echo '<div class="page-heading"><div><span class="eyebrow">'.e($eyebrow).'</span><h1>'.e($title).'</h1><p>'.e($description).'</p></div>'.$action.'</div>'; }
function empty_state(string $title,string $body,string $cta=''): void { echo '<div class="empty">'.icon('calendar').'<h3>'.e($title).'</h3><p>'.e($body).'</p>'.$cta.'</div>'; }
function stat_card(string $label,mixed $count,string $hint,string $icon='calendar'): void { echo '<div class="stat"><div>'.icon($icon).'<span>'.e($label).'</span></div><strong>'.e($count).'</strong><small>'.e($hint).'</small></div>'; }
function own_thread(int $id,array $u): array {
 $t=one('SELECT c.*,u.nome AS aluno_nome FROM chamados_ajuda c JOIN usuarios u ON u.id=c.usuario_id WHERE c.id=?',[$id]);
 if(!$t||(!staff() && (int)$t['usuario_id']!==(int)$u['id'])) { http_response_code(404);page_start('Conversa não encontrada');empty_state('Conversa não encontrada','Esta conversa não está disponível para sua conta.');page_end();exit; }
 return $t;
}
