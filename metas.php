<?php
require_once __DIR__ . '/db.php';
$db = get_db();

if (!$db) {
  http_response_code(500);
  echo "Erro de configuração: conexão com o banco não disponível. Verifique DB_DSN/DB_USER/DB_PASS.";
  exit;
}

$novaMeta = null;

// Calcula quantos dias faltam até o fim do ano
$hoje = new DateTime();
$fimAno = new DateTime($hoje->format("Y") . "-12-31");
$intervalo = $hoje->diff($fimAno);
$diasRestantesAno = $intervalo->days;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $nome = $_POST["nome"] ?? "";
  $tipo = $_POST["tipo"] ?? "";
  $periodoDias = intval($_POST["periodo_dias"] ?? 0);

  // Data atual formatada
  $dataCadastroDisplay = date("d/m/Y - H:i");
  $dataCadastroDb = date("Y-m-d H:i:s");

  // Estrutura da meta para exibir no modal
  $novaMeta = [
    "nome" => $nome,
    "tipo" => $tipo,
    "periodo_dias" => $periodoDias,
    "data_cadastro" => $dataCadastroDisplay,
    "dias_restantes_ano" => $diasRestantesAno
  ];

  // Insere no banco e cria dias normalizados usando pg_*
  $sql = 'INSERT INTO metas (nome, tipo, periodo_dias, data_cadastro, dias_restantes_ano)'
    . ' VALUES ($1, $2, $3, $4, $5) RETURNING id';
  $res = pg_query_params($db, $sql, [$nome, $tipo, $periodoDias, $dataCadastroDb, $diasRestantesAno]);
  if (!$res) {
    error_log('Falha ao inserir meta: ' . pg_last_error($db));
    $novaMeta['error'] = 'Falha ao inserir no banco.';
  } else {
    $metaId = pg_fetch_result($res, 0, 0);
    for ($i = 1; $i <= max(1, $periodoDias); $i++) {
      $ok = pg_query_params($db, 'INSERT INTO dias (meta_id, dia, status) VALUES ($1, $2, false)', [$metaId, $i]);
      if (!$ok) error_log('Falha ao inserir dia: ' . pg_last_error($db));
    }
    $novaMeta['id'] = $metaId;
  }
}

?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <title>Módulo de Metas</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5">

  <h1 class="mb-4"><center>CADASTRO DE METAS</center></h1>

  <!-- Formulário -->
  <div class="card mb-4">
    <div class="card-header bg-primary text-white">Nova Meta</div>
    <div class="card-body">
      <form method="POST">
        <div class="mb-3">
          <label class="form-label">Nome da meta</label>
          <input type="text" name="nome" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Tipo da meta</label>
          <input type="text" name="tipo" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Período (em dias)</label>
          <div class="input-group">
            <input type="number" name="periodo_dias" class="form-control" required>
            <span class="input-group-text">
              Dias restantes até o fim do ano: <strong><?= $diasRestantesAno ?></strong>
            </span>
          </div>
        </div>
        <button type="submit" class="btn btn-primary">Salvar Meta</button>
      </form>
    </div>
  </div>

</div>

<!-- Modal de confirmação -->
<div class="modal fade" id="confirmacaoModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header bg-success text-white">
        <h5 class="modal-title">Meta cadastrada com sucesso!</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <?php if ($novaMeta): ?>
          <p><strong>Nome:</strong> <?= htmlspecialchars($novaMeta["nome"]) ?></p>
          <p><strong>Tipo:</strong> <?= htmlspecialchars($novaMeta["tipo"]) ?></p>
          <p><strong>Período (dias):</strong> <?= htmlspecialchars($novaMeta["periodo_dias"]) ?></p>
          <p><strong>Data de Cadastro:</strong> <?= htmlspecialchars($novaMeta["data_cadastro"]) ?></p>
          <p><strong>Dias restantes até o fim do ano:</strong> <?= htmlspecialchars($novaMeta["dias_restantes_ano"]) ?></p>
        <?php else: ?>
          <p>Nenhuma meta cadastrada.</p>
        <?php endif; ?>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<?php if ($novaMeta): ?>
<script>
  // Exibe o modal automaticamente após cadastro
  var modal = new bootstrap.Modal(document.getElementById('confirmacaoModal'));
  modal.show();

  // Após fechar o modal, recarrega a página para limpar o formulário
  document.getElementById('confirmacaoModal').addEventListener('hidden.bs.modal', function () {
    window.location.href = window.location.pathname;
  });
</script>
<?php endif; ?>

</body>
</html>
<?php if ($novaMeta): ?>
<script>
  // Exibe o modal automaticamente após cadastro
  var modal = new bootstrap.Modal(document.getElementById('confirmacaoModal'));
  modal.show();

  // Após fechar o modal, recarrega a página para limpar o formulário
  document.getElementById('confirmacaoModal').addEventListener('hidden.bs.modal', function () {
    window.location.href = window.location.pathname;
  });
</script>
<?php endif; ?>

</body>
</html>
