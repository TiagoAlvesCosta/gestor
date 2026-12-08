<?php require 'config.php'; exige_login(); $u=user();
$campos=['criador','empresa','cliente','status','cr_de','cr_ate','co_de','co_ate','ord','dir'];
if($_SERVER['REQUEST_METHOD']==='POST' && csrf_ok()){
  $f=array_intersect_key($_POST,array_flip($campos));
  db()->prepare('UPDATE usuarios SET filtro_padrao=? WHERE id=?')->execute([json_encode($f),$u['id']]);
  $_SESSION['aviso']='Visão inicial salva.'; header('Location: index.php?f=1&'.http_build_query($f)); exit;
}
if(isset($_GET['f'])) $F=$_GET;
else { $r=db()->prepare('SELECT filtro_padrao FROM usuarios WHERE id=?'); $r->execute([$u['id']]); $F=json_decode($r->fetchColumn()?:'[]',true)?:[]; }
$w=[]; $p=[];
if(!empty($F['criador'])){ $w[]='t.criada_por=?'; $p[]=(int)$F['criador']; }
foreach(['empresa','cliente'] as $c) if(!empty($F[$c])){ $w[]="t.$c LIKE ?"; $p[]='%'.$F[$c].'%'; }
if(!empty($F['status']) && in_array($F['status'],STATUS)){ $w[]='t.status=?'; $p[]=$F['status']; }
foreach(['cr_de'=>['t.criada_em >=',' 00:00:00'],'cr_ate'=>['t.criada_em <=',' 23:59:59'],'co_de'=>['t.concluida_em >=',' 00:00:00'],'co_ate'=>['t.concluida_em <=',' 23:59:59']] as $k=>[$sq,$suf])
  if(!empty($F[$k])){ $w[]="$sq ?"; $p[]=$F[$k].$suf; }
$cols=['id'=>'t.id','titulo'=>'t.titulo','empresa'=>'t.empresa','cliente'=>'t.cliente','pedinte'=>'t.pedinte','criador'=>'c.nome','status'=>'t.status','criada'=>'t.criada_em','concluida'=>'t.concluida_em'];
$ord=$cols[$F['ord']??'']??'t.criada_em'; $dir=($F['dir']??'desc')==='asc'?'ASC':'DESC';
$q=db()->prepare('SELECT t.*,c.nome criador FROM tarefas t JOIN usuarios c ON c.id=t.criada_por'.($w?' WHERE '.implode(' AND ',$w):'')." ORDER BY $ord $dir"); $q->execute($p); $rows=$q->fetchAll();
$users=db()->query('SELECT id,nome FROM usuarios ORDER BY nome')->fetchAll();
function ordem($k,$rot){ global $F; $d=(($F['ord']??'')===$k && ($F['dir']??'')==='asc')?'desc':'asc'; return '<a href="?'.h(http_build_query(array_merge($F,['f'=>1,'ord'=>$k,'dir'=>$d]))).'">'.$rot.'</a>'; }
topo('Tarefas'); ?>
<form method="<?= 'get' ?>" class="filtros" id="ff">
  <input type="hidden" name="f" value="1"><input type="hidden" name="ord" value="<?= h($F['ord']??'') ?>"><input type="hidden" name="dir" value="<?= h($F['dir']??'') ?>">
  <label>Criador<select name="criador"><option value="">Todos</option><?php foreach($users as $x) echo '<option value="'.$x['id'].'"'.(($F['criador']??'')==$x['id']?' selected':'').'>'.h($x['nome']).'</option>'; ?></select></label>
  <label>Empresa<input name="empresa" value="<?= h($F['empresa']??'') ?>"></label>
  <label>Cliente<input name="cliente" value="<?= h($F['cliente']??'') ?>"></label>
  <label>Status<select name="status"><option value="">Todos</option><?php foreach(STATUS as $s) echo '<option'.(($F['status']??'')===$s?' selected':'').'>'.$s.'</option>'; ?></select></label>
  <label>Criada de<input type="date" name="cr_de" value="<?= h($F['cr_de']??'') ?>"></label>
  <label>Criada até<input type="date" name="cr_ate" value="<?= h($F['cr_ate']??'') ?>"></label>
  <label>Concluída de<input type="date" name="co_de" value="<?= h($F['co_de']??'') ?>"></label>
  <label>Concluída até<input type="date" name="co_ate" value="<?= h($F['co_ate']??'') ?>"></label>
  <div><button>Filtrar</button> <a href="?f=1">Limpar</a>
  <button type="submit" formmethod="post" name="csrf" value="<?= csrf() ?>" title="Usa estes filtros ao abrir o sistema">Salvar como minha visão inicial</button></div>
</form>
<p><?= count($rows) ?> tarefa(s)</p>
<div class="rolar"><table>
<tr><th><?= ordem('id','#') ?></th><th><?= ordem('titulo','Título') ?></th><th><?= ordem('empresa','Empresa') ?></th><th><?= ordem('cliente','Cliente') ?></th><th><?= ordem('pedinte','Pedinte') ?></th><th><?= ordem('criador','Criador') ?></th><th><?= ordem('status','Status') ?></th><th><?= ordem('criada','Criada') ?></th><th><?= ordem('concluida','Concluída') ?></th></tr>
<?php foreach($rows as $t): ?>
<tr><td><?= $t['id'] ?></td><td><a href="tarefa_ver.php?id=<?= $t['id'] ?>"><?= h($t['titulo']) ?></a></td><td><?= h($t['empresa']) ?></td><td><?= h($t['cliente']) ?></td><td><?= h($t['pedinte']) ?></td><td><?= h($t['criador']) ?></td><td><span class="st s<?= array_search($t['status'],STATUS) ?>"><?= $t['status'] ?></span></td><td><?= data_br($t['criada_em']) ?></td><td><?= data_br($t['concluida_em']) ?></td></tr>
<?php endforeach; ?>
</table></div>
<?php rodape();
