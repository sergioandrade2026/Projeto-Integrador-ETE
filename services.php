<?php
require_once __DIR__.'/app.php';
function reserve_slot(array $u,int $slotId,string $motivo,bool $priority): int {
 db()->beginTransaction();
 try {
  $slot=one('SELECT * FROM disponibilidades WHERE id=? FOR UPDATE',[$slotId]);
  if(!$slot||!$slot['ativo']||strtotime($slot['dia'].' '.$slot['hora'])<=time()) throw new DomainException('Este horário não está mais disponível. Escolha outra opção.');
  if(one("SELECT a.id FROM agendamentos a WHERE a.data_agendada=? AND a.status IN ('pendente','confirmado') AND a.hora_agendada<ADDTIME(?,SEC_TO_TIME(?*60)) AND ADDTIME(a.hora_agendada,SEC_TO_TIME(COALESCE((SELECT d.duracao FROM disponibilidades d WHERE d.id=a.disponibilidade_id),50)*60))>? FOR UPDATE",[$slot['dia'],$slot['hora'],$slot['duracao'],$slot['hora']])) throw new DomainException('Este horário acabou de ser reservado. Escolha outra opção.');
  if(one("SELECT id FROM agendamentos WHERE usuario_id=? AND data_agendada=? AND hora_agendada=? AND status IN ('pendente','confirmado') FOR UPDATE",[$u['id'],$slot['dia'],$slot['hora']])) throw new DomainException('Você já possui uma reserva nesse horário.');
  query('INSERT INTO agendamentos(usuario_id,nome_aluno,email_aluno,data_agendada,hora_agendada,disponibilidade_id,motivo,solicita_prioridade) VALUES(?,?,?,?,?,?,?,?)',[$u['id'],$u['nome'],$u['email'],$slot['dia'],$slot['hora'],$slotId,$motivo,$priority?1:0]);
  $id=(int)db()->lastInsertId();audit('agendamento.solicitado','agendamento',$id);db()->commit();return $id;
 } catch(Throwable $ex) {if(db()->inTransaction()) db()->rollBack();throw $ex;}
}
function open_slots(string $from,string $to): array {
 return all("SELECT d.* FROM disponibilidades d WHERE d.ativo=1 AND d.dia BETWEEN ? AND ? AND TIMESTAMP(d.dia,d.hora)>NOW() AND NOT EXISTS(SELECT 1 FROM agendamentos a LEFT JOIN disponibilidades b ON b.id=a.disponibilidade_id WHERE a.data_agendada=d.dia AND a.status IN ('pendente','confirmado') AND a.hora_agendada<ADDTIME(d.hora,SEC_TO_TIME(d.duracao*60)) AND ADDTIME(a.hora_agendada,SEC_TO_TIME(COALESCE(b.duracao,50)*60))>d.hora) ORDER BY d.dia,d.hora",[$from,$to]);
}
function close_appointment(array $u,int $id): void {
 db()->beginTransaction();
 try {
  $a=one('SELECT * FROM agendamentos WHERE id=? FOR UPDATE',[$id]);
  if(!$a||(!staff()&&(int)$a['usuario_id']!==(int)$u['id'])) throw new DomainException('Agendamento não encontrado.');
  if($a['status']==='cancelado') throw new DomainException('Este agendamento já foi cancelado.');
  if(!staff()&&(strtotime($a['data_agendada'].' '.$a['hora_agendada'])<=time()||$a['atendimento_status']!=='aguardando')) throw new DomainException('Este agendamento já passou. Converse com a equipe se precisar de ajuda.');
  query("UPDATE agendamentos SET status='cancelado',status_agendamento='cancelado' WHERE id=?",[$id]);audit('agendamento.cancelado','agendamento',$id);db()->commit();
 }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
