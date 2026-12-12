<?php
/**
 * tarefa_modal.php — Fragmento HTML do detalhe da tarefa (carregado por modal.js via fetch)
 *
 * Mesmas regras de tarefa_ver.php: leitura para qualquer usuário logado; editar/apagar só criador ou admin.
 * Devolve só o conteúdo da caixa (comentários + detalhe), sem menu/rodapé, para exibir na caixa flutuante.
 */
require 'config.php'; exige_login(); $u=user();
$id=(int)($_GET['id']??0);
$r=db()->prepare('SELECT t.*,c.nome criador FROM tarefas t JOIN usuarios c ON c.id=t.criada_por WHERE t.id=?'); $r->execute([$id]); $t=$r->fetch();
if(!$t){ http_response_code(404); exit('Tarefa não encontrada'); }
$pode=$u['perfil']==='admin'||$t['criada_por']==$u['id'];
$a=db()->prepare('SELECT * FROM anexos WHERE tarefa_id=?'); $a->execute([$id]); $anexos=$a->fetchAll();
$modal=true;
$c=db()->prepare('SELECT c.*,u.nome FROM comentarios c JOIN usuarios u ON u.id=c.usuario_id WHERE c.tarefa_id=? ORDER BY c.criado_em, c.id'); $c->execute([$id]); $cs=$c->fetchAll();
include '_modal_corpo.php';
