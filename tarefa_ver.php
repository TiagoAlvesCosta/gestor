<?php require 'config.php'; exige_login(); $u=user();
$id=(int)($_GET['id']??0);
$r=db()->prepare('SELECT t.*,c.nome criador FROM tarefas t JOIN usuarios c ON c.id=t.criada_por WHERE t.id=?'); $r->execute([$id]); $t=$r->fetch(); if(!$t) exit('Tarefa não encontrada');
$pode=$u['perfil']==='admin'||$t['criada_por']==$u['id'];
$a=db()->prepare('SELECT * FROM anexos WHERE tarefa_id=?'); $a->execute([$id]); $anexos=$a->fetchAll();
if($_SERVER['REQUEST_METHOD']==='POST' && csrf_ok() && $pode){
  foreach($anexos as $x) @unlink(__DIR__.'/uploads/'.$x['arquivo']);
  db()->prepare('DELETE FROM tarefas WHERE id=?')->execute([$id]); header('Location: index.php'); exit;
}
topo('Tarefa #'.$id); ?>
<div class="card">
  <h2>#<?= $id ?> — <?= h($t['titulo']) ?> <span class="st s<?= array_search($t['status'],STATUS) ?>"><?= $t['status'] ?></span></h2>
  <p><b>Empresa:</b> <?= h($t['empresa']) ?> · <b>Cliente:</b> <?= h($t['cliente']) ?> · <b>Pedinte:</b> <?= h($t['pedinte']) ?></p>
  <p><b>Criada por:</b> <?= h($t['criador']) ?> em <?= data_br($t['criada_em']) ?> · <b>Concluída em:</b> <?= data_br($t['concluida_em']) ?></p>
  <div class="desc"><?= nl2br(h($t['descricao'])) ?></div>
  <div class="midia"><?php foreach($anexos as $x):
    $src='arquivo.php?id='.$x['id'];
    echo $x['tipo']==='foto' ? '<a href="'.$src.'" target="_blank"><img src="'.$src.'" alt="'.h($x['nome_original']).'"></a>' : '<video src="'.$src.'" controls preload="metadata"></video>';
  endforeach; ?></div>
  <?php if($pode): ?>
  <form method="post" onsubmit="return confirm('Apagar esta tarefa e seus anexos?')"><input type="hidden" name="csrf" value="<?= csrf() ?>">
    <a class="btn" href="tarefa_form.php?id=<?= $id ?>">Editar</a> <button class="perigo">Apagar</button> <a href="index.php">Voltar</a></form>
  <?php else: echo '<a href="index.php">Voltar</a>'; endif; ?>
</div>
<?php rodape();
