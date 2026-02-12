<?php
function get_db() {
    static $conn = null;
    if ($conn !== null) return $conn;

    // Tentar obter configuração a partir de variáveis de ambiente
    $dsnEnv = getenv('DB_DSN'); // formato esperado: pgsql:host=...;port=...;dbname=...
    $userEnv = getenv('DB_USER');
    $passEnv = getenv('DB_PASS');

    $host = 'localhost';
    $port = '5432';
    $dbname = 'postgres';
    $user = 'postgres';
    $pass = '123';

    if ($dsnEnv) {
        // extrai host, port e dbname de algo como: pgsql:host=localhost;port=5432;dbname=postgres
        if (preg_match('/host=([^;]+)/', $dsnEnv, $m)) $host = $m[1];
        if (preg_match('/port=([^;]+)/', $dsnEnv, $m)) $port = $m[1];
        if (preg_match('/dbname=([^;]+)/', $dsnEnv, $m)) $dbname = $m[1];
    }
    if ($userEnv !== false && $userEnv !== null && $userEnv !== '') $user = $userEnv;
    if ($passEnv !== false && $passEnv !== null) $pass = $passEnv;

    $connStr = sprintf('host=%s port=%s dbname=%s user=%s password=%s', $host, $port, $dbname, $user, $pass);

    $conn = @pg_connect($connStr);
    if (!$conn) {
        error_log('PG connection error: ' . pg_last_error());
        return null;
    }

    return $conn;
}

?>
