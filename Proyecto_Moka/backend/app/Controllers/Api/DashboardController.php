<?php

namespace App\Controllers\Api;

use App\Models\ReporteModel;

class DashboardController extends ApiBaseController
{
    /**
     * Devuelve las estadísticas generales y alertas de stock desde MySQL (Sección 7.2).
     */
    public function index()
    {
        $reporteModel = new ReporteModel();
        $resumen = $reporteModel->obtenerResumenDashboard();

        return $this->respondSuccess(
            'Indicadores del Dashboard obtenidos correctamente desde MySQL.',
            $resumen
        );
    }
}
