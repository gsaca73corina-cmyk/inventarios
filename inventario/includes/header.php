<?php
if (!isset($pageTitle)) $pageTitle = 'Inventario';
if (!isset($pageSubtitle)) $pageSubtitle = '';
require_once __DIR__ . '/db.php';
$stmtBajo = $pdo->query("SELECT COUNT(*) FROM productos WHERE stock <= stock_minimo AND activo = 1");
$stockBajo = $stmtBajo->fetchColumn();
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($pageTitle) ?> - ModaStock</title>
<link rel="stylesheet" href="/proyectos/inventario/assets/style.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body>

<div class="sidebar-overlay" id="sidebarOverlay"></div>

<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div class="logo-icon">&#128247;</div>
        <h2>ModaStock</h2>
        <span>Sistema de Inventario</span>
    </div>
    <nav class="sidebar-nav">
        <div class="nav-section">Principal</div>
        <a href="/proyectos/inventario/index.php" class="nav-item <?= $currentPage==='index.php'?'active':'' ?>">
            <span class="icon">&#128202;</span> Dashboard
        </a>
        <div class="nav-section">Inventario</div>
        <a href="/proyectos/inventario/productos.php" class="nav-item <?= $currentPage==='productos.php'?'active':'' ?>">
            <span class="icon">&#128085;</span> Productos
        </a>
        <a href="/proyectos/inventario/inventario.php" class="nav-item <?= $currentPage==='inventario.php'?'active':'' ?>">
            <span class="icon">&#128230;</span> Stock
            <?php if ($stockBajo > 0): ?>
            <span class="nav-badge"><?= $stockBajo ?></span>
            <?php endif; ?>
        </a>
        <a href="/proyectos/inventario/movimientos.php" class="nav-item <?= $currentPage==='movimientos.php'?'active':'' ?>">
            <span class="icon">&#128260;</span> Movimientos
        </a>
        <div class="nav-section">Reportes</div>
        <a href="/proyectos/inventario/estadisticas.php" class="nav-item <?= $currentPage==='estadisticas.php'?'active':'' ?>">
            <span class="icon">&#128200;</span> Estadisticas
        </a>
    </nav>
</aside>

<div class="main">
    <header class="topbar">
        <div class="topbar-left">
            <button class="menu-toggle" id="menuToggle">&#9776;</button>
            <div>
                <div class="page-title"><?= htmlspecialchars($pageTitle) ?></div>
                <?php if ($pageSubtitle): ?>
                <div class="page-subtitle"><?= htmlspecialchars($pageSubtitle) ?></div>
                <?php endif; ?>
            </div>
        </div>
        <div class="topbar-right">
            <?php if ($stockBajo > 0): ?>
            <a href="/proyectos/inventario/inventario.php?filtro=bajo" class="btn-icon" title="<?= $stockBajo ?> con stock bajo">&#128276;</a>
            <?php endif; ?>
            <div class="avatar">A</div>
        </div>
    </header>
    <div class="content">
        <div class="toast-container" id="toastContainer"></div>
