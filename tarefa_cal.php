<?php
/**
 * tarefa_cal.php — Detalhe da tarefa para a caixa do calendário (carregado por modal.js)
 *
 * Mesmo bloco de _detalhe.php, mas SEM comentários e SEM o botão Apagar.
 * "Editar" abre o formulário já com volta=calendario, para retornar ao calendário depois de salvar.
 */
require 'config.php'; exige_login(); $u=user();
$id=(int)($_GET['id']??0);
$r=db()->prepare('SELECT t.*,c.nome criador FROM tarefas t JOIN usuarios c ON c.id=t.criada_por WHERE t.id=?'); $r->execute([$id]); $t=$r->fetch();
if(!$t){ http_response_code(404); exit('Tarefa não encontrada'); }
$pode=$u['perfil']==='admin'||$t['criada_por']==$u['id'];
$a=db()->prepare('SELECT * FROM anexos WHERE tarefa_id=?'); $a->execute([$id]); $anexos=$a->fetchAll();
$modal=true; $sem_apagar=true; $editar_extra='&volta=calendario';
include '_detalhe.php';
