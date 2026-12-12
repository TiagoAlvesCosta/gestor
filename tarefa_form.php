<?php
/**
 * tarefa_form.php — Criar/editar tarefa (+ anexos)
 *
 * Modo: sem ?id → criação; com ?id → edição (restrita a criador/admin).
 * Padrão PRG: após gravar, redireciona para a tela de detalhe.
 * Datas derivadas: concluida_em e status_alterado_em decorrem do status, nunca são digitadas.
 */
require 'config.php'; exige_login(); $u=user();
// // id = 0 → criação | id > 0 → edição.
$id=(int)($_GET['id']??0);
// volta=calendario: depois de salvar/cancelar, retorna ao calendário em vez da tela de detalhe.
$volta=(($_GET['volta']??$_POST['volta']??'')==='calendario');
$t=['titulo'=>'','empresa'=>'','cliente'=>'','pedinte'=>'','descricao'=>'','status'=>'Pendente','criador'=>$u['nome'],'prazo'=>preg_match('/^\d{4}-\d{2}-\d{2}$/',$_GET['prazo']??'')?$_GET['prazo']:'']; $anexos=[];
if($id){
  $r=db()->prepare('SELECT t.*,c.nome criador FROM tarefas t JOIN usuarios c ON c.id=t.criada_por WHERE t.id=?'); $r->execute([$id]); $t=$r->fetch(); if(!$t) exit('Tarefa não encontrada');
  // // Autorização por recurso: o servidor revalida, mesmo que a interface esconda o botão.
  if($u['perfil']!=='admin' && $t['criada_por']!=$u['id']){ http_response_code(403); exit('Só o criador ou o admin pode editar.'); }
  $a=db()->prepare('SELECT * FROM anexos WHERE tarefa_id=?'); $a->execute([$id]); $anexos=$a->fetchAll();
}
$erro='';
if($_SERVER['REQUEST_METHOD']==='POST' && csrf_ok()){
  // // Validação no servidor (o 'required' do HTML é só conveniência). Status fora da whitelist cai em 'Pendente'.
  foreach(['titulo','empresa','cliente','descricao'] as $c) $t[$c]=trim($_POST[$c]??'');
  $t['prazo']=preg_match('/^\d{4}-\d{2}-\d{2}$/',$_POST['prazo']??'')?$_POST['prazo']:null;
  $t['status']=in_array($_POST['status']??'',STATUS)?$_POST['status']:'Pendente';
  if(!$t['titulo']||!$t['empresa']||!$t['cliente']) $erro='Preencha título, empresa e cliente.';
  else {
    $v=[$t['titulo'],$t['empresa'],$t['cliente'],$t['descricao'],$t['status']];
    if($id){
      // // UPDATE: ordem do SET importa (status_alterado_em antes de status); concluida_em mantém a data original se já concluída.
      db()->prepare("UPDATE tarefas SET titulo=?,empresa=?,cliente=?,descricao=?,prazo=?,status_alterado_em=IF(status<>?,NOW(),status_alterado_em),status=?,concluida_em=CASE WHEN ?='Concluído' THEN COALESCE(concluida_em,NOW()) ELSE NULL END WHERE id=?")->execute([$t['titulo'],$t['empresa'],$t['cliente'],$t['descricao'],$t['prazo'],$t['status'],$t['status'],$t['status'],$id]);
      // // Remoção de anexos escopada à tarefa (AND tarefa_id): impede apagar anexo de outra tarefa forjando o ID.
      foreach($_POST['rm']??[] as $aid){
        $s=db()->prepare('SELECT arquivo FROM anexos WHERE id=? AND tarefa_id=?'); $s->execute([(int)$aid,$id]);
        if($f=$s->fetchColumn()){ @unlink(__DIR__."/uploads/$f"); db()->prepare('DELETE FROM anexos WHERE id=?')->execute([(int)$aid]); }
      }
    } else {
      // // INSERT: 'pedinte' é coluna legada (NOT NULL) e recebe o nome do criador; criada_por é a fonte oficial.
      db()->prepare("INSERT INTO tarefas(titulo,empresa,cliente,descricao,status,pedinte,criada_por,concluida_em,status_alterado_em,prazo) VALUES(?,?,?,?,?,?,?,IF(?='Concluído',NOW(),NULL),NOW(),?)")->execute([...$v,$u['nome'],$u['id'],$t['status'],$t['prazo']]);
      $id=(int)db()->lastInsertId();
    }
    $e=salvar_anexos($id); if($e) $_SESSION['aviso']='Salvo, mas: '.$e;
    header('Location: '.($volta?'calendario.php?mes='.substr($t['prazo']??date('Y-m-d'),0,7):"tarefa_ver.php?id=$id")); exit;
  }
}
topo($id?'Editar tarefa':'Nova tarefa'); ?>
<form method="post" enctype="multipart/form-data" class="card">
  <h2><?= $id?'Editar tarefa':'Nova tarefa' ?></h2>
  <?php if($erro) echo '<p class="aviso">'.h($erro).'</p>'; ?>
  <input type="hidden" name="csrf" value="<?= csrf() ?>">
  <?php if($volta) echo '<input type="hidden" name="volta" value="calendario">'; ?>
  <label>Título<input name="titulo" value="<?= h($t['titulo']) ?>" required></label>
  <div class="trio">
    <label>Empresa<input name="empresa" value="<?= h($t['empresa']) ?>" required></label>
    <label>Cliente solicitante<input name="cliente" value="<?= h($t['cliente']) ?>" required></label>
    <label>Colaborador<input value="<?= h($t['criador']) ?>" readonly></label>
  </div>
  <label>Status<select name="status"><?php foreach(STATUS as $s) echo '<option'.($t['status']===$s?' selected':'').'>'.$s.'</option>'; ?></select></label>
  <label>Prazo<input type="date" name="prazo" value="<?= h($t['prazo']??'') ?>"></label>
  <label>Descrição (texto e números)<textarea name="descricao" rows="8"><?= h($t['descricao']) ?></textarea></label>
  <?php foreach($anexos as $a) echo '<label class="chk"><input type="checkbox" name="rm[]" value="'.$a['id'].'"> Remover '.h($a['nome_original']).'</label>'; ?>
  <label>Fotos e vídeos (até 10 MB cada)<input type="file" name="anexos[]" multiple accept="image/*,video/*"></label>
  <button>Salvar</button> <a href="<?= $volta?'calendario.php':'index.php' ?>">Cancelar</a>
</form>
<?php rodape();
