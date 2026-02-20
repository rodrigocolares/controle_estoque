<?php
include 'db.php';
include 'auth.php';
include 'layout.php';
include 'helpers.php';

exigir_login();
$user = usuario_atual();

// -------------------------
// AÇÕES DO ADMIN (aprovar / negar / devolver)
// -------------------------
$acao = $_GET['acao'] ?? null;
$id   = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($user['perfil'] === 'admin' && $id > 0 && in_array($acao, ['aprovar','negar','devolver'], true)) {

    // Buscar equipamento relacionado ao empréstimo
    $stmtEquip = $pdo->prepare("SELECT equipamento_id FROM emprestimos WHERE id=:id");
    $stmtEquip->execute([':id' => $id]);
    $equip_id = $stmtEquip->fetchColumn();

    if (!$equip_id) {
        log_auditoria($pdo, $user['id'], 'ERRO_HISTORICO', "Empréstimo ID $id sem equipamento associado");
    }

    if ($acao === 'aprovar') {

        // Atualiza empréstimo
        $pdo->prepare("UPDATE emprestimos SET status='aprovado', data_emprestimo=NOW() WHERE id=:id")
            ->execute([':id' => $id]);

        // Atualiza equipamento
        $pdo->prepare("UPDATE equipamentos SET status='emprestado'
                       WHERE id=(SELECT equipamento_id FROM emprestimos WHERE id=:id)")
            ->execute([':id' => $id]);

        log_auditoria($pdo, $user['id'], 'APROVAR_EMPRESTIMO', "ID: $id");

        if ($equip_id) {
            registrar_historico_equipamento(
                $pdo,
                $equip_id,
                $user['id'],
                'emprestimo_aprovado',
                "Empréstimo ID: $id aprovado"
            );
        }

    } elseif ($acao === 'negar') {

        $pdo->prepare("UPDATE emprestimos SET status='negado' WHERE id=:id")
            ->execute([':id' => $id]);

        log_auditoria($pdo, $user['id'], 'NEGAR_EMPRESTIMO', "ID: $id");

        if ($equip_id) {
            registrar_historico_equipamento(
                $pdo,
                $equip_id,
                $user['id'],
                'emprestimo_negado',
                "Empréstimo ID: $id negado"
            );
        }

    } elseif ($acao === 'devolver') {

        $pdo->prepare("UPDATE emprestimos SET status='devolvido', data_devolucao=NOW() WHERE id=:id")
            ->execute([':id' => $id]);

        $pdo->prepare("UPDATE equipamentos SET status='disponivel'
                       WHERE id=(SELECT equipamento_id FROM emprestimos WHERE id=:id)")
            ->execute([':id' => $id]);

        log_auditoria($pdo, $user['id'], 'DEVOLVER_EMPRESTIMO', "ID: $id");

        if ($equip_id) {
            registrar_historico_equipamento(
                $pdo,
                $equip_id,
                $user['id'],
                'devolucao',
                "Devolução registrada para o empréstimo ID: $id"
            );
        }
    }

    header('Location: emprestimos.php');
    exit;
}

// -------------------------
// PAGINAÇÃO
// -------------------------
$pagina = max(1, (int)($_GET['p'] ?? 1));
$limite = 20;
$offset = ($pagina - 1) * $limite;

// -------------------------
// CONSULTA PARA ADMIN
// -------------------------
if ($user['perfil'] === 'admin') {

    $total = $pdo->query("SELECT COUNT(*) FROM emprestimos")->fetchColumn();

    $sql = "SELECT em.*, eq.nome AS equipamento, s.nome AS setor, c.codigo AS centro, u.nome AS usuario
            FROM emprestimos em
            JOIN equipamentos eq ON eq.id = em.equipamento_id
            JOIN setores s ON s.id = em.setor_id
            JOIN centros_custo c ON c.id = em.centro_custo_id
            JOIN usuarios u ON u.id = em.usuario_id
            ORDER BY em.data_solicitacao DESC
            LIMIT :limite OFFSET :offset";

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

// -------------------------
// CONSULTA PARA USUÁRIO COMUM
// -------------------------
} else {

    $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM emprestimos WHERE usuario_id=:usuario");
    $stmtCount->execute([':usuario' => $user['id']]);
    $total = $stmtCount->fetchColumn();

    $sql = "SELECT em.*, eq.nome AS equipamento, s.nome AS setor, c.codigo AS centro
            FROM emprestimos em
            JOIN equipamentos eq ON eq.id = em.equipamento_id
            JOIN setores s ON s.id = em.setor_id
            JOIN centros_custo c ON c.id = em.centro_custo_id
            WHERE em.usuario_id = :usuario
            ORDER BY em.data_solicitacao DESC
            LIMIT :limite OFFSET :offset";

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':usuario', $user['id'], PDO::PARAM_INT);
    $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
}

$emprestimos = $stmt->fetchAll(PDO::FETCH_ASSOC);
$total_paginas = ceil($total / $limite);

// -------------------------
// INTERFACE
// -------------------------
render_header('Empréstimos');
?>

<h1>Empréstimos</h1>

<table class="table table-striped">
    <thead>
    <tr>
        <th>ID</th>
        <?php if ($user['perfil'] === 'admin'): ?><th>Usuário</th><?php endif; ?>
        <th>Equipamento</th><th>Setor</th><th>Centro</th>
        <th>Status</th><th>Solicitação</th><th>Empréstimo</th><th>Devolução</th>
        <?php if ($user['perfil'] === 'admin'): ?><th>Ações</th><?php endif; ?>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($emprestimos as $em): ?>
        <tr>
            <td><?= $em['id'] ?></td>

            <?php if ($user['perfil'] === 'admin'): ?>
                <td><?= htmlspecialchars($em['usuario'] ?? '') ?></td>
            <?php endif; ?>

            <td><?= htmlspecialchars($em['equipamento']) ?></td>
            <td><?= htmlspecialchars($em['setor']) ?></td>
            <td><?= htmlspecialchars($em['centro']) ?></td>
            <td><?= htmlspecialchars($em['status']) ?></td>
            <td><?= $em['data_solicitacao'] ?></td>
            <td><?= $em['data_emprestimo'] ?></td>
            <td><?= $em['data_devolucao'] ?></td>

            <?php if ($user['perfil'] === 'admin'): ?>
                <td>
                    <?php if ($em['status'] === 'solicitado'): ?>
                        <a href="emprestimos.php?acao=aprovar&id=<?= $em['id'] ?>" class="btn btn-sm btn-success">Aprovar</a>
                        <a href="emprestimos.php?acao=negar&id=<?= $em['id'] ?>" class="btn btn-sm btn-danger">Negar</a>
                    <?php elseif ($em['status'] === 'aprovado'): ?>
                        <a href="emprestimos.php?acao=devolver&id=<?= $em['id'] ?>" class="btn btn-sm btn-warning">Devolver</a>
                    <?php endif; ?>
                </td>
            <?php endif; ?>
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
