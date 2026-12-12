/*
 * modal.js — Abre o detalhe da tarefa numa caixa flutuante ao clicar em um cartão do quadro (.cartao) ou em uma tarefa do calendário (.evento); data-url escolhe o fragmento.
 * Carrega o HTML de tarefa_modal.php por fetch (comentários + detalhe) e envia comentários por AJAX. Fecha com o X, o botão Fechar, clique fora ou Esc.
 * Ctrl/Cmd/Shift + clique mantém o comportamento normal (abrir a página em outra aba/janela).
 */
(function(){
  var ov=document.createElement('div');
  ov.className='modal';
  ov.innerHTML='<div class="caixa" role="dialog" aria-modal="true"><button type="button" class="x" aria-label="Fechar">&times;</button><div class="conteudo"></div></div>';
  document.body.appendChild(ov);
  var cont=ov.querySelector('.conteudo'), caixa=ov.querySelector('.caixa');
  function fecha(){ ov.classList.remove('on'); document.body.classList.remove('sem-rolagem'); cont.innerHTML=''; }
  function rola(){ var l=cont.querySelector('.lista-com'); if(l) l.scrollTop=l.scrollHeight; }
  function abre(id,url){
    url=url||'tarefa_modal.php';
    caixa.classList.toggle('estreita',url!=='tarefa_modal.php');   // sem painel de comentários → caixa estreita
    cont.innerHTML='<p class="carregando">Carregando…</p>';
    ov.classList.add('on'); document.body.classList.add('sem-rolagem');
    fetch(url+'?id='+encodeURIComponent(id),{credentials:'same-origin'})
      .then(function(r){ if(!r.ok) throw new Error(); return r.text(); })
      .then(function(h){ cont.innerHTML=h; rola(); })
      .catch(function(){ cont.innerHTML='<p class="carregando">Não foi possível carregar a tarefa.</p>'; });
  }
  ov.addEventListener('click',function(e){ if(e.target===ov||e.target.closest('.x')||e.target.closest('.fechar')) fecha(); });
  document.addEventListener('keydown',function(e){
    if(e.key==='Escape') fecha();
    if(e.key==='Enter' && e.ctrlKey && e.target.closest && e.target.closest('.novo-comentario')) e.target.form.requestSubmit();
  });
  // Envio de comentário por AJAX: o servidor devolve o HTML do comentário, que entra no fim da lista.
  ov.addEventListener('submit',function(e){
    var f=e.target; if(!f.classList.contains('novo-comentario')) return;
    e.preventDefault();
    var ta=f.querySelector('textarea'), btn=f.querySelector('button'); if(!ta.value.trim()) return;
    btn.disabled=true;
    fetch('comentar.php',{method:'POST',body:new FormData(f),credentials:'same-origin'})
      .then(function(r){ if(!r.ok) throw new Error(); return r.text(); })
      .then(function(h){ var l=cont.querySelector('.lista-com'), v=l.querySelector('.vazio'); if(v) v.remove(); l.insertAdjacentHTML('beforeend',h); ta.value=''; rola(); })
      .catch(function(){ alert('Não foi possível enviar o comentário.'); })
      .then(function(){ btn.disabled=false; });
  });
  document.addEventListener('click',function(e){
    var c=e.target.closest('.cartao,.evento');
    if(!c||e.ctrlKey||e.metaKey||e.shiftKey) return;
    e.preventDefault(); abre(c.dataset.id,c.dataset.url);
  });
})();
