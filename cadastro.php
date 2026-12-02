<?php
require __DIR__.'/app.php';if(user()) go('inicio.php');$error='';
if($_SERVER['REQUEST_METHOD']==='POST') {
 check_csrf();
 try {
  $nome=input('nome',100);$email=strtolower(input('email',255));$password=(string)($_POST['senha']??'');
  if(strlen($nome)<3||!filter_var($email,FILTER_VALIDATE_EMAIL)) throw new DomainException('Informe seu nome completo e um e-mail válido.');
  if(preg_match_all('/./us',$password)<12||strlen($password)>800) throw new DomainException('Escolha uma senha com pelo menos 12 caracteres.');
  if($password!==($_POST['confirma_senha']??'')) throw new DomainException('As senhas precisam ser iguais.');
  if(empty($_POST['consentimento'])) throw new DomainException('Leia e confirme as informações sobre o uso dos seus dados.');
  if(one('SELECT id FROM usuarios WHERE email=?',[$email])) throw new DomainException('Não foi possível criar a conta com esse e-mail. Se você já tem cadastro, entre na sua conta.');
  $key=hash('sha256','cadastro|'.($_SERVER['HTTP_X_REAL_IP']??$_SERVER['REMOTE_ADDR']??''));
  if((int)value('SELECT COALESCE(MAX(falhas),0) FROM login_tentativas WHERE chave=? AND janela>DATE_SUB(NOW(),INTERVAL 1 HOUR)',[$key])>=10) throw new DomainException('Limite de cadastros atingido. Tente novamente mais tarde.');
  $vinculo=in_array($_POST['vinculo']??'', ['aluno','servidor'],true)?$_POST['vinculo']:'aluno';
  query("INSERT INTO usuarios(nome,email,senha,perfil,vinculo,consentimento_em) VALUES(?,?,?,'aluno',?,NOW())",[$nome,$email,hash_password($password),$vinculo]);
  $id=(int)db()->lastInsertId();query('INSERT INTO auditoria(usuario_id,acao) VALUES(?,?)',[$id,'conta.criada']);
  query('INSERT INTO login_tentativas(chave,falhas) VALUES(?,1) ON DUPLICATE KEY UPDATE falhas=IF(janela<DATE_SUB(NOW(),INTERVAL 1 HOUR),1,falhas+1),janela=IF(janela<DATE_SUB(NOW(),INTERVAL 1 HOUR),NOW(),janela)',[$key]);
  flash('Sua conta foi criada. Entre para conhecer seu espaço.');go('login.php');
 } catch(DomainException $ex) {$error=$ex->getMessage();}
 catch(PDOException $ex) {error_log($ex->getMessage());$error='Não foi possível concluir o cadastro. Confira os dados e tente novamente.';}
}
page_start('Criar conta','',true);?>
<section class="registration"><div><span class="eyebrow">SEU PRIMEIRO PASSO</span><h1>Um espaço para<br>ser ouvido.</h1><p>Crie sua conta para consultar horários, solicitar atendimento e enviar mensagens à psicologia da ETEPLAP.</p><div class="feature-note"><?=icon('shield')?><div><h3>Sua história merece cuidado</h3><p>Seus agendamentos e suas conversas ficam disponíveis apenas para você e para a equipe de psicologia.</p></div></div></div><div class="auth-card wide"><h2>Crie sua conta</h2><p>Leva só alguns minutos.</p>
<?php if($error):?><div class="notice error" role="alert"><?=e($error)?></div><?php endif;?>
<form method="post" class="stack"><?php token();?>
<label>Nome completo<input name="nome" autocomplete="name" required maxlength="100" value="<?=e($_POST['nome']??'')?>"></label>
<label>E-mail<input name="email" type="email" autocomplete="email" required maxlength="255" value="<?=e($_POST['email']??'')?>"></label>
<label>Seu vínculo com a escola<select name="vinculo"><option value="aluno">Estudante</option><option value="servidor" <?=($_POST['vinculo']??'')==='servidor'?'selected':''?>>Servidor(a)</option></select></label>
<div class="form-grid"><label>Senha<input name="senha" type="password" autocomplete="new-password" required minlength="12" maxlength="200"><small>Use pelo menos 12 caracteres. Uma frase é uma boa opção.</small></label><label>Repita a senha<input name="confirma_senha" type="password" autocomplete="new-password" required minlength="12" maxlength="200"></label></div>
<label class="check-row"><input type="checkbox" name="consentimento" value="1" required <?=!empty($_POST['consentimento'])?'checked':''?>><span>Li as <a href="privacidade.php" target="_blank" rel="noopener">informações de privacidade</a> e compreendo o uso dos meus dados para agendamentos e comunicação com a psicologia escolar.</span></label>
<button class="button full" type="submit">Criar minha conta <?=icon('arrow')?></button></form><p class="auth-bottom">Já tem uma conta? <a href="login.php">Entrar</a></p></div></section>
<?php page_end();?>
