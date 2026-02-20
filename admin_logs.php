<?php
include 'db.php';
include 'auth.php';
include 'layout.php';

exigir_admin();

// -------------------------
// PAGINAÇÃO
// -------------------------
$pagina = max(1, (int)($_GET['p'] ?? 1));
$limite = 30;
$offset = ($pagina - 1) * $limite;

$total = $pdo->query("SELECT COUNT(*) FROM logs_auditoria")->fetchColumn();

$stmt = $pdo->prepare("
    SELECT l.*, u.nome AS usuario_nome
    FROM logs_auditoria l
    LEFT JOIN usuarios u ON u.id = l.usuario_id
    ORDER BY l.criado_em DESC
    LIMIT :limite OFFSET :offset
");
$stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_paginas = ceil($total / $limite);

// -------------------------
// INTERFACE
// -------------------------
render_header('Logs de Auditoria');
?>
<h1>Logs de Auditoria</h1>

<a href="exportar_logs_pdf.php" class="btn btn-sm btn-secondary mb-3" target="_blank">
    Exportar PDF
</a>

<table class="table table-sm table-striped">
    <thead>
    <tr>
        <th>ID</th><th>Usuário</th><th>Ação</th><th>Detalhes</th><th>IP</th><th>Data</th>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($logs as $l): ?>
        <tr>
            <td><?= $l['id'] ?></td>
            <td><?= htmlspecialchars($l['usuario_nome'] ?? 'Sistema') ?></td>
            <td><?= htmlspecialchars($l['acao']) ?></td>
            <td><?= nl2br(htmlspecialchars($l['detalhes'])) ?></td>
            <td><?= htmlspecialchars($l['ip']) ?></td>
            <td><?= $l['criado_em'] ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<!-- PAGINAÇÃO -->
<nav>
    <ul class="pagination">
        <?php for ($p = 1; $p <= $total_paginas; $p++): ?>
            <li class="page-item <?= $p == $pagina ? 'active' : '' ?>">
                <a class="page-link" href="?p=<?= $p ?>"><?= $p ?></a>
            </li>
        <?php endfor; ?>
    </ul>
</nav>

<?php render_footer(); ?>
