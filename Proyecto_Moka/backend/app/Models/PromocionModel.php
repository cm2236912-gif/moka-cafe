<?php

namespace App\Models;

use CodeIgniter\Model;

class PromocionModel extends Model
{
    protected $table            = 'promociones';
    protected $primaryKey       = 'id_promocion';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'nombre',
        'descripcion',
        'tipo_descuento',
        'valor',
        'fecha_inicio',
        'fecha_fin',
        'estado',
    ];

    public function listarConProductos(): array
    {
        $promociones = $this->orderBy('fecha_fin', 'DESC')->findAll();
        $hoy = date('Y-m-d');

        $relaciones = $this->db->table('producto_promocion pp')
            ->select('pp.*, p.nombre AS producto_nombre, p.precio')
            ->join('productos p', 'p.id_producto = pp.producto_id', 'inner')
            ->get()
            ->getResultArray();

        $porPromo = [];
        foreach ($relaciones as $rel) {
            $porPromo[(int) $rel['promocion_id']][] = $rel;
        }

        foreach ($promociones as &$pr) {
            $idPr = (int) $pr['id_promocion'];
            $pr['valor'] = (float) $pr['valor'];
            $pr['vigente'] = ($pr['estado'] === 'activa' && $pr['fecha_inicio'] <= $hoy && $pr['fecha_fin'] >= $hoy);
            $pr['productos'] = $porPromo[$idPr] ?? [];
            $pr['productos_ids'] = array_map(static fn($r) => (int) $r['producto_id'], $pr['productos']);
        }

        return $promociones;
    }

    public function guardarConProductos(array $datosPromo, array $productosIds, ?int $idPromocion = null): int
    {
        $this->db->transStart();

        if ($idPromocion !== null && $idPromocion > 0) {
            $this->update($idPromocion, $datosPromo);
            $this->db->table('producto_promocion')->where('promocion_id', $idPromocion)->delete();
        } else {
            $this->insert($datosPromo);
            $idPromocion = (int) $this->getInsertID();
        }

        foreach ($productosIds as $prodId) {
            $pid = (int) $prodId;
            if ($pid > 0) {
                $this->db->table('producto_promocion')->insert([
                    'producto_id'  => $pid,
                    'promocion_id' => $idPromocion,
                ]);
            }
        }

        $this->db->transComplete();

        return $this->db->transStatus() ? $idPromocion : 0;
    }
}
