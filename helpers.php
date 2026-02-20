<?php

/**
 * Registra ações gerais do sistema (auditoria)
 */
function log_auditoria(PDO $pdo, $usuario_id, $acao, $detalhes = null) {
    $stmt = $pdo->prepare("
        INSERT INTO logs_auditoria (usuario_id, acao, detalhes, ip) 
        VALUES (?,?,?,?)
    ");
    $stmt->execute([
        $usuario_id,
        $acao,
        $detalhes,
        $_SERVER['REMOTE_ADDR'] ?? null
    ]);
}

/**
 * Registra histórico de movimentação de equipamentos
 * 
 * @param PDO $pdo
 * @param int $equipamento_id
 * @param int|null $usuario_id
 * @param string $acao
 * @param string|null $detalhes
 */
function registrar_historico_equipamento(PDO $pdo, $equipamento_id, $usuario_id, $acao, $detalhes = null) {
    $stmt = $pdo->prepare("
        INSERT INTO historico_equipamentos (equipamento_id, usuario_id, acao, detalhes)
        VALUES (?,?,?,?)
    ");
    $stmt->execute([
        $equipamento_id,
        $usuario_id,
        $acao,
        $detalhes
    ]);
}
