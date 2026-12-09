<?php
/**
 * arquivo.php — Entrega protegida de anexos
 *
 * uploads/ é bloqueado por .htaccess; os arquivos só saem por aqui, para usuários autenticados.
 * O arquivo é localizado pelo ID no banco (nunca por caminho vindo do cliente), o que previne path traversal.
 */
require 'config.php'; exige_login();
$r=db()->prepare('SELECT arquivo FROM anexos WHERE id=?'); $r->execute([(int)($_GET['id']??0)]); $f=$r->fetchColumn();
$p=__DIR__."/uploads/$f"; if(!$f||!is_file($p)){ http_response_code(404); exit; }
// // MIME detectado pelo conteúdo + nosniff: impede o navegador de interpretar o arquivo como outro tipo.
header('Content-Type: '.(new finfo(FILEINFO_MIME_TYPE))->file($p)); header('Content-Length: '.filesize($p)); header('X-Content-Type-Options: nosniff');
readfile($p);
