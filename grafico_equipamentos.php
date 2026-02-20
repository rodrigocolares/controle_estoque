<?php
include 'db.php';
include 'auth.php';
include 'layout.php';

exigir_login();

$sql = "SELECT s.nome AS setor, COUNT(eq.id) AS total
        FROM setores s
        LEFT JOIN equipamentos eq ON eq.setor_id = s.id
        GROUP BY s.id, s.nome
        ORDER BY s.nome";
$data = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

$labels = array_column($data, 'setor');
$values = array_column($data, 'total');

render_header('Gráfico Equipamentos por Setor');
?>
<h1>Equipamentos por Setor</h1>
<canvas id="grafico" width="400" height="200"></canvas>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const ctx = document.getElementById('grafico').getContext('2d');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: <?= json_encode($labels) ?>,
        datasets: [{
            label: 'Quantidade de Equipamentos',
            data: <?= json_encode($values) ?>,
            backgroundColor: 'rgba(54, 162, 235, 0.5)',
            borderColor: 'rgba(54, 162, 235, 1)',
            borderWidth: 1
        }]
    },
    options: { scales: { y: { beginAtZero: true } } }
});
</script>
<?php render_footer(); ?>
