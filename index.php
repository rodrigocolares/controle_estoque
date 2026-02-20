<?include 'db.php';
include 'auth.php';
include 'layout.php';

exigir_login();
render_header('Dashboard');

$total_equip = $pdo->query("SELECT COUNT(*) FROM equipamentos")->fetchColumn();
$total_usuarios = $pdo->query("SELECT COUNT(*) FROM usuarios")->fetchColumn();
$emprestimos_ativos = $pdo->query("SELECT COUNT(*) FROM emprestimos WHERE status='aprovado'")->fetchColumn();
?>
<h1>Dashboard</h1>
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card text-bg-primary mb-3">
            <div class="card-body">
                <h5 class="card-title">Equipamentos</h5>
                <p class="card-text display-6"><?= $total_equip ?></p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-bg-success mb-3">
            <div class="card-body">
                <h5 class="card-title">Usuários</h5>
                <p class="card-text display-6"><?= $total_usuarios ?></p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-bg-warning mb-3">
            <div class="card-body">
                <h5 class="card-title">Empréstimos Ativos</h5>
                <p class="card-text display-6"><?= $emprestimos_ativos ?></p>
            </div>
        </div>
    </div>
</div>
<?php render_footer(); ?>
