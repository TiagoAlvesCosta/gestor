# Gestor de Tarefas (PHP + MySQL)

## Instalação
1. Instale o XAMPP e inicie Apache e MySQL.
2. Copie a pasta `gestor` para `C:\xampp\htdocs\`.
3. No phpMyAdmin (http://localhost/phpmyadmin), aba SQL, cole o conteúdo de `sql/schema.sql` e execute.
4. Se o MySQL tiver senha, ajuste `DB_USER`/`DB_PASS` em `config.php`.
5. Em `php.ini` (XAMPP > Apache > Config), defina `upload_max_filesize=10M`, `post_max_size=64M` e `max_file_uploads=20`. Reinicie o Apache.
6. Abra http://localhost/gestor — na primeira vez, cadastre o administrador.

## Colegas na rede
- Descubra seu IP (`ipconfig`) e passe `http://SEU-IP/gestor`.
- Libere a porta 80 no Firewall do Windows (rede privada).
- Seu PC precisa ficar ligado. Use essa rede só internamente, sem expor à internet.

## Backup
Copie periodicamente a pasta `uploads/` e exporte o banco `gestor_tarefas` pelo phpMyAdmin.
