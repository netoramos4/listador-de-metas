<?php
require_once __DIR__ . '/db.php';

$db = get_db();
if (!$db) {
    echo "ERRO: não foi possível conectar ao banco. Verifique configuração e extensão pgsql do PHP.\n";
    exit(1);
}

$pasta = __DIR__;
$arquivos = glob($pasta . "/*.json");

foreach ($arquivos as $arquivo) {
    $nomeArquivo = basename($arquivo);
    if (!preg_match('/^\d+\\.json$/', $nomeArquivo)) continue;

    $json = file_get_contents($arquivo);
    $meta = json_decode($json, true);
    if (!$meta) {
        echo "Falha ao ler $nomeArquivo\n";
        continue;
    }

    $nome = $meta['nome'] ?? '';
    $tipo = $meta['tipo'] ?? '';
    $periodo = intval($meta['periodo_dias'] ?? 0);
    $dias_restantes = intval($meta['dias_restantes_ano'] ?? 0);

    // tenta converter data_cadastro do formato d/m/Y - H:i
    $dataCadastro = null;
    if (!empty($meta['data_cadastro'])) {
        $dt = DateTime::createFromFormat('d/m/Y - H:i', $meta['data_cadastro']);
        if ($dt) $dataCadastro = $dt->format('Y-m-d H:i:s');
    }
    if (!$dataCadastro) $dataCadastro = date('Y-m-d H:i:s');

    // insere meta (usando pg_query_params)
    $sql = "INSERT INTO metas (nome, tipo, periodo_dias, data_cadastro, dias_restantes_ano)
        VALUES ($1, $2, $3, $4, $5) RETURNING id";
    $res = pg_query_params($db, $sql, [$nome, $tipo, $periodo, $dataCadastro, $dias_restantes]);
    if (!$res) {
        echo "Falha ao inserir meta $nome: " . pg_last_error($db) . "\n";
        continue;
    }
    $metaId = pg_fetch_result($res, 0, 0);

    // se arquivo já contiver dias, insere conforme, senão gera de 1..periodo
    $dias = $meta['dias'] ?? null;
    if ($dias && is_array($dias)) {
        foreach ($dias as $dia => $status) {
            $ok = pg_query_params($db, 'INSERT INTO dias (meta_id, dia, status) VALUES ($1, $2, $3)', [$metaId, intval($dia), $status ? 't' : 'f']);
            if (!$ok) echo "Falha ao inserir dia $dia para meta $metaId: " . pg_last_error($db) . "\n";
        }
    } else {
        for ($i = 1; $i <= max(1, $periodo); $i++) {
            $ok = pg_query_params($db, 'INSERT INTO dias (meta_id, dia, status) VALUES ($1, $2, false)', [$metaId, $i]);
            if (!$ok) echo "Falha ao inserir dia $i para meta $metaId: " . pg_last_error($db) . "\n";
        }
    }

    echo "Importado $nomeArquivo -> meta_id=$metaId\n";
}

echo "Migração concluída.\n";
