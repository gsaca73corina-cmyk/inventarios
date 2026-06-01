<?php
require_once 'includes/db.php';

$tipo       = $_GET['tipo'] ?? '';
$productoId = (int)($_GET['producto'] ?? 0);
$desde      = $_GET['desde'] ?? date('Y-m-01');
$hasta      = $_GET['hasta'] ?? date('Y-m-d');

$where = "WHERE DATE(m.created_at) >= ? AND DATE(m.created_at) <= ?";
$params = [$desde, $hasta];

if ($tipo && in_array($tipo, ['entrada','salida','ajuste'])) { $where .= " AND m.tipo=?"; $params[] = $tipo; }
if ($productoId) { $where .= " AND m.producto_id=?"; $params[] = $productoId; }

$stmt = $pdo->prepare("
    SELECT m.*, p.nombre as producto, p.codigo
    FROM movimientos m JOIN productos p ON m.producto_id=p.id
    $where ORDER BY m.created_at DESC LIMIT 200
");
$stmt->execute($params);
$movimientos = $stmt->fetchAll();

$stmtRes = $pdo->prepare("
    SELECT
        SUM(CASE WHEN tipo='entrada' THEN cantidad ELSE 0 END) as total_entradas,
        SUM(CASE WHEN tipo='salida'  THEN cantidad ELSE 0 END) as total_salidas,
        SUM(CASE WHEN tipo='entrada' THEN cantidad*COALESCE(costo_unitario,0) ELSE 0 END) as costo_entradas,
        SUM(CASE WHEN tipo='salida'  THEN cantidad*COALESCE(precio_unitario,0) ELSE 0 END) as valor_salidas,
        COUNT(*) as total
    FROM movimientos m $where
");
$stmtRes->execute($params);
$resumen = $stmtRes->fetch();

$todosProds = $pdo->query("SELECT id,nombre,codigo FROM productos WHERE activo=1 ORDER BY nombre")->fetchAll();

$pageTitle = 'Movimientos';
$pageSubtitle = 'Historial de entradas, salidas y ajustes';
require_once 'includes/header.php';
?>

<div class="card" style="margin-bottom:20px">
    <div class="card-body">
        <form method="GET" action="movimientos.php">
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Producto</label>
                    <select name="producto" class="form-control">
                        <option value="">Todos los productos</option>
                        <?php foreach ($todosProds as $p): ?>
                        <option value="<?= $p['id'] ?>" <?= $productoId==$p['id']?'selected':'' ?>><?= htmlspecialchars($p['nombre']) ?> (<?= $p['codigo'] ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Tipo</label>
                    <select name="tipo" class="form-control">
                        <option value="">Todos</option>
                        <option value="entrada" <?= $tipo==='entrada'?'selected':'' ?>>Entradas</option>
                        <option value="salida"  <?= $tipo==='salida'?'selected':'' ?>>Salidas</option>
                        <option value="ajuste"  <?= $tipo==='ajuste'?'selected':'' ?>>Ajustes</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Desde</label>
                    <input type="date" name="desde" class="form-control" value="<?= $desde ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Hasta</label>
                    <input type="date" name="hasta" class="form-control" value="<?= $hasta ?>">
                </div>
            </div>
            <div style="display:flex;gap:10px">
                <button type="submit" class="btn btn-primary">&#128269; Filtrar</button>
                <a href="movimientos.php" class="btn btn-outline">Limpiar</a>
            </div>
        </form>
    </div>
</div>

<div class="stats-grid" style="margin-bottom:20px">
    <div class="stat-card">
        <div class="stat-icon blue">&#128203;</div>
        <div class="stat-info">
            <div class="stat-value"><?= number_format($resumen['total']) ?></div>
            <div class="stat-label">Total movimientos</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green">&#11014;</div>
        <div class="stat-info">
            <div class="stat-value"><?= number_format($resumen['total_entradas']) ?></div>
            <div class="stat-label">Unidades ingresadas</div>
            <div class="stat-change up">Bs. <?= number_format($resumen['costo_entradas'],2) ?> en costo</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon red">&#11015;</div>
        <div class="stat-info">
            <div class="stat-value"><?= number_format($resumen['total_salidas']) ?></div>
            <div class="stat-label">Unidades salidas</div>
            <div class="stat-change up">Bs. <?= number_format($resumen['valor_salidas'],2) ?> en ventas</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <span class="card-title">&#128260; Historial</span>
        <div class="search-box">
            <span class="search-icon">&#128269;</span>
            <input type="text" id="searchMov" class="form-control" placeholder="Buscar...">
        </div>
    </div>
    <div class="table-wrapper">
        <table id="tablaMov">
            <thead>
                <tr><th>#</th><th>Producto</th><th>Tipo</th><th>Cantidad</th><th>Costo unit.</th><th>Precio unit.</th><th>Motivo</th><th>Fecha</th></tr>
            </thead>
            <tbody>
            <?php if (empty($movimientos)): ?>
            <tr><td colspan="8"><div class="empty-state"><div class="empty-icon">&#128203;</div><p>No hay movimientos en este periodo</p></div></td></tr>
            <?php else: ?>
            <?php foreach ($movimientos as $m):
                $bc = ['entrada'=>'badge-success','salida'=>'badge-danger','ajuste'=>'badge-info'];
                $ic = ['entrada'=>'&#11014;','salida'=>'&#11015;','ajuste'=>'&#128295;'];
            ?>
            <tr>
                <td style="color:var(--gray);font-size:0.78rem">#<?= $m['id'] ?></td>
                <td>
                    <div class="product-name"><?= htmlspecialchars($m['producto']) ?></div>
                    <div class="product-code"><?= htmlspecialchars($m['codigo']) ?></div>
                </td>
                <td><span class="badge <?= $bc[$m['tipo']] ?>"><?= $ic[$m['tipo']] ?> <?= ucfirst($m['tipo']) ?></span></td>
                <td><strong><?= $m['tipo']==='salida'?'-':'+' ?><?= $m['cantidad'] ?></strong></td>
                <td><?= $m['costo_unitario'] ? 'Bs. '.number_format($m['costo_unitario'],2) : '-' ?></td>
                <td><?= $m['precio_unitario'] ? 'Bs. '.number_format($m['precio_unitario'],2) : '-' ?></td>
                <td style="font-size:0.82rem;color:var(--gray)"><?= htmlspecialchars($m['motivo'] ?: '-') ?></td>
                <td style="font-size:0.78rem;color:var(--gray);white-space:nowrap"><?= date('d/m/Y H:i', strtotime($m['created_at'])) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$extraJs = '<script>filterTable("searchMov","tablaMov");</script>';
require_once 'includes/footer.php';
?>
