DROP DATABASE IF EXISTS moka_cafe_db;
CREATE DATABASE moka_cafe_db CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE moka_cafe_db;

/* 1. Roles */
CREATE TABLE roles (
    id_rol INT AUTO_INCREMENT PRIMARY KEY,
    nombre_rol VARCHAR(50) NOT NULL,
    descripcion VARCHAR(200) NOT NULL
);

/* 2. Usuarios */
CREATE TABLE usuarios (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    rol_id INT NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    correo VARCHAR(100) NOT NULL UNIQUE,
    contrasena VARCHAR(255) NOT NULL,
    estado ENUM('activo', 'inactivo') NOT NULL DEFAULT 'activo',
    fecha_registro TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (rol_id) REFERENCES roles(id_rol) ON UPDATE CASCADE ON DELETE CASCADE
);

/* 3. Clientes (incluye estado para baja lógica y correo único para evitar redundancia) */
CREATE TABLE clientes (
    id_cliente INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    telefono VARCHAR(15) NOT NULL,
    correo VARCHAR(100) NOT NULL UNIQUE,
    estado VARCHAR(20) NOT NULL DEFAULT 'activo',
    fecha_registro TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

/* 4. Empleados */
CREATE TABLE empleados (
    id_empleado INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL UNIQUE,
    puesto VARCHAR(50) NOT NULL,
    telefono VARCHAR(15) NOT NULL,
    fecha_ingreso DATE NOT NULL,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id_usuario) ON UPDATE CASCADE ON DELETE CASCADE
);

/* 5. Categorias */
CREATE TABLE categorias (
    id_categoria INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL UNIQUE,
    descripcion VARCHAR(200) NOT NULL,
    estado VARCHAR(20) NOT NULL DEFAULT 'activo'
);

/* 6. Productos */
CREATE TABLE productos (
    id_producto INT AUTO_INCREMENT PRIMARY KEY,
    categoria_id INT NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    descripcion VARCHAR(200) NOT NULL,
    precio DOUBLE NOT NULL,
    imagen VARCHAR(255) NOT NULL,
    estado VARCHAR(20) NOT NULL DEFAULT 'activo',
    UNIQUE KEY uq_producto_categoria (categoria_id, nombre),
    FOREIGN KEY (categoria_id) REFERENCES categorias(id_categoria) ON UPDATE CASCADE ON DELETE CASCADE
);

/* 7. Ingredientes */
CREATE TABLE ingredientes (
    id_ingrediente INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL UNIQUE,
    unidad_medida VARCHAR(20) NOT NULL,
    stock_actual DOUBLE NOT NULL,
    stock_minimo DOUBLE NOT NULL,
    estado VARCHAR(20) NOT NULL DEFAULT 'activo'
);

/* 8. producto_ingrediente */
CREATE TABLE producto_ingrediente (
    id_producto_ingrediente INT AUTO_INCREMENT PRIMARY KEY,
    producto_id INT NOT NULL,
    ingrediente_id INT NOT NULL,
    cantidad DOUBLE NOT NULL,
    FOREIGN KEY (producto_id) REFERENCES productos(id_producto) ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (ingrediente_id) REFERENCES ingredientes(id_ingrediente) ON UPDATE CASCADE ON DELETE CASCADE
);

/* 9. mesas */
CREATE TABLE mesas (
    id_mesa INT AUTO_INCREMENT PRIMARY KEY,
    numero_mesa INT NOT NULL UNIQUE,
    capacidad INT NOT NULL,
    estado ENUM('disponible', 'ocupada', 'reservada') NOT NULL DEFAULT 'disponible'
);

/* 10. estados_pedido */
CREATE TABLE estados_pedido (
    id_estado INT AUTO_INCREMENT PRIMARY KEY,
    nombre_estado VARCHAR(50) NOT NULL,
    descripcion VARCHAR(150) NOT NULL
);

/* 11. pedidos (cliente_id permite NULL para ventas de mostrador según RN-14 y RF-07) */
CREATE TABLE pedidos (
    id_pedido INT AUTO_INCREMENT PRIMARY KEY,
    cliente_id INT NULL,
    empleado_id INT NOT NULL,
    mesa_id INT NOT NULL,
    fecha_pedido TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    estado_id INT NOT NULL,
    subtotal DOUBLE NOT NULL,
    descuento DOUBLE NOT NULL,
    total DOUBLE NOT NULL,
    FOREIGN KEY (cliente_id) REFERENCES clientes(id_cliente) ON UPDATE CASCADE ON DELETE SET NULL,
    FOREIGN KEY (empleado_id) REFERENCES empleados(id_empleado) ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (mesa_id) REFERENCES mesas(id_mesa) ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (estado_id) REFERENCES estados_pedido(id_estado) ON UPDATE CASCADE ON DELETE CASCADE
);

/* 12. detalle_pedido */
CREATE TABLE detalle_pedido (
    id_detalle INT AUTO_INCREMENT PRIMARY KEY,
    pedido_id INT NOT NULL,
    producto_id INT NOT NULL,
    cantidad INT NOT NULL,
    precio_unitario DOUBLE NOT NULL,
    subtotal DOUBLE NOT NULL,
    FOREIGN KEY (pedido_id) REFERENCES pedidos(id_pedido) ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (producto_id) REFERENCES productos(id_producto) ON UPDATE CASCADE ON DELETE CASCADE
);

/* 13. pagos */
CREATE TABLE pagos (
    id_pago INT AUTO_INCREMENT PRIMARY KEY,
    pedido_id INT NOT NULL UNIQUE,
    metodo_pago VARCHAR(45) NOT NULL,
    monto DOUBLE NOT NULL,
    fecha_pago TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    estado VARCHAR(20) NOT NULL DEFAULT 'pagado',
    FOREIGN KEY (pedido_id) REFERENCES pedidos(id_pedido) ON UPDATE CASCADE ON DELETE CASCADE
);

/* 14. reservaciones (incluye hora de entrada y hora_fin de salida dentro del horario 09:00 - 22:00) */
CREATE TABLE reservaciones (
    id_reservacion INT AUTO_INCREMENT PRIMARY KEY,
    cliente_id INT NOT NULL,
    mesa_id INT NOT NULL,
    fecha DATE NOT NULL,
    hora TIME NOT NULL,
    hora_fin TIME NOT NULL,
    personas INT NOT NULL,
    estado VARCHAR(20) NOT NULL DEFAULT 'confirmada',
    FOREIGN KEY (cliente_id) REFERENCES clientes(id_cliente) ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (mesa_id) REFERENCES mesas(id_mesa) ON UPDATE CASCADE ON DELETE CASCADE
);

/* 15. promociones */
CREATE TABLE promociones (
    id_promocion INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    descripcion VARCHAR(200) NOT NULL,
    tipo_descuento VARCHAR(30) NOT NULL,
    valor DOUBLE NOT NULL,
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE NOT NULL,
    estado VARCHAR(20) NOT NULL DEFAULT 'activa'
);

/* 16. producto_promocion */
CREATE TABLE producto_promocion (
    id_producto_promocion INT AUTO_INCREMENT PRIMARY KEY,
    producto_id INT NOT NULL,
    promocion_id INT NOT NULL,
    FOREIGN KEY (producto_id) REFERENCES productos(id_producto) ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (promocion_id) REFERENCES promociones(id_promocion) ON UPDATE CASCADE ON DELETE CASCADE
);

/* 17. resenas */
CREATE TABLE resenas (
    id_resena INT AUTO_INCREMENT PRIMARY KEY,
    cliente_id INT NOT NULL,
    producto_id INT NOT NULL,
    calificacion INT NOT NULL,
    comentario VARCHAR(255) NOT NULL,
    fecha TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cliente_id) REFERENCES clientes(id_cliente) ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (producto_id) REFERENCES productos(id_producto) ON UPDATE CASCADE ON DELETE CASCADE
);

/* 18. movimientos_inventario */
CREATE TABLE movimientos_inventario (
    id_movimiento INT AUTO_INCREMENT PRIMARY KEY,
    ingrediente_id INT NOT NULL,
    tipo_movimiento ENUM('entrada', 'salida') NOT NULL,
    cantidad DOUBLE NOT NULL,
    motivo VARCHAR(200) NOT NULL,
    fecha TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    usuario_id INT NOT NULL,
    FOREIGN KEY (ingrediente_id) REFERENCES ingredientes(id_ingrediente) ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id_usuario) ON UPDATE CASCADE ON DELETE CASCADE
);
