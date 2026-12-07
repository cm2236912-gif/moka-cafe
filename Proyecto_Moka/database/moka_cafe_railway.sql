-- ============================================================================
-- MOKA CAFÉ — SCRIPT COMPLETO PARA IMPORTACIÓN EN RAILWAY MYSQL
-- Contiene las 18 tablas relacionales + datos iniciales (sin CREATE/USE DATABASE)
-- Compatible directamente con la base de datos por defecto "railway" de Railway.
-- ============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS movimientos_inventario;
DROP TABLE IF EXISTS resenas;
DROP TABLE IF EXISTS producto_promocion;
DROP TABLE IF EXISTS promociones;
DROP TABLE IF EXISTS reservaciones;
DROP TABLE IF EXISTS pagos;
DROP TABLE IF EXISTS detalle_pedido;
DROP TABLE IF EXISTS pedidos;
DROP TABLE IF EXISTS estados_pedido;
DROP TABLE IF EXISTS mesas;
DROP TABLE IF EXISTS producto_ingrediente;
DROP TABLE IF EXISTS ingredientes;
DROP TABLE IF EXISTS productos;
DROP TABLE IF EXISTS categorias;
DROP TABLE IF EXISTS empleados;
DROP TABLE IF EXISTS clientes;
DROP TABLE IF EXISTS usuarios;
DROP TABLE IF EXISTS roles;

/* 1. Roles */
CREATE TABLE roles (
    id_rol INT AUTO_INCREMENT PRIMARY KEY,
    nombre_rol VARCHAR(50) NOT NULL,
    descripcion VARCHAR(200) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/* 3. Clientes */
CREATE TABLE clientes (
    id_cliente INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    telefono VARCHAR(15) NOT NULL,
    correo VARCHAR(100) NOT NULL UNIQUE,
    estado VARCHAR(20) NOT NULL DEFAULT 'activo',
    fecha_registro TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/* 4. Empleados */
CREATE TABLE empleados (
    id_empleado INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL UNIQUE,
    puesto VARCHAR(50) NOT NULL,
    telefono VARCHAR(15) NOT NULL,
    fecha_ingreso DATE NOT NULL,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id_usuario) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/* 5. Categorias */
CREATE TABLE categorias (
    id_categoria INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL UNIQUE,
    descripcion VARCHAR(200) NOT NULL,
    estado VARCHAR(20) NOT NULL DEFAULT 'activo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/* 7. Ingredientes */
CREATE TABLE ingredientes (
    id_ingrediente INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL UNIQUE,
    unidad_medida VARCHAR(20) NOT NULL,
    stock_actual DOUBLE NOT NULL,
    stock_minimo DOUBLE NOT NULL,
    estado VARCHAR(20) NOT NULL DEFAULT 'activo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/* 8. producto_ingrediente */
CREATE TABLE producto_ingrediente (
    id_producto_ingrediente INT AUTO_INCREMENT PRIMARY KEY,
    producto_id INT NOT NULL,
    ingrediente_id INT NOT NULL,
    cantidad DOUBLE NOT NULL,
    FOREIGN KEY (producto_id) REFERENCES productos(id_producto) ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (ingrediente_id) REFERENCES ingredientes(id_ingrediente) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/* 9. mesas */
CREATE TABLE mesas (
    id_mesa INT AUTO_INCREMENT PRIMARY KEY,
    numero_mesa INT NOT NULL UNIQUE,
    capacidad INT NOT NULL,
    estado ENUM('disponible', 'ocupada', 'reservada') NOT NULL DEFAULT 'disponible'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/* 10. estados_pedido */
CREATE TABLE estados_pedido (
    id_estado INT AUTO_INCREMENT PRIMARY KEY,
    nombre_estado VARCHAR(50) NOT NULL,
    descripcion VARCHAR(150) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/* 11. pedidos */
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/* 13. pagos */
CREATE TABLE pagos (
    id_pago INT AUTO_INCREMENT PRIMARY KEY,
    pedido_id INT NOT NULL UNIQUE,
    metodo_pago VARCHAR(45) NOT NULL,
    monto DOUBLE NOT NULL,
    fecha_pago TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    estado VARCHAR(20) NOT NULL DEFAULT 'pagado',
    FOREIGN KEY (pedido_id) REFERENCES pedidos(id_pedido) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/* 16. producto_promocion */
CREATE TABLE producto_promocion (
    id_producto_promocion INT AUTO_INCREMENT PRIMARY KEY,
    producto_id INT NOT NULL,
    promocion_id INT NOT NULL,
    FOREIGN KEY (producto_id) REFERENCES productos(id_producto) ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (promocion_id) REFERENCES promociones(id_promocion) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ============================================================================
-- DATOS INICIALES (SEED) — Contraseña para todas las cuentas demo: Moka2026
-- ============================================================================

INSERT INTO roles (id_rol, nombre_rol, descripcion) VALUES
(1, 'Administrador', 'Administra usuarios, productos, categorías, promociones, inventario, reportes y configuración general.'),
(2, 'Mesero', 'Registra pedidos, atiende clientes, controla mesas y reservaciones, y cobra las cuentas.'),
(3, 'Cocina', 'Consulta los pedidos pendientes y cambia su estado de preparación.'),
(4, 'Encargado de inventario', 'Registra entradas y salidas de ingredientes y revisa alertas de stock bajo.'),
(5, 'Cliente', 'Consulta el menú, realiza reservaciones y escribe reseñas de los productos.');

INSERT INTO usuarios (id_usuario, rol_id, nombre, correo, contrasena, estado) VALUES
(1, 1, 'Cynthia Márquez Hernández', 'admin@mokacafe.com', '$2y$10$lNDksp.mnWSQJxLMVjxZM.PB5pcI0wprweQBPjaUiECpCImA.mXjK', 'activo'),
(2, 2, 'Carlos Mendoza', 'mesero@mokacafe.com', '$2y$10$lNDksp.mnWSQJxLMVjxZM.PB5pcI0wprweQBPjaUiECpCImA.mXjK', 'activo'),
(3, 3, 'Elena Ríos', 'cocina@mokacafe.com', '$2y$10$lNDksp.mnWSQJxLMVjxZM.PB5pcI0wprweQBPjaUiECpCImA.mXjK', 'activo'),
(4, 4, 'Roberto Silva', 'inventario@mokacafe.com', '$2y$10$lNDksp.mnWSQJxLMVjxZM.PB5pcI0wprweQBPjaUiECpCImA.mXjK', 'activo'),
(5, 5, 'Ana Sofía Torres', 'cliente@mokacafe.com', '$2y$10$lNDksp.mnWSQJxLMVjxZM.PB5pcI0wprweQBPjaUiECpCImA.mXjK', 'activo');

INSERT INTO clientes (id_cliente, nombre, telefono, correo, estado) VALUES
(1, 'Cliente de Mostrador', '0000000000', 'mostrador@mokacafe.com', 'activo'),
(2, 'Ana Sofía Torres', '4831234567', 'cliente@mokacafe.com', 'activo'),
(3, 'Luis Fernando Gómez', '4839876543', 'luis.gomez@correo.com', 'activo'),
(4, 'María Fernanda Morales', '4835551234', 'mafer.morales@correo.com', 'activo');

INSERT INTO empleados (id_empleado, usuario_id, puesto, telefono, fecha_ingreso) VALUES
(1, 1, 'Gerente General', '4831002001', '2026-01-15'),
(2, 2, 'Mesero Principal', '4831002002', '2026-02-01'),
(3, 3, 'Barista y Jefe de Barra', '4831002003', '2026-02-10'),
(4, 4, 'Encargado de Almacén', '4831002004', '2026-03-01');

INSERT INTO categorias (id_categoria, nombre, descripcion, estado) VALUES
(1, 'Bebidas Calientes', 'Cafés de especialidad, espressos, cappuccinos y tés artesanales.', 'activo'),
(2, 'Bebidas Frías', 'Frappés, cold brew, cafés helados y smoothies refrescantes.', 'activo'),
(3, 'Repostería y Postres', 'Pasteles artesanales, cheesecakes, galletas y pan dulce recién horneado.', 'activo'),
(4, 'Alimentos y Snacks', 'Baguettes, croissants salados, paninis y desayunos ligeros.', 'activo');

INSERT INTO productos (id_producto, categoria_id, nombre, descripcion, precio, imagen, estado) VALUES
(1, 1, 'Café Americano', 'Doble carga de espresso arábica con agua caliente filtrada (355 ml).', 45.00, 'cafe_americano.svg', 'activo'),
(2, 1, 'Cappuccino Moka', 'Espresso con leche vaporizada, cacao artesanal y espuma cremosa (355 ml).', 62.00, 'cappuccino_moka.svg', 'activo'),
(3, 1, 'Latte Vainilla', 'Espresso suave con leche cremosa y esencia natural de vainilla (400 ml).', 58.00, 'latte_vainilla.svg', 'activo'),
(4, 2, 'Frappé Moka Especial', 'Bebida helada a base de café, chocolate belga, hielo y crema batida.', 72.00, 'frappe_moka.svg', 'activo'),
(5, 2, 'Cold Brew Caramelo', 'Extracción en frío por 18 horas con toque de caramelo salado.', 68.00, 'cold_brew.svg', 'activo'),
(6, 3, 'Cheesecake de Frutos Rojos', 'Rebanada de pay de queso horneado con coulis de zarzamora y fresa.', 78.00, 'cheesecake.svg', 'activo'),
(7, 3, 'Croissant de Mantequilla', 'Hojaldre francés horneado al día con mantequilla pura.', 48.00, 'croissant.svg', 'activo'),
(8, 4, 'Baguette Jamón Serrano', 'Pan rústico con jamón serrano, queso manchego, arúgula y pesto.', 95.00, 'baguette_serrano.svg', 'activo');

INSERT INTO ingredientes (id_ingrediente, nombre, unidad_medida, stock_actual, stock_minimo, estado) VALUES
(1, 'Café en grano Arábica', 'gramos', 4500.00, 1000.00, 'activo'),
(2, 'Leche entera pasteurizada', 'mililitros', 12000.00, 3000.00, 'activo'),
(3, 'Jarabe de Chocolate Moka', 'mililitros', 850.00, 1000.00, 'activo'),
(4, 'Jarabe de Vainilla Natural', 'mililitros', 600.00, 800.00, 'activo'),
(5, 'Crema batida láctea', 'gramos', 2500.00, 600.00, 'activo'),
(6, 'Base Cheesecake horneado', 'porciones', 18.00, 5.00, 'activo'),
(7, 'Pieza Croissant artesanal', 'piezas', 24.00, 8.00, 'activo'),
(8, 'Jamón Serrano gourmet', 'gramos', 1200.00, 400.00, 'activo');

INSERT INTO producto_ingrediente (id_producto_ingrediente, producto_id, ingrediente_id, cantidad) VALUES
(1, 1, 1, 18.00),
(2, 2, 1, 18.00),
(3, 2, 2, 200.00),
(4, 2, 3, 30.00),
(5, 3, 1, 18.00),
(6, 3, 2, 220.00),
(7, 3, 4, 25.00),
(8, 4, 1, 20.00),
(9, 4, 2, 180.00),
(10, 4, 3, 40.00),
(11, 4, 5, 35.00),
(12, 5, 1, 25.00),
(13, 6, 6, 1.00),
(14, 7, 7, 1.00),
(15, 8, 8, 80.00);

INSERT INTO mesas (id_mesa, numero_mesa, capacidad, estado) VALUES
(1, 1, 2, 'disponible'),
(2, 2, 2, 'disponible'),
(3, 3, 4, 'ocupada'),
(4, 4, 4, 'disponible'),
(5, 5, 4, 'reservada'),
(6, 6, 6, 'disponible'),
(7, 7, 6, 'disponible'),
(8, 8, 8, 'disponible');

INSERT INTO estados_pedido (id_estado, nombre_estado, descripcion) VALUES
(1, 'Pendiente', 'Pedido registrado por el mesero, en espera de preparación en barra o cocina.'),
(2, 'En preparación', 'Barra o cocina está elaborando los productos; insumos descontados.'),
(3, 'Listo', 'Productos terminados y listos para ser llevados a la mesa.'),
(4, 'Entregado', 'Pedido servido al cliente en su mesa o mostrador.'),
(5, 'Cancelado', 'Pedido anulado antes de ser entregado o cobrado.');

INSERT INTO pedidos (id_pedido, cliente_id, empleado_id, mesa_id, fecha_pedido, estado_id, subtotal, descuento, total) VALUES
(1, 2, 2, 1, '2026-11-29 10:30:00', 4, 185.00, 15.00, 170.00),
(2, 3, 2, 2, '2026-11-29 16:15:00', 4, 197.00, 0.00, 197.00),
(3, 4, 2, 4, '2026-11-30 08:45:00', 4, 143.00, 0.00, 143.00),
(4, 2, 2, 3, '2026-11-30 09:40:00', 2, 134.00, 0.00, 134.00);

INSERT INTO detalle_pedido (id_detalle, pedido_id, producto_id, cantidad, precio_unitario, subtotal) VALUES
(1, 1, 1, 1, 45.00, 45.00),
(2, 1, 2, 1, 62.00, 62.00),
(3, 1, 6, 1, 78.00, 78.00),
(4, 2, 4, 1, 72.00, 72.00),
(5, 2, 3, 1, 58.00, 58.00),
(6, 2, 5, 1, 67.00, 67.00),
(7, 3, 7, 1, 48.00, 48.00),
(8, 3, 8, 1, 95.00, 95.00),
(9, 4, 2, 1, 62.00, 62.00),
(10, 4, 4, 1, 72.00, 72.00);

INSERT INTO pagos (id_pago, pedido_id, metodo_pago, monto, fecha_pago, estado) VALUES
(1, 1, 'efectivo', 170.00, '2026-11-29 11:15:00', 'pagado'),
(2, 2, 'tarjeta', 197.00, '2026-11-29 17:05:00', 'pagado'),
(3, 3, 'transferencia', 143.00, '2026-11-30 09:25:00', 'pagado');

INSERT INTO reservaciones (id_reservacion, cliente_id, mesa_id, fecha, hora, hora_fin, personas, estado) VALUES
(1, 2, 5, '2026-12-01', '18:00:00', '20:00:00', 4, 'confirmada'),
(2, 3, 6, '2026-12-02', '10:00:00', '12:00:00', 5, 'confirmada');

INSERT INTO promociones (id_promocion, nombre, descripcion, tipo_descuento, valor, fecha_inicio, fecha_fin, estado) VALUES
(1, 'Tardes de Moka 15%', '15% de descuento en bebidas con chocolate Moka seleccionadas.', 'porcentaje', 15.00, '2026-11-01', '2026-12-31', 'activa'),
(2, 'Desayuno Dulce -$10', 'Descuento directo de $10 MXN en repostería seleccionada.', 'monto_fijo', 10.00, '2026-11-15', '2026-12-20', 'activa');

INSERT INTO producto_promocion (id_producto_promocion, producto_id, promocion_id) VALUES
(1, 2, 1),
(2, 4, 1),
(3, 6, 2),
(4, 7, 2);

INSERT INTO resenas (id_resena, cliente_id, producto_id, calificacion, comentario, fecha) VALUES
(1, 2, 2, 5, 'El mejor cappuccino moka de la ciudad, espuma perfecta y cacao delicioso.', '2026-11-29 12:00:00'),
(2, 3, 4, 5, 'Muy refrescante y con excelente sabor a café recién molido.', '2026-11-29 18:10:00'),
(3, 4, 8, 4, 'Pan crujiente y jamón serrano de gran calidad.', '2026-11-30 09:30:00');

INSERT INTO movimientos_inventario (id_movimiento, ingrediente_id, tipo_movimiento, cantidad, motivo, fecha, usuario_id) VALUES
(1, 1, 'entrada', 5000.00, 'Compra semanal de café en grano tostado medio.', '2026-11-25 09:00:00', 4),
(2, 2, 'entrada', 15000.00, 'Recepción de proveedor lácteo.', '2026-11-25 09:15:00', 4),
(3, 3, 'salida', 150.00, 'Consumo en preparación de bebidas de barra.', '2026-11-29 19:00:00', 3),
(4, 1, 'salida', 38.00, 'Descuento automático por preparación de Pedido #4.', '2026-11-30 09:42:00', 3);

SET FOREIGN_KEY_CHECKS = 1;
