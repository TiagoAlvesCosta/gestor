<?php
/**
 * tarefa_ver.php — Detalhe da tarefa e exclusão
 *
 * Leitura liberada a qualquer usuário logado; editar e apagar só para criador ou admin.
 * Data de cancelamento é derivada: só existe enquanto o status atual é Cancelado (reabrir a tarefa a limpa).
 */
require 'config.php'; exige_login(); $u=user();
$id=(int)($_GET['id']??0);
$r=db()->prepare('SELECT t.*,c.nome criador FROM tarefas t JOIN usuarios c ON c.id=t.criada_por WHERE t.id=?'); $r->execute([$id]); $t=$r->fetch(); if(!$t) exit('Tarefa não encontrada');
// // Flag de autorização usada na view (esconde botões) e no POST (enforcement real): esconder botão não é proteção.
$pode=$u['perfil']==='admin'||$t['criada_por']==$u['id'];
$a=db()->prepare('SELECT * FROM anexos WHERE tarefa_id=?'); $a->execute([$id]); $anexos=$a->fetchAll();
// // Exclusão: remove os arquivos do disco primeiro; o ON DELETE CASCADE apaga os registros de anexos no banco.
if($_SERVER['REQUEST_METHOD']==='POST' && csrf_ok() && $pode){
  foreach($anexos as $x) @unlink(__DIR__.'/uploads/'.$x['arquivo']);
  db()->prepare('DELETE FROM tarefas WHERE id=?')->execute([$id]); header('Location: index.php'); exit;
}
topo('Tarefa #'.$id); ?>
<div class="card">
  <h2>#<?= $id ?> — <?= h($t['titulo']) ?> <span class="st s<?= array_search($t['status'],STATUS) ?>"><?= $t['status'] ?></span></h2>
  <dl class="info">
    <div><dt>Empresa</dt><dd><?= h($t['empresa']) ?></dd></div>
    <div><dt>Cliente</dt><dd><?= h($t['cliente']) ?></dd></div>
    <div><dt>Criador da tarefa</dt><dd><?= h($t['criador']) ?></dd></div>
    <div><dt>Prazo</dt><dd><?= $t['prazo'] ? date('d/m/Y',strtotime($t['prazo'])) : '—' ?></dd></div>
    <div><dt>Data de criação</dt><dd><?= data_br($t['criada_em']) ?></dd></div>
    <div><dt>Última alteração de status</dt><dd><?= data_br($t['status_alterado_em'] ?? $t['criada_em']) ?></dd></div>
    <div><dt>Data de conclusão</dt><dd><?= data_br($t['concluida_em']) ?></dd></div>
    <div><dt>Data de cancelamento</dt><dd><?= $t['status']==='Cancelado' ? data_br($t['status_alterado_em'] ?? $t['criada_em']) : '—' ?></dd></div>
  </dl>
  <h3>Descrição</h3>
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