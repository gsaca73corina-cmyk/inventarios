<?php
$pageTitle = 'Dashboard';
$pageSubtitle = 'Resumen general del inventario';
require_once 'includes/header.php';

$stats = $pdo->query("
    SELECT
        COUNT(*) as total_productos,
        SUM(stock) as total_stock,
        SUM(stock * costo) as valor_costo,
        SUM(stock * precio) as valor_venta,
        SUM(CASE WHEN stock <= stock_minimo THEN 1 ELSE 0 END) as stock_bajo,
        SUM(CASE WHEN stock = 0 THEN 1 ELSE 0 END) as sin_stock
    FROM productos WHERE activo = 1
")->fetch();

$ganancia = $stats['valor_venta'] - $stats['valor_costo'];
$margen = $stats['valor_costo'] > 0 ? ($ganancia / $stats['valor_costo'] * 100) : 0;

$stockBajoList = $pdo->query("
    SELECT p.*, c.nombre as categoria
    FROM productos p LEFT JOIN categorias c ON p.categoria_id = c.id
    WHERE p.stock <= p.stock_minimo AND p.activo = 1
    ORDER BY p.stock ASC LIMIT 8
")->fetchAll();

$ultimosMov = $pdo->query("
    SELECT m.*, p.nombre as producto, p.codigo
    FROM movimientos m JOIN productos p ON m.producto_id = p.id
    ORDER BY m.created_at DESC LIMIT 8
")->fetchAll();

$porCategoria = $pdo->query("
    SELECT c.nombre, COALESCE(SUM(p.stock),0) as stock_total
    FROM categorias c LEFT JOIN productos p ON p.categoria_id = c.id AND p.activo = 1
    GROUP BY c.id, c.nombre
")->fetchAll();

$movDias = $pdo->query("
    SELECT DATE(created_at) as dia,
           SUM(CASE WHEN tipo='entrada' THEN cantidad ELSE 0 END) as entradas,
           SUM(CASE WHEN tipo='salida' THEN cantidad ELSE 0 END) as salidas
    FROM movimientos
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY DATE(created_at) ORDER BY dia ASC
")->fetchAll();
?>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon purple">&#128085;</div>
        <div class="stat-info">
            <div class="stat-value"><?= number_format($stats['total_productos']) ?></div>
            <div class="stat-label">Productos activos</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon blue">&#128230;</div>
        <div class="stat-info">
            <div class="stat-value"><?= number_format($stats['total_stock']) ?></div>
            <div class="stat-label">Unidades en stock</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green">&#128176;</div>
        <div class="stat-info">
            <div class="stat-value">Bs. <?= number_format($stats['valor_venta'], 0, ',', '.') ?></div>
            <div class="stat-label">Valor de venta</div>
            <div class="stat-change up">Costo: Bs. <?= number_format($stats['valor_costo'], 0, ',', '.') ?></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon <?= $ganancia >= 0 ? 'green' : 'red' ?>">&#128200;</div>
        <div class="stat-info">
            <div class="stat-value">Bs. <?= number_format($ganancia, 0, ',', '.') ?></div>
            <div class="stat-label">Ganancia potencial</div>
            <div class="stat-change <?= $margen >= 0 ? 'up' : 'down' ?>">Margen: <?= number_format($margen, 1) ?>%</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon <?= $stats['stock_bajo'] > 0 ? 'orange' : 'green' ?>">&#9888;</div>
        <div class="stat-info">
            <div class="stat-value"><?= $stats['stock_bajo'] ?></div>
            <div class="stat-label">Stock bajo</div>
            <div class="stat-change down"><?= $stats['sin_stock'] ?> sin stock</div>
        </div>
    </div>
</div>

<div class="grid-2" style="margin-bottom:20px">
    <div class="card">
        <div class="card-header"><span class="card-title">&#128202; Movimientos ultimos 7 dias</span></div>
        <div class="card-body"><div class="chart-container"><canvas id="chartMov"></canvas></div></div>
    </div>
    <div class="card">
        <div class="card-header"><span class="card-title">&#127991; Stock por categoria</span></div>
        <div class="card-body"><div class="chart-container"><canvas id="chartCat"></canvas></div></div>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <span class="card-title">&#9888; Stock bajo</span>
            <a href="inventario.php?filtro=bajo" class="btn btn-sm btn-outline">Ver todos</a>
        </div>
        <?php if (empty($stockBajoList)): ?>
        <div class="empty-state"><div class="empty-icon">&#9989;</div><p>Todo el stock esta en orden</p></div>
        <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead><tr><th>Producto</th><th>Stock</th><th>Minimo</th><th>Estado</th></tr></thead>
                <tbody>
                <?php foreach ($stockBajoList as $p): ?>
                <tr>
                    <td>
                        <div class="product-cell">
                            <div class="product-thumb">&#128085;</div>
                            <div>
                                <div class="product-name"><?= htmlspecialchars($p['nombre']) ?></div>
                                <div class="product-code"><?= htmlspecialchars($p['codigo']) ?></div>
                            </div>
                        </div>
                    </td>
                    <td><strong><?= $p['stock'] ?></strong></td>
                    <td><?= $p['stock_minimo'] ?></td>
                    <td>
                        <?php if ($p['stock'] == 0): ?>
                        <span class="badge badge-danger">Sin stock</span>
                        <?php else: ?>
                        <span class="badge badge-warning">Stock bajo</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-header">
            <span class="card-title">&#128260; Ultimos movimientos</span>
            <a href="movimientos.php" class="btn btn-sm btn-outline">Ver todos</a>
        </div>
        <?php if (empty($ultimosMov)): ?>
        <div class="empty-state"><div class="empty-icon">&#128203;</div><p>No hay movimientos</p></div>
        <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead><tr><th>Producto</th><th>Tipo</th><th>Cant.</th><th>Fecha</th></tr></thead>
                <tbody>
                <?php foreach ($ultimosMov as $m):
                    $bc = ['entrada'=>'badge-success','salida'=>'badge-danger','ajuste'=>'badge-info'];
                    $ic = ['entrada'=>'&#11014;','salida'=>'&#11015;','ajuste'=>'&#128295;'];
                ?>
                <tr>
                    <td>
                        <div class="product-name"><?= htmlspecialchars($m['producto']) ?></div>
                        <div class="product-code"><?= htmlspecialchars($m['codigo']) ?></div>
                    </td>
                    <td><span class="badge <?= $bc[$m['tipo']] ?>"><?= $ic[$m['tipo']] ?> <?= ucfirst($m['tipo']) ?></span></td>
                    <td><strong><?= $m['tipo']==='salida'?'-':'+' ?><?= $m['cantidad'] ?></strong></td>
                    <td style="font-size:0.78rem;color:var(--gray)"><?= date('d/m H:i', strtotime($m['created_at'])) ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php
$labDias  = json_encode(array_map(function($r){ return date('d/m', strtotime($r['dia'])); }, $movDias));
$dataEnt  = json_encode(array_column($movDias, 'entradas'));
$dataSal  = json_encode(array_column($movDias, 'salidas'));
$labCat   = json_encode(array_column($porCategoria, 'nombre'));
$dataCat  = json_encode(array_column($porCategoria, 'stock_total'));

$extraJs = '<script>
Chart.defaults.font.family = "Segoe UI, system-ui, sans-serif";
Chart.defaults.color = "#6B7280";
new Chart(document.getElementById("chartMov"), {
    type: "bar",
    data: {
        labels: ' . $labDias . ',
        datasets: [
            { label: "Entradas", data: ' . $dataEnt . ', backgroundColor: "rgba(16,185,129,0.7)", borderRadius: 6 },
            { label: "Salidas",  data: ' . $dataSal . ', backgroundColor: "rgba(239,68,68,0.7)",  borderRadius: 6 }
        ]
    },
    options: { responsive:true, maintainAspectRatio:false, plugins:{legend:{position:"top"}}, scales:{y:{beginAtZero:true,grid:{color:"#F3F4F6"}},x:{grid:{display:false}}} }
});
new Chart(document.getElementById("chartCat"), {
    type: "doughnut",
    data: {
        labels: ' . $labCat . ',
        datasets: [{ data: ' . $dataCat . ', backgroundColor: ["#6C3FC5","#F472B6","#10B981","#F59E0B","#3B82F6"], borderWidth:0, hoverOffset:8 }]
    },
    options: { responsive:true, maintainAspectRatio:false, plugins:{legend:{position:"bottom"}}, cutout:"65%" }
});
</script>';

require_once 'includes/footer.php';
?>
