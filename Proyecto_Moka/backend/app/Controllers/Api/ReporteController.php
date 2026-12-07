<?php

namespace App\Controllers\Api;

use App\Models\IngredienteModel;
use App\Models\ReporteModel;

class ReporteController extends ApiBaseController
{
    /**
     * RF-15: Consulta de reportes de ventas por rango de fechas,
     * productos más vendidos e ingredientes por reponer.
     */
    public function ventas()
    {
        $fechaInicio = trim((string) $this->request->getGet('fecha_inicio'));
        $fechaFin    = trim((string) $this->request->getGet('fecha_fin'));

        if ($fechaInicio !== '' && $fechaFin !== '' && $fechaInicio > $fechaFin) {
            return $this->respondError(
                'La fecha inicial no puede ser mayor a la fecha final.',
                ['fecha_inicio' => 'Rango de fechas inválido'],
                422
            );
        }

        $reporteModel = new ReporteModel();
        $ingModel     = new IngredienteModel();

        $ventas = $reporteModel->ventasPorFecha(
            $fechaInicio !== '' ? $fechaInicio : null,
            $fechaFin !== '' ? $fechaFin : null
        );
        $ventasPorDia = $reporteModel->ventasPorDia(
            $fechaInicio !== '' ? $fechaInicio : null,
            $fechaFin !== '' ? $fechaFin : null
        );
        $topProductos = $reporteModel->productosMasVendidos(
            $fechaInicio !== '' ? $fechaInicio : null,
            $fechaFin !== '' ? $fechaFin : null
        );
        $porReponer = $ingModel->listarAlertasStockBajo();

        $ticketPromedio = $ventas['num_pedidos'] > 0
            ? round($ventas['total_ventas'] / $ventas['num_pedidos'], 2)
            : 0.0;

        return $this->respondSuccess(
            'Reporte de ventas generado correctamente.',
            [
                'total_ventas'       => $ventas['total_ventas'],
                'num_pedidos'        => $ventas['num_pedidos'],
                'ticket_promedio'    => $ticketPromedio,
                'detalle'            => $ventas['detalle'],
                'ventas_por_dia'     => $ventasPorDia,
                'top_productos'      => $topProductos,
                'ingredientes_bajos' => $porReponer,
            ]
        );
    }

    /**
     * RF-15: Endpoint específico de productos más vendidos.
     */
    public function topProductos()
    {
        $fechaInicio = trim((string) $this->request->getGet('fecha_inicio'));
        $fechaFin    = trim((string) $this->request->getGet('fecha_fin'));

        $reporteModel = new ReporteModel();
        $top = $reporteModel->productosMasVendidos(
            $fechaInicio !== '' ? $fechaInicio : null,
            $fechaFin !== '' ? $fechaFin : null
        );

        return $this->respondSuccess('Productos más vendidos obtenidos correctamente.', $top);
    }

    /**
     * Exportación del Reporte de Ventas, Top Productos e Ingredientes por Reponer a PDF usando FPDF.
     */
    public function exportarPdf()
    {
        $fechaInicio = trim((string) $this->request->getGet('fecha_inicio'));
        $fechaFin    = trim((string) $this->request->getGet('fecha_fin'));

        $reporteModel = new ReporteModel();
        $ingModel     = new IngredienteModel();

        $ventas = $reporteModel->ventasPorFecha(
            $fechaInicio !== '' ? $fechaInicio : null,
            $fechaFin !== '' ? $fechaFin : null
        );
        $topProductos = $reporteModel->productosMasVendidos(
            $fechaInicio !== '' ? $fechaInicio : null,
            $fechaFin !== '' ? $fechaFin : null
        );
        $porReponer = $ingModel->listarAlertasStockBajo();

        $pdf = new \FPDF('P', 'mm', 'A4');
        $pdf->AddPage();

        // Encabezado Moka Café
        $pdf->SetFillColor(60, 36, 21);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('Arial', 'B', 16);
        $pdf->Cell(190, 12, $this->latin1('MOKA CAFÉ - REPORTE EJECUTIVO DE VENTAS E INVENTARIO'), 0, 1, 'C', true);

        $pdf->SetTextColor(40, 40, 40);
        $pdf->SetFont('Arial', '', 10);
        $rangoTexto = ($fechaInicio !== '' || $fechaFin !== '')
            ? "Periodo filtrado: " . ($fechaInicio ?: 'Inicio') . " al " . ($fechaFin ?: 'Hoy')
            : "Periodo: Historial completo";
        $pdf->Cell(100, 7, $this->latin1($rangoTexto), 0, 0, 'L');
        $pdf->Cell(90, 7, $this->latin1('Fecha de generación: ' . date('Y-m-d H:i:s')), 0, 1, 'R');
        $pdf->Ln(2);

        // Resumen General
        $pdf->SetFillColor(242, 233, 220);
        $pdf->SetFont('Arial', 'B', 11);
        $pdf->Cell(95, 8, $this->latin1('Total de Ventas Cobradas: $' . number_format($ventas['total_ventas'], 2) . ' MXN'), 1, 0, 'L', true);
        $pdf->Cell(95, 8, $this->latin1('Pedidos Pagados en el Periodo: ' . $ventas['num_pedidos']), 1, 1, 'L', true);
        $pdf->Ln(4);

        // Tabla 1: Detalle de Ventas
        $pdf->SetFont('Arial', 'B', 11);
        $pdf->Cell(190, 7, $this->latin1('1. Detalle de Pedidos Pagados'), 0, 1, 'L');

        $pdf->SetFillColor(111, 78, 55);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(16, 7, 'Folio', 1, 0, 'C', true);
        $pdf->Cell(34, 7, 'Fecha', 1, 0, 'C', true);
        $pdf->Cell(52, 7, 'Cliente', 1, 0, 'L', true);
        $pdf->Cell(18, 7, 'Mesa', 1, 0, 'C', true);
        $pdf->Cell(26, 7, $this->latin1('Método'), 1, 0, 'C', true);
        $pdf->Cell(22, 7, 'Desc.', 1, 0, 'R', true);
        $pdf->Cell(22, 7, 'Total MXN', 1, 1, 'R', true);

        $pdf->SetTextColor(30, 30, 30);
        $pdf->SetFont('Arial', '', 8);
        foreach ($ventas['detalle'] as $fila) {
            $pdf->Cell(16, 6, '#' . $fila['id_pedido'], 1, 0, 'C');
            $pdf->Cell(34, 6, substr($fila['fecha_pedido'], 0, 16), 1, 0, 'C');
            $pdf->Cell(52, 6, $this->latin1(mb_strimwidth($fila['cliente_nombre'], 0, 26, '...')), 1, 0, 'L');
            $pdf->Cell(18, 6, 'Mesa #' . $fila['numero_mesa'], 1, 0, 'C');
            $pdf->Cell(26, 6, $this->latin1(ucfirst($fila['metodo_pago'])), 1, 0, 'C');
            $pdf->Cell(22, 6, '-$' . number_format((float) $fila['descuento'], 2), 1, 0, 'R');
            $pdf->Cell(22, 6, '$' . number_format((float) $fila['monto_pagado'], 2), 1, 1, 'R');
        }
        $pdf->Ln(5);

        // Tabla 2: Productos Más Vendidos
        $pdf->SetFont('Arial', 'B', 11);
        $pdf->Cell(190, 7, $this->latin1('2. Productos Más Vendidos'), 0, 1, 'L');

        $pdf->SetFillColor(111, 78, 55);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(75, 7, 'Producto', 1, 0, 'L', true);
        $pdf->Cell(55, 7, $this->latin1('Categoría'), 1, 0, 'L', true);
        $pdf->Cell(30, 7, 'Unidades', 1, 0, 'C', true);
        $pdf->Cell(30, 7, 'Ingresos MXN', 1, 1, 'R', true);

        $pdf->SetTextColor(30, 30, 30);
        $pdf->SetFont('Arial', '', 9);
        foreach ($topProductos as $prod) {
            $pdf->Cell(75, 6, $this->latin1($prod['nombre']), 1, 0, 'L');
            $pdf->Cell(55, 6, $this->latin1($prod['categoria']), 1, 0, 'L');
            $pdf->Cell(30, 6, (string) $prod['total_unidades'], 1, 0, 'C');
            $pdf->Cell(30, 6, '$' . number_format((float) $prod['total_ingresos'], 2), 1, 1, 'R');
        }
        $pdf->Ln(5);

        // Tabla 3: Ingredientes por Reponer
        $pdf->SetFont('Arial', 'B', 11);
        $pdf->Cell(190, 7, $this->latin1('3. Ingredientes con Alerta de Stock Bajo'), 0, 1, 'L');

        $pdf->SetFillColor(192, 57, 43);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(85, 7, 'Ingrediente', 1, 0, 'L', true);
        $pdf->Cell(35, 7, 'Unidad', 1, 0, 'C', true);
        $pdf->Cell(35, 7, 'Stock Actual', 1, 0, 'R', true);
        $pdf->Cell(35, 7, $this->latin1('Stock Mínimo'), 1, 1, 'R', true);

        $pdf->SetTextColor(30, 30, 30);
        $pdf->SetFont('Arial', '', 9);
        foreach ($porReponer as $ing) {
            $pdf->Cell(85, 6, $this->latin1($ing['nombre']), 1, 0, 'L');
            $pdf->Cell(35, 6, $this->latin1($ing['unidad_medida']), 1, 0, 'C');
            $pdf->Cell(35, 6, number_format((float) $ing['stock_actual'], 2), 1, 0, 'R');
            $pdf->Cell(35, 6, number_format((float) $ing['stock_minimo'], 2), 1, 1, 'R');
        }

        $contenidoPdf = $pdf->Output('S');

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="Reporte_Moka_Cafe_' . date('Ymd_His') . '.pdf"')
            ->setBody($contenidoPdf);
    }

    /**
     * Exportación del Reporte de Ventas a archivo Excel (.xls) compatible con Microsoft Excel.
     */
    public function exportarExcel()
    {
        $fechaInicio = trim((string) $this->request->getGet('fecha_inicio'));
        $fechaFin    = trim((string) $this->request->getGet('fecha_fin'));

        $reporteModel = new ReporteModel();
        $ingModel     = new IngredienteModel();

        $ventas = $reporteModel->ventasPorFecha(
            $fechaInicio !== '' ? $fechaInicio : null,
            $fechaFin !== '' ? $fechaFin : null
        );
        $topProductos = $reporteModel->productosMasVendidos(
            $fechaInicio !== '' ? $fechaInicio : null,
            $fechaFin !== '' ? $fechaFin : null
        );
        $porReponer = $ingModel->listarAlertasStockBajo();

        $html = "\xEF\xBB\xBF"; // UTF-8 BOM para acentos en Excel
        $html .= '<html><head><meta charset="UTF-8"></head><body>';
        $html .= '<h2>MOKA CAFÉ - REPORTE DE VENTAS, PRODUCTOS E INVENTARIO</h2>';
        $html .= '<p><strong>Total Ventas Cobradas:</strong> $' . number_format($ventas['total_ventas'], 2) . ' MXN | ';
        $html .= '<strong>Pedidos Pagados:</strong> ' . $ventas['num_pedidos'] . ' | ';
        $html .= '<strong>Generado:</strong> ' . date('Y-m-d H:i:s') . '</p>';

        $html .= '<h3>1. Detalle de Pedidos Pagados</h3>';
        $html .= '<table border="1" cellpadding="5" cellspacing="0">';
        $html .= '<tr style="background-color:#3c2415;color:#ffffff;font-weight:bold;">
                    <th>Folio Pedido</th>
                    <th>Fecha</th>
                    <th>Cliente</th>
                    <th>Atendió</th>
                    <th>Mesa</th>
                    <th>Método de Pago</th>
                    <th>Subtotal (MXN)</th>
                    <th>Descuento (MXN)</th>
                    <th>Total Pagado (MXN)</th>
                  </tr>';

        foreach ($ventas['detalle'] as $f) {
            $html .= '<tr>
                        <td>#' . $f['id_pedido'] . '</td>
                        <td>' . htmlspecialchars($f['fecha_pedido']) . '</td>
                        <td>' . htmlspecialchars($f['cliente_nombre']) . '</td>
                        <td>' . htmlspecialchars($f['empleado_nombre']) . '</td>
                        <td>Mesa #' . $f['numero_mesa'] . '</td>
                        <td>' . htmlspecialchars(ucfirst($f['metodo_pago'])) . '</td>
                        <td>' . number_format((float) $f['subtotal'], 2) . '</td>
                        <td>' . number_format((float) $f['descuento'], 2) . '</td>
                        <td>' . number_format((float) $f['monto_pagado'], 2) . '</td>
                      </tr>';
        }
        $html .= '</table><br>';

        $html .= '<h3>2. Productos Más Vendidos</h3>';
        $html .= '<table border="1" cellpadding="5" cellspacing="0">';
        $html .= '<tr style="background-color:#6f4e37;color:#ffffff;font-weight:bold;">
                    <th>ID</th>
                    <th>Producto</th>
                    <th>Categoría</th>
                    <th>Unidades Vendidas</th>
                    <th>Ingresos (MXN)</th>
                  </tr>';
        foreach ($topProductos as $p) {
            $html .= '<tr>
                        <td>#' . $p['id_producto'] . '</td>
                        <td>' . htmlspecialchars($p['nombre']) . '</td>
                        <td>' . htmlspecialchars($p['categoria']) . '</td>
                        <td>' . $p['total_unidades'] . '</td>
                        <td>' . number_format((float) $p['total_ingresos'], 2) . '</td>
                      </tr>';
        }
        $html .= '</table><br>';

        $html .= '<h3>3. Ingredientes por Reponer</h3>';
        $html .= '<table border="1" cellpadding="5" cellspacing="0">';
        $html .= '<tr style="background-color:#c0392b;color:#ffffff;font-weight:bold;">
                    <th>Ingrediente</th>
                    <th>Unidad de Medida</th>
                    <th>Stock Actual</th>
                    <th>Stock Mínimo</th>
                  </tr>';
        foreach ($porReponer as $ing) {
            $html .= '<tr>
                        <td>' . htmlspecialchars($ing['nombre']) . '</td>
                        <td>' . htmlspecialchars($ing['unidad_medida']) . '</td>
                        <td>' . number_format((float) $ing['stock_actual'], 2) . '</td>
                        <td>' . number_format((float) $ing['stock_minimo'], 2) . '</td>
                      </tr>';
        }
        $html .= '</table></body></html>';

        return $this->response
            ->setHeader('Content-Type', 'application/vnd.ms-excel; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="Reporte_Moka_Cafe_' . date('Ymd_His') . '.xls"')
            ->setBody($html);
    }

    private function latin1(string $texto): string
    {
        $conv = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $texto);
        return $conv !== false ? $conv : utf8_decode($texto);
    }
}
