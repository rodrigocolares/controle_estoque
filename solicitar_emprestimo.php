<?php
include 'db.php';
include 'auth.php';
include 'csrf.php';
include 'layout.php';
include 'helpers.php';

exigir_login();
$user = usuario_atual();

$setores = $pdo->query("SELECT * FROM setores ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
$centros = $pdo->query("SELECT * FROM centros_custo ORDER BY codigo")->fetchAll(PDO::FETCH_ASSOC);
$equipamentos = $pdo->query("SELECT * FROM equipamentos WHERE status='disponivel' ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validar_csrf($_POST['csrf'] ?? '')) {
        die('CSRF inválido');
    }

    $equipamento_id = (int)($_POST['equipamento_id'] ?? 0);
    $setor_id       = (int)($_POST['setor_id'] ?? 0);
    $centro_id      = (int)($_POST['centro_custo_id'] ?? 0);

    if ($equipamento_id && $setor_id && $centro_id) {
        $stmt = $pdo->prepare("INSERT INTO emprestimos (equipamento_id, setor_id, centro_custo_id, usuario_id)
                               VALUES (?,?,?,?)");
        $stmt->execute([$equipamento_id, $setor_id, $centro_id, $user['id']]);
        log_auditoria($pdo, $user['id'], 'SOLICITAR_EMPRESTIMO', "Equipamento ID: $equipamento_id");
        header('Location: emprestimos.php');
        exit;
    }
}

render_header('Solicitar Empréstimo');
?>
<h1>Solicitar Empréstimo</h1>
<form method="post" class="card p-3">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <div class="mb-3">
        <label class="form-label">Equipamento</label>
        <select name="equipamento_id" class="form-select" required>
            <option value="">Selecione</option>
            <?php foreach ($equipamentos as $e): ?>
                <option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['nome']) ?> (<?= htmlspecialchars($e['patrimonio']) ?>)</option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="mb-3">
        <label class="form-label">Setor</label>
        <select name="setor_id" class="form-select" required>
            <option value="">Selecione</option>
            <?php foreach ($setores as $s): ?>
                <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['nome']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="mb-3">
        <label class="form-label">Centro de Custo</label>
        <select name="centro_custo_id" class="form-select" required>
            <option value="">Selecione</option>
            <?php foreach ($centros as $c): ?>
                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['codigo']) ?> - <?= htmlspecialchars($c['descricao']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button class="btn btn-primary">Solicitar</button>
</form>
<?php render_footer(); ?>
