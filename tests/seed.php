<?php
if(PHP_SAPI!=='cli'||getenv('APP_TEST_MODE')!=='1')exit(1);
require __DIR__.'/../conexao.php';require __DIR__.'/../passwords.php';
$password=getenv('TEST_STAFF_PASSWORD');if(!$password)exit(1);
foreach([['psicologa.teste','Profissional de teste','profissional@example.invalid',0],['psicologa.inicial','Primeiro acesso de teste','inicial@example.invalid',1]] as [$login,$name,$email,$change]){
 $s=$pdo->prepare("INSERT INTO usuarios(nome,email,senha,login,perfil,trocar_senha) VALUES(?,?,?,?,'psicologa',?) ON DUPLICATE KEY UPDATE senha=VALUES(senha),trocar_senha=VALUES(trocar_senha)");
 $s->execute([$name,$email,hash_password($password),$login,$change]);
}
echo "Test accounts ready\n";
