<?php
/**
 * comentar.php — Grava um comentário e devolve o HTML dele (modal.js o anexa à lista)
 *
 * Entrada (POST): csrf, tarefa_id, texto (1 a 2000 caracteres). Qualquer usuário logado pode comentar.
 * Saída: HTML do comentário | 400 entrada inválida | 404 tarefa inexistente.
 * O texto é guardado cru e escapado só na saída (h()), o que previne XSS.
 */
require 'config.php'; exige_login(); $u=user();
if($_SERVER['REQUEST_METHOD']!=='POST' || !csrf_ok()){ http_response_code(400); exit; }
$tid=(int)($_POST['tarefa_id']??0); $txt=trim($_POST['texto']??'');
if($txt==='' || mb_strlen($txt)>2000){ http_response_code(400); exit; }
$r=db()->prepare('SELECT 1 FROM tarefas WHERE id=?'); $r->execute([$tid]);
if(!$r->fetchColumn()){ http_response_code(404); exit; }
db()->prepare('INSERT INTO comentarios(tarefa_id,usuario_id,texto) VALUES(?,?,?)')->execute([$tid,$u['id'],$txt]);
$q=db()->prepare('SELECT c.*,u.nome FROM comentarios c JOIN usuarios u ON u.id=c.usuario_id WHERE c.id=?'); $q->execute([db()->lastInsertId()]); $c=$q->fetch();
include '_comentario.php';
