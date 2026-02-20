<?php
include 'db.php';
include 'auth.php';
include 'csrf.php';
include 'layout.php';
include 'helpers.php';

exigir_admin();

// -------------------------
// AÇÕES (salvar / excluir)
// -------------------------
$acao = $_GET['acao'] ?? 'listar';
$id   = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$setores = $pdo->query("SELECT * FROM setores ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
$centros = $pdo->query("SELECT * FROM centros_custo ORDER BY codigo")->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validar_csrf($_POST['csrf'] ?? '')) {
        die('CSRF inválido');
    }
}

if ($acao === 'salvar' && $_SERVER['REQUEST_METHOD'] === 'POST') {

    $nome       = trim($_POST['nome'] ?? '');
    $patrimonio = trim($_POST['patrimonio'] ?? '');
    $setor_id   = (int)($_POST['setor_id'] ?? 0);
    $centro_id  = (int)($_POST['centro_custo_id'] ?? 0);
    $status     = $_POST['status'] ?? 'disponivel';

    if ($id > 0) {
        $stmt = $pdo->prepare("
            UPDATE equipamentos 
            SET nome=?, patrimonio=?, setor_id=?, centro_custo_id=?, status=? 
            WHERE id=?
        ");
        $stmt->execute([$nome, $patrimonio, $setor_id, $centro_id, $status, $id]);
        log_auditoria($pdo, usuario_atual()['id'], 'EDITAR_EQUIPAMENTO', "ID: $id");

    } else {
        $stmt = $pdo->prepare("
            INSERT INTO equipamentos (nome, patrimonio, setor_id, centro_custo_id, status)
            VALUES (?,?,?,?,?)
        ");
        $stmt->execute([$nome, $patrimonio, $setor_id, $centro_id, $status]);
        log_auditoria($pdo, usuario_atual()['id'], 'CRIAR_EQUIPAMENTO', "Nome: $nome");
    }

    header('Location: equipamentos.php');
    exit;
}

if ($acao === 'excluir' && $id > 0) {
    $stmt = $pdo->prepare("DELETE FROM equipamentos WHERE id=?");
    $stmt->execute([$id]);
    log_auditoria($pdo, usuario_atual()['id'], 'EXCLUIR_EQUIPAMENTO', "ID: $id");
    header('Location: equipamentos.php');
    exit;
}

// -------------------------
// EDIÇÃO
// -------------------------
$equip_edicao = null;
if ($acao === 'editar' && $id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM equipamentos WHERE id=?");
    $stmt->execute([$id]);
    $equip_edicao = $stmt->fetch(PDO::FETCH_ASSOC);
}

// -------------------------
// PAGINAÇÃO
// -------------------------
$pagina = max(1, (int)($_GET['p'] ?? 1));
$limite = 15;
$offset = ($pagina - 1) * $limite;

$total = $pdo->query("SELECT COUNT(*) FROM equipamentos")->fetchColumn();

$stmt = $pdo->prepare("
    SELECT e.*, s.nome AS setor, c.codigo AS centro
    FROM equipamentos e
    LEFT JOIN setores s ON s.id = e.setor_id
    LEFT JOIN centros_custo c ON c.id = e.centro_custo_id
    ORDER BY e.nome
    LIMIT :limite OFFSET :offset
");
$stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$lista = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_paginas = ceil($total / $limite);

// -------------------------
// INTERFACE
// -------------------------
render_header('Equipamentos');
?>

<div class="row">
    <div class="col-md-4">
        <h4><?= $equip_edicao ? 'Editar Equipamento' : 'Novo Equipamento' ?></h4>

        <form method="post" action="equipamentos.php?acao=salvar<?= $equip_edicao ? '&id='.$equip_edicao['id'] : '' ?>">
            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">

            <div class="mb-3">
                <label class="form-label">Nome</label>
                <input type="text" name="nome" class="form-control"
                       value="<?= htmlspecialchars($equip_edicao['nome'] ?? '') ?>" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Patrimônio</label>
                <input type="text" name="patrimonio" class="form-control"
                       value="<?= htmlspecialchars($equip_edicao['patrimonio'] ?? '') ?>">
            </div>

            <div class="mb-3">
                <label class="form-label">Setor</label>
                <select name="setor_id" class="form-select">
                    <option value="">Nenhum</option>
                    <?php foreach ($setores as $s): ?>
                        <option value="<?= $s['id'] ?>"
                            <?= ($equip_edicao && $equip_edicao['setor_id'] == $s['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($s['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Centro de Custo</label>
                <select name="centro_custo_id" class="form-select">
                    <option value="">Nenhum</option>
                    <?php foreach ($centros as $c): ?>
                        <option value="<?= $c['id'] ?>"
                            <?= ($equip_edicao && $equip_edicao['centro_custo_id'] == $c['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['codigo']) ?> - <?= htmlspecialchars($c['descricao']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <?php foreach (['disponivel', 'emprestado', 'manutencao'] as $st): ?>
                        <option value="<?= $st ?>"
                            <?= ($equip_edicao && $equip_edicao['status'] === $st) ? 'selected' : '' ?>>
                            <?= ucfirst($st) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button class="btn btn-primary">Salvar</button>
            <?php if ($equip_edicao): ?>
                <a href="equipamentos.php" class="btn btn-secondary">Cancelar</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="col-md-8">
        <h4>Lista de Equipamentos</h4>

        <table class="table table-striped">
            <thead>
            <tr>
                <th>ID</th><th>Nome</th><th>Patrimônio</th><th>Setor</th><th>Centro</th><th>Status</th><th>Ações</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($lista as $e): ?>
                <tr>
                    <td><?= $e['id'] ?></td>
                    <td><?= htmlspecialchars($e['nome']) ?></td>
                    <td><?= htmlspecialchars($e['patrimonio']) ?></td>
                    <td><?= htmlspecialchars($e['setor']) ?></td>
                    <td><?= htmlspecialchars($e['centro']) ?></td>
                    <td><?= htmlspecialchars($e['status']) ?></td>
                    <td>
                        <a href="equipamentos.php?acao=editar&id=<?= $e['id'] ?>" class="btn btn-sm btn-warning">Editar</a>
                        <a href="equipamentos.php?acao=excluir&id=<?= $e['id'] ?>"
                           class="btn btn-sm btn-danger"
                           onclick="return confirm('Excluir equipamento?');">Excluir</a>
                    </td>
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

    </div>
</div>

<?php render_footer(); ?>
