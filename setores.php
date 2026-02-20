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
    $nome = trim($_POST['nome'] ?? '');
    if ($id > 0) {
        $stmt = $pdo->prepare("UPDATE setores SET nome=? WHERE id=?");
        $stmt->execute([$nome, $id]);
        log_auditoria($pdo, usuario_atual()['id'], 'EDITAR_SETOR', "ID: $id, Nome: $nome");
    } else {
        $stmt = $pdo->prepare("INSERT INTO setores (nome) VALUES (?)");
        $stmt->execute([$nome]);
        log_auditoria($pdo, usuario_atual()['id'], 'CRIAR_SETOR', "Nome: $nome");
    }
    header('Location: setores.php');
    exit;
}

if ($acao === 'excluir' && $id > 0) {
    $stmt = $pdo->prepare("DELETE FROM setores WHERE id=?");
    $stmt->execute([$id]);
    log_auditoria($pdo, usuario_atual()['id'], 'EXCLUIR_SETOR', "ID: $id");
    header('Location: setores.php');
    exit;
}

$setor_edicao = null;
if ($acao === 'editar' && $id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM setores WHERE id=?");
    $stmt->execute([$id]);
    $setor_edicao = $stmt->fetch(PDO::FETCH_ASSOC);
}

$setores = $pdo->query("SELECT * FROM setores ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);

render_header('Setores');
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1>Setores</h1>
</div>

<div class="row">
    <div class="col-md-4">
        <h4><?= $setor_edicao ? 'Editar Setor' : 'Novo Setor' ?></h4>
        <form method="post" action="setores.php?acao=salvar<?= $setor_edicao ? '&id='.$setor_edicao['id'] : '' ?>">
            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
            <div class="mb-3">
                <label class="form-label">Nome</label>
                <input type="text" name="nome" class="form-control"
                       value="<?= htmlspecialchars($setor_edicao['nome'] ?? '') ?>" required>
            </div>
            <button class="btn btn-primary">Salvar</button>
            <?php if ($setor_edicao): ?>
                <a href="setores.php" class="btn btn-secondary">Cancelar</a>
            <?php endif; ?>
        </form>
    </div>
    <div class="col-md-8">
        <h4>Lista de Setores</h4>
        <table class="table table-striped">
            <thead>
            <tr>
                <th>ID</th><th>Nome</th><th>Ações</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($setores as $s): ?>
                <tr>
                    <td><?= $s['id'] ?></td>
                    <td><?= htmlspecialchars($s['nome']) ?></td>
                    <td>
                        <a href="setores.php?acao=editar&id=<?= $s['id'] ?>" class="btn btn-sm btn-warning">Editar</a>
                        <a href="setores.php?acao=excluir&id=<?= $s['id'] ?>"
                           class="btn btn-sm btn-danger"
                           onclick="return confirm('Excluir setor?');">Excluir</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php render_footer(); ?>
