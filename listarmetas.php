<?php
require_once __DIR__ . '/db.php';
$db = get_db();

if (!$db) {
    http_response_code(500);
    echo "Erro de configuração: conexão com o banco não disponível. Verifique DB_DSN/DB_USER/DB_PASS.";
    exit;
}

// Função para carregar uma meta diretamente do DB
function carregarMeta($db, $id) {
  $res = pg_query_params($db, 'SELECT id, nome, tipo, periodo_dias, data_cadastro, dias_restantes_ano FROM metas WHERE id = $1', [$id]);
  if (!$res) return null;
  $meta = pg_fetch_assoc($res);
  if (!$meta) return null;
  $diasRes = pg_query_params($db, 'SELECT dia, status FROM dias WHERE meta_id = $1 ORDER BY dia', [$id]);
  $dias = [];
  if ($diasRes) {
    while ($row = pg_fetch_assoc($diasRes)) {
      $dias[(string)$row['dia']] = ($row['status'] === 't' || $row['status'] === true);
    }
  }
  $meta['dias'] = $dias;
  return $meta;
}

// Atualizar status de um dia
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["meta_id"], $_POST["dia"])) {
  $metaId = intval($_POST["meta_id"]);
  $dia = intval($_POST["dia"]);

  $upd = $db->prepare('UPDATE dias SET status = true WHERE meta_id = :meta_id AND dia = :dia');
  $upd->execute([':meta_id' => $metaId, ':dia' => $dia]);
}

// Seleção da meta
$metaSelecionada = null;
if (isset($_GET["meta_id"])) {
  $metaSelecionada = carregarMeta($db, intval($_GET["meta_id"]));
}

// Lista de metas disponíveis (DB)
$metasDisponiveis = [];
$stmt = $db->query('SELECT id, nome FROM metas ORDER BY id');
foreach ($stmt->fetchAll() as $row) {
  $id = $row['id'];
  $metasDisponiveis[$id] = ['nome' => $row['nome']];
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <title>Dashboard de Metas</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5">

  <h1 class="mb-4">Dashboard de Metas</h1>

  <!-- Seleção de meta -->
  <form method="GET" class="mb-4">
    <label class="form-label">Selecione uma meta:</label>
    <select name="meta_id" class="form-select" required>
      <option value="">-- Escolha --</option>
      <?php foreach ($metasDisponiveis as $id => $meta): ?>
        <option value="<?= $id ?>" <?= ($metaSelecionada && $id == $_GET["meta_id"]) ? "selected" : "" ?>>
          <?= $id ?> - <?= htmlspecialchars($meta["nome"]) ?>
        </option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary mt-2">Abrir Dashboard</button>
  </form>

  <?php if ($metaSelecionada): ?>
    <h2>Meta: <?= htmlspecialchars($metaSelecionada["nome"]) ?></h2>
    <p><strong>Tipo:</strong> <?= htmlspecialchars($metaSelecionada["tipo"]) ?></p>
    <p><strong>Período:</strong> <?= htmlspecialchars($metaSelecionada["periodo_dias"]) ?> dias</p>
    <p><strong>Data de Cadastro:</strong> <?= htmlspecialchars($metaSelecionada["data_cadastro"]) ?></p>

    <h3 class="mt-4">Calendário</h3>
    <div class="row">
      <?php foreach ($metaSelecionada["dias"] as $dia => $status): ?>
        <div class="col-2 mb-2">
          <div class="card p-2 text-center <?= $status ? 'bg-success text-white' : '' ?>">
            <strong><?= $dia ?></strong><br>
            <?php if (!$status): ?>
              <form method="POST">
                <input type="hidden" name="meta_id" value="<?= $_GET["meta_id"] ?>">
                <input type="hidden" name="dia" value="<?= $dia ?>">
                <button type="submit" class="btn btn-sm btn-outline-success mt-1">OK</button>
              </form>
            <?php else: ?>
              ✅ Cumprido
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
