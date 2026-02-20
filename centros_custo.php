<?php
include 'db.php';
include 'auth.php';
include 'csrf.php';
include 'layout.php';
include 'helpers.php';

exigir_admin();

$acao = $_GET['acao'] ?? 'listar';
$id   = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validar_csrf($_POST['csrf'] ?? '')) {
        die('CSRF inválido');
    }
}

if ($acao === 'salvar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $codigo = trim($_POST['codigo'] ?? '');
    $descricao = trim($_POST['descricao'] ?? '');

    if ($id > 0) {
        $stmt = $pdo->prepare("UPDATE centros_custo SET codigo=?, descricao=? WHERE id=?");
        $stmt->execute([$codigo, $descricao, $id]);
        log_auditoria($pdo, usuario_atual()['id'], 'EDITAR_CC', "ID: $id, Código: $codigo");
    } else {
        $stmt = $pdo->prepare("INSERT INTO centros_custo (codigo, descricao) VALUES (?,?)");
        $stmt->execute([$codigo, $descricao]);
        log_auditoria($pdo, usuario_atual()['id'], 'CRIAR_CC', "Código: $codigo");
    }

    header('Location: centros_custo.php');
    exit;
}

if ($acao === 'excluir' && $id > 0) {
    $stmt = $pdo->prepare("DELETE FROM centros_custo WHERE id=?");
    $stmt->execute([$id]);
    log_auditoria($pdo, usuario_atual()['id'], 'EXCLUIR_CC', "ID: $id");
    header('Location: centros_custo.php');
    exit;
}

$cc_edicao = null;
if ($acao === 'editar' && $id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM centros_custo WHERE id=?");
    $stmt->execute([$id]);
    $cc_edicao = $stmt->fetch(PDO::FETCH_ASSOC);
}

$lista = $pdo->query("SELECT * FROM centros_custo ORDER BY codigo")->fetchAll(PDO::FETCH_ASSOC);

render_header('Centros de Custo');
?>
<div class="row">
    <div class="col-md-4">
        <h4><?= $cc_edicao ? 'Editar Centro de Custo' : 'Novo Centro de Custo' ?></h4>
        <form method="post" action="centros_custo.php?acao=salvar<?= $cc_edicao ? '&id='.$cc_edicao['id'] : '' ?>">
            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">

            <div class="mb-3">
                <label class="form-label">Código</label>
                <input type="text" name="codigo" class="form-control"
                       value="<?= htmlspecialchars($cc_edicao['codigo'] ?? '') ?>" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Descrição</label>
                <input type="text" name="descricao" class="form-control"
                       value="<?= htmlspecialchars($cc_edicao['descricao'] ?? '') ?>" required>
            </div>

            <button class="btn btn-primary">Salvar</button>
            <?php if ($cc_edicao): ?>
                <a href="centros_custo.php" class="btn btn-secondary">Cancelar</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="col-md-8">
        <h4>Lista de Centros de Custo</h4>
        <table class="table table-striped">
            <thead>
            <tr>
                <th>ID</th><th>Código</th><th>Descrição</th><th>Ações</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($lista as $c): ?>
                <tr>
                    <td><?= $c['id'] ?></td>
                    <td><?= htmlspecialchars($c['codigo']) ?></td>
                    <td><?= htmlspecialchars($c['descricao']) ?></td>
                    <td>
                        <a href="centros_custo.php?acao=editar&id=<?= $c['id'] ?>" class="btn btn-sm btn-warning">Editar</a>
                        <a href="centros_custo.php?acao=excluir&id=<?= $c['id'] ?>"
                           class="btn btn-sm btn-danger"
                           onclick="return confirm('Excluir centro de custo?');">Excluir</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php render_footer(); ?>
