<?php
require __DIR__.'/services.php';
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);header('Allow: POST');exit('Método não permitido.');}
$u=require_user();check_csrf();$action=(string)($_POST['acao']??'');
$allowedBack=['inicio.php','agendamento.php','perguntas.php','perfil.php','painel.php','painel.php?tab=agenda','painel.php?tab=mensagens','painel.php?tab=pessoas'];
$back=in_array($_POST['voltar']??'', $allowedBack,true)?$_POST['voltar']:(staff()?'painel.php':'inicio.php');
if($u['trocar_senha']&&!in_array($action,['perfil','logout'],true)){flash('Defina sua senha pessoal para continuar.','error');go('perfil.php');}
try {
 switch($action) {
 case 'logout':
  audit('acesso.encerrado');$_SESSION=[];if(ini_get('session.use_cookies'))setcookie(session_name(),'', ['expires'=>time()-3600,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);session_destroy();go('login.php');
 case 'reservar':
  if(staff())throw new DomainException('Use o espaço de atendimento para gerenciar a agenda.');
  reserve_slot($u,(int)($_POST['horario_id']??0),input('motivo',1000),!empty($_POST['solicita_prioridade']));
  flash('Solicitação enviada. Acompanhe a confirmação da equipe por aqui.');go('agendamento.php');
 case 'cancelar':
  close_appointment($u,(int)($_POST['id']??0));flash('Agendamento cancelado. O horário foi liberado.');go(staff()?'painel.php?tab=agenda':'agendamento.php');
 case 'nova_mensagem':
  if(staff())throw new DomainException('Abra uma conversa da comunidade para responder.');
  $title=input('titulo',120);$body=input('pergunta',4000);
  if(strlen($title)<3||strlen($body)<3)throw new DomainException('Escreva um assunto e uma mensagem para a equipe.');
  query('INSERT INTO chamados_ajuda(usuario_id,email,titulo,pergunta,publica,solicita_prioridade,ultimo_aluno_leu) VALUES(?,?,?,?,0,?,NOW())',[$u['id'],$u['email'],$title,$body,!empty($_POST['solicita_prioridade'])?1:0]);
  $id=(int)db()->lastInsertId();audit('conversa.iniciada','conversa',$id);flash('Mensagem enviada com privacidade para a equipe.');go('conversa.php?id='.$id);
 case 'responder':
  $id=(int)($_POST['id']??0);$t=own_thread($id,$u);$body=input('conteudo',4000);
  if(strlen($body)<2)throw new DomainException('Escreva sua mensagem antes de enviar.');
  db()->beginTransaction();
  query('INSERT INTO mensagens(chamado_id,autor_id,conteudo) VALUES(?,?,?)',[$id,$u['id'],$body]);
  if(staff())query("UPDATE chamados_ajuda SET resposta=?,status='respondido',data_resposta=NOW(),ultimo_profissional_leu=NOW(),publica=0 WHERE id=?",[$body,$id]);
  else query("UPDATE chamados_ajuda SET status='pendente',ultimo_aluno_leu=NOW() WHERE id=?",[$id]);
  audit('conversa.mensagem_enviada','conversa',$id);db()->commit();flash('Mensagem enviada.');go('conversa.php?id='.$id);
 case 'horarios':
  require_user(true);$from=input('data_inicio',10);$to=input('data_fim',10);
  $start=input('hora_inicio',5);$end=input('hora_fim',5);$interval=(int)($_POST['intervalo']??60);$duration=(int)($_POST['duracao']??50);$place=input('local',160);
  $a=DateTimeImmutable::createFromFormat('!Y-m-d',$from);$b=DateTimeImmutable::createFromFormat('!Y-m-d',$to);
  if(!$a||!$b||$a->format('Y-m-d')!==$from||$b->format('Y-m-d')!==$to||$from<date('Y-m-d')||$to<$from||$a->diff($b)->days>31)throw new DomainException('Escolha um período válido de até 31 dias, a partir de hoje.');
  if(!preg_match('/^(?:[01]\\d|2[0-3]):[0-5]\\d$/',$start)||!preg_match('/^(?:[01]\\d|2[0-3]):[0-5]\\d$/',$end)||$end<=$start||$interval<15||$interval>180||$duration<10||$duration>$interval||$place==='')throw new DomainException('Confira o início, o fim, o intervalo, a duração e o local dos atendimentos.');
  $weekdays=array_map('intval',(array)($_POST['dias']??[]));if(!$weekdays)throw new DomainException('Selecione pelo menos um dia da semana.');
  $count=0;db()->beginTransaction();
  for($day=$a;$day<=$b;$day=$day->modify('+1 day')){
   if(!in_array((int)$day->format('N'),$weekdays,true))continue;
   $first=new DateTimeImmutable($day->format('Y-m-d').' '.$start);$last=new DateTimeImmutable($day->format('Y-m-d').' '.$end);
   for($time=$first;$time->modify("+$duration minutes")<=$last;$time=$time->modify("+$interval minutes")){
    if($time->getTimestamp()<=time())continue;
    $collision=one('SELECT id FROM disponibilidades WHERE dia=? AND ativo=1 AND hora<ADDTIME(?,SEC_TO_TIME(?*60)) AND ADDTIME(hora,SEC_TO_TIME(duracao*60))>? FOR UPDATE',[$day->format('Y-m-d'),$time->format('H:i:s'),$duration,$time->format('H:i:s')]);
    if($collision)continue;
    query('INSERT INTO disponibilidades(dia,hora,duracao,local_atendimento) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE ativo=1,duracao=VALUES(duracao),local_atendimento=VALUES(local_atendimento)',[$day->format('Y-m-d'),$time->format('H:i:s'),$duration,$place]);$count++;
   }
  }
  audit('agenda.horarios_publicados','agenda');db()->commit();flash($count?'Horários publicados: '.$count.'.':'Nenhum horário novo. Os períodos escolhidos já estão publicados ou se sobrepõem.');go('painel.php?tab=agenda');
 case 'ocultar_horario':
  require_user(true);$id=(int)($_POST['id']??0);
  db()->beginTransaction();$slot=one('SELECT id FROM disponibilidades WHERE id=? FOR UPDATE',[$id]);
  if(!$slot)throw new DomainException('Horário não encontrado.');
  if(one("SELECT id FROM agendamentos WHERE disponibilidade_id=? AND status IN ('pendente','confirmado') FOR UPDATE",[$id]))throw new DomainException('Este horário tem uma reserva. Cancele o agendamento antes de retirá-lo.');
  query('UPDATE disponibilidades SET ativo=0 WHERE id=?',[$id]);audit('agenda.horario_retirado','horario',$id);db()->commit();flash('Horário retirado da disponibilidade.');go('painel.php?tab=agenda');
 case 'atualizar_agendamento':
  require_user(true);$id=(int)($_POST['id']??0);$a=one('SELECT * FROM agendamentos WHERE id=?',[$id]);if(!$a)throw new DomainException('Agendamento não encontrado.');
  $status=input('status',20);$priority=input('prioridade',10);$outcome=input('atendimento_status',20);
  if(!in_array($status,['pendente','confirmado','cancelado'],true)||!in_array($priority,['normal','alta'],true)||!in_array($outcome,['aguardando','realizado','nao_compareceu'],true))throw new DomainException('Opção de acompanhamento inválida.');
  if($a['status']==='cancelado'&&$status!=='cancelado')throw new DomainException('Para remarcar, o usuário deve escolher um novo horário disponível.');
  if($outcome!=='aguardando'&&(strtotime($a['data_agendada'].' '.$a['hora_agendada'])>time()||$status!=='confirmado'))throw new DomainException('Registre a presença após um atendimento confirmado.');
  query('UPDATE agendamentos SET status=?,status_agendamento=?,prioridade=?,atendimento_status=?,aviso=?,nota_interna=? WHERE id=?',[$status,$status,$priority,$outcome,input('aviso',1000),input('nota_interna',2000),$id]);
  audit('agendamento.acompanhamento_atualizado','agendamento',$id);flash('Acompanhamento atualizado. O aviso fica visível para o usuário.');go('atendimento.php?id='.$id);
 case 'prioridade_conversa':
  require_user(true);$id=(int)($_POST['id']??0);own_thread($id,$u);$priority=input('prioridade',10);
  if(!in_array($priority,['normal','alta'],true))throw new DomainException('Prioridade inválida.');
  query('UPDATE chamados_ajuda SET prioridade=? WHERE id=?',[$priority,$id]);audit('conversa.prioridade_atualizada','conversa',$id);flash('Prioridade atualizada pela equipe.');go('conversa.php?id='.$id);
 case 'perfil':
  $nome=input('nome',100);$email=strtolower(input('email',255));$login=staff()?input('login',64):($u['login']??null);
  if(strlen($nome)<3||!filter_var($email,FILTER_VALIDATE_EMAIL))throw new DomainException('Informe seu nome e um e-mail válido.');
  if(staff()&&!preg_match('/^[a-zA-Z0-9_.-]{3,64}$/',$login??''))throw new DomainException('O usuário deve ter de 3 a 64 letras, números, pontos, traços ou sublinhados.');
  $new=(string)($_POST['nova_senha']??'');
  if($email!==$u['email']||$new!==''||($login??'')!==($u['login']??'')||$u['trocar_senha']){
   $hash=value('SELECT senha FROM usuarios WHERE id=?',[$u['id']]);
   if(!password_verify((string)($_POST['senha_atual']??''),$hash))throw new DomainException('Confira sua senha atual para alterar os dados de acesso.');
  }
  if($u['trocar_senha']&&$new==='')throw new DomainException('Defina sua nova senha pessoal antes de continuar.');
  if($new!==''&&(preg_match_all('/./us',$new)<12||strlen($new)>800||$new!==($_POST['confirma_senha']??'')))throw new DomainException('A nova senha deve ter pelo menos 12 caracteres e coincidir com a confirmação.');
  query('UPDATE usuarios SET nome=?,email=?,login=? WHERE id=?',[$nome,$email,$login,$u['id']]);
  if($new!==''){query('UPDATE usuarios SET senha=?,trocar_senha=0 WHERE id=?',[hash_password($new),$u['id']]);session_regenerate_id(true);}
  audit('conta.perfil_atualizado','usuario',(int)$u['id']);flash('Seu perfil foi atualizado.');go('perfil.php');
 default:throw new DomainException('Ação não reconhecida. Atualize a página.');
 }
} catch(DomainException $ex) {if(db()->inTransaction())db()->rollBack();flash($ex->getMessage(),'error');go($back);}
catch(Throwable $ex){if(db()->inTransaction())db()->rollBack();error_log($ex->getMessage());flash('Não foi possível concluir. Confira os dados ou tente novamente em instantes.','error');go($back);}
