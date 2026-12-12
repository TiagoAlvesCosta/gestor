<?php
/**
 * _detalhe.php — Bloco "detalhe da tarefa" (parcial reutilizável)
 *
 * Usado por tarefa_ver.php (página inteira) e tarefa_modal.php (caixa flutuante), para os dois ficarem sempre iguais.
 * Espera as variáveis: $t (tarefa + criador), $anexos, $pode (pode editar/apagar), $id e, opcional, $modal.
 * Opções (definidas por quem inclui): $sem_apagar = true esconde o botão Apagar; $editar_extra é anexado ao link Editar.
 * No modal o link "Voltar" vira o botão "Fechar" (tratado por modal.js).
 */
$voltar=!empty($modal)?'<button type="button" class="fechar">Fechar</button>':'<a href="index.php">Voltar</a>';
?>
<div class="card">
  <h2><?= h($t['titulo']) ?> <span class="st s<?= array_search($t['status'],STATUS) ?>"><?= $t['status'] ?></span></h2>
  <dl class="info">
    <div><dt>Empresa</dt><dd><?= h($t['empresa']) ?></dd></div>
    <div><dt>Cliente</dt><dd><?= h($t['cliente']) ?></dd></div>
    <div><dt>Criador da tarefa</dt><dd><?= h($t['criador']) ?></dd></div>
    <div><dt>Prazo</dt><dd><?= $t['prazo'] ? date('d/m/Y',strtotime($t['prazo'])) : '—' ?></dd></div>
    <div><dt>Data de criação</dt><dd><?= data_br($t['criada_em']) ?></dd></div>
    <div><dt>Última alteração de status</dt><dd><?= data_br($t['status_alterado_em'] ?? $t['criada_em']) ?></dd></div>
    <div><dt>Data de conclusão</dt><dd><?= data_br($t['concluida_em']) ?></dd></div>
    <div><dt>Data de cancelamento</dt><dd><?= $t['status']==='Cancelado' ? data_br($t['status_alterado_em'] ?? $t['criada_em']) : '—' ?></dd></div>
  </dl>
  <h3>Descrição</h3>
  <div class="desc"><?= nl2br(h($t['descricao'])) ?></div>
  <div class="midia"><?php foreach($anexos as $x):
    $src='arquivo.php?id='.$x['id'];
    echo $x['tipo']==='foto' ? '<a href="'.$src.'" target="_blank"><img src="'.$src.'" alt="'.h($x['nome_original']).'"></a>' : '<video src="'.$src.'" controls preload="metadata"></video>';
  endforeach; ?></div>
  <?php if($pode): ?>
  <form method="post" action="tarefa_ver.php?id=<?= $id ?>" onsubmit="return confirm('Apagar esta tarefa e seus anexos?')"><input type="hidden" name="csrf" value="<?= csrf() ?>">
    <a class="btn" href="tarefa_form.php?id=<?= $id ?><?= $editar_extra ?? '' ?>">Editar</a> <?= empty($sem_apagar) ? '<button class="perigo">Apagar</button>' : '' ?> <?= $voltar ?></form>
  <?php else: echo $voltar; endif; ?>
</div>
