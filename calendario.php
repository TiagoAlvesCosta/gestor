<?php
/**
 * calendario.php — Calendário mensal das tarefas (posicionadas pelo prazo)
 *
 * Navegação por ?mes=AAAA-MM (validado) e filtro ?de=minhas. Clicar no "+" de um dia cria uma tarefa com aquele
 * prazo (tarefa_form.php?prazo=...&volta=calendario); clicar numa tarefa abre a caixa de detalhe (tarefa_cal.php),
 * de onde se edita. Tarefas sem prazo não aparecem aqui (ficam em "Entrada" de Minhas tarefas).
 */
require 'config.php'; exige_login(); $u=user();
$meses=['Janeiro','Fevereiro','Março','Abril','Maio','Junho','Julho','Agosto','Setembro','Outubro','Novembro','Dezembro'];
$mes=preg_match('/^\d{4}-(0[1-9]|1[0-2])$/',$_GET['mes']??'')?$_GET['mes']:date('Y-m');
$minhas=($_GET['de']??'')==='minhas';
// Grade: começa no domingo da semana do dia 1 e termina no sábado da última semana do mês.
$ini=strtotime($mes.'-01'); $w=(int)date('w',$ini);
$inicio=strtotime("-$w days",$ini);
$celulas=(int)ceil(($w+(int)date('t',$ini))/7)*7;
$fim=strtotime('+'.($celulas-1).' days',$inicio);
$p=[date('Y-m-d',$inicio),date('Y-m-d',$fim)]; if($minhas) $p[]=$u['id'];
$q=db()->prepare('SELECT id,titulo,empresa,status,prazo FROM tarefas WHERE prazo BETWEEN ? AND ?'.($minhas?' AND criada_por=?':'').' ORDER BY prazo, criada_em'); $q->execute($p);
$porDia=[]; foreach($q as $t) $porDia[$t['prazo']][]=$t;
$ant=date('Y-m',strtotime('-1 month',$ini)); $prox=date('Y-m',strtotime('+1 month',$ini));
$de=$minhas?'&de=minhas':'';
topo('Calendário'); ?>
<div class="cal-topo">
  <a class="btn" href="?mes=<?= $ant.$de ?>" title="Mês anterior">‹</a>
  <h2><?= $meses[(int)date('n',$ini)-1].' '.date('Y',$ini) ?></h2>
  <a class="btn" href="?mes=<?= $prox.$de ?>" title="Próximo mês">›</a>
  <a class="btn" href="calendario.php<?= $minhas?'?de=minhas':'' ?>">Hoje</a>
  <span class="cal-filtro"><a class="<?= $minhas?'':'on' ?>" href="?mes=<?= $mes ?>">Todas</a><a class="<?= $minhas?'on':'' ?>" href="?mes=<?= $mes ?>&amp;de=minhas">Minhas</a></span>
</div>
<div class="cal">
  <?php foreach(['Dom','Seg','Ter','Qua','Qui','Sex','Sáb'] as $d) echo '<div class="cal-sem">'.$d.'</div>'; ?>
  <?php for($i=0;$i<$celulas;$i++): $ts=strtotime("+$i days",$inicio); $d=date('Y-m-d',$ts);
    $cls='dia'.(date('Y-m',$ts)!==$mes?' fora':'').($d===date('Y-m-d')?' hoje':''); ?>
  <div class="<?= $cls ?>">
    <div class="dia-topo"><span class="num"><?= date('j',$ts) ?></span><a class="novo" href="tarefa_form.php?prazo=<?= $d ?>&amp;volta=calendario" title="Nova tarefa neste dia">+</a></div>
    <?php foreach($porDia[$d]??[] as $t): ?>
    <a class="evento ev<?= array_search($t['status'],STATUS) ?>" href="tarefa_ver.php?id=<?= $t['id'] ?>" data-id="<?= $t['id'] ?>" data-url="tarefa_cal.php" title="<?= h($t['titulo'].' · '.$t['empresa']) ?>"><?= h($t['titulo']) ?></a>
    <?php endforeach; ?>
  </div>
  <?php endfor; ?>
</div>
<script src="modal.js?v=<?= filemtime(__DIR__.'/modal.js') ?>"></script>
<?php rodape();
