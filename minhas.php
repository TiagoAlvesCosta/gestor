<?php
/**
 * minhas.php — Quadro pessoal ("Minhas tarefas")
 *
 * Mostra só as tarefas criadas pelo usuário, separadas por prazo: Entrada (sem prazo), Hoje, Essa semana,
 * Esse mês e Depois. Concluído e Cancelado ficam recolhidos em faixas verticais e abrem ao clicar.
 * Arrastar entre colunas grava o prazo/status via mover_meu.php (regras em periodos.php).
 */
require 'config.php'; require 'periodos.php'; exige_login(); $u=user();
$l=limites();
$q=db()->prepare('SELECT * FROM tarefas WHERE criada_por=? ORDER BY (prazo IS NULL), prazo, criada_em DESC'); $q->execute([$u['id']]);
$cols=['entrada'=>'Entrada','hoje'=>'Hoje','semana'=>'Essa semana','mes'=>'Esse mês','depois'=>'Depois','concluido'=>'Concluído','cancelado'=>'Cancelado'];
$g=array_fill_keys(array_keys($cols),[]);
foreach($q as $t) $g[coluna_de($t,$l)][]=$t;
topo('Minhas tarefas'); ?>
<h2>Minhas tarefas</h2>
<div class="quadro minhas">
<?php foreach($cols as $k=>$rot): $rec=in_array($k,['concluido','cancelado']); $n=count($g[$k]); ?>
  <section class="coluna<?= $rec?' recolhivel recolhida':'' ?>" data-col="<?= $k ?>">
    <?php if($rec): ?><button type="button" class="tg" title="Expandir / recolher">‹ ›</button>
    <span class="vert"><?= $rot ?> <small class="qtd"><?= $n ?></small></span><?php endif; ?>
    <div class="corpo">
      <h3><?= $rot ?> <small class="qtd"><?= $n ?></small>
        <?php if(!$rec): $pz=prazo_destino($k,$l); ?><a class="mais" href="tarefa_form.php<?= $pz?'?prazo='.$pz:'' ?>" title="Nova tarefa">+</a><?php endif; ?></h3>
      <div class="cards">
      <?php foreach($g[$k] as $t): $atraso=$k==='hoje' && $t['prazo'] && $t['prazo']<$l['hoje']; ?>
        <article class="cartao" draggable="true" data-id="<?= $t['id'] ?>" onclick="if(!event.target.closest('a'))location='tarefa_ver.php?id=<?= $t['id'] ?>'">
          <a href="tarefa_ver.php?id=<?= $t['id'] ?>"><?= h($t['titulo']) ?></a>
          <p><?= h($t['empresa']) ?> · <?= h($t['cliente']) ?></p>
          <small class="<?= $atraso?'atraso':'' ?>">Prazo: <span class="prazo"><?= $t['prazo']?date('d/m/Y',strtotime($t['prazo'])):'—' ?></span></small>
        </article>
      <?php endforeach; ?>
      </div>
    </div>
  </section>
<?php endforeach; ?>
</div>
<script>
(function(){
  var CSRF=<?= json_encode(csrf()) ?>, arr=null;
  function conta(){ document.querySelectorAll('.coluna').forEach(function(c){ var n=c.querySelectorAll('.cartao').length; c.querySelectorAll('.qtd').forEach(function(q){ q.textContent=n; }); }); }
  // Faixas recolhíveis (Concluído/Cancelado): setas alternam; clicar na faixa recolhida também abre.
  document.querySelectorAll('.recolhivel').forEach(function(c){
    c.querySelector('.tg').addEventListener('click',function(e){ e.stopPropagation(); c.classList.toggle('recolhida'); });
    c.addEventListener('click',function(){ c.classList.remove('recolhida'); });
  });
  document.querySelectorAll('.cartao').forEach(function(c){
    c.addEventListener('dragstart',function(e){ arr=c; e.dataTransfer.effectAllowed='move'; e.dataTransfer.setData('text/plain',c.dataset.id); setTimeout(function(){ c.classList.add('arrastando'); },0); });
    c.addEventListener('dragend',function(){ c.classList.remove('arrastando'); document.querySelectorAll('.coluna').forEach(function(x){ x.classList.remove('alvo'); }); arr=null; });
  });
  document.querySelectorAll('.coluna').forEach(function(col){
    col.addEventListener('dragover',function(e){ if(!arr) return; e.preventDefault(); col.classList.add('alvo'); col.classList.remove('recolhida'); });
    col.addEventListener('dragleave',function(e){ if(!col.contains(e.relatedTarget)) col.classList.remove('alvo'); });
    col.addEventListener('drop',function(e){
      if(!arr) return; e.preventDefault(); col.classList.remove('alvo');
      var card=arr; if(card.closest('.coluna')===col) return;   // mesma coluna: não sobrescreve o prazo
      var fd=new FormData(); fd.append('csrf',CSRF); fd.append('id',card.dataset.id); fd.append('destino',col.dataset.col);
      fetch('mover_meu.php',{method:'POST',body:fd}).then(function(r){ if(!r.ok) throw new Error(); return r.json(); }).then(function(j){
        col.querySelector('.cards').appendChild(card); card.querySelector('.prazo').textContent=j.prazo||'—'; conta();
      }).catch(function(){ alert('Não foi possível mover a tarefa.'); });
    });
  });
})();
</script>
<?php rodape();<?php
/**
 * minhas.php — Quadro pessoal ("Minhas tarefas")
 *
 * Mostra só as tarefas criadas pelo usuário, separadas por prazo: Entrada (sem prazo), Hoje, Essa semana,
 * Esse mês e Depois. Concluído e Cancelado ficam recolhidos em faixas verticais e abrem ao clicar.
 * Arrastar entre colunas grava o prazo/status via mover_meu.php (regras em periodos.php).
 */
require 'config.php'; require 'periodos.php'; exige_login(); $u=user();
$l=limites();
$q=db()->prepare('SELECT * FROM tarefas WHERE criada_por=? ORDER BY (prazo IS NULL), prazo, criada_em DESC'); $q->execute([$u['id']]);
$cols=['entrada'=>'Entrada','hoje'=>'Hoje','semana'=>'Essa semana','mes'=>'Esse mês','depois'=>'Depois','concluido'=>'Concluído','cancelado'=>'Cancelado'];
$g=array_fill_keys(array_keys($cols),[]);
foreach($q as $t) $g[coluna_de($t,$l)][]=$t;
topo('Minhas tarefas'); ?>
<h2>Minhas tarefas</h2>
<div class="quadro minhas">
<?php foreach($cols as $k=>$rot): $rec=in_array($k,['concluido','cancelado']); $n=count($g[$k]); ?>
  <section class="coluna<?= $rec?' recolhivel recolhida':'' ?>" data-col="<?= $k ?>">
    <?php if($rec): ?><button type="button" class="tg" title="Expandir / recolher">‹ ›</button>
    <span class="vert"><?= $rot ?> <small class="qtd"><?= $n ?></small></span><?php endif; ?>
    <div class="corpo">
      <h3><?= $rot ?> <small class="qtd"><?= $n ?></small>
        <?php if(!$rec): $pz=prazo_destino($k,$l); ?><a class="mais" href="tarefa_form.php<?= $pz?'?prazo='.$pz:'' ?>" title="Nova tarefa">+</a><?php endif; ?></h3>
      <div class="cards">
      <?php foreach($g[$k] as $t): $atraso=$k==='hoje' && $t['prazo'] && $t['prazo']<$l['hoje']; ?>
        <article class="cartao" draggable="true" data-id="<?= $t['id'] ?>" onclick="if(!event.target.closest('a'))location='tarefa_ver.php?id=<?= $t['id'] ?>'">
          <a href="tarefa_ver.php?id=<?= $t['id'] ?>"><?= h($t['titulo']) ?></a>
          <p><?= h($t['empresa']) ?> · <?= h($t['cliente']) ?></p>
          <small class="<?= $atraso?'atraso':'' ?>">Prazo: <span class="prazo"><?= $t['prazo']?date('d/m/Y',strtotime($t['prazo'])):'—' ?></span></small>
        </article>
      <?php endforeach; ?>
      </div>
    </div>
  </section>
<?php endforeach; ?>
</div>
<script>
(function(){
  var CSRF=<?= json_encode(csrf()) ?>, arr=null;
  function conta(){ document.querySelectorAll('.coluna').forEach(function(c){ var n=c.querySelectorAll('.cartao').length; c.querySelectorAll('.qtd').forEach(function(q){ q.textContent=n; }); }); }
  // Faixas recolhíveis (Concluído/Cancelado): setas alternam; clicar na faixa recolhida também abre.
  document.querySelectorAll('.recolhivel').forEach(function(c){
    c.querySelector('.tg').addEventListener('click',function(e){ e.stopPropagation(); c.classList.toggle('recolhida'); });
    c.addEventListener('click',function(){ c.classList.remove('recolhida'); });
  });
  document.querySelectorAll('.cartao').forEach(function(c){
    c.addEventListener('dragstart',function(e){ arr=c; e.dataTransfer.effectAllowed='move'; e.dataTransfer.setData('text/plain',c.dataset.id); setTimeout(function(){ c.classList.add('arrastando'); },0); });
    c.addEventListener('dragend',function(){ c.classList.remove('arrastando'); document.querySelectorAll('.coluna').forEach(function(x){ x.classList.remove('alvo'); }); arr=null; });
  });
  document.querySelectorAll('.coluna').forEach(function(col){
    col.addEventListener('dragover',function(e){ if(!arr) return; e.preventDefault(); col.classList.add('alvo'); col.classList.remove('recolhida'); });
    col.addEventListener('dragleave',function(e){ if(!col.contains(e.relatedTarget)) col.classList.remove('alvo'); });
    col.addEventListener('drop',function(e){
      if(!arr) return; e.preventDefault(); col.classList.remove('alvo');
      var card=arr; if(card.closest('.coluna')===col) return;   // mesma coluna: não sobrescreve o prazo
      var fd=new FormData(); fd.append('csrf',CSRF); fd.append('id',card.dataset.id); fd.append('destino',col.dataset.col);
      fetch('mover_meu.php',{method:'POST',body:fd}).then(function(r){ if(!r.ok) throw new Error(); return r.json(); }).then(function(j){
        col.querySelector('.cards').appendChild(card); card.querySelector('.prazo').textContent=j.prazo||'—'; conta();
      }).catch(function(){ alert('Não foi possível mover a tarefa.'); });
    });
  });
})();
</script>
<?php rodape();<?php
/**
 * minhas.php — Quadro pessoal ("Minhas tarefas")
 *
 * Mostra só as tarefas criadas pelo usuário, separadas por prazo: Entrada (sem prazo), Hoje, Essa semana,
 * Esse mês e Depois. Concluído e Cancelado ficam recolhidos em faixas verticais e abrem ao clicar.
 * Arrastar entre colunas grava o prazo/status via mover_meu.php (regras em periodos.php).
 */
require 'config.php'; require 'periodos.php'; exige_login(); $u=user();
$l=limites();
$q=db()->prepare('SELECT * FROM tarefas WHERE criada_por=? ORDER BY (prazo IS NULL), prazo, criada_em DESC'); $q->execute([$u['id']]);
$cols=['entrada'=>'Entrada','hoje'=>'Hoje','semana'=>'Essa semana','mes'=>'Esse mês','depois'=>'Depois','concluido'=>'Concluído','cancelado'=>'Cancelado'];
$g=array_fill_keys(array_keys($cols),[]);
foreach($q as $t) $g[coluna_de($t,$l)][]=$t;
topo('Minhas tarefas'); ?>
<h2>Minhas tarefas</h2>
<div class="quadro minhas">
<?php foreach($cols as $k=>$rot): $rec=in_array($k,['concluido','cancelado']); $n=count($g[$k]); ?>
  <section class="coluna<?= $rec?' recolhivel recolhida':'' ?>" data-col="<?= $k ?>">
    <?php if($rec): ?><button type="button" class="tg" title="Expandir / recolher">‹ ›</button>
    <span class="vert"><?= $rot ?> <small class="qtd"><?= $n ?></small></span><?php endif; ?>
    <div class="corpo">
      <h3><?= $rot ?> <small class="qtd"><?= $n ?></small>
        <?php if(!$rec): $pz=prazo_destino($k,$l); ?><a class="mais" href="tarefa_form.php<?= $pz?'?prazo='.$pz:'' ?>" title="Nova tarefa">+</a><?php endif; ?></h3>
      <div class="cards">
      <?php foreach($g[$k] as $t): $atraso=$k==='hoje' && $t['prazo'] && $t['prazo']<$l['hoje']; ?>
        <article class="cartao" draggable="true" data-id="<?= $t['id'] ?>" onclick="if(!event.target.closest('a'))location='tarefa_ver.php?id=<?= $t['id'] ?>'">
          <a href="tarefa_ver.php?id=<?= $t['id'] ?>"><?= h($t['titulo']) ?></a>
          <p><?= h($t['empresa']) ?> · <?= h($t['cliente']) ?></p>
          <small class="<?= $atraso?'atraso':'' ?>">Prazo: <span class="prazo"><?= $t['prazo']?date('d/m/Y',strtotime($t['prazo'])):'—' ?></span></small>
        </article>
      <?php endforeach; ?>
      </div>
    </div>
  </section>
<?php endforeach; ?>
</div>
<script>
(function(){
  var CSRF=<?= json_encode(csrf()) ?>, arr=null;
  function conta(){ document.querySelectorAll('.coluna').forEach(function(c){ var n=c.querySelectorAll('.cartao').length; c.querySelectorAll('.qtd').forEach(function(q){ q.textContent=n; }); }); }
  // Faixas recolhíveis (Concluído/Cancelado): setas alternam; clicar na faixa recolhida também abre.
  document.querySelectorAll('.recolhivel').forEach(function(c){
    c.querySelector('.tg').addEventListener('click',function(e){ e.stopPropagation(); c.classList.toggle('recolhida'); });
    c.addEventListener('click',function(){ c.classList.remove('recolhida'); });
  });
  document.querySelectorAll('.cartao').forEach(function(c){
    c.addEventListener('dragstart',function(e){ arr=c; e.dataTransfer.effectAllowed='move'; e.dataTransfer.setData('text/plain',c.dataset.id); setTimeout(function(){ c.classList.add('arrastando'); },0); });
    c.addEventListener('dragend',function(){ c.classList.remove('arrastando'); document.querySelectorAll('.coluna').forEach(function(x){ x.classList.remove('alvo'); }); arr=null; });
  });
  document.querySelectorAll('.coluna').forEach(function(col){
    col.addEventListener('dragover',function(e){ if(!arr) return; e.preventDefault(); col.classList.add('alvo'); col.classList.remove('recolhida'); });
    col.addEventListener('dragleave',function(e){ if(!col.contains(e.relatedTarget)) col.classList.remove('alvo'); });
    col.addEventListener('drop',function(e){
      if(!arr) return; e.preventDefault(); col.classList.remove('alvo');
      var card=arr; if(card.closest('.coluna')===col) return;   // mesma coluna: não sobrescreve o prazo
      var fd=new FormData(); fd.append('csrf',CSRF); fd.append('id',card.dataset.id); fd.append('destino',col.dataset.col);
      fetch('mover_meu.php',{method:'POST',body:fd}).then(function(r){ if(!r.ok) throw new Error(); return r.json(); }).then(function(j){
        col.querySelector('.cards').appendChild(card); card.querySelector('.prazo').textContent=j.prazo||'—'; conta();
      }).catch(function(){ alert('Não foi possível mover a tarefa.'); });
    });
  });
})();
</script>
<?php rodape();s