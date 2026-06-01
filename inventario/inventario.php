<?php
require_once 'includes/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $productoId = (int)$_POST['producto_id'];
    $tipo       = $_POST['tipo'];
    $cantidad   = (int)$_POST['cantidad'];
    $motivo     = trim($_POST['motivo'] ?? '');

    if ($productoId && $cantidad > 0 && in_array($tipo, ['entrada','salida','ajuste'])) {
        $s = $pdo->prepare("SELECT * FROM productos WHERE id=?");
        $s->execute([$productoId]);
        $prod = $s->fetch();
        if ($prod) {
            if ($tipo === 'entrada')     $nuevo = $prod['stock'] + $cantidad;
            elseif ($tipo === 'salida')  $nuevo = max(0, $prod['stock'] - $cantidad);
            else                         $nuevo = $cantidad;

            $pdo->prepare("UPDATE productos SET stock=? WHERE id=?")->execute([$nuevo, $productoId]);
            $pdo->prepare("INSERT INTO movimientos (producto_id,tipo,cantidad,costo_unitario,precio_unitario,motivo) VALUES (?,?,?,?,?,?)")
                ->execute([$productoId, $tipo, $cantidad, $prod['costo'], $prod['precio'], $motivo]);
            header('Location: inventario.php?msg=ok&tipo=' . $tipo); exit;
        }
    }
    header('Location: inventario.php?msg=error'); exit;
}

$filtro = $_GET['filtro'] ?? '';
$prodFiltro = (int)($_GET['producto'] ?? 0);
$where = "WHERE p.activo=1";
if ($filtro === 'bajo') $where .= " AND p.stock <= p.stock_minimo";
if ($filtro === 'sin')  $where .= " AND p.stock = 0";
if ($prodFiltro)        $where .= " AND p.id = $prodFiltro";

$productos = $pdo->query("
    SELECT p.*, c.nombre as categoria
    FROM productos p LEFT JOIN categorias c ON p.categoria_id=c.id
    $where ORDER BY p.stock ASC, p.nombre ASC
")->fetchAll();

$todosProds = $pdo->query("SELECT id,nombre,codigo,stock FROM productos WHERE activo=1 ORDER BY nombre")->fetchAll();

$msgs = [
    'ok_entrada' => ['Entrada registrada correctamente', 'success'],
    'ok_salida'  => ['Salida registrada correctamente', 'success'],
    'ok_ajuste'  => ['Ajuste de stock realizado', 'info'],
    'error_'     => ['Error al registrar el movimiento', 'danger'],
];
$key = ($_GET['msg'] ?? '') . '_' . ($_GET['tipo'] ?? '');
[$msg, $msgType] = $msgs[$key] ?? ['', ''];

$pageTitle = 'Control de Stock';
$pageSubtitle = 'Entradas, salidas y ajustes';
require_once 'includes/header.php';
?>

<?php if ($msg): ?>
<div class="alert alert-<?= $msgType ?>"><?= $msg ?></div>
<?php endif; ?>

<div class="card" style="margin-bottom:20px">
    <div class="card-header"><span class="card-title">&#128230; Registrar Movimiento</span></div>
    <div class="card-body">
        <form method="POST" action="inventario.php">
            <div class="form-row-3">
                <div class="form-group">
                    <label class="form-label">Producto <span>*</span></label>
                    <select name="producto_id" class="form-control" required id="selProd">
                        <option value="">Seleccionar producto...</option>
                        <?php foreach ($todosProds as $p): ?>
                        <option value="<?= $p['id'] ?>" data-stock="<?= $p['stock'] ?>" <?= $prodFiltro==$p['id']?'selected':'' ?>>
                            <?= htmlspecialchars($p['nombre']) ?> (<?= $p['codigo'] ?>) - Stock: <?= $p['stock'] ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Tipo <span>*</span></label>
                    <select name="tipo" class="form-control" required id="selTipo">
                        <option value="entrada">Entrada (compra/recepcion)</option>
                        <option value="salida">Salida (venta/perdida)</option>
                        <option value="ajuste">Ajuste (correccion de stock)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" id="lblCant">Cantidad <span>*</span></label>
                    <input type="number" name="cantidad" class="form-control" min="1" required id="inpCant" placeholder="0">
                    <div class="form-hint" id="hintCant">Unidades a ingresar</div>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Motivo / Observacion</label>
                    <input type="text" name="motivo" class="form-control" placeholder="Ej: Compra proveedor, Venta mostrador...">
                </div>
                <div class="form-group" style="display:flex;align-items:flex-end">
                    <button type="submit" class="btn btn-primary" style="width:100%">&#128190; Registrar movimiento</button>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <span class="card-title">&#128203; Estado del Stock</span>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
            <a href="inventario.php" class="btn btn-sm <?= !$filtro&&!$prodFiltro?'btn-primary':'btn-outline' ?>">Todos</a>
            <a href="inventario.php?filtro=bajo" class="btn btn-sm <?= $filtro==='bajo'?'btn-warning':'btn-outline' ?>">Stock bajo</a>
            <a href="inventario.php?filtro=sin"  class="btn btn-sm <?= $filtro==='sin'?'btn-danger':'btn-outline' ?>">Sin stock</a>
            <div class="search-box">
                <span class="search-icon">&#128269;</span>
                <input type="text" id="searchStock" class="form-control" placeholder="Buscar...">
            </div>
        </div>
    </div>
    <div class="table-wrapper">
        <table id="tablaStock">
            <thead>
                <tr><th>Producto</th><th>Categoria</th><th>Costo</th><th>Precio</th><th>Stock</th><th>Minimo</th><th>Valor stock</th><th>Estado</th></tr>
            </thead>
            <tbody>
            <?php if (empty($productos)): ?>
            <tr><td colspan="8"><div class="empty-state"><div class="empty-icon">&#128230;</div><p>No hay productos</p></div></td></tr>
            <?php else: ?>
            <?php foreach ($productos as $p):
                $pct = $p['stock_minimo']>0 ? min(100,($p['stock']/($p['stock_minimo']*3))*100) : 100;
                $cls = $p['stock']==0 ? 'low' : ($p['stock']<=$p['stock_minimo'] ? 'medium' : 'high');
                $bdg = $p['stock']==0 ? 'badge-danger' : ($p['stock']<=$p['stock_minimo'] ? 'badge-warning' : 'badge-success');
                $lbl = $p['stock']==0 ? 'Sin stock' : ($p['stock']<=$p['stock_minimo'] ? 'Stock bajo' : 'Normal');
            ?>
            <tr>
                <td>
                    <div class="product-cell">
                        <div class="product-thumb">&#128085;</div>
                        <div>
                            <div class="product-name"><?= htmlspecialchars($p['nombre']) ?></div>
                            <div class="product-code"><?= htmlspecialchars($p['codigo']) ?><?= $p['talla']?' · '.$p['talla']:'' ?></div>
                        </div>
                    </div>
                </td>
                <td><span class="badge badge-purple"><?= htmlspecialchars($p['categoria'] ?? '-') ?></span></td>
                <td>Bs. <?= number_format($p['costo'],2) ?></td>
                <td>Bs. <?= number_format($p['precio'],2) ?></td>
                <td>
                    <div class="stock-bar">
                        <div class="stock-progress"><div class="stock-fill <?= $cls ?>" style="width:<?= $pct ?>%"></div></div>
                        <strong><?= $p['stock'] ?></strong>
                    </div>
                </td>
                <td><?= $p['stock_minimo'] ?></td>
                <td>Bs. <?= number_format($p['stock']*$p['costo'],2) ?></td>
                <td><span class="badge <?= $bdg ?>"><?= $lbl ?></span></td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$extraJs = '<script>
filterTable("searchStock","tablaStock");
var selTipo = document.getElementById("selTipo");
var selProd = document.getElementById("selProd");
var lblCant = document.getElementById("lblCant");
var hintCant = document.getElementById("hintCant");
function updateHints() {
    var tipo = selTipo.value;
    var opt = selProd.options[selProd.selectedIndex];
    var stock = opt ? parseInt(opt.dataset.stock||0) : 0;
    if (tipo==="entrada") { lblCant.innerHTML="Cantidad a ingresar <span style=color:red>*</span>"; hintCant.textContent="Unidades que entran al stock"; }
    else if (tipo==="salida") { lblCant.innerHTML="Cantidad a retirar <span style=color:red>*</span>"; hintCant.textContent="Stock actual: "+stock+" unidades"; }
    else { lblCant.innerHTML="Nuevo stock total <span style=color:red>*</span>"; hintCant.textContent="Stock actual: "+stock+" - ingresa el nuevo total"; }
}
selTipo.addEventListener("change", updateHints);
selProd.addEventListener("change", updateHints);
updateHints();
</script>';
require_once 'includes/footer.php';
?>
