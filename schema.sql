-- schema.sql — Estrutura do banco (instalação nova)
-- Atualizado: inclui status_alterado_em e ordem, antes aplicadas só via ALTER TABLE.
-- Segurança: o app deve conectar com usuário dedicado (sql/seguranca.sql), não com root.

CREATE DATABASE IF NOT EXISTS gestor_tarefas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE gestor_tarefas;

CREATE TABLE usuarios(
  id INT AUTO_INCREMENT PRIMARY KEY, nome VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE, senha VARCHAR(255) NOT NULL,
  perfil ENUM('admin','comum') NOT NULL DEFAULT 'comum',
  filtro_padrao TEXT NULL
);

CREATE TABLE tarefas(
  id INT AUTO_INCREMENT PRIMARY KEY, titulo VARCHAR(200) NOT NULL,
  empresa VARCHAR(150) NOT NULL, cliente VARCHAR(150) NOT NULL, pedinte VARCHAR(150) NOT NULL, -- legado: hoje recebe o nome do criador
  descricao TEXT, status ENUM('Pendente','Em produção','Concluído','Cancelado') NOT NULL DEFAULT 'Pendente',
  criada_por INT NOT NULL, criada_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, concluida_em DATETIME NULL,
  status_alterado_em DATETIME NULL,  -- última mudança de status (exibida no detalhe)
  prazo DATE NULL,                   -- data planejada (usada em "Minhas tarefas")
  ordem INT NOT NULL DEFAULT 0,      -- posição manual no quadro (0 = nova, aparece no topo)
  FOREIGN KEY(criada_por) REFERENCES usuarios(id), INDEX(empresa), INDEX(cliente), INDEX(status)
);

CREATE TABLE anexos(
  id INT AUTO_INCREMENT PRIMARY KEY, tarefa_id INT NOT NULL, nome_original VARCHAR(255) NOT NULL,
  arquivo VARCHAR(100) NOT NULL, tipo ENUM('foto','video') NOT NULL,
  FOREIGN KEY(tarefa_id) REFERENCES tarefas(id) ON DELETE CASCADE
);

CREATE TABLE comentarios(
  id INT AUTO_INCREMENT PRIMARY KEY, tarefa_id INT NOT NULL, usuario_id INT NOT NULL,
  texto TEXT NOT NULL, criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(tarefa_id) REFERENCES tarefas(id) ON DELETE CASCADE,
  FOREIGN KEY(usuario_id) REFERENCES usuarios(id),
  INDEX(tarefa_id, criado_em)
);
