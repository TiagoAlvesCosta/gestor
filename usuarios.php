<?php require 'config.php'; exige_admin(); $erro='';
if($_SERVER['REQUEST_METHOD']==='POST' && csrf_ok()){
  $nome=trim($_POST['nome']??''); $email=trim($_POST['email']??''); $s=$_POST['senha']??'';
  if($nome && filter_var($email,FILTER_VALIDATE_EMAIL) && strlen($s)>=6){
    try{ db()->prepare('INSERT INTO usuarios(nome,email,senha,perfil) VALUES(?,?,?,?)')->execute([$nome,$email,password_hash($s,PASSWORD_DEFAULT),($_POST['perfil']??'')==='admin'?'admin':'comum']); $_SESSION['aviso']='Usuário criado.'; header('Location: usuarios.php'); exit; }
    catch(PDOException $e){ $erro='Esse e-mail já está cadastrado.'; }
  } else $erro='Preencha tudo (senha com 6+ caracteres).';
}
$us=db()->query('SELECT nome,email,perfil FROM usuarios ORDER BY nome')->fetchAll();
topo('Usuários'); ?>
<form method="post" class="card"><h2>Novo usuário</h2><?php if($erro) echo '<p class="aviso">'.h($erro).'</p>'; ?>
  <input type="hidden" name="csrf" value="<?= csrf() ?>">
  <div class="trio"><label>Nome<input name="nome" required></label><label>E-mail<input type="email" name="email" required></label><label>Senha<input type="password" name="senha" required></label></div>
  <label>Perfil<select name="perfil"><option value="comum">Comum</option><option value="admin">Admin</option></select></label><button>Criar</button></form>
<table><tr><th>Nome</th><th>E-mail</th><th>Perfil</th></tr><?php foreach($us as $x) echo '<tr><td>'.h($x['nome']).'</td><td>'.h($x['email']).'</td><td>'.$x['perfil'].'</td></tr>'; ?></table>
<?php rodape();
