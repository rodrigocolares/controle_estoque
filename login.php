<?php
include 'db.php';
include 'auth.php';
include 'csrf.php';
include 'layout.php';

if (usuario_logado()) {
    header('Location: index.php');
    exit;
}

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validar_csrf($_POST['csrf'] ?? '')) {
        die('CSRF inválido');
    }

    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE email = ? AND ativo = 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($senha, $user['senha_hash'])) {
        $_SESSION['usuario'] = [
            'id' => $user['id'],
            'nome' => $user['nome'],
            'perfil' => $user['perfil']
        ];
        log_auditoria($pdo, $user['id'], 'LOGIN', 'Login efetuado');
        header('Location: index.php');
        exit;
    } else {
        $erro = 'Usuário ou senha inválidos.';
    }
}

render_header('Login');
?>
<div class="row justify-content-center">
    <div class="col-md-4">
        <h1 class="mb-3">Login - Controle de Estoque </h1>
        <?php if ($erro): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($erro) ?></div>
        <?php endif; ?>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Senha</label>
                <input type="password" name="senha" class="form-control" required>
            </div>
            <button class="btn btn-primary w-100">Entrar</button>
        </form>
    </div>
</div>
<?php render_footer(); ?>
