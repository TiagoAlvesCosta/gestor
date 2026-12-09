<?php
/**
 * trocar_senha.php — Troca da própria senha
 *
 * Exige a senha atual (protege contra sessão esquecida aberta) e confirmação da nova (evita erro de digitação).
 */
require 'config.php'; exige_login(); $u=user(); $erro='';
if($_SERVER['REQUEST_METHOD']==='POST' && csrf_ok()){
  $r=db()->prepare('SELECT senha FROM usuarios WHERE id=?'); $r->execute([$u['id']]); $n=$_POST['nova']??'';
  // // Ordem das validações: identidade → tamanho mínimo → confirmação. Hash sempre com password_hash().
  if(!password_verify($_POST['atual']??'',$r->fetchColumn())) $erro='Senha atual incorreta.';
  elseif(strlen($n)<6) $erro='A nova senha precisa ter 6+ caracteres.';
  elseif($n!==($_POST['confirma']??'')) $erro='A confirmação não confere.';
  else { db()->prepare('UPDATE usuarios SET senha=? WHERE id=?')->execute([password_hash($n,PASSWORD_DEFAULT),$u['id']]); $_SESSION['aviso']='Senha alterada.'; header('Location: index.php'); exit; }
}
topo('Minha senha'); ?>
<form method="post" class="card" style="max-width:360px">
  <h2>Alterar minha senha</h2>
  <?php if($erro) echo '<p class="aviso">'.h($erro).'</p>'; ?>
  <input type="hidden" name="csrf" value="<?= csrf() ?>">
  <label>Senha atual<input type="password" name="atual" required></label>
  <label>Nova senha<input type="password" name="nova" required></label>
  <label>Confirmar nova senha<input type="password" name="confirma" required></label>
  <button>Salvar</button> <a href="index.php">Cancelar</a>
</form>
<?php rodape();
