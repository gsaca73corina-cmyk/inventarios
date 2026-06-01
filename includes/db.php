<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'inventario_ropa');

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER, DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die('<div style="font-family:sans-serif;padding:40px;color:#dc2626;background:#fef2f2;border:1px solid #fca5a5;border-radius:8px;margin:40px">
        <h2>Error de conexion</h2><p>' . $e->getMessage() . '</p>
        <p>Asegurate de haber ejecutado <strong>setup.sql</strong> en phpMyAdmin.</p>
    </div>');
}
