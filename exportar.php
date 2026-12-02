<?php
require __DIR__.'/app.php';require_user(true);$from=(string)($_GET['de']??date('Y-m-d'));$to=(string)($_GET['ate']??date('Y-m-d',strtotime('+30 days')));
if(!preg_match('/^\\d{4}-\\d{2}-\\d{2}$/',$from)||!preg_match('/^\\d{4}-\\d{2}-\\d{2}$/',$to)){http_response_code(400);exit('Período inválido.');}
$rows=all('SELECT a.data_agendada,a.hora_agendada,u.nome,u.email,a.status,a.prioridade,a.atendimento_status FROM agendamentos a JOIN usuarios u ON u.id=a.usuario_id WHERE a.data_agendada BETWEEN ? AND ? ORDER BY a.data_agendada,a.hora_agendada LIMIT 2000',[$from,$to]);
audit('agenda.exportada','agenda');header('Content-Type: text/csv; charset=UTF-8');header('Content-Disposition: attachment; filename="agenda-ponto-de-escuta.csv"');$out=fopen('php://output','w');fwrite($out,"\xEF\xBB\xBF");fputcsv($out,['Data','Horário','Nome','E-mail','Status','Prioridade','Presença'],';');
foreach($rows as $row){foreach($row as &$cell)if(preg_match('/^[=+@\\-\\t\\r\\n]/',(string)$cell))$cell="'".$cell;unset($cell);fputcsv($out,array_values($row),';');}fclose($out);
