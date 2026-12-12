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
topo('Tarefa'); ?>
<?php include '_detalhe.php'; ?>
<?php rodape();