<?php
/**
 * chat_api.php — API JSON do chat (conversas diretas, grupos, amigos e bloqueios)
 *
 * Leitura (GET):  lista, mensagens, grupo_info.
 * Escrita (POST, exige CSRF): enviar, abrir, add_amigo, rem_amigo, bloquear, desbloquear,
 *                             criar_grupo, grupo_add, grupo_sair.
 * Resposta: {"ok":true,...} ou {"ok":false,"erro":"..."} com código HTTP de erro.
 *
 * Modelo: contatos guarda a lista de amigos/bloqueados de cada usuário; conversas diretas são únicas por par
 * (coluna chave); quem exclui ou bloqueia um contato deixa de ver a conversa, e ela só volta se o outro
 * escrever (e não estiver bloqueado). Autorização: toda ação confere se o usuário é membro da conversa.
 */
require 'config.php'; exige_login(); $eu=(int)user()['id'];
header('Content-Type: application/json; charset=utf-8');
$pdo=db();
function ok(array $d=[]){ echo json_encode(['ok'=>true]+$d); exit; }
function erro(string $m,int $c=400){ http_response_code($c); echo json_encode(['ok'=>false,'erro'=>$m]); exit; }
function um(string $sql,array $p){ global $pdo; $s=$pdo->prepare($sql); $s->execute($p); return $s->fetchColumn(); }
function membro($c,$u){ return (bool)um('SELECT 1 FROM conversa_membros WHERE conversa_id=? AND usuario_id=?',[$c,$u]); }
function bloqueou($a,$b){ return (bool)um('SELECT bloqueado FROM contatos WHERE usuario_id=? AND contato_id=?',[$a,$b]); }   // $a bloqueou $b?
function chave($a,$b){ return min($a,$b).'_'.max($a,$b); }
function outro($ch,$eu){ [$x,$y]=explode('_',$ch); return (int)($x==$eu?$y:$x); }
function entra($c,$u){ global $pdo; $pdo->prepare('INSERT IGNORE INTO conversa_membros(conversa_id,usuario_id) VALUES(?,?)')->execute([$c,$u]); }
function direto($a,$b){   // id da conversa direta do par (cria se não existir)
  global $pdo; $k=chave($a,$b); $id=um('SELECT id FROM conversas WHERE chave=?',[$k]);
  if(!$id){ $pdo->prepare("INSERT INTO conversas(tipo,chave,criada_por) VALUES('direto',?,?)")->execute([$k,$a]); $id=$pdo->lastInsertId(); }
  return (int)$id;
}
function contato($a,$b,$bl){   // grava/atualiza a linha da lista de contatos de $a
  global $pdo;
  if(um('SELECT 1 FROM contatos WHERE usuario_id=? AND contato_id=?',[$a,$b])) $pdo->prepare('UPDATE contatos SET bloqueado=? WHERE usuario_id=? AND contato_id=?')->execute([$bl,$a,$b]);
  else $pdo->prepare('INSERT INTO contatos(usuario_id,contato_id,bloqueado) VALUES(?,?,?)')->execute([$a,$b,$bl]);
}
function sair_da_direta($eu,$o){ global $pdo; $d=um('SELECT id FROM conversas WHERE chave=?',[chave($eu,$o)]); if($d) $pdo->prepare('DELETE FROM conversa_membros WHERE conversa_id=? AND usuario_id=?')->execute([$d,$eu]); }

$nomes=[]; foreach($pdo->query('SELECT id,nome FROM usuarios') as $r) $nomes[(int)$r['id']]=$r['nome'];
$acao=$_REQUEST['acao']??'';
if(in_array($acao,['enviar','abrir','add_amigo','rem_amigo','bloquear','desbloquear','criar_grupo','grupo_add','grupo_sair'],true)
   && ($_SERVER['REQUEST_METHOD']!=='POST' || !csrf_ok())) erro('Requisição inválida');
$o=(int)($_POST['usuario']??0); $cid=(int)($_REQUEST['conversa']??0);
if(in_array($acao,['abrir','add_amigo','rem_amigo','bloquear','desbloquear','grupo_add'],true) && ($o===$eu || !isset($nomes[$o]))) erro('Usuário inválido');

switch($acao){
case 'lista':
  $ct=[]; $s=$pdo->prepare('SELECT contato_id,bloqueado FROM contatos WHERE usuario_id=?'); $s->execute([$eu]);
  foreach($s as $r) $ct[(int)$r['contato_id']]=(int)$r['bloqueado'];
  $s=$pdo->prepare('SELECT c.id,c.tipo,c.nome,c.chave,
      (SELECT texto FROM mensagens WHERE conversa_id=c.id ORDER BY id DESC LIMIT 1) ultima,
      (SELECT criada_em FROM mensagens WHERE conversa_id=c.id ORDER BY id DESC LIMIT 1) ultima_em,
      (SELECT COUNT(*) FROM mensagens m WHERE m.conversa_id=c.id AND m.id>cm.ultimo_lido_id AND m.usuario_id<>?) nao_lidas
    FROM conversas c JOIN conversa_membros cm ON cm.conversa_id=c.id AND cm.usuario_id=? ORDER BY ultima_em DESC, c.id DESC');
  $s->execute([$eu,$eu]); $l=[];
  foreach($s as $c){
    $d=$c['tipo']==='direto'; $ou=$d?outro($c['chave'],$eu):0;
    $l[]=['id'=>(int)$c['id'],'tipo'=>$c['tipo'],'nome'=>$d?($nomes[$ou]??'?'):$c['nome'],'outro'=>$ou,
          'amigo'=>$d&&isset($ct[$ou])&&!$ct[$ou],'ultima'=>mb_substr((string)$c['ultima'],0,60),'nao_lidas'=>(int)$c['nao_lidas']];
  }
  $p=[]; foreach($nomes as $id=>$n) if($id!==$eu) $p[]=['id'=>$id,'nome'=>$n,'amigo'=>isset($ct[$id])&&!$ct[$id],'bloqueado'=>!empty($ct[$id])];
  ok(['conversas'=>$l,'pessoas'=>$p]);

case 'mensagens':
  if(!membro($cid,$eu)) erro('Sem acesso',403);
  $dep=(int)($_GET['depois']??0);
  if($dep>0){ $s=$pdo->prepare('SELECT id,usuario_id,texto,criada_em FROM mensagens WHERE conversa_id=? AND id>? ORDER BY id LIMIT 200'); $s->execute([$cid,$dep]); }
  else { $s=$pdo->prepare('SELECT * FROM (SELECT id,usuario_id,texto,criada_em FROM mensagens WHERE conversa_id=? ORDER BY id DESC LIMIT 100) x ORDER BY id'); $s->execute([$cid]); }
  $m=[]; foreach($s as $r) $m[]=['id'=>(int)$r['id'],'de'=>(int)$r['usuario_id'],'nome'=>$nomes[(int)$r['usuario_id']]??'?','texto'=>$r['texto'],'hora'=>date('d/m H:i',strtotime($r['criada_em']))];
  if($m){ $u=end($m)['id']; $pdo->prepare('UPDATE conversa_membros SET ultimo_lido_id=? WHERE conversa_id=? AND usuario_id=? AND ultimo_lido_id<?')->execute([$u,$cid,$eu,$u]); }
  ok(['mensagens'=>$m]);

case 'enviar':
  $t=trim($_POST['texto']??''); if($t===''||mb_strlen($t)>2000) erro('Mensagem inválida.');
  if(!membro($cid,$eu)) erro('Sem acesso',403);
  $c=$pdo->prepare('SELECT tipo,chave FROM conversas WHERE id=?'); $c->execute([$cid]); $c=$c->fetch();
  if($c['tipo']==='direto'){
    $ou=outro($c['chave'],$eu);
    if(bloqueou($eu,$ou)) erro('Desbloqueie este contato para enviar mensagens.');
    if(bloqueou($ou,$eu)) erro('Não foi possível enviar a mensagem.');
    entra($cid,$ou);   // se o outro lado tinha escondido a conversa, ela reaparece para ele
  }
  $pdo->prepare('INSERT INTO mensagens(conversa_id,usuario_id,texto) VALUES(?,?,?)')->execute([$cid,$eu,$t]);
  ok(['id'=>(int)$pdo->lastInsertId()]);

case 'abrir':   // qualquer usuário pode conversar com qualquer outro (exceto bloqueios)
  if(bloqueou($eu,$o)) erro('Desbloqueie este contato para conversar.');
  if(bloqueou($o,$eu)) erro('Não foi possível iniciar a conversa.');
  $d=direto($eu,$o); entra($d,$eu); ok(['conversa'=>$d]);

case 'add_amigo':
  if(bloqueou($o,$eu)) erro('Não foi possível adicionar este usuário.');
  contato($eu,$o,0); $d=direto($eu,$o); entra($d,$eu); ok(['conversa'=>$d]);

case 'rem_amigo':   // exclui da lista e esconde a conversa (o histórico fica guardado)
  $pdo->prepare('DELETE FROM contatos WHERE usuario_id=? AND contato_id=? AND bloqueado=0')->execute([$eu,$o]);
  sair_da_direta($eu,$o); ok();

case 'bloquear':
  contato($eu,$o,1); sair_da_direta($eu,$o); ok();

case 'desbloquear':
  $pdo->prepare('DELETE FROM contatos WHERE usuario_id=? AND contato_id=? AND bloqueado=1')->execute([$eu,$o]); ok();

case 'criar_grupo':
  $nome=trim($_POST['nome']??''); $ms=array_unique(array_map('intval',(array)($_POST['membros']??[])));
  if($nome===''||mb_strlen($nome)>60) erro('Dê um nome ao grupo (até 60 caracteres).');
  $ms=array_values(array_filter($ms,function($x) use($nomes,$eu){ return $x!==$eu && isset($nomes[$x]) && !bloqueou($x,$eu); }));
  if(!$ms) erro('Escolha ao menos uma pessoa.');
  $pdo->prepare("INSERT INTO conversas(tipo,nome,criada_por) VALUES('grupo',?,?)")->execute([$nome,$eu]); $g=(int)$pdo->lastInsertId();
  entra($g,$eu); foreach($ms as $x) entra($g,$x);
  ok(['conversa'=>$g]);

case 'grupo_info':
  if(um('SELECT tipo FROM conversas WHERE id=?',[$cid])!=='grupo' || !membro($cid,$eu)) erro('Sem acesso',403);
  $s=$pdo->prepare('SELECT usuario_id FROM conversa_membros WHERE conversa_id=?'); $s->execute([$cid]); $m=[];
  foreach($s as $r) $m[]=['id'=>(int)$r['usuario_id'],'nome'=>$nomes[(int)$r['usuario_id']]??'?'];
  ok(['membros'=>$m]);

case 'grupo_add':
  if(um('SELECT tipo FROM conversas WHERE id=?',[$cid])!=='grupo' || !membro($cid,$eu)) erro('Sem acesso',403);
  if(bloqueou($o,$eu)) erro('Não foi possível adicionar este usuário.');
  entra($cid,$o); ok();

case 'grupo_sair':
  $pdo->prepare('DELETE FROM conversa_membros WHERE conversa_id=? AND usuario_id=?')->execute([$cid,$eu]);
  if(!um('SELECT COUNT(*) FROM conversa_membros WHERE conversa_id=?',[$cid]) && um('SELECT tipo FROM conversas WHERE id=?',[$cid])==='grupo')
    $pdo->prepare('DELETE FROM conversas WHERE id=?')->execute([$cid]);   // grupo vazio some (mensagens saem em cascata)
  ok();

default: erro('Ação inválida.');
}
