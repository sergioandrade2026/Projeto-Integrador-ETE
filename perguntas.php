<?php
require __DIR__.'/app.php';$u=require_user();if(staff())go('painel.php?tab=mensagens');
$threads=all('SELECT * FROM chamados_ajuda WHERE usuario_id=? ORDER BY COALESCE(data_resposta,data_envio) DESC LIMIT 60',[$u['id']]);
page_start('Minhas mensagens','mensagens');heading('UM CANAL DE CONFIANÇA','Pode falar. A gente escuta.','Converse com a equipe de psicologia com privacidade, sem precisar encontrar as palavras perfeitas.');
?>
<div class="two-grid asym"><section class="panel"><div class="panel-heading"><div><span class="section-kicker">COMEÇAR UMA CONVERSA</span><h2>O que você gostaria de compartilhar?</h2></div></div>
<?php form_start('nova_mensagem','perguntas.php','stack');?>
<label>Assunto<input name="titulo" required minlength="3" maxlength="120" placeholder="Uma breve ideia do que você gostaria de conversar"></label>
<label>Sua mensagem<textarea name="pergunta" rows="7" required minlength="3" maxlength="4000" placeholder="Este espaço é seu. Escreva no seu tempo."></textarea><small>Até 4.000 caracteres. Apenas você e a equipe podem ler.</small></label>
<label class="check-row"><input type="checkbox" name="solicita_prioridade" value="1"><span>Gostaria que a equipe avaliasse um acolhimento mais breve.</span></label>
<button class="button" type="submit">Enviar mensagem privada <?=icon('arrow')?></button></form>
<div class="subtle-note">Este canal é acompanhado conforme a disponibilidade da equipe e não funciona em tempo real. Para uma necessidade imediata, procure atendimento presencial.</div></section>
<section class="panel"><div class="panel-heading"><div><span class="section-kicker">CONTINUAR UMA CONVERSA</span><h2>Suas mensagens</h2></div><span class="badge"><?=count($threads)?></span></div>
<?php if(!$threads):empty_state('Sua primeira conversa começa aqui','Depois de enviar, você poderá acompanhar as respostas e continuar a conversa neste espaço.');else:foreach($threads as $t):$new=$t['data_resposta']&&(!$t['ultimo_aluno_leu']||$t['data_resposta']>$t['ultimo_aluno_leu']);?><a class="thread-item" href="conversa.php?id=<?=$t['id']?>"><div class="row-wrap"><span class="section-kicker"><?=date_br($t['data_envio'])?></span><?php if($new):?><span class="badge confirmed">Nova resposta</span><?php else:echo badge($t['status']);endif;?></div><h3><?=e($t['titulo'])?></h3><p><?=e(substr($t['pergunta'],0,120))?><?=strlen($t['pergunta'])>120?'…':''?></p><span class="text-link">Abrir conversa <?=icon('arrow')?></span></a><?php endforeach;endif;?></section></div>
<?php page_end();?>
