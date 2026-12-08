<?php require 'config.php';
$n=db()->query('SELECT COUNT(*) FROM usuarios')->fetchColumn(); $erro='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  if($n==0){
    $nome=trim($_POST['nome']??''); $email=trim($_POST['email']??''); $s=$_POST['senha']??'';
    if($nome && filter_var($email,FILTER_VALIDATE_EMAIL) && strlen($s)>=6){
      db()->prepare('INSERT INTO usuarios(nome,email,senha,perfil) VALUES(?,?,?,"admin")')->execute([$nome,$email,password_hash($s,PASSWORD_DEFAULT)]);
      $n=1; $erro='Administrador criado. Faça login.';
    } else $erro='Preencha tudo (senha com 6+ caracteres).';
  } else {
    $r=db()->prepare('SELECT * FROM usuarios WHERE email=?'); $r->execute([trim($_POST['email']??'')]); $x=$r->fetch();
    if($x && password_verify($_POST['senha']??'',$x['senha'])){
      session_regenerate_id(true); $_SESSION['u']=['id'=>$x['id'],'nome'=>$x['nome'],'perfil'=>$x['perfil']];
      header('Location: index.php'); exit;
    }
    $erro='E-mail ou senha incorretos.';
  }
}
topo('Login'); ?>
<form method="post" class="card" style="max-width:360px;margin:40px auto">
  <h2><?= $n==0?'Criar administrador':'Entrar' ?></h2>
  <?php if($erro) echo '<p class="aviso">'.h($erro).'</p>'; ?>
  <?php if($n==0): ?><label>Nome<input name="nome" required></label><?php endif; ?>
  <label>E-mail<input type="email" name="email" required></label>
  <label>Senha<input type="password" name="senha" required></label>
  <button><?= $n==0?'Criar':'Entrar' ?></button>
</form>
<?php rodape();
