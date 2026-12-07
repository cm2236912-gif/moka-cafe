<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 *
 * SISTEMA DE RUTAS MVC - MOKA CAFÉ (CODEIGNITER 4)
 * Unidades 2, 3 y 4: Comunicación AJAX/JSON y Control de Acceso por Rol (RN-04)
 */
$routes->get('/', 'Home::index');

$routes->group('api', ['namespace' => 'App\Controllers\Api'], static function ($routes) {
    // Permitir solicitudes preflight CORS (OPTIONS) en cualquier endpoint /api/*
    $routes->options('(:any)', static function () {
        return service('response')->setStatusCode(204)->setBody('');
    });

    // Diagnóstico de arquitectura MVC y estado de los 18 Modelos
    $routes->get('status', 'StatusController::index');

    // RF-01 y RF-02: Autenticación y sesiones
    $routes->post('auth/login', 'AuthController::login');
    $routes->post('auth/registro', 'AuthController::registroCliente');
    $routes->post('auth/logout', 'AuthController::logout');
    $routes->get('auth/sesion', 'AuthController::sesion');

    // RF-05: Menú público/interactivo por categoría
    $routes->get('menu', 'MenuController::listar');

    // Dashboard general (todos los roles autenticados)
    $routes->get('dashboard', 'DashboardController::index', ['filter' => 'auth']);

    // RF-01: Administración de usuarios y empleados (Solo Administrador - RN-04)
    $routes->get('usuarios', 'UsuarioController::listar', ['filter' => 'auth:Administrador']);
    $routes->get('usuarios/roles', 'UsuarioController::roles', ['filter' => 'auth:Administrador']);
    $routes->post('usuarios', 'UsuarioController::guardar', ['filter' => 'auth:Administrador']);
    $routes->put('usuarios/(:num)', 'UsuarioController::actualizar/$1', ['filter' => 'auth:Administrador']);
    $routes->post('usuarios/(:num)/estado', 'UsuarioController::cambiarEstado/$1', ['filter' => 'auth:Administrador']);

    // RF-06: Gestión de clientes e historial (Administrador y Mesero - RN-04)
    $routes->get('clientes', 'ClienteController::listar', ['filter' => 'auth:Administrador,Mesero']);
    $routes->get('clientes/(:num)/historial', 'ClienteController::historial/$1', ['filter' => 'auth:Administrador,Mesero']);
    $routes->post('clientes', 'ClienteController::guardar', ['filter' => 'auth:Administrador,Mesero']);
    $routes->put('clientes/(:num)', 'ClienteController::actualizar/$1', ['filter' => 'auth:Administrador,Mesero']);
    $routes->post('clientes/(:num)/estado', 'ClienteController::cambiarEstado/$1', ['filter' => 'auth:Administrador,Mesero']);

    // Categorías (Consulta: autenticados; Escritura: Administrador - RN-04)
    $routes->get('categorias', 'CategoriaController::listar');
    $routes->post('categorias', 'CategoriaController::guardar', ['filter' => 'auth:Administrador']);
    $routes->put('categorias/(:num)', 'CategoriaController::actualizar/$1', ['filter' => 'auth:Administrador']);
    $routes->post('categorias/(:num)/estado', 'CategoriaController::cambiarEstado/$1', ['filter' => 'auth:Administrador']);

    // RF-03 y RF-04: Productos y recetas (Consulta: autenticados; Escritura: Administrador - RN-04)
    $routes->get('productos', 'ProductoController::listar');
    $routes->get('productos/ingredientes', 'ProductoController::ingredientes');
    $routes->post('productos', 'ProductoController::guardar', ['filter' => 'auth:Administrador']);
    $routes->post('productos/(:num)', 'ProductoController::actualizar/$1', ['filter' => 'auth:Administrador']);
    $routes->put('productos/(:num)', 'ProductoController::actualizar/$1', ['filter' => 'auth:Administrador']);
    $routes->post('productos/(:num)/estado', 'ProductoController::cambiarEstado/$1', ['filter' => 'auth:Administrador']);

    // RF-07 y RF-08: Pedidos y cambio de estado (Administrador, Mesero y Cocina - RN-04)
    $routes->get('pedidos', 'PedidoController::listar', ['filter' => 'auth:Administrador,Mesero,Cocina']);
    $routes->get('pedidos/pendientes', 'PedidoController::pendientes', ['filter' => 'auth:Administrador,Mesero,Cocina']);
    $routes->get('pedidos/estados', 'PedidoController::estados', ['filter' => 'auth:Administrador,Mesero,Cocina']);
    $routes->post('pedidos', 'PedidoController::guardar', ['filter' => 'auth:Administrador,Mesero']);
    $routes->post('pedidos/(:num)/estado', 'PedidoController::cambiarEstado/$1', ['filter' => 'auth:Administrador,Mesero,Cocina']);

    // RF-09: Pagos (Administrador y Mesero - RN-04)
    $routes->get('pagos', 'PagoController::listar', ['filter' => 'auth:Administrador,Mesero']);
    $routes->post('pagos', 'PagoController::guardar', ['filter' => 'auth:Administrador,Mesero']);
    $routes->get('pagos/(:num)/comprobante-pdf', 'PagoController::comprobantePdf/$1', ['filter' => 'auth:Administrador,Mesero']);

    // RF-10: Control de mesas (Administrador, Mesero y Cliente para consulta)
    $routes->get('mesas', 'MesaController::listar', ['filter' => 'auth']);
    $routes->post('mesas', 'MesaController::guardar', ['filter' => 'auth:Administrador']);
    $routes->put('mesas/(:num)', 'MesaController::actualizar/$1', ['filter' => 'auth:Administrador']);
    $routes->post('mesas/(:num)/estado', 'MesaController::cambiarEstado/$1', ['filter' => 'auth:Administrador,Mesero']);

    // RF-11: Reservaciones (Administrador, Mesero y Cliente - RN-04)
    $routes->get('reservaciones', 'ReservacionController::listar', ['filter' => 'auth:Administrador,Mesero,Cliente']);
    $routes->get('reservaciones/disponibilidad', 'ReservacionController::disponibilidad', ['filter' => 'auth:Administrador,Mesero,Cliente']);
    $routes->post('reservaciones', 'ReservacionController::guardar', ['filter' => 'auth:Administrador,Mesero,Cliente']);
    $routes->post('reservaciones/(:num)/estado', 'ReservacionController::cambiarEstado/$1', ['filter' => 'auth:Administrador,Mesero,Cliente']);

    // RF-12: Inventario y movimientos (Administrador y Encargado de inventario - RN-04)
    $routes->get('inventario/ingredientes', 'InventarioController::listarIngredientes', ['filter' => 'auth:Administrador,Encargado de inventario']);
    $routes->get('inventario/alertas', 'InventarioController::alertas', ['filter' => 'auth:Administrador,Encargado de inventario']);
    $routes->get('inventario/movimientos', 'InventarioController::listarMovimientos', ['filter' => 'auth:Administrador,Encargado de inventario']);
    $routes->post('inventario/ingredientes', 'InventarioController::guardarIngrediente', ['filter' => 'auth:Administrador,Encargado de inventario']);
    $routes->put('inventario/ingredientes/(:num)', 'InventarioController::actualizarIngrediente/$1', ['filter' => 'auth:Administrador,Encargado de inventario']);
    $routes->post('inventario/movimiento', 'InventarioController::registrarMovimiento', ['filter' => 'auth:Administrador,Encargado de inventario']);

    // RF-13: Promociones (Administrador - RN-04)
    $routes->get('promociones', 'PromocionController::listar', ['filter' => 'auth']);
    $routes->post('promociones', 'PromocionController::guardar', ['filter' => 'auth:Administrador']);
    $routes->put('promociones/(:num)', 'PromocionController::actualizar/$1', ['filter' => 'auth:Administrador']);
    $routes->post('promociones/(:num)/estado', 'PromocionController::cambiarEstado/$1', ['filter' => 'auth:Administrador']);

    // RF-14: Reseñas (Consulta pública/autenticada; Registro: Cliente y Administrador - RN-04)
    $routes->get('resenas', 'ResenaController::listar');
    $routes->post('resenas', 'ResenaController::guardar', ['filter' => 'auth:Cliente,Administrador']);

    // RF-15: Reportes de ventas y top productos (Solo Administrador - RN-04)
    $routes->get('reportes/ventas', 'ReporteController::ventas', ['filter' => 'auth:Administrador']);
    $routes->get('reportes/top-productos', 'ReporteController::topProductos', ['filter' => 'auth:Administrador']);
    $routes->get('reportes/exportar-pdf', 'ReporteController::exportarPdf', ['filter' => 'auth:Administrador']);
    $routes->get('reportes/exportar-excel', 'ReporteController::exportarExcel', ['filter' => 'auth:Administrador']);
});
