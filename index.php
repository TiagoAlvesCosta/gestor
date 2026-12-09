<?php
/**
 * index.php — Painel de tarefas (Quadro Kanban e Lista)
 *
 * Responsabilidades: filtros, ordenação, persistência da visão inicial por usuário e renderização das duas visões.
 * Estado do filtro: GET (?f=1) sobrepõe a visão salva em usuarios.filtro_padrao (JSON).
 * Escrita: só o POST de "salvar visão"; mudanças de status/ordem no quadro vão por AJAX para mover.php.
 */
require 'config.php'; exige_login(); $u=user();
// // Whitelist dos filtros persistíveis (evita gravar chaves arbitrárias em filtro_padrao).
$campos=['criador','empresa','cliente','status','data','vis','ord','dir'];
// // Ação POST: salvar visão inicial. Padrão PRG (redireciona após gravar, evitando reenvio ao atualizar).
if($_SERVER['REQUEST_METHOD']==='POST' && csrf_ok()){
  $f=array_intersect_key($_POST,array_flip($campos));
  db()->prepare('UPDATE usuarios SET filtro_padrao=? WHERE id=?')->execute([json_encode($f),$u['id']]);
  $_SESSION['aviso']='Visão inicial salva.'; header('Location: index.php?f=1&'.http_build_query($f)); exit;
}
// // Resolve o filtro ativo: URL com ?f=1 manda; senão carrega a visão salva do usuário.
if(isset($_GET['f'])) $F=$_GET;
else { $r=db()->prepare('SELECT filtro_padrao FROM usuarios WHERE id=?'); $r->execute([$u['id']]); $F=json_decode($r->fetchColumn()?:'[]',true)?:[]; }
// // Modo de visualização restrito por whitelist (quadro | lista).
$vis=($F['vis']??'quadro')==='lista'?'lista':'quadro';
// // WHERE dinâmico: condições e parâmetros posicionais montados em paralelo (input nunca é concatenado ao SQL).
$w=[]; $p=[];
if(!empty($F['criador'])){ $w[]='t.criada_por=?'; $p[]=(int)$F['criador']; }
foreach(['empresa','cliente'] as $c) if(!empty($F[$c])){ $w[]="t.$c LIKE ?"; $p[]='%'.$F[$c].'%'; }
if(!empty($F['status']) && in_array($F['status'],STATUS)){ $w[]='t.status=?'; $p[]=$F['status']; }
if(!empty($F['data'])){ $w[]='(t.criada_em >= ? OR t.concluida_em >= ?)'; $p[]=$F['data'].' 00:00:00'; $p[]=$F['data'].' 00:00:00'; }
// // Whitelist de colunas ordenáveis: nomes de coluna não podem ser parametrizados no PDO,
// // então só valores mapeados aqui chegam ao ORDER BY.
$cols=['id'=>'t.id','titulo'=>'t.titulo','empresa'=>'t.empresa','cliente'=>'t.cliente','pedinte'=>'t.pedinte','criador'=>'c.nome','status'=>'t.status','criada'=>'t.criada_em','concluida'=>'t.concluida_em'];
$ord=$cols[$F['ord']??'']??'t.criada_em'; $dir=($F['dir']??'desc')==='asc'?'ASC':'DESC';
// // Consulta principal. Quadro: ordem manual (ordem) e mais recentes primeiro; Lista: ordenação escolhida no cabeçalho.
$q=db()->prepare('SELECT t.*,c.nome criador FROM tarefas t JOIN usuarios c ON c.id=t.criada_por'.($w?' WHERE '.implode(' AND ',$w):'').' ORDER BY '.($vis==='quadro'?'t.ordem ASC, t.criada_em DESC':"$ord $dir")); $q->execute($p); $rows=$q->fetchAll();
$users=db()->query('SELECT id,nome FROM usuarios ORDER BY nome')->fetchAll();
// // Link de ordenação: alterna asc/desc preservando os filtros ativos.
function ordem($k,$rot){ global $F; $d=(($F['ord']??'')===$k && ($F['dir']??'')==='asc')?'desc':'asc'; return '<a href="?'.h(http_build_query(array_merge($F,['f'=>1,'ord'=>$k,'dir'=>$d]))).'">'.$rot.'</a>'; }
// // ---- View ----
topo('Tarefas'); ?>
<form method="<?= 'get' ?>" class="filtros" id="ff">
  <input type="hidden" name="f" value="1"><input type="hidden" name="ord" value="<?= h($F['ord']??'') ?>"><input type="hidden" name="dir" value="<?= h($F['dir']??'') ?>"><input type="hidden" name="vis" value="<?= h($vis) ?>">
  <label>Criador<select name="criador"><option value="">Todos</option><?php foreach($users as $x) echo '<option value="'.$x['id'].'"'.(($F['criador']??'')==$x['id']?' selected':'').'>'.h($x['nome']).'</option>'; ?></select></label>
  <label>Empresa<input name="empresa" value="<?= h($F['empresa']??'') ?>"></label>
  <label>Cliente<input name="cliente" value="<?= h($F['cliente']??'') ?>"></label>
  <label>Status<select name="status"><option value="">Todos</option><?php foreach(STATUS as $s) echo '<option'.(($F['status']??'')===$s?' selected':'').'>'.$s.'</option>'; ?></select></label>
  <label>Criada ou concluída de<input type="date" name="data" value="<?= h($F['data']??'') ?>"></label>
  <div class="acoes"><button>Filtrar</button> <a href="?f=1">Limpar</a>
  <button type="submit" formmethod="post" name="csrf" value="<?= csrf() ?>" title="Usa estes filtros ao abrir o sistema">Salvar como minha visão inicial</button></div>
</form>
<p><?= count($rows) ?> tarefa(s)</p>
<div class="vis"><?php foreach(['quadro'=>'Quadro','lista'=>'Lista'] as $k=>$rot) echo '<a class="'.($vis===$k?'on':'').'" href="?'.h(http_build_query(array_merge($F,['f'=>1,'vis'=>$k]))).'">'.$rot.'</a>'; ?></div>
<?php if($vis==='lista'): ?>
<div class="rolar"><table>
<tr><th><?= ordem('id','#') ?></th><th><?= ordem('titulo','Título') ?></th><th><?= ordem('empresa','Empresa') ?></th><th><?= ordem('cliente','Cliente') ?></th><th><?= ordem('criador','Criador') ?></th><th><?= ordem('status','Status') ?></th><th><?= ordem('criada','Criada') ?></th><th><?= ordem('concluida','Concluída') ?></th></tr>
<?php foreach($rows as $t): ?>
<tr><td><?= $t['id'] ?></td><td><a href="tarefa_ver.php?id=<?= $t['id'] ?>"><?= h($t['titulo']) ?></a></td><td><?= h($t['empresa']) ?></td><td><?= h($t['cliente']) ?></td><td><?= h($t['criador']) ?></td><td><span class="st s<?= array_search($t['status'],STATUS) ?>"><?= $t['status'] ?></span></td><td><?= data_br($t['criada_em']) ?></td><td><?= data_br($t['concluida_em']) ?></td></tr>
<?php endforeach; ?>
</table></div>
<?php else:
$grupos=[]; foreach(STATUS as $st) $grupos[$st]=[]; foreach($rows as $t) $grupos[$t['status']][]=$t; ?>
<div class="quadro">
<?php foreach(STATUS as $i=>$st): ?>
  <section class="coluna" data-status="<?= h($st) ?>">
    <h3><span class="st s<?= $i ?>"><?= $st ?></span> <small class="qtd"><?= count($grupos[$st]) ?></small></h3>
    <div class="cards">
    <?php foreach($grupos[$st] as $t): $pode=$u['perfil']==='admin'||$t['criada_por']==$u['id']; ?>
      <article class="cartao<?= $pode?' arrasta':'' ?>" draggable="<?= $pode?'true':'false' ?>" data-id="<?= $t['id'] ?>" onclick="if(!event.target.closest('a'))location='tarefa_ver.php?id=<?= $t['id'] ?>'">
        <a href="tarefa_ver.php?id=<?= $t['id'] ?>"><?= h($t['titulo']) ?></a>
        <p><?= h($t['empresa']) ?> · <?= h($t['cliente']) ?></p>
        <small><?= h($t['criador']) ?> · <?= date('d/m/Y',strtotime($t['criada_em'])) ?></small>
      </article>
    <?php endforeach; ?>
    </div>
  </section>
<?php endforeach; ?>
</div>
<script>
(function(){
  // // Drag & drop nativo (HTML5). Fluxo: dragover reposiciona o cartão em tempo real (feedback otimista);
  // // drop persiste via mover.php; falha ou soltar fora da coluna → rollback visual para a posição original.
  var CSRF=<?= json_encode(csrf()) ?>, arr=null, origem=null, prox=null, soltou=false;
  function conta(){ document.querySelectorAll('.coluna').forEach(function(c){ c.querySelector('.qtd').textContent=c.querySelectorAll('.cartao').length; }); }
  // // Retorna o cartão imediatamente abaixo do cursor (ponto de inserção); null = fim da coluna.
  function depois(box,y){
    var best={off:-Infinity,el:null};
    box.querySelectorAll('.cartao:not(.arrastando)').forEach(function(el){
      var b=el.getBoundingClientRect(), off=y-b.top-b.height/2;
      if(off<0 && off>best.off) best={off:off,el:el};
    });
    return best.el;
  }
  document.querySelectorAll('.arrasta').forEach(function(c){
    c.addEventListener('dragstart',function(e){
      arr=c; origem=c.parentNode; prox=c.nextSibling; soltou=false;
      e.dataTransfer.effectAllowed='move'; e.dataTransfer.setData('text/plain',c.dataset.id);
      setTimeout(function(){ c.classList.add('arrastando'); },0);
    });
    c.addEventListener('dragend',function(){
      c.classList.remove('arrastando');
      document.querySelectorAll('.coluna').forEach(function(x){ x.classList.remove('alvo'); });
      if(!soltou){ origem.insertBefore(c,prox); conta(); }
      arr=null;
    });
  });
  document.querySelectorAll('.coluna').forEach(function(col){
    var box=col.querySelector('.cards');
    col.addEventListener('dragover',function(e){
      if(!arr) return; e.preventDefault(); col.classList.add('alvo');
      var ref=depois(box,e.clientY);
      if(ref) box.insertBefore(arr,ref); else box.appendChild(arr);
      conta();
    });
    col.addEventListener('dragleave',function(e){ if(!col.contains(e.relatedTarget)) col.classList.remove('alvo'); });
    col.addEventListener('drop',function(e){
      if(!arr) return; e.preventDefault(); soltou=true; col.classList.remove('alvo');
      var card=arr, o=origem, p=prox, fd=new FormData();
      fd.append('csrf',CSRF); fd.append('id',card.dataset.id); fd.append('status',col.dataset.status);
      fd.append('ordem',Array.prototype.map.call(box.querySelectorAll('.cartao'),function(c){ return c.dataset.id; }).join(','));
      fetch('mover.php',{method:'POST',body:fd}).then(function(r){ if(!r.ok) throw new Error(); })
      .catch(function(){ o.insertBefore(card,p); conta(); alert('Não foi possível mover a tarefa (só o criador ou o admin pode mudar o status).'); });
    });
  });
})();
</script>
<?php endif; ?>
<?php rodape();
