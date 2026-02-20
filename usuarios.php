<?php
include 'db.php';
include 'middleware.php';
include 'layout.php';
include 'helpers.php';

middleware_proteger_rota_admin();

// -------------------------
// AÇÕES (salvar / excluir)
// -------------------------
$acao = $_GET['acao'] ?? 'listar';
$id   = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validar_csrf($_POST['csrf'] ?? '')) {
        die('CSRF inválido');
    }
}

if ($acao === 'salvar' && $_SERVER['REQUEST_METHOD'] === 'POST') {

    $nome   = trim($_POST['nome'] ?? '');
    $email  = trim($_POST['email'] ?? '');
    $perfil = $_POST['perfil'] ?? 'usuario';
    $ativo  = isset($_POST['ativo']) ? 1 : 0;

    $senha = $_POST['senha'] ?? '';
    $senha_hash = $senha ? password_hash($senha, PASSWORD_DEFAULT) : null;

    if ($id > 0) {
        // EDITAR
        if ($senha_hash) {
            $stmt = $pdo->prepare("UPDATE usuarios SET nome=?, email=?, perfil=?, ativo=?, senha_hash=? WHERE id=?");
            $stmt->execute([$nome, $email, $perfil, $ativo, $senha_hash, $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE usuarios SET nome=?, email=?, perfil=?, ativo=? WHERE id=?");
            $stmt->execute([$nome, $email, $perfil, $ativo, $id]);
        }
        log_auditoria($pdo, usuario_atual()['id'], 'EDITAR_USUARIO', "ID: $id");

    } else {
        // CRIAR
        $stmt = $pdo->prepare("INSERT INTO usuarios (nome, email, senha_hash, perfil, ativo)
                               VALUES (?,?,?,?,?)");
        $stmt->execute([$nome, $email, password_hash($senha, PASSWORD_DEFAULT), $perfil, $ativo]);
        log_auditoria($pdo, usuario_atual()['id'], 'CRIAR_USUARIO', "Email: $email");
    }

    header('Location: usuarios.php');
    exit;
}

if ($acao === 'excluir' && $id > 0) {
    $stmt = $pdo->prepare("DELETE FROM usuarios WHERE id=?");
    $stmt->execute([$id]);
    log_auditoria($pdo, usuario_atual()['id'], 'EXCLUIR_USUARIO', "ID: $id");
    header('Location: usuarios.php');
    exit;
}

// -------------------------
// EDIÇÃO
// -------------------------
$user_edicao = null;
if ($acao === 'editar' && $id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id=?");
    $stmt->execute([$id]);
    $user_edicao = $stmt->fetch(PDO::FETCH_ASSOC);
}

// -------------------------
// PAGINAÇÃO
// -------------------------
$pagina = max(1, (int)($_GET['p'] ?? 1));
$limite = 10;
$offset = ($pagina - 1) * $limite;

$total = $pdo->query("SELECT COUNT(*) FROM usuarios")->fetchColumn();

$stmt = $pdo->prepare("SELECT * FROM usuarios ORDER BY nome LIMIT :limite OFFSET :offset");
$stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$lista = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_paginas = ceil($total / $limite);

// -------------------------
// INTERFACE
// -------------------------
render_header('Usuários');
?>

<div class="row">
    <div class="col-md-4">
        <h4><?= $user_edicao ? 'Editar Usuário' : 'Novo Usuário' ?></h4>

        <form method="post" action="usuarios.php?acao=salvar<?= $user_edicao ? '&id='.$user_edicao['id'] : '' ?>">
            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">

            <div class="mb-3">
                <label class="form-label">Nome</label>
                <input type="text" name="nome" class="form-control"
                       value="<?= htmlspecialchars($user_edicao['nome'] ?? '') ?>" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control"
                       value="<?= htmlspecialchars($user_edicao['email'] ?? '') ?>" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Senha <?= $user_edicao ? '(deixe em branco para manter)' : '' ?></label>
                <input type="password" name="senha" class="form-control">
            </div>

            <div class="mb-3">
                <label class="form-label">Perfil</label>
                <select name="perfil" class="form-select">
                    <option value="usuario" <?= ($user_edicao && $user_edicao['perfil'] === 'usuario') ? 'selected' : '' ?>>Usuário</option>
                    <option value="admin" <?= ($user_edicao && $user_edicao['perfil'] === 'admin') ? 'selected' : '' ?>>Administrador</option>
                </select>
            </div>

            <div class="mb-3 form-check">
                <input type="checkbox" name="ativo" class="form-check-input"
                    <?= ($user_edicao && $user_edicao['ativo']) ? 'checked' : '' ?>>
                <label class="form-check-label">Ativo</label>
            </div>

            <button class="btn btn-primary">Salvar</button>
            <?php if ($user_edicao): ?>
                <a href="usuarios.php" class="btn btn-secondary">Cancelar</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="col-md-8">
        <h4>Lista de Usuários</h4>

        <table class="table table-striped">
            <thead>
            <tr>
                <th>ID</th><th>Nome</th><th>Email</th><th>Perfil</th><th>Ativo</th><th>Ações</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($lista as $u): ?>
                <tr>
                    <td><?= $u['id'] ?></td>
                    <td><?= htmlspecialchars($u['nome']) ?></td>
                    <td><?= htmlspecialchars($u['email']) ?></td>
                    <td><?= htmlspecialchars($u['perfil']) ?></td>
                    <td><?= $u['ativo'] ? 'Sim' : 'Não' ?></td>
                    <td>
                        <a href="usuarios.php?acao=editar&id=<?= $u['id'] ?>" class="btn btn-sm btn-warning">Editar</a>
                        <a href="usuarios.php?acao=excluir&id=<?= $u['id'] ?>"
                           class="btn btn-sm btn-danger"
                           onclick="return confirm('Excluir usuário?');">Excluir</a>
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
