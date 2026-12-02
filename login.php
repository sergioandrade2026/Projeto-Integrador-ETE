<?php
require __DIR__.'/app.php';
if(user()) go(staff()?'painel.php':'inicio.php');
$error=''; $identity='';
if($_SERVER['REQUEST_METHOD']==='POST') {
 check_csrf();
 try {
  $identity=input('identidade',255);$password=(string)($_POST['senha']??'');
  if($identity===''||$password==='') throw new DomainException('Informe seu usuário ou e-mail e sua senha.');
  $key=hash('sha256',strtolower($identity).'|'.($_SERVER['HTTP_X_REAL_IP']??$_SERVER['REMOTE_ADDR']??''));
  $ipkey=hash('sha256','ip|'.($_SERVER['HTTP_X_REAL_IP']??$_SERVER['REMOTE_ADDR']??''));
  foreach([$key,$ipkey] as $k) if(one('SELECT chave FROM login_tentativas WHERE chave=? AND bloqueado_ate>NOW()',[$k])) throw new DomainException('Muitas tentativas de acesso. Aguarde 15 minutos antes de tentar novamente.');
  $account=one('SELECT * FROM usuarios WHERE (email=? OR login=?) AND ativo=1 LIMIT 1',[$identity,$identity]);
  $valid=password_verify($password,$account['senha']??'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi');
  if(!$account||!$valid) {
   foreach([$key=>6,$ipkey=>30] as $k=>$limit) {
    query('INSERT INTO login_tentativas(chave,falhas,janela) VALUES(?,1,NOW()) ON DUPLICATE KEY UPDATE falhas=IF(janela<DATE_SUB(NOW(),INTERVAL 15 MINUTE),1,falhas+1),janela=IF(janela<DATE_SUB(NOW(),INTERVAL 15 MINUTE),NOW(),janela)',[$k]);
    query("UPDATE login_tentativas SET bloqueado_ate=DATE_ADD(NOW(),INTERVAL 15 MINUTE) WHERE chave=? AND falhas>=?",[$k,$limit]);
   }
   throw new DomainException('Usuário, e-mail ou senha não conferem. Verifique os dados e tente novamente.');
  }
  query('DELETE FROM login_tentativas WHERE chave=?',[$key]);
  session_regenerate_id(true);$_SESSION['usuario_id']=(int)$account['id'];$_SESSION['last_seen']=time();$_SESSION['csrf']=bin2hex(random_bytes(32));
  query('INSERT INTO auditoria(usuario_id,acao) VALUES(?,?)',[$account['id'],'acesso.realizado']);
  if(password_needs_rehash($account['senha'],PASSWORD_ARGON2ID,password_options())) query('UPDATE usuarios SET senha=? WHERE id=?',[hash_password($password),$account['id']]);
  go($account['trocar_senha']?'perfil.php':($account['perfil']==='psicologa'?'painel.php':'inicio.php'));
 } catch(DomainException $ex) { $error=$ex->getMessage(); }
}
page_start('Entrar','',true);
?>
<section class="auth-layout">
 <div class="auth-story"><span class="eyebrow">UM ESPAÇO PARA VOCÊ</span><h1>Você não precisa<br>dar conta de tudo<br><em>sozinho.</em></h1><p>Organize seu atendimento e converse com a psicologia escolar em um ambiente acolhedor e reservado.</p><div class="trust-row"><?=icon('shield')?><span>Mensagens privadas. Acesso protegido.</span></div><div class="auth-orbit"><span></span><i></i><b>Um primeiro passo<br>faz diferença.</b></div></div>
 <div class="auth-card"><span class="section-kicker">BEM-VINDO DE VOLTA</span><h2>Entre no seu espaço</h2><p>Estudantes, servidores e equipe de psicologia têm um acesso único.</p>
 <?php if($error):?><div class="notice error" role="alert"><?=e($error)?></div><?php endif;?>
 <form method="post" class="stack"><?php token();?>
 <label>Usuário ou e-mail<input name="identidade" type="text" autocomplete="username" required maxlength="255" value="<?=e($identity)?>" autofocus placeholder="Seu usuário ou e-mail"></label>
 <label>Senha<input name="senha" type="password" autocomplete="current-password" required maxlength="200" placeholder="Digite sua senha"></label>
 <button class="button full" type="submit">Entrar <?=icon('arrow')?></button></form>
 <p class="auth-bottom">Primeiro acesso? <a href="cadastro.php">Crie sua conta</a></p><div class="subtle-note">A equipe de psicologia também pode entrar com seu usuário profissional, sem precisar informar um e-mail.</div></div>
</section>
<?php page_end();?>
