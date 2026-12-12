<?php
/** _comentario.php — Um comentário (usa $c: nome, texto, criado_em). Usado na listagem e na resposta do comentar.php. */
?>
<div class="com"><div class="com-topo"><b><?= h($c['nome']) ?></b><span><?= data_br($c['criado_em']) ?></span></div><div class="com-txt"><?= nl2br(h($c['texto'])) ?></div></div>
