<?php

namespace App\Controllers\Api;

use App\Models\CategoriaModel;
use App\Models\ClienteModel;
use App\Models\DetallePedidoModel;
use App\Models\EmpleadoModel;
use App\Models\EstadoPedidoModel;
use App\Models\IngredienteModel;
use App\Models\MesaModel;
use App\Models\MovimientoInventarioModel;
use App\Models\PagoModel;
use App\Models\PedidoModel;
use App\Models\ProductoIngredienteModel;
use App\Models\ProductoModel;
use App\Models\ProductoPromocionModel;
use App\Models\PromocionModel;
use App\Models\ResenaModel;
use App\Models\ReservacionModel;
use App\Models\RolModel;
use App\Models\UsuarioModel;
use Config\Database;

class StatusController extends ApiBaseController
{
    /**
     * Endpoint de diagnóstico para comprobar la arquitectura MVC en CodeIgniter 4,
     * los 18 Modelos conectados a MySQL (moka_cafe_db) y la respuesta JSON hacia Vue.js 3.
     */
    public function index()
    {
        try {
            $db = Database::connect();
            $tablas = $db->listTables();

            $modelos = [
                ['modelo' => 'RolModel',                  'tabla' => 'roles',                  'registros' => (new RolModel())->countAllResults()],
                ['modelo' => 'UsuarioModel',              'tabla' => 'usuarios',               'registros' => (new UsuarioModel())->countAllResults()],
                ['modelo' => 'ClienteModel',              'tabla' => 'clientes',               'registros' => (new ClienteModel())->countAllResults()],
                ['modelo' => 'EmpleadoModel',             'tabla' => 'empleados',              'registros' => (new EmpleadoModel())->countAllResults()],
                ['modelo' => 'CategoriaModel',            'tabla' => 'categorias',             'registros' => (new CategoriaModel())->countAllResults()],
                ['modelo' => 'ProductoModel',             'tabla' => 'productos',              'registros' => (new ProductoModel())->countAllResults()],
                ['modelo' => 'IngredienteModel',          'tabla' => 'ingredientes',           'registros' => (new IngredienteModel())->countAllResults()],
                ['modelo' => 'ProductoIngredienteModel',  'tabla' => 'producto_ingrediente',   'registros' => (new ProductoIngredienteModel())->countAllResults()],
                ['modelo' => 'MesaModel',                 'tabla' => 'mesas',                  'registros' => (new MesaModel())->countAllResults()],
                ['modelo' => 'EstadoPedidoModel',         'tabla' => 'estados_pedido',         'registros' => (new EstadoPedidoModel())->countAllResults()],
                ['modelo' => 'PedidoModel',               'tabla' => 'pedidos',                'registros' => (new PedidoModel())->countAllResults()],
                ['modelo' => 'DetallePedidoModel',        'tabla' => 'detalle_pedido',         'registros' => (new DetallePedidoModel())->countAllResults()],
                ['modelo' => 'PagoModel',                 'tabla' => 'pagos',                  'registros' => (new PagoModel())->countAllResults()],
                ['modelo' => 'ReservacionModel',          'tabla' => 'reservaciones',          'registros' => (new ReservacionModel())->countAllResults()],
                ['modelo' => 'PromocionModel',            'tabla' => 'promociones',            'registros' => (new PromocionModel())->countAllResults()],
                ['modelo' => 'ProductoPromocionModel',    'tabla' => 'producto_promocion',     'registros' => (new ProductoPromocionModel())->countAllResults()],
                ['modelo' => 'ResenaModel',               'tabla' => 'resenas',                'registros' => (new ResenaModel())->countAllResults()],
                ['modelo' => 'MovimientoInventarioModel', 'tabla' => 'movimientos_inventario', 'registros' => (new MovimientoInventarioModel())->countAllResults()],
            ];

            return $this->respondSuccess(
                'Arquitectura MVC verificada: 18 Modelos de CodeIgniter 4 conectados con moka_cafe_db y Vue.js 3',
                [
                    'framework_backend' => 'CodeIgniter ' . \CodeIgniter\CodeIgniter::CI_VERSION,
                    'php_version'       => PHP_VERSION,
                    'database'          => $db->getDatabase(),
                    'total_tablas'      => count($tablas),
                    'total_modelos'     => count($modelos),
                    'tablas'            => $tablas,
                    'modelos_mvc'       => $modelos,
                    'resumen_semilla'   => [
                        'roles_registrados'    => $modelos[0]['registros'],
                        'usuarios_registrados' => $modelos[1]['registros'],
                        'productos_activos'    => $modelos[5]['registros'],
                    ],
                    'timestamp'         => date('Y-m-d H:i:s'),
                ]
            );
        } catch (\Throwable $e) {
            return $this->respondError(
                'Error al verificar los modelos MVC con la base de datos moka_cafe_db',
                ['database' => $e->getMessage()],
                500
            );
        }
    }
}
