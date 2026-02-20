<?php
include 'db.php';
include 'auth.php';

exigir_admin();

include '../vendor/autoload.php';

use Dompdf\Dompdf;

$logs = $pdo->query("SELECT l.*, u.nome AS usuario_nome
                     FROM logs_auditoria l
                     LEFT JOIN usuarios u ON u.id = l.usuario_id
                     ORDER BY l.criado_em DESC
                     LIMIT 1000")->fetchAll(PDO::FETCH_ASSOC);

$html = '<h1>Logs de Auditoria</h1>';
$html .= '<table border="1" cellpadding="4" cellspacing="0" width="100%">';
$html .= '<tr><th>ID</th><th>Usuário</th><th>Ação</th><th>Detalhes</th><th>IP</th><th>Data</th></tr>';

foreach ($logs as $l) {
    $html .= '<tr>';
    $html .= '<td>'.$l['id'].'</td>';
    $html .= '<td>'.htmlspecialchars($l['usuario_nome'] ?? 'Sistema').'</td>';
    $html .= '<td>'.htmlspecialchars($l['acao']).'</td>';
    $html .= '<td>'.nl2br(htmlspecialchars($l['detalhes'])).'</td>';
    $html .= '<td>'.htmlspecialchars($l['ip']).'</td>';
    $html .= '<td>'.$l['criado_em'].'</td>';
    $html .= '</tr>';
}
$html .= '</table>';

$dompdf = new Dompdf();
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'landscape');
$dompdf->render();
$dompdf->stream('logs_auditoria.pdf', ['Attachment' => true]);
exit;
