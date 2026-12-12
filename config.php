<?php
/**
 * config.php — Bootstrap da aplicação
 *
 * Papel: configuração, sessão, conexão PDO, helpers de segurança (XSS, CSRF, autorização) e layout compartilhado.
 * Incluído por TODAS as páginas: qualquer alteração aqui impacta o sistema inteiro.
 *
 * Contrato com o banco: STATUS deve espelhar o ENUM de tarefas.status (schema.sql);
 * a posição de cada status também alimenta as classes CSS .s0..s3 (style.css).
 * Produção: usar usuário MySQL dedicado, sem privilégio de DDL (sql/seguranca.sql), em vez de root.
 */
// // ---- Configuração ----
const DB_HOST='localhost', DB_NAME='gestor_tarefas', DB_USER='root', DB_PASS='';
const MAX_UPLOAD=10*1024*1024;
const STATUS=['Pendente','Em produção','Concluído','Cancelado'];
session_start();
// // ---- Banco de dados ----
// // Conexão PDO única (lazy singleton). ERRMODE_EXCEPTION transforma falhas em exceções e todo SQL do projeto
// // usa prepared statements (previne SQL injection). Porta 3307 fixa na DSN: extrair para constante se o ambiente mudar.
function db(): PDO { static $p; return $p ??= new PDO('mysql:host='.DB_HOST.';port=3307;dbname='.DB_NAME.';charset=utf8mb4',DB_USER,DB_PASS,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]); }
// // ---- Segurança ----
// // Escape de saída (XSS): toda variável impressa em HTML deve passar por h().
function h($s){ return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8'); }
// // Autenticação/autorização: sessão guarda só id, nome e perfil (nunca a senha).
function user(){ return $_SESSION['u']??null; }
function exige_login(){ if(!user()){ header('Location: login.php'); exit; } }
function exige_admin(){ exige_login(); if(user()['perfil']!=='admin'){ http_response_code(403); exit('Acesso negado'); } }
// // CSRF: token por sessão, exigido em todo POST que altera estado (comparação em tempo constante).
function csrf(){ return $_SESSION['csrf'] ??= bin2hex(random_bytes(16)); }
function csrf_ok(){ return hash_equals($_SESSION['csrf']??'',$_POST['csrf']??''); }
// // ---- Apresentação ----
function data_br($d){ return $d? date('d/m/Y H:i',strtotime($d)) : '—'; }
// // Layout: topo() abre a página (menu por perfil + mensagem flash de uso único); rodape() fecha.
function topo($t){
  $u=user();
  echo '<!doctype html><html lang="pt-BR"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.h($t).'</title><link rel="stylesheet" href="style.css?v='.filemtime(__DIR__.'/style.css').'"><header><b>Gerenciador de Tarefas</b>';
  if($u) echo '<nav><div class="menu"><a href="index.php">Tarefas &#9662;</a><div class="sub"><a href="minhas.php">Minhas tarefas</a></div></div><a href="tarefa_form.php">+ Nova</a><a href="calendario.php">Calendário</a><a href="chat.php">Chat</a>'.($u['perfil']==='admin'?'<a href="usuarios.php">Usuários</a>':'').'<span>'.h($u['nome']).' · <a href="logout.php">Sair</a></span></nav>';
  echo '</header><main>';
  if(!empty($_SESSION['aviso'])){ echo '<p class="aviso">'.h($_SESSION['aviso']).'</p>'; unset($_SESSION['aviso']); }
}
function rodape(){ echo '</main></html>'; }
// // ---- Upload de anexos ----
// // Defesa em camadas: whitelist de extensão, limite de tamanho, MIME real via finfo e nome aleatório no disco
// // (evita colisão e execução de arquivo enviado). Retorna os erros agregados; string vazia = tudo certo.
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
