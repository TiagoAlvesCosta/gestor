<?php
/**
 * mover_meu.php — Endpoint AJAX de "Minhas tarefas"
 *
 * Entrada (POST): csrf, id, destino (entrada|hoje|semana|mes|depois|concluido|cancelado).
 * Saída: JSON {ok, prazo} | 400 entrada inválida | 403 não é sua | 404 inexistente.
 * Regras: só o dono move; soltar numa coluna de prazo define o prazo (e reabre tarefa concluída/cancelada
 * como Pendente); soltar em Concluído/Cancelado só muda o status e preserva o prazo.
 */
require 'config.php'; require 'periodos.php'; exige_login(); $u=user();
if($_SERVER['REQUEST_METHOD']!=='POST' || !csrf_ok()){ http_response_code(400); exit; }
$id=(int)($_POST['id']??0); $dest=$_POST['destino']??'';
if(!in_array($dest,['entrada','hoje','semana','mes','depois','concluido','cancelado'],true)){ http_response_code(400); exit; }
$r=db()->prepare('SELECT status,criada_por,prazo FROM tarefas WHERE id=?'); $r->execute([$id]); $t=$r->fetch();
if(!$t){ http_response_code(404); exit; }
if($t['criada_por']!=$u['id']){ http_response_code(403); exit; }
$muda=!in_array($dest,['concluido','cancelado'],true);
if($muda){ $status=in_array($t['status'],['Concluído','Cancelado'],true)?'Pendente':$t['status']; $prazo=prazo_destino($dest,limites()); }
else { $status=$dest==='concluido'?'Concluído':'Cancelado'; $prazo=$t['prazo']; }
// Ordem do SET importa no MySQL: status_alterado_em antes de status (compara com o valor antigo).
$sql="UPDATE tarefas SET status_alterado_em=IF(status<>?,NOW(),status_alterado_em),status=?,concluida_em=CASE WHEN ?='Concluído' THEN COALESCE(concluida_em,NOW()) ELSE NULL END".($muda?',prazo=?':'')." WHERE id=?";
db()->prepare($sql)->execute(array_merge([$status,$status,$status],$muda?[$prazo]:[],[$id]));
header('Content-Type: application/json');
echo json_encode(['ok'=>true,'prazo'=>$prazo?date('d/m/Y',strtotime($prazo)):'']);