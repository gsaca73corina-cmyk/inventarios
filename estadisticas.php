<?php
require_once 'includes/db.php';

$topValor = $pdo->query("
    SELECT nombre, codigo, stock, costo, precio,
           (stock*precio) as valor_venta, (stock*costo) as valor_costo
    FROM productos WHERE activo=1 ORDER BY valor_venta DESC LIMIT 10
")->fetchAll();

$topMovidos = $pdo->query("
    SELECT p.nombre, p.codigo,
           SUM(CASE WHEN m.tipo='entrada' THEN m.cantidad ELSE 0 END) as entradas,
           SUM(CASE WHEN m.tipo='salida'  THEN m.cantidad ELSE 0 END) as salidas
    FROM movimientos m JOIN productos p ON m.producto_id=p.id
    WHERE m.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY p.id, p.nombre, p.codigo
    ORDER BY salidas DESC LIMIT 10
")->fetchAll();

$rentCat = $pdo->query("
    SELECT c.nombre, COUNT(p.id) as productos,
           COALESCE(SUM(p.stock*p.costo),0) as costo_total,
           COALESCE(SUM(p.stock*p.precio),0) as venta_total,
           AVG((p.precio-p.costo)/NULLIF(p.costo,0)*100) as margen_promedio
    FROM categorias c LEFT JOIN productos p ON p.categoria_id=c.id AND p.activo=1
    GROUP BY c.id, c.nombre ORDER BY venta_total DESC
")->fetchAll();

$evolucion = $pdo->query("
    SELECT DATE_FORMAT(created_at,'%Y-%m') as mes,
           DATE_FORMAT(created_at,'%b %Y') as mes_label,
           SUM(CASE WHEN tipo='entrada' THEN cantidad ELSE 0 END) as entradas,
           SUM(CASE WHEN tipo='salida'  THEN cantidad ELSE 0 END) as salidas
    FROM movimientos
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(created_at,'%Y-%m') ORDER BY mes ASC
")->fetchAll();

$totales = $pdo->query("
    SELECT SUM(stock*costo) as inversion, SUM(stock*precio) as venta,
           SUM(stock*(precio-costo)) as ganancia, COUNT(*) as skus
    FROM productos WHERE activo=1
")->fetch();

$margenGlobal = $totales['inversion'] > 0 ? ($totales['ganancia'] / $totales['inversion'] * 100) : 0;

$pageTitle = 'Estadisticas';
$pageSubtitle = 'Analisis de rentabilidad e inventario';
require_once 'includes/header.php';
?>

<div class="stats-grid" style="margin-bottom:24px">
    <div class="stat-card">
        <div class="stat-icon purple">&#128188;</div>
        <div class="stat-info">
            <div class="stat-value">Bs. <?= number_format($totales['inversion'],0,',','.') ?></div>
            <div class="stat-label">Inversion en stock</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon blue">&#127991;</div>
        <div class="stat-info">
            <div class="stat-value">Bs. <?= number_format($totales['venta'],0,',','.') ?></div>
            <div class="stat-label">Valor de venta total</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green">&#128176;</div>
        <div class="stat-info">
            <div class="stat-value">Bs. <?= number_format($totales['ganancia'],0,',','.') ?></div>
            <div class="stat-label">Ganancia potencial</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon orange">&#128202;</div>
        <div class="stat-info">
            <div class="stat-value"><?= number_format($margenGlobal,1) ?>%</div>
            <div class="stat-label">Margen global</div>
        </div>
    </div>
</div>

<div class="grid-2" style="margin-bottom:20px">
    <div class="card">
        <div class="card-header"><span class="card-title">&#128200; Evolucion mensual (6 meses)</span></div>
        <div class="card-body"><div class="chart-container"><canvas id="chartEv"></canvas></div></div>
    </div>
    <div class="card">
        <div class="card-header"><span class="card-title">&#127991; Margen por categoria</span></div>
        <div class="card-body"><div class="chart-container"><canvas id="chartRent"></canvas></div></div>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header"><span class="card-title">&#128142; Top 10 por valor de stock</span></div>
        <div class="table-wrapper">
            <table>
                <thead><tr><th>Producto</th><th>Stock</th><th>Costo</th><th>Valor venta</th><th>Margen</th></tr></thead>
                <tbody>
                <?php foreach ($topValor as $p):
                    $m = $p['costo']>0 ? (($p['precio']-$p['costo'])/$p['costo']*100) : 0;
                ?>
                <tr>
                    <td>
                        <div class="product-name"><?= htmlspecialchars($p['nombre']) ?></div>
                        <div class="product-code"><?= htmlspecialchars($p['codigo']) ?></div>
                    </td>
                    <td><?= $p['stock'] ?></td>
                    <td>Bs. <?= number_format($p['valor_costo'],0) ?></td>
                    <td><strong>Bs. <?= number_format($p['valor_venta'],0) ?></strong></td>
                    <td class="profit-cell <?= $m>=0?'positive':'negative' ?>"><?= number_format($m,1) ?>%</td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><span class="card-title">&#128293; Mas movidos (30 dias)</span></div>
        <div class="table-wrapper">
            <table>
                <thead><tr><th>Producto</th><th>Entradas</th><th>Salidas</th><th>Total</th></tr></thead>
                <tbody>
                <?php if (empty($topMovidos)): ?>
                <tr><td colspan="4"><div class="empty-state"><div class="empty-icon">&#128202;</div><p>Sin movimientos en 30 dias</p></div></td></tr>
                <?php else: ?>
                <?php foreach ($topMovidos as $p): $total = $p['entradas']+$p['salidas']; ?>
                <tr>
                    <td>
                        <div class="product-name"><?= htmlspecialchars($p['nombre']) ?></div>
                        <div class="product-code"><?= htmlspecialchars($p['codigo']) ?></div>
                    </td>
                    <td><span class="badge badge-success">+<?= $p['entradas'] ?></span></td>
                    <td><span class="badge badge-danger">-<?= $p['salidas'] ?></span></td>
                    <td>
                        <div class="stock-bar">
                            <div class="stock-progress"><div class="stock-fill high" style="width:<?= min(100,$total*5) ?>%"></div></div>
                            <small><?= $total ?></small>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card" style="margin-top:20px">
    <div class="card-header"><span class="card-title">&#128202; Analisis por categoria</span></div>
    <div class="table-wrapper">
        <table>
            <thead><tr><th>Categoria</th><th>Productos</th><th>Inversion</th><th>Valor venta</th><th>Ganancia pot.</th><th>Margen prom.</th></tr></thead>
            <tbody>
            <?php foreach ($rentCat as $cat):
                $g = $cat['venta_total'] - $cat['costo_total'];
                $mp = $cat['margen_promedio'] ?? 0;
            ?>
            <tr>
                <td><span class="badge badge-purple"><?= htmlspecialchars($cat['nombre']) ?></span></td>
                <td><?= $cat['productos'] ?></td>
                <td>Bs. <?= number_format($cat['costo_total'],0) ?></td>
                <td>Bs. <?= number_format($cat['venta_total'],0) ?></td>
                <td class="profit-cell <?= $g>=0?'positive':'negative' ?>">Bs. <?= number_format($g,0) ?></td>
                <td class="profit-cell <?= $mp>=0?'positive':'negative' ?>"><?= number_format($mp,1) ?>%</td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$labEv   = json_encode(array_column($evolucion, 'mes_label'));
$dataEnt = json_encode(array_column($evolucion, 'entradas'));
$dataSal = json_encode(array_column($evolucion, 'salidas'));
$labCat  = json_encode(array_column($rentCat, 'nombre'));
$dataMar = json_encode(array_map(function($r){ return round($r['margen_promedio']??0,1); }, $rentCat));

$extraJs = '<script>
Chart.defaults.font.family = "Segoe UI, system-ui, sans-serif";
Chart.defaults.color = "#6B7280";
new Chart(document.getElementById("chartEv"), {
    type: "line",
    data: {
        labels: ' . $labEv . ',
        datasets: [
            { label:"Entradas", data:' . $dataEnt . ', borderColor:"#10B981", backgroundColor:"rgba(16,185,129,0.1)", fill:true, tension:0.4, pointRadius:5 },
            { label:"Salidas",  data:' . $dataSal . ', borderColor:"#EF4444", backgroundColor:"rgba(239,68,68,0.1)",  fill:true, tension:0.4, pointRadius:5 }
        ]
    },
    options: { responsive:true, maintainAspectRatio:false, plugins:{legend:{position:"top"}}, scales:{y:{beginAtZero:true,grid:{color:"#F3F4F6"}},x:{grid:{display:false}}} }
});
new Chart(document.getElementById("chartRent"), {
    type: "bar",
    data: {
        labels: ' . $labCat . ',
        datasets: [{ label:"Margen %", data:' . $dataMar . ', backgroundColor:["#6C3FC5","#F472B6","#10B981","#F59E0B","#3B82F6"], borderRadius:8 }]
    },
    options: { responsive:true, maintainAspectRatio:false, plugins:{legend:{display:false}}, scales:{y:{beginAtZero:true,grid:{color:"#F3F4F6"},ticks:{callback:function(v){return v+"%"}}},x:{grid:{display:false}}} }
});
</script>';
require_once 'includes/footer.php';
?>
