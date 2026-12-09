<?php
/**
 * mover.php — Endpoint AJAX do quadro (status + ordem)
 *
 * Entrada (POST): csrf, id (cartão movido), status (coluna destino), ordem (IDs da coluna destino na ordem final).
 * Saída: 200 "ok" | 400 entrada inválida | 403 sem permissão | 404 tarefa inexistente.
 * Idempotente quanto à ordem: reenviar o mesmo payload resulta no mesmo estado.
 */
require 'config.php'; exige_login(); $u=user();
if($_SERVER['REQUEST_METHOD']!=='POST' || !csrf_ok()){ http_response_code(400); exit; }
$id=(int)($_POST['id']??0); $st=$_POST['status']??'';
if(!in_array($st,STATUS,true)){ http_response_code(400); exit; }
// // Sanitiza a lista de IDs: inteiros, sem zeros, no máximo 500.
$ids=array_slice(array_values(array_filter(array_map('intval',explode(',',$_POST['ordem']??'')))),0,500);
$pdo=db();
$r=$pdo->prepare('SELECT criada_por,status FROM tarefas WHERE id=?'); $r->execute([$id]); $t=$r->fetch();
if(!$t){ http_response_code(404); exit; }
// // Transação: troca de status e reordenação são atômicas (ou grava tudo ou nada).
$pdo->beginTransaction();
// // Regra de negócio: só criador/admin muda o status. Reordenar dentro da mesma coluna é livre a qualquer usuário logado.
if($t['status']!==$st){
  if($u['perfil']!=='admin' && $t['criada_por']!=$u['id']){ $pdo->rollBack(); http_response_code(403); exit; }
  // // No MySQL as atribuições do SET são avaliadas da esquerda para a direita:
  // // status_alterado_em precisa vir ANTES de status para comparar com o valor antigo.
  // // concluida_em: preserva a 1ª data de conclusão e é limpa ao sair de 'Concluído'.
  $pdo->prepare("UPDATE tarefas SET status_alterado_em=IF(status<>?,NOW(),status_alterado_em),status=?,concluida_em=CASE WHEN ?='Concluído' THEN COALESCE(concluida_em,NOW()) ELSE NULL END WHERE id=?")->execute([$st,$st,$st,$id]);
}
// // Posição = índice na lista recebida (base 1). Tarefas novas têm ordem 0 e aparecem no topo.
$q=$pdo->prepare('UPDATE tarefas SET ordem=? WHERE id=?');
foreach($ids as $i=>$x) $q->execute([$i+1,$x]);
$pdo->commit();
echo 'ok';
