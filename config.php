<?php
const DB_HOST='localhost', DB_NAME='gestor_tarefas', DB_USER='root', DB_PASS='';
const MAX_UPLOAD=10*1024*1024;
const STATUS=['Pendente','Em produção','Concluído','Cancelado'];
session_start();
function db(): PDO { static $p; return $p ??= new PDO('mysql:host='.DB_HOST.';port=3307;dbname=';charset=utf8mb4',DB_USER,DB_PASS,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]); }
function h($s){ return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8'); }
function user(){ return $_SESSION['u']??null; }
function exige_login(){ if(!user()){ header('Location: login.php'); exit; } }
function exige_admin(){ exige_login(); if(user()['perfil']!=='admin'){ http_response_code(403); exit('Acesso negado'); } }
function csrf(){ return $_SESSION['csrf'] ??= bin2hex(random_bytes(16)); }
function csrf_ok(){ return hash_equals($_SESSION['csrf']??'',$_POST['csrf']??''); }
function data_br($d){ return $d? date('d/m/Y H:i',strtotime($d)) : '—'; }
function topo($t){
  $u=user();
  echo '<!doctype html><html lang="pt-BR"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.h($t).'</title><link rel="stylesheet" href="style.css"><header><b>Gestor de Tarefas</b>';
  if($u) echo '<nav><a href="index.php">Tarefas</a><a href="tarefa_form.php">+ Nova</a>'.($u['perfil']==='admin'?'<a href="usuarios.php">Usuários</a>':'').'<span>'.h($u['nome']).' · <a href="trocar_senha.php">Minha senha</a> · <a href="logout.php">Sair</a></span></nav>';
  echo '</header><main>';
  if(!empty($_SESSION['aviso'])){ echo '<p class="aviso">'.h($_SESSION['aviso']).'</p>'; unset($_SESSION['aviso']); }
}
function rodape(){ echo '</main></html>'; }
function salvar_anexos($tid){
  if(empty($_FILES['anexos']['name'][0])) return '';
  $ok=['jpg'=>'foto','jpeg'=>'foto','png'=>'foto','gif'=>'foto','webp'=>'foto','mp4'=>'video','webm'=>'video','mov'=>'video'];
  $erros=[]; $fi=new finfo(FILEINFO_MIME_TYPE);
  foreach($_FILES['anexos']['name'] as $i=>$nome){
    if($_FILES['anexos']['error'][$i]!==UPLOAD_ERR_OK){ $erros[]="$nome: falha no envio (veja os limites do php.ini)"; continue; }
    $ext=strtolower(pathinfo($nome,PATHINFO_EXTENSION));
    if(!isset($ok[$ext])){ $erros[]="$nome: tipo não permitido"; continue; }
    if($_FILES['anexos']['size'][$i]>MAX_UPLOAD){ $erros[]="$nome: maior que 10 MB"; continue; }
    if(!preg_match('#^(image|video)/#',$fi->file($_FILES['anexos']['tmp_name'][$i]))){ $erros[]="$nome: conteúdo inválido"; continue; }
    $arq=bin2hex(random_bytes(12)).'.'.$ext;
    move_uploaded_file($_FILES['anexos']['tmp_name'][$i],__DIR__."/uploads/$arq");
    db()->prepare('INSERT INTO anexos(tarefa_id,nome_original,arquivo,tipo) VALUES(?,?,?,?)')->execute([$tid,$nome,$arq,$ok[$ext]]);
  }
  return implode('; ',$erros);
}
