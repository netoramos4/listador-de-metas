# Listador de Metas — Migração para PostgreSQL

Este projeto mantém metas em arquivos JSON e agora tem suporte a persistência em PostgreSQL (normalizado em `metas` e `dias`). Os arquivos criados/atualizados neste repositório:

- `db.php` — helper PDO para conexão (lê `DB_DSN`, `DB_USER`, `DB_PASS`).
- `schema.sql` — esquema para criar as tabelas no PostgreSQL.
- `migrate.php` — script CLI que importa arquivos JSON numerados para o banco.
- `metas.php`, `listarmetas.php` — atualizados para usar o banco quando `DB_DSN` estiver setado; caso contrário continuam usando JSON.

Pré-requisitos
- PHP 7.4+ com PDO e pdo_pgsql habilitados
- PostgreSQL e `psql` (opcional, para aplicar `schema.sql`)

Variáveis de ambiente

Defina as variáveis antes de usar a versão com banco (obrigatório):

PowerShell (temporário na sessão):

```powershell
$env:DB_DSN = 'pgsql:host=localhost;port=5432;dbname=minhadb'
$env:DB_USER = 'seu_usuario'
$env:DB_PASS = 'sua_senha'
```

Bash (Linux/macOS):

```bash
export DB_DSN='pgsql:host=localhost;port=5432;dbname=postgres'
export DB_USER='postgres'
export DB_PASS='123'
```

Criar schema (exemplo usando `psql`):

```bash
# substitua com seu usuário/senha/host/port/db
psql "postgresql://seu_usuario:sua_senha@localhost:5432/postgres" -f schema.sql
```

Rodar migração dos JSONs para o banco

```bash
php migrate.php
```

Notas de comportamento
- Este fork agora exige conexão com PostgreSQL: `metas.php` e `listarmetas.php` gravam e leem diretamente das tabelas `metas` e `dias`.
- `migrate.php` importa apenas arquivos com nome numérico (`1.json`, `2.json`, ...). Ele cria entradas em `metas` e `dias`.

Como testar localmente (XAMPP on Windows)

1. Configure PostgreSQL e crie um banco (ou use um existente).
2. No PowerShell, exporte as variáveis `DB_DSN`, `DB_USER`, `DB_PASS` conforme acima.
3. Rode o comando `psql` para aplicar `schema.sql` ou use um cliente gráfico.
4. Execute `php migrate.php` para importar os JSONs.
5. Acesse `metas.php` e `listarmetas.php` via `http://localhost/listador-de-metas/` no seu XAMPP.

Suporte
Se quiser, posso:

- (A) Rodar a migração aqui após você fornecer as credenciais (ou instruções para testar).
- (B) Melhorar validações, transações e mensagens de erro do código.

Arquivos relevantes:
- [db.php](db.php)
- [schema.sql](schema.sql)
- [migrate.php](migrate.php)
- [metas.php](metas.php)
- [listarmetas.php](listarmetas.php)

# metas