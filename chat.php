<?php
/**
 * chat.php — Tela do chat (conversas diretas e grupos)
 *
 * Só monta a estrutura da página; toda a lógica fica em chat.js (interface) e chat_api.php (dados).
 * O token CSRF e o id do usuário são entregues ao JavaScript por variáveis globais.
 */
require 'config.php'; exige_login(); $u=user();
topo('Chat'); ?>
<div class="chat">
  <aside class="chat-lado">
    <div class="chat-acoes">
      <button type="button" id="bPessoas">Pessoas</button>
      <button type="button" id="bGrupo">+ Grupo</button>
      <button type="button" id="bBloq">Bloqueados</button>
    </div>
    <div id="lista" class="chat-lista"></div>
  </aside>
  <section class="chat-main">
    <div id="topo" class="chat-topo"></div>
    <div id="msgs" class="chat-msgs"></div>
    <form id="form" class="chat-form" hidden>
      <textarea rows="2" maxlength="2000" placeholder="Escreva uma mensagem… (Enter envia, Shift+Enter quebra a linha)"></textarea>
      <button>Enviar</button>
    </form>
  </section>
</div>
<div class="modal" id="dlg"><div class="caixa estreita"><button type="button" class="x" aria-label="Fechar">&times;</button><div class="conteudo"></div></div></div>
<script>window.CHAT_CSRF=<?= json_encode(csrf()) ?>; window.CHAT_EU=<?= (int)$u['id'] ?>; window.CHAT_ADMIN=<?= $u['perfil']==='admin'?'true':'false' ?>;</script>
<script src="chat.js?v=<?= filemtime(__DIR__.'/chat.js') ?>"></script>
<?php rodape();
