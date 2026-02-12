<?php
require_once __DIR__ . '/db.php';

$db = get_db();
if ($db) {
    echo "OK: conexão com o banco estabelecida.\n";
    $res = @pg_query($db, "SELECT version();");
    if ($res) {
        $ver = pg_fetch_result($res, 0, 0);
        echo "DB version: " . ($ver ?: 'desconhecida') . "\n";
    }
} else {
    echo "ERRO: não foi possível conectar ao banco. Verifique DB_DSN/DB_USER/DB_PASS e extensões do PHP (pgsql).\n";
}
