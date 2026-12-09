<?php
/**
 * periodos.php — Regras de prazo da página "Minhas tarefas"
 *
 * Fonte única das janelas (hoje / semana / mês) e de em qual coluna cada tarefa cai.
 * Usado por minhas.php (exibir) e mover_meu.php (gravar): as datas são SEMPRE calculadas no servidor.
 * Semana = segunda a domingo. Atrasadas (prazo < hoje) ficam em "Hoje".
 */
function limites(): array {
  return ['hoje'=>date('Y-m-d'), 'semana'=>date('Y-m-d',strtotime('sunday this week')), 'mes'=>date('Y-m-t')];
}
function coluna_de(array $t, array $l): string {
  if($t['status']==='Concluído') return 'concluido';
  if($t['status']==='Cancelado') return 'cancelado';
  $p=$t['prazo'];
  if(!$p) return 'entrada';
  if($p<=$l['hoje']) return 'hoje';
  if($p<=$l['semana']) return 'semana';
  if($p<=$l['mes']) return 'mes';
  return 'depois';
}
// Prazo que uma coluna atribui ao cartão solto nela (null = remover o prazo).
function prazo_destino(string $c, array $l): ?string {
  $m=['entrada'=>null,'hoje'=>$l['hoje'],'semana'=>$l['semana'],'mes'=>$l['mes'],'depois'=>date('Y-m-d',strtotime($l['mes'].' +1 day'))];
  return $m[$c]??null;
}