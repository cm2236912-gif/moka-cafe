<?php

namespace App\Models;

use CodeIgniter\Model;

class ProductoModel extends Model
{
    protected $table            = 'productos';
    protected $primaryKey       = 'id_producto';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'categoria_id',
        'nombre',
        'descripcion',
        'precio',
        'imagen',
        'estado',
    ];

    /**
     * Verifica la regla RN-09: nombre único dentro de su misma categoría.
     */
    public function existeNombreEnCategoria(string $nombre, int $categoriaId, ?int $excluirId = null): bool
    {
        $builder = $this->where('categoria_id', $categoriaId)
            ->where('LOWER(nombre)', mb_strtolower(trim($nombre)));

        if ($excluirId !== null) {
            $builder->where('id_producto !=', $excluirId);
        }

        return $builder->countAllResults() > 0;
    }

    /**
     * Lista productos con el nombre de su categoría, calificación promedio y receta de insumos.
     */
    public function listarProductosCompletos(?int $categoriaId = null, string $busqueda = '', bool $soloActivos = false): array
    {
        $builder = $this->db->table('productos p')
            ->select('p.*, c.nombre AS categoria_nombre, COALESCE(ROUND(AVG(r.calificacion), 1), 0) AS promedio_calificacion, COUNT(DISTINCT r.id_resena) AS total_resenas')
            ->join('categorias c', 'c.id_categoria = p.categoria_id', 'inner')
            ->join('resenas r', 'r.producto_id = p.id_producto', 'left')
            ->groupBy('p.id_producto')
            ->orderBy('p.id_producto', 'ASC');

        if ($soloActivos) {
            $builder->where('p.estado', 'activo')
                    ->where('c.estado', 'activo');
        }

        if ($categoriaId !== null && $categoriaId > 0) {
            $builder->where('p.categoria_id', $categoriaId);
        }

        if ($busqueda !== '') {
            $builder->groupStart()
                ->like('p.nombre', $busqueda)
                ->orLike('p.descripcion', $busqueda)
                ->orLike('c.nombre', $busqueda)
                ->groupEnd();
        }

        $productos = $builder->get()->getResultArray();
        $hoy = date('Y-m-d');

        // Consultar promociones activas y vigentes para calcular el mejor descuento
        $promos = $this->db->table('producto_promocion pp')
            ->select('pp.producto_id, pr.id_promocion, pr.nombre AS nombre_promocion, pr.tipo_descuento, pr.valor')
            ->join('promociones pr', 'pr.id_promocion = pp.promocion_id', 'inner')
            ->where('pr.estado', 'activa')
            ->where('pr.fecha_inicio <=', $hoy)
            ->where('pr.fecha_fin >=', $hoy)
            ->get()
            ->getResultArray();

        $promosPorProducto = [];
        foreach ($promos as $pr) {
            $promosPorProducto[(int) $pr['producto_id']][] = $pr;
        }

        // Consultar recetas (producto_ingrediente)
        $recetas = $this->db->table('producto_ingrediente pi')
            ->select('pi.*, i.nombre AS ingrediente_nombre, i.unidad_medida')
            ->join('ingredientes i', 'i.id_ingrediente = pi.ingrediente_id', 'inner')
            ->get()
            ->getResultArray();

        $recetasPorProducto = [];
        foreach ($recetas as $rec) {
            $recetasPorProducto[(int) $rec['producto_id']][] = $rec;
        }

        foreach ($productos as &$prod) {
            $idProd = (int) $prod['id_producto'];
            $precioBase = (float) $prod['precio'];
            $prod['precio'] = round($precioBase, 2);

            // RN-25: Si califica para varias promociones vigentes, se aplica la de mayor beneficio
            $mejorDescuento = 0.0;
            $promoAplicada = null;

            if (! empty($promosPorProducto[$idProd])) {
                foreach ($promosPorProducto[$idProd] as $cand) {
                    $valor = (float) $cand['valor'];
                    $desc = ($cand['tipo_descuento'] === 'porcentaje')
                        ? round($precioBase * ($valor / 100), 2)
                        : round($valor, 2);

                    if ($desc > $mejorDescuento && $desc < $precioBase) {
                        $mejorDescuento = $desc;
                        $promoAplicada = $cand;
                    }
                }
            }

            $prod['descuento_unitario'] = $mejorDescuento;
            $prod['precio_promocion']   = round($precioBase - $mejorDescuento, 2);
            $prod['promocion_activa']   = $promoAplicada;
            $prod['receta']             = $recetasPorProducto[$idProd] ?? [];
        }

        return $productos;
    }
}
