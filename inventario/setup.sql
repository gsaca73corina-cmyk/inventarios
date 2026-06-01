CREATE DATABASE IF NOT EXISTS inventario_ropa CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE inventario_ropa;

CREATE TABLE IF NOT EXISTS categorias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS productos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(50) UNIQUE NOT NULL,
    nombre VARCHAR(150) NOT NULL,
    categoria_id INT,
    talla VARCHAR(20),
    color VARCHAR(50),
    costo DECIMAL(10,2) NOT NULL DEFAULT 0,
    precio DECIMAL(10,2) NOT NULL DEFAULT 0,
    stock INT NOT NULL DEFAULT 0,
    stock_minimo INT NOT NULL DEFAULT 5,
    activo TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (categoria_id) REFERENCES categorias(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS movimientos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    producto_id INT NOT NULL,
    tipo ENUM('entrada','salida','ajuste') NOT NULL,
    cantidad INT NOT NULL,
    costo_unitario DECIMAL(10,2),
    precio_unitario DECIMAL(10,2),
    motivo VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE CASCADE
);

INSERT INTO categorias (nombre) VALUES
('Camisetas'),('Pantalones'),('Vestidos'),('Calzado'),('Accesorios');

INSERT INTO productos (codigo,nombre,categoria_id,talla,color,costo,precio,stock,stock_minimo) VALUES
('CAM-001','Camiseta Basica Blanca',1,'M','Blanco',8.50,19.99,25,5),
('CAM-002','Camiseta Estampada',1,'L','Negro',10.00,24.99,12,5),
('PAN-001','Jean Clasico Azul',2,'32','Azul',22.00,49.99,8,3),
('VES-001','Vestido Floral',3,'S','Multicolor',18.00,39.99,3,3),
('CAL-001','Zapatillas Blancas',4,'38','Blanco',30.00,69.99,2,3);
