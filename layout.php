<?php
//include 'auth.php';

function render_header($titulo = 'Sistema') {
    $user = usuario_atual();
    ?>
    <!DOCTYPE html>
    <html lang="pt-br">
    <head>
        <meta charset="utf-8">
        <title><?= htmlspecialchars($titulo) ?></title>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootswatch@5.3.0/dist/cosmo/bootstrap.min.css">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
        <style>
            body { display: flex; min-height: 100vh; }
            .sidebar { width: 220px; background: #343a40; color: #fff; }
            .sidebar a { color: #fff; display: block; padding: 10px 15px; text-decoration: none; }
            .sidebar a:hover { background: #495057; }
            .content { flex: 1; padding: 20px; }
        </style>
    </head>
    <body>
    <div class="sidebar">
        <h4 class="p-3 mb-0">Equipamentos</h4>
        <?php if ($user): ?>
            <a href="index.php"><i class="fa fa-home"></i> Dashboard</a>
            <a href="solicitar_emprestimo.php"><i class="fa fa-handshake"></i> Solicitar Empréstimo</a>
            <a href="emprestimos.php"><i class="fa fa-list"></i> Empréstimos</a>
            <a href="grafico_equipamentos.php"><i class="fa fa-chart-bar"></i> Gráficos</a>
            <?php if ($user['perfil'] === 'admin'): ?>
                <a href="usuarios.php"><i class="fa fa-users"></i> Usuários</a>
                <a href="setores.php"><i class="fa fa-building"></i> Setores</a>
                <a href="centros_custo.php"><i class="fa fa-coins"></i> Centros de Custo</a>
                <a href="equipamentos.php"><i class="fa fa-desktop"></i> Equipamentos</a>
                <a href="admin_logs.php"><i class="fa fa-clipboard-list"></i> Logs</a>
            <?php endif; ?>
            <a href="logoff.php"><i class="fa fa-sign-out-alt"></i> Sair</a>
        <?php endif; ?>
    </div>
    <div class="content">
    <?php
}

function render_footer() {
    ?>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    </body>
    </html>
    <?php
}
