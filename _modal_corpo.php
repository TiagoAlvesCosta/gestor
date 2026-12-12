<?php
/**
 * _modal_corpo.php — Conteúdo da caixa flutuante: comentários à esquerda e detalhe da tarefa à direita.
 * Espera: $cs (comentários), $t, $anexos, $pode, $id e $modal=true. Montado por tarefa_modal.php.
 */
?>
<div class="modal-corpo">
  <aside class="comentarios">
    <h3>Comentários</h3>
    <div class="lista-com">
      <?php if(!$cs) echo '<p class="vazio">Nenhum comentário ainda.</p>'; foreach($cs as $c) include '_comentario.php'; ?>
    </div>
    <form class="novo-comentario">
      <input type="hidden" name="csrf" value="<?= csrf() ?>">
      <input type="hidden" name="tarefa_id" value="<?= (int)$id ?>">
      <textarea name="texto" rows="3" maxlength="2000" placeholder="Escreva um comentário… (Ctrl+Enter envia)" required></textarea>
      <button>Comentar</button>
    </form>
  </aside>
  <div class="detalhe"><?php include '_detalhe.php'; ?></div>
</div>
