<?php
/**
 * login.php — Autenticação e criação do 1º administrador
 *
 * Fluxo: sem usuários cadastrados → cria o admin inicial; com usuários → valida credenciais e abre a sessão.
 * Única página pública do sistema (as demais chamam exige_login()).
 */
require 'config.php';
// // Bootstrap do primeiro acesso: tabela vazia habilita o cadastro do administrador.
$n=db()->query('SELECT COUNT(*) FROM usuarios')->fetchColumn(); $erro='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  if($n==0){
    $nome=trim($_POST['nome']??''); $email=trim($_POST['email']??''); $s=$_POST['senha']??'';
    if($nome && filter_var($email,FILTER_VALIDATE_EMAIL) && strlen($s)>=6){
      db()->prepare('INSERT INTO usuarios(nome,email,senha,perfil) VALUES(?,?,?,"admin")')->execute([$nome,$email,password_hash($s,PASSWORD_DEFAULT)]);
      $n=1; $erro='Administrador criado. Faça login.';
    } else $erro='Preencha tudo (senha com 6+ caracteres).';
  } else {
    // // Login: password_verify() compara com o hash; session_regenerate_id() evita session fixation.
    // // Mensagem de erro genérica evita enumeração de e-mails. Melhoria futura: limitar tentativas por IP/usuário.
    $r=db()->prepare('SELECT * FROM usuarios WHERE email=?'); $r->execute([trim($_POST['email']??'')]); $x=$r->fetch();
    if($x && password_verify($_POST['senha']??'',$x['senha'])){
      session_regenerate_id(true); $_SESSION['u']=['id'=>$x['id'],'nome'=>$x['nome'],'perfil'=>$x['perfil']];
      header('Location: index.php'); exit;
    }
    $erro='E-mail ou senha incorretos.';
  }
}
// // ---- View ----
topo('Login'); ?>
<form method="post" class="card" style="max-width:360px;margin:40px auto">
  <h2><?= $n==0?'Criar administrador':'Entrar' ?></h2>
  <?php if($erro) echo '<p class="aviso">'.h($erro).'</p>'; ?>
  <?php if($n==0): ?><label>Nome<input name="nome" required></label><?php endif; ?>
  <label>E-mail<input type="email" name="email" required></label>
  <label>Senha<span class="olho-box"><input type="password" name="senha" id="senha" required><button type="button" class="olho" id="olho"></button></span></label>
  <button><?= $n==0?'Criar':'Entrar' ?></button>
  <?php if($n>0) echo '<p style="font-size:13px">Esqueceu a senha? Peça ao administrador para redefinir.</p>'; ?>
</form>
<script>
(function(){
  // // Mostrar/ocultar senha: melhoria progressiva, sem dependências (o formulário funciona sem JS).
  var i=document.getElementById('senha'),b=document.getElementById('olho');
  var s='<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">';
  var aberto=s+'<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>';
  var fechado=s+'<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>';
  function atualiza(){var v=i.type==='text';b.innerHTML=v?fechado:aberto;b.title=b.ariaLabel=v?'Ocultar senha':'Mostrar senha';}
  b.onclick=function(){i.type=i.type==='password'?'text':'password';atualiza();};
  atualiza();
})();
</script>
<?php rodape();
