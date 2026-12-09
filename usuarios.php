<?php
/**
 * usuarios.php — Gestão de usuários (somente admin)
 *
 * Dois formulários no mesmo endpoint, distinguidos por reset_id (redefinir senha) e ausência dele (criar usuário).
 * Sem e-mail no ambiente local, a recuperação de senha é feita pelo administrador.
 */
require 'config.php'; exige_admin(); $erro='';
if($_SERVER['REQUEST_METHOD']==='POST' && csrf_ok()){
  // // Redefinição de senha de qualquer usuário (ação restrita pelo exige_admin() no topo).
  if(isset($_POST['reset_id'])){
    $s=$_POST['nova_senha']??'';
    if(strlen($s)>=6){
      db()->prepare('UPDATE usuarios SET senha=? WHERE id=?')->execute([password_hash($s,PASSWORD_DEFAULT),(int)$_POST['reset_id']]);
      $_SESSION['aviso']='Senha redefinida.'; header('Location: usuarios.php'); exit;
    }
    $erro='A nova senha precisa ter 6+ caracteres.';
  } else {
    $nome=trim($_POST['nome']??''); $email=trim($_POST['email']??''); $s=$_POST['senha']??'';
    if($nome && filter_var($email,FILTER_VALIDATE_EMAIL) && strlen($s)>=6){
      // // UNIQUE(email) no banco é a fonte de verdade: tratamos a violação em vez de checar antes (evita condição de corrida).
      try{ db()->prepare('INSERT INTO usuarios(nome,email,senha,perfil) VALUES(?,?,?,?)')->execute([$nome,$email,password_hash($s,PASSWORD_DEFAULT),($_POST['perfil']??'')==='admin'?'admin':'comum']); $_SESSION['aviso']='Usuário criado.'; header('Location: usuarios.php'); exit; }
      catch(PDOException $e){ $erro='Esse e-mail já está cadastrado.'; }
    } else $erro='Preencha tudo (senha com 6+ caracteres).';
  }
}
$us=db()->query('SELECT id,nome,email,perfil FROM usuarios ORDER BY nome')->fetchAll();
topo('Usuários'); ?>
<form method="post" class="card"><h2>Novo usuário</h2><?php if($erro) echo '<p class="aviso">'.h($erro).'</p>'; ?>
  <input type="hidden" name="csrf" value="<?= csrf() ?>">
  <div class="trio"><label>Nome<input name="nome" required></label><label>E-mail<input type="email" name="email" required></label><label>Senha<input type="password" name="senha" required></label></div>
  <label>Perfil<select name="perfil"><option value="comum">Comum</option><option value="admin">Admin</option></select></label><button>Criar</button></form>
<div class="rolar"><table><tr><th>Nome</th><th>E-mail</th><th>Perfil</th><th>Redefinir senha</th></tr>
<?php foreach($us as $x): ?>
<tr><td><?= h($x['nome']) ?></td><td><?= h($x['email']) ?></td><td><?= $x['perfil'] ?></td>
<td><form method="post" class="inl"><input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="reset_id" value="<?= $x['id'] ?>"><input type="password" name="nova_senha" placeholder="Nova senha (6+)" required><button>Redefinir</button></form></td></tr>
<?php endforeach; ?></table></div>
<?php rodape();
