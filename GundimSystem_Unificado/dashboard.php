<?php
require_once 'db.php';
session_start();
if (!isset($_SESSION['user_id'])) header("Location: index.php");

// resumo
$totalEquip = $conn->query("SELECT COUNT(*) as t FROM equipamentos")->fetch_assoc()['t'] ?: 0;
$dispEquip = $conn->query("SELECT SUM(quantidade) as t FROM equipamentos")->fetch_assoc()['t'] ?: 0;
$availableCount = $conn->query("SELECT COUNT(*) as t FROM equipamentos WHERE quantidade > 0")->fetch_assoc()['t'] ?: 0;
$locAtivas = $conn->query("SELECT COUNT(*) as t FROM locacoes WHERE status = 'ativa'")->fetch_assoc()['t'] ?: 0;

// últimas locações
$lastLoc = $conn->query("SELECT l.*, c.nome as cliente FROM locacoes l LEFT JOIN clientes c ON c.id = l.cliente_id ORDER BY l.created_at DESC LIMIT 8");

// dados para gráficos
$withStock = $conn->query("SELECT COUNT(*) as c FROM equipamentos WHERE quantidade > 0")->fetch_assoc()['c'] ?: 0;
$withoutStock = max(0, $totalEquip - $withStock);

// locações por mês (últimos 6 meses)
$months = [];
$counts = [];
for ($i = 5; $i >= 0; $i--) {
    $dt = new DateTime();
    $dt->modify("-$i month");
    $key = $dt->format('Y-m');
    $months[] = $dt->format('M Y');

    $q = $conn->prepare("SELECT COUNT(*) as c FROM locacoes WHERE DATE_FORMAT(created_at, '%Y-%m') = ?");
    $q->bind_param('s', $key);
    $q->execute();
    $cnt = $q->get_result()->fetch_assoc()['c'] ?: 0;
    $counts[] = intval($cnt);
}

include 'header.php';
?>

<div class="container mt-4 text-white">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="m-0 text-white">Dashboard</h3>
            <div class="small text-secondary">Resumo das operações</div>
        </div>
        <div>
            <a href="locacao.php" class="btn btn-success"><i class="fa fa-plus"></i> Nova locação</a>
        </div>
    </div>

    <!-- KPIs -->
    <div class="row mb-4">
        <div class="col-md-6 mb-3">
            <div class="card bg-dark text-white p-3 h-100">
                <div class="small">Tipos de equipamentos</div>
                <div class="fs-4 fw-bold"><?= $totalEquip ?></div>
                <div class="small text-secondary">Com estoque: <?= $withStock ?> / Sem estoque: <?= $withoutStock ?></div>
            </div>
        </div>

        <div class="col-md-6 mb-3">
            <div class="card bg-dark text-white p-3 h-100">
                <div class="small">Total em estoque (unidades)</div>
                <div class="fs-4 fw-bold"><?= $dispEquip ?></div>
                <div class="small text-secondary">Locações ativas: <?= $locAtivas ?></div>
            </div>
        </div>
    </div>

    <!-- GRÁFICOS -->
    <div class="row mb-4">
        <div class="col-md-6 mb-3">
            <div class="card bg-dark text-white p-3">
                <h5>Disponibilidade de equipamentos</h5>
                <canvas id="pieEquip"></canvas>
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div class="card bg-dark text-white p-3">
                <h5>Locações (últimos 6 meses)</h5>
                <canvas id="lineLoc"></canvas>
            </div>
        </div>
    </div>

    <!-- ÚLTIMAS LOCAÇÕES -->
    <div class="card bg-dark text-white p-3">
        <h5 class="mb-3">Últimas Locações</h5>
        <div class="table-responsive">
            <table class="table table-dark table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Cliente</th>
                        <th>Período</th>
                        <th>Total (R$)</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($r = $lastLoc->fetch_assoc()): ?>
                        <tr>
                            <td><?= $r['id'] ?></td>
                            <td><?= htmlspecialchars($r['cliente'] ?? '—') ?></td>
                            <td><?= date('d/m/Y', strtotime($r['data_inicio'])) ?> - <?= date('d/m/Y', strtotime($r['data_fim'])) ?></td>
                            <td><?= number_format($r['total'] ?? 0, 2, ',', '.') ?></td>
                            <td>
                                <?php
                                    $color = $r['status'] === 'ativa' ? 'warning' : ($r['status'] === 'concluida' ? 'success' : 'danger');
                                ?>
                                <span class="badge bg-<?= $color ?>"><?= ucfirst($r['status']) ?></span>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
const pieCtx = document.getElementById('pieEquip');
new Chart(pieCtx, {
  type: 'doughnut',
  data: {
    labels: ['Com estoque', 'Sem estoque'],
    datasets: [{
      data: [<?= json_encode($withStock) ?>, <?= json_encode($withoutStock) ?>],
      backgroundColor: ['#6ee7b7', '#2b3946']
    }]
  },
  options: {
    plugins: { legend: { labels: { color: '#fff' } } }
  }
});

const lineCtx = document.getElementById('lineLoc');
new Chart(lineCtx, {
  type: 'line',
  data: {
    labels: <?= json_encode($months) ?>,
    datasets: [{
      label: 'Locações',
      data: <?= json_encode($counts) ?>,
      tension: 0.3,
      borderColor: '#6ee7b7',
      backgroundColor: 'rgba(110,231,183,0.08)',
      fill: true
    }]
  },
  options: {
    scales: {
      x: { ticks: { color: '#fff' } },
      y: { ticks: { color: '#fff' } }
    },
    plugins: { legend: { labels: { color: '#fff' } } }
  }
});
</script>

<?php include 'footer.php'; ?>
