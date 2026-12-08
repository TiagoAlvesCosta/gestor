<?php require 'config.php'; exige_login(); $u=user();
$id=(int)($_GET['id']??0);
$t=['titulo'=>'','empresa'=>'','cliente'=>'','pedinte'=>'','descricao'=>'','status'=>'Pendente']; $anexos=[];
if($id){
  $r=db()->prepare('SELECT * FROM tarefas WHERE id=?'); $r->execute([$id]); $t=$r->fetch(); if(!$t) exit('Tarefa não encontrada');
  if($u['perfil']!=='admin' && $t['criada_por']!=$u['id']){ http_response_code(403); exit('Só o criador ou o admin pode editar.'); }
  $a=db()->prepare('SELECT * FROM anexos WHERE tarefa_id=?'); $a->execute([$id]); $anexos=$a->fetchAll();
}
$erro='';
if($_SERVER['REQUEST_METHOD']==='POST' && csrf_ok()){
  foreach(['titulo','empresa','cliente','pedinte','descricao'] as $c) $t[$c]=trim($_POST[$c]??'');
  $t['status']=in_array($_POST['status']??'',STATUS)?$_POST['status']:'Pendente';
  if(!$t['titulo']||!$t['empresa']||!$t['cliente']||!$t['pedinte']) $erro='Preencha título, empresa, cliente e pedinte.';
  else {
    $v=[$t['titulo'],$t['empresa'],$t['cliente'],$t['pedinte'],$t['descricao'],$t['status']];
    if($id){
      db()->prepare("UPDATE tarefas SET titulo=?,empresa=?,cliente=?,pedinte=?,descricao=?,status=?,concluida_em=CASE WHEN ?='Concluído' THEN COALESCE(concluida_em,NOW()) ELSE NULL END WHERE id=?")->execute([...$v,$t['status'],$id]);
      foreach($_POST['rm']??[] as $aid){
        $s=db()->prepare('SELECT arquivo FROM anexos WHERE id=? AND tarefa_id=?'); $s->execute([(int)$aid,$id]);
        if($f=$s->fetchColumn()){ @unlink(__DIR__."/uploads/$f"); db()->prepare('DELETE FROM anexos WHERE id=?')->execute([(int)$aid]); }
      }
    } else {
      db()->prepare("INSERT INTO tarefas(titulo,empresa,cliente,pedinte,descricao,status,criada_por,concluida_em) VALUES(?,?,?,?,?,?,?,IF(?='Concluído',NOW(),NULL))")->execute([...$v,$u['id'],$t['status']]);
      $id=(int)db()->lastInsertId();
    }
    $e=salvar_anexos($id); if($e) $_SESSION['aviso']='Salvo, mas: '.$e;
    header("Location: tarefa_ver.php?id=$id"); exit;
  }
}
topo($id?'Editar tarefa':'Nova tarefa'); ?>
<form method="post" enctype="multipart/form-data" class="card">
  <h2><?= $id?'Editar tarefa #'.$id:'Nova tarefa' ?></h2>
  <?php if($erro) echo '<p class="aviso">'.h($erro).'</p>'; ?>
  <input type="hidden" name="csrf" value="<?= csrf() ?>">
  <label>Título<input name="titulo" value="<?= h($t['titulo']) ?>" required></label>
  <div class="trio">
    <label>Empresa<input name="empresa" value="<?= h($t['empresa']) ?>" required></label>
    <label>Cliente solicitante<input name="cliente" value="<?= h($t['cliente']) ?>" required></label>
    <label>Pedinte<input name="pedinte" value="<?= h($t['pedinte']) ?>" required></label>
  </div>
  <label>Status<select name="status"><?php foreach(STATUS as $s) echo '<option'.($t['status']===$s?' selected':'').'>'.$s.'</option>'; ?></select></label>
  <label>Descrição (texto e números)<textarea name="descricao" rows="8"><?= h($t['descricao']) ?></textarea></label>
  <?php foreach($anexos as $a) echo '<label class="chk"><input type="checkbox" name="rm[]" value="'.$a['id'].'"> Remover '.h($a['nome_original']).'</label>'; ?>
  <label>Fotos e vídeos (até 10 MB cada)<input type="file" name="anexos[]" multiple accept="image/*,video/*"></label>
  <button>Salvar</button> <a href="index.php">Cancelar</a>
</form>
<?php rodape();
