/*
 * chat.js — Interface do chat (lista de conversas, mensagens, amigos, bloqueios e grupos)
 *
 * Fala só com chat_api.php (JSON). Atualização por polling a cada 3 s (sem WebSocket, pois o XAMPP não os oferece).
 * Todo texto vindo do servidor entra na página por textContent, nunca como HTML (evita XSS).
 */
(function(){
  var CSRF=window.CHAT_CSRF, EU=window.CHAT_EU, S={lista:[],pessoas:[],atual:null,ultimo:0};
  var $=function(s){ return document.querySelector(s); };
  function el(t,c,x){ var e=document.createElement(t); if(c) e.className=c; if(x!=null) e.textContent=x; return e; }
  function btn(txt,fn,cls){ var b=el('button',cls||'',txt); b.type='button'; b.onclick=fn; return b; }
  function falha(e){ alert(e.message); }
  function api(acao,d,post){
    d=d||{}; var o={credentials:'same-origin'}, url='chat_api.php?acao='+acao;
    if(post){
      var f=new FormData(); f.append('csrf',CSRF); f.append('acao',acao);
      Object.keys(d).forEach(function(k){ [].concat(d[k]).forEach(function(v){ f.append(Array.isArray(d[k])?k+'[]':k,v); }); });
      o.method='POST'; o.body=f;
    } else url+='&'+new URLSearchParams(d);
    return fetch(url,o).then(function(r){ return r.json().catch(function(){ return {ok:false,erro:'Erro no servidor.'}; }); })
      .then(function(j){ if(!j.ok) throw new Error(j.erro||'Erro.'); return j; });
  }
  function acao(a,d){ return api(a,d,true).then(carrega).catch(falha); }

  // ---- Lista de conversas ----
  function carrega(){
    return api('lista').then(function(j){
      S.lista=j.conversas; S.pessoas=j.pessoas;
      if(S.atual){ var c=S.lista.filter(function(x){ return x.id==S.atual.id; })[0]; if(c) S.atual=c; else limpa(); }
      lista(); topo();
    });
  }
  function lista(){
    var l=$('#lista'); l.innerHTML='';
    if(!S.lista.length) l.appendChild(el('p','vazio','Nenhuma conversa ainda. Use "Pessoas" para começar ou crie um grupo.'));
    S.lista.forEach(function(c){
      var b=el('button','conv'+(S.atual&&S.atual.id==c.id?' on':'')); b.type='button';
      var t=el('div','conv-topo'); t.appendChild(el('b','',(c.tipo==='grupo'?'👥 ':'')+c.nome));
      if(c.nao_lidas) t.appendChild(el('span','conv-badge',c.nao_lidas));
      b.appendChild(t); b.appendChild(el('small','conv-ultima',c.ultima||'Sem mensagens'));
      b.onclick=function(){ abre(c.id); }; l.appendChild(b);
    });
  }
  function limpa(){ S.atual=null; S.ultimo=0; $('#msgs').innerHTML=''; $('#form').hidden=true; }

  // ---- Conversa aberta ----
  function topo(){
    var t=$('#topo'), c=S.atual; t.innerHTML='';
    if(!c){ t.appendChild(el('span','vazio','Selecione uma conversa')); $('#form').hidden=true; return; }
    t.appendChild(el('b','',(c.tipo==='grupo'?'👥 ':'')+c.nome));
    var a=el('span','chat-topo-acoes');
    if(c.tipo==='grupo') a.appendChild(btn('Detalhes do grupo',grupoInfo));
    else {
      if(c.amigo) a.appendChild(btn('Excluir amigo',function(){ if(confirm('Excluir '+c.nome+' dos seus amigos?')) acao('rem_amigo',{usuario:c.outro}); }));
      else a.appendChild(btn('Adicionar amigo',function(){ acao('add_amigo',{usuario:c.outro}); }));
      a.appendChild(btn('Bloquear',function(){ if(confirm('Bloquear '+c.nome+'? Vocês não poderão trocar mensagens.')) acao('bloquear',{usuario:c.outro}); },'perigo'));
    }
    t.appendChild(a);
  }
  function bolha(m){
    var d=el('div','msg'+(m.de==EU?' meu':''));
    if(m.de!=EU && S.atual.tipo==='grupo') d.appendChild(el('b','msg-nome',m.nome));
    d.appendChild(el('div','msg-txt',m.texto)); d.appendChild(el('small','msg-hora',m.hora)); return d;
  }
  function busca(rola){
    if(!S.atual) return Promise.resolve();
    var id=S.atual.id;
    return api('mensagens',{conversa:id,depois:S.ultimo}).then(function(j){
      if(!S.atual||S.atual.id!==id) return;
      var box=$('#msgs'), fim=box.scrollHeight-box.scrollTop-box.clientHeight<60;
      j.mensagens.forEach(function(m){ box.appendChild(bolha(m)); S.ultimo=m.id; });
      if(j.mensagens.length&&(rola||fim)) box.scrollTop=box.scrollHeight;
    });
  }
  function abre(id){
    S.atual=S.lista.filter(function(x){ return x.id==id; })[0]; S.ultimo=0; $('#msgs').innerHTML='';
    $('#form').hidden=false; topo(); lista(); busca(true).then(carrega).catch(falha);
  }
  $('#form').addEventListener('submit',function(e){
    e.preventDefault(); var ta=this.querySelector('textarea'), t=ta.value.trim(); if(!t||!S.atual) return;
    api('enviar',{conversa:S.atual.id,texto:t},true).then(function(){ ta.value=''; return busca(true); }).then(carrega).catch(falha);
  });
  $('#form textarea').addEventListener('keydown',function(e){ if(e.key==='Enter'&&!e.shiftKey){ e.preventDefault(); $('#form').requestSubmit(); } });

  // ---- Caixas de diálogo ----
  var dlg=$('#dlg'), corpo=dlg.querySelector('.conteudo');
  function abreDlg(titulo){ corpo.innerHTML=''; corpo.appendChild(el('h3','',titulo)); dlg.classList.add('on'); return corpo; }
  function fechaDlg(){ dlg.classList.remove('on'); }
  dlg.addEventListener('click',function(e){ if(e.target===dlg||e.target.closest('.x')) fechaDlg(); });
  document.addEventListener('keydown',function(e){ if(e.key==='Escape') fechaDlg(); });
  function irPara(j){ fechaDlg(); return carrega().then(function(){ abre(j.conversa); }); }
  var livre=function(p){ return !p.bloqueado; };

  function dlgPessoas(){
    var c=abreDlg('Pessoas');
    S.pessoas.filter(livre).forEach(function(p){
      var l=el('div','linha'), a=el('span','linha-acoes');
      l.appendChild(el('span','',p.nome+(p.amigo?' · amigo':'')));
      a.appendChild(btn('Conversar',function(){ api('abrir',{usuario:p.id},true).then(irPara).catch(falha); }));
      if(!p.amigo) a.appendChild(btn('Adicionar amigo',function(){ api('add_amigo',{usuario:p.id},true).then(irPara).catch(falha); }));
      l.appendChild(a); c.appendChild(l);
    });
    if(!S.pessoas.length) c.appendChild(el('p','vazio','Nenhum outro usuário cadastrado.'));
    // Só aparecem pessoas que já têm conta: o administrador cadastra novas contas em "Usuários".
    if(window.CHAT_ADMIN){ var a=el('a','btn','+ Cadastrar novo usuário'); a.href='usuarios.php'; c.appendChild(a); }
    else c.appendChild(el('p','vazio','Para adicionar mais pessoas, peça ao administrador que cadastre uma conta para elas.'));
  }
  function dlgBloqueados(){
    var c=abreDlg('Bloqueados'), b=S.pessoas.filter(function(p){ return p.bloqueado; });
    if(!b.length) c.appendChild(el('p','vazio','Você não bloqueou ninguém.'));
    b.forEach(function(p){ var l=el('div','linha'); l.appendChild(el('span','',p.nome));
      l.appendChild(btn('Desbloquear',function(){ api('desbloquear',{usuario:p.id},true).then(carrega).then(dlgBloqueados).catch(falha); })); c.appendChild(l); });
  }
  function dlgGrupo(){
    var c=abreDlg('Novo grupo'), n=el('input'), ck=[]; n.placeholder='Nome do grupo'; n.maxLength=60; c.appendChild(n);
    S.pessoas.filter(livre).forEach(function(p){
      var l=el('label','chk'), i=el('input'); i.type='checkbox'; i.value=p.id; l.appendChild(i); l.appendChild(document.createTextNode(' '+p.nome)); c.appendChild(l); ck.push(i);
    });
    c.appendChild(btn('Criar grupo',function(){
      api('criar_grupo',{nome:n.value,membros:ck.filter(function(i){ return i.checked; }).map(function(i){ return i.value; })},true).then(irPara).catch(falha);
    }));
  }
  function grupoInfo(){
    var g=S.atual;
    api('grupo_info',{conversa:g.id}).then(function(j){
      var c=abreDlg(g.nome); c.appendChild(el('h4','','Membros ('+j.membros.length+')'));
      j.membros.forEach(function(m){ c.appendChild(el('div','linha',m.nome+(m.id==EU?' (você)':''))); });
      var fora=S.pessoas.filter(function(p){ return livre(p)&&!j.membros.some(function(m){ return m.id==p.id; }); });
      if(fora.length){
        c.appendChild(el('h4','','Adicionar pessoa')); var s=el('select');
        fora.forEach(function(p){ var o=el('option','',p.nome); o.value=p.id; s.appendChild(o); }); c.appendChild(s);
        c.appendChild(btn('Adicionar',function(){ api('grupo_add',{conversa:g.id,usuario:s.value},true).then(grupoInfo).catch(falha); }));
      }
      c.appendChild(btn('Sair do grupo',function(){ if(confirm('Sair do grupo "'+g.nome+'"?')) api('grupo_sair',{conversa:g.id},true).then(function(){ fechaDlg(); return carrega(); }).catch(falha); },'perigo'));
    }).catch(falha);
  }
  $('#bPessoas').onclick=dlgPessoas; $('#bGrupo').onclick=dlgGrupo; $('#bBloq').onclick=dlgBloqueados;

  carrega().catch(falha);
  setInterval(function(){ if(document.hidden) return; carrega().then(function(){ return busca(false); }).catch(function(){}); },3000);
})();
