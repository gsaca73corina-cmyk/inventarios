<?php
require_once 'includes/db.php';

if (isset($_GET['delete'])) {
    $pdo->prepare("UPDATE productos SET activo=0 WHERE id=?")->execute([(int)$_GET['delete']]);
    header('Location: productos.php?msg=eliminado'); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $d = [
        'codigo'       => trim($_POST['codigo']),
        'nombre'       => trim($_POST['nombre']),
        'categoria_id' => (int)$_POST['categoria_id'] ?: null,
        'talla'        => trim($_POST['talla']),
        'color'        => trim($_POST['color']),
        'costo'        => (float)$_POST['costo'],
        'precio'       => (float)$_POST['precio'],
        'stock_minimo' => (int)$_POST['stock_minimo'],
    ];
    if ($id > 0) {
        $pdo->prepare("UPDATE productos SET codigo=:codigo,nombre=:nombre,categoria_id=:categoria_id,
            talla=:talla,color=:color,costo=:costo,precio=:precio,stock_minimo=:stock_minimo WHERE id=$id")
            ->execute($d);
        header('Location: productos.php?msg=actualizado'); exit;
    } else {
        $d['stock'] = (int)$_POST['stock'];
        $pdo->prepare("INSERT INTO productos (codigo,nombre,categoria_id,talla,color,costo,precio,stock,stock_minimo)
            VALUES (:codigo,:nombre,:categoria_id,:talla,:color,:costo,:precio,:stock,:stock_minimo)")->execute($d);
        $newId = $pdo->lastInsertId();
        if ($d['stock'] > 0) {
            $pdo->prepare("INSERT INTO movimientos (producto_id,tipo,cantidad,costo_unitario,motivo) VALUES (?,?,?,?,?)")
                ->execute([$newId, 'entrada', $d['stock'], $d['costo'], 'Stock inicial']);
        }
        header('Location: productos.php?msg=creado'); exit;
    }
}

$msgs = [
    'creado'      => ['Producto creado correctamente', 'success'],
    'actualizado' => ['Producto actualizado', 'success'],
    'eliminado'   => ['Producto eliminado', 'warning'],
];
[$msg, $msgType] = $msgs[$_GET['msg'] ?? ''] ?? ['', ''];

$categorias = $pdo->query("SELECT * FROM categorias ORDER BY nombre")->fetchAll();
$filtro = $_GET['filtro'] ?? '';
$where = "WHERE p.activo=1";
if ($filtro === 'bajo') $where .= " AND p.stock <= p.stock_minimo";
if ($filtro === 'sin')  $where .= " AND p.stock = 0";

$productos = $pdo->query("
    SELECT p.*, c.nombre as categoria
    FROM productos p LEFT JOIN categorias c ON p.categoria_id=c.id
    $where ORDER BY p.nombre ASC
")->fetchAll();

$editando = null;
if (isset($_GET['edit'])) {
    $s = $pdo->prepare("SELECT * FROM productos WHERE id=?");
    $s->execute([(int)$_GET['edit']]);
    $editando = $s->fetch();
}

$pageTitle = 'Productos';
$pageSubtitle = count($productos) . ' productos';
require_once 'includes/header.php';
?>

<?php if ($msg): ?>
<div class="alert alert-<?= $msgType ?>"><?= $msg ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <span class="card-title">&#128085; Catalogo de Productos</span>
        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
            <div style="display:flex;gap:6px">
                <a href="productos.php" class="btn btn-sm <?= !$filtro?'btn-primary':'btn-outline' ?>">Todos</a>
                <a href="productos.php?filtro=bajo" class="btn btn-sm <?= $filtro==='bajo'?'btn-warning':'btn-outline' ?>">Stock bajo</a>
                <a href="productos.php?filtro=sin"  class="btn btn-sm <?= $filtro==='sin'?'btn-danger':'btn-outline' ?>">Sin stock</a>
            </div>
            <div class="search-box">
                <span class="search-icon">&#128269;</span>
                <input type="text" id="searchInput" class="form-control" placeholder="Buscar...">
            </div>
            <button class="btn btn-primary" onclick="openModal('modalProducto')">
                <span>&#10133;</span> <span>Nuevo producto</span>
            </button>
        </div>
    </div>
    <div class="table-wrapper">
        <table id="tablaProductos" class="table-responsive-cards">
            <thead>
                <tr>
                    <th>Producto</th><th>Categoria</th><th>Talla/Color</th>
                    <th>Costo</th><th>Precio</th><th>Margen</th><th>Stock</th><th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($productos)): ?>
            <tr><td colspan="8">
                <div class="empty-state"><div class="empty-icon">&#128085;</div><p>No hay productos. Agrega el primero!</p></div>
            </td></tr>
            <?php else: ?>
            <?php foreach ($productos as $p):
                $margen = $p['costo'] > 0 ? (($p['precio'] - $p['costo']) / $p['costo'] * 100) : 0;
                $pct = $p['stock_minimo'] > 0 ? min(100, ($p['stock'] / ($p['stock_minimo'] * 3)) * 100) : 100;
                $cls = $p['stock']==0 ? 'low' : ($p['stock']<=$p['stock_minimo'] ? 'medium' : 'high');
                $bdg = $p['stock']==0 ? 'badge-danger' : ($p['stock']<=$p['stock_minimo'] ? 'badge-warning' : 'badge-success');
            ?>
            <tr>
                <td data-label="Producto">
                    <div class="product-cell">
                        <div class="product-thumb">&#128085;</div>
                        <div>
                            <div class="product-name"><?= htmlspecialchars($p['nombre']) ?></div>
                            <div class="product-code"><?= htmlspecialchars($p['codigo']) ?></div>
                        </div>
                    </div>
                </td>
                <td data-label="Categoria"><span class="badge badge-purple"><?= htmlspecialchars($p['categoria'] ?? 'Sin categoria') ?></span></td>
                <td data-label="Talla/Color">
                    <?php if ($p['talla']): ?><span class="badge badge-info"><?= htmlspecialchars($p['talla']) ?></span><?php endif; ?>
                    <?php if ($p['color']): ?><small style="color:var(--gray)"> <?= htmlspecialchars($p['color']) ?></small><?php endif; ?>
                </td>
                <td data-label="Costo">Bs. <?= number_format($p['costo'], 2) ?></td>
                <td data-label="Precio"><strong>Bs. <?= number_format($p['precio'], 2) ?></strong></td>
                <td data-label="Margen" class="profit-cell <?= $margen>=0?'positive':'negative' ?>"><?= number_format($margen,1) ?>%</td>
                <td data-label="Stock">
                    <div class="stock-bar">
                        <div class="stock-progress"><div class="stock-fill <?= $cls ?>" style="width:<?= $pct ?>%"></div></div>
                        <span class="badge <?= $bdg ?>"><?= $p['stock'] ?></span>
                    </div>
                </td>
                <td data-label="Acciones">
                    <div style="display:flex;gap:6px">
                        <a href="productos.php?edit=<?= $p['id'] ?>" class="btn btn-sm btn-outline">&#9999;</a>
                        <a href="inventario.php?producto=<?= $p['id'] ?>" class="btn btn-sm btn-outline">&#128230;</a>
                        <button onclick="confirmDelete('productos.php?delete=<?= $p['id'] ?>','<?= addslashes($p['nombre']) ?>')" class="btn btn-sm btn-danger">&#128465;</button>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal -->
<div class="modal-overlay" id="modalProducto">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title"><?= $editando ? 'Editar producto' : 'Nuevo producto' ?></span>
            <button class="modal-close" onclick="closeModal('modalProducto')">&#10005;</button>
        </div>
        <form method="POST" action="productos.php">
            <div class="modal-body">
                <input type="hidden" name="id" value="<?= $editando['id'] ?? 0 ?>">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Codigo <span>*</span></label>
                        <input type="text" name="codigo" class="form-control" required value="<?= htmlspecialchars($editando['codigo'] ?? '') ?>" placeholder="CAM-001">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nombre <span>*</span></label>
                        <input type="text" name="nombre" class="form-control" required value="<?= htmlspecialchars($editando['nombre'] ?? '') ?>" placeholder="Camiseta basica">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Categoria</label>
                        <select name="categoria_id" class="form-control">
                            <option value="">Sin categoria</option>
                            <?php foreach ($categorias as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= ($editando['categoria_id'] ?? '')==$cat['id']?'selected':'' ?>><?= htmlspecialchars($cat['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Talla</label>
                        <select name="talla" class="form-control">
                            <option value="">Sin talla</option>
                            <?php foreach (['XS','S','M','L','XL','XXL','28','30','32','34','36','38','40','42'] as $t): ?>
                            <option value="<?= $t ?>" <?= ($editando['talla'] ?? '')===$t?'selected':'' ?>><?= $t ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Color</label>
                        <input type="text" name="color" class="form-control" value="<?= htmlspecialchars($editando['color'] ?? '') ?>" placeholder="Negro, Blanco...">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Stock minimo</label>
                        <input type="number" name="stock_minimo" class="form-control" min="0" value="<?= $editando['stock_minimo'] ?? 5 ?>">
                        <div class="form-hint">Alerta cuando baje de este numero</div>
                    </div>
                </div>
                <div class="form-row-3">
                    <div class="form-group">
                        <label class="form-label">Costo <span>*</span></label>
                        <input type="number" name="costo" id="inputCosto" class="form-control" step="0.01" min="0" required value="<?= $editando['costo'] ?? '' ?>" placeholder="0.00">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Precio venta <span>*</span></label>
                        <input type="number" name="precio" id="inputPrecio" class="form-control" step="0.01" min="0" required value="<?= $editando['precio'] ?? '' ?>" placeholder="0.00">
                    </div>
                    <?php if (!$editando): ?>
                    <div class="form-group">
                        <label class="form-label">Stock inicial</label>
                        <input type="number" name="stock" class="form-control" min="0" value="0">
                    </div>
                    <?php endif; ?>
                </div>
                <div id="margenPreview" style="display:none" class="alert alert-info">
                    Margen: <strong id="margenVal">0%</strong> &mdash; Ganancia por unidad: <strong id="gananciaVal">Bs. 0</strong>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalProducto')">Cancelar</button>
                <button type="submit" class="btn btn-primary">&#128190; Guardar</button>
            </div>
        </form>
    </div>
</div>

<?php
$openEdit = $editando ? 'true' : 'false';
$extraJs = '<script>
filterTable("searchInput","tablaProductos");
if (' . $openEdit . ') openModal("modalProducto");
var costo  = document.getElementById("inputCosto");
var precio = document.getElementById("inputPrecio");
var preview = document.getElementById("margenPreview");
var margenVal = document.getElementById("margenVal");
var gananciaVal = document.getElementById("gananciaVal");
function calcMargen() {
    var c = parseFloat(costo.value)||0, p = parseFloat(precio.value)||0;
    if (c>0 && p>0) {
        var m = ((p-c)/c*100).toFixed(1), g = (p-c).toFixed(2);
        margenVal.textContent = m + "%";
        gananciaVal.textContent = "Bs. " + g;
        preview.style.display = "flex";
        preview.className = "alert " + (m>=0?"alert-success":"alert-danger");
    } else { preview.style.display = "none"; }
}
costo && costo.addEventListener("input", calcMargen);
precio && precio.addEventListener("input", calcMargen);
</script>';
require_once 'includes/footer.php';
?>
