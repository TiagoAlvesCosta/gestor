<?php require 'config.php'; exige_login();
$r=db()->prepare('SELECT arquivo FROM anexos WHERE id=?'); $r->execute([(int)($_GET['id']??0)]); $f=$r->fetchColumn();
$p=__DIR__."/uploads/$f"; if(!$f||!is_file($p)){ http_response_code(404); exit; }
header('Content-Type: '.(new finfo(FILEINFO_MIME_TYPE))->file($p)); header('Content-Length: '.filesize($p)); header('X-Content-Type-Options: nosniff');
readfile($p);
