<?php
$pasta = __DIR__;

// Função para carregar uma meta pelo número do arquivo
function carregarMeta($pasta, $id) {
    $arquivo = $pasta . "/" . $id . ".json";
    if (file_exists($arquivo)) {
        $json = file_get_contents($arquivo);
        return json_decode($json, true);
    }
    return null;
}

// Atualizar status de um dia
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["meta_id"], $_POST["dia"])) {
    $metaId = intval($_POST["meta_id"]);
    $dia = $_POST["dia"];

    $meta = carregarMeta($pasta, $metaId);
    if ($meta && isset($meta["dias"][$dia])) {
        $meta["dias"][$dia] = true; // marca como cumprido
        file_put_contents($pasta . "/" . $metaId . ".json", json_encode($meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
}

// Seleção da meta
$metaSelecionada = null;
if (isset($_GET["meta_id"])) {
    $metaSelecionada = carregarMeta($pasta, intval($_GET["meta_id"]));
}

// Lista de metas disponíveis
$arquivos = glob($pasta . "/*.json");
$metasDisponiveis = [];
foreach ($arquivos as $arquivo) {
    $id = basename($arquivo, ".json");
    $metasDisponiveis[$id] = carregarMeta($pasta, $id);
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
