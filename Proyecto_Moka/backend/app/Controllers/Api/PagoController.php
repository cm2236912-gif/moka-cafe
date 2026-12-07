<?php

namespace App\Controllers\Api;

use App\Models\PagoModel;

class PagoController extends ApiBaseController
{
    /**
     * Lista los pagos registrados con información del pedido, cliente, mesa y desglose de productos.
     */
    public function listar()
    {
        $pagoModel = new PagoModel();
        return $this->respondSuccess(
            'Historial de pagos obtenido correctamente.',
            $pagoModel->listarPagosCompletos()
        );
    }

    /**
     * Registra el pago de un pedido validando el monto numérico, método y evitando duplicados.
     */
    public function guardar()
    {
        $datos         = $this->getInputData();
        $pedidoId      = (int) ($datos['pedido_id'] ?? 0);
        $metodoPago    = trim((string) ($datos['metodo_pago'] ?? 'efectivo'));
        $montoRaw      = $datos['monto'] ?? '';

        if ($pedidoId <= 0) {
            return $this->respondError('Selecciona un pedido válido para cobrar.', ['pedido_id' => 'Obligatorio'], 422);
        }

        if (! is_numeric($montoRaw) || (float) $montoRaw <= 0) {
            return $this->respondError('El monto recibido debe ser un número válido mayor a $0.00.', ['monto' => 'Solo se permiten valores numéricos positivos.'], 422);
        }

        $pagoModel = new PagoModel();
        $resultado = $pagoModel->registrarPagoTransaccional($pedidoId, $metodoPago, (float) $montoRaw);

        if (! $resultado['success']) {
            return $this->respondError($resultado['message'], [], 422);
        }

        return $this->respondSuccess($resultado['message'], $resultado['data'], 201);
    }

    /**
     * Genera un comprobante / ticket oficial en formato PDF (80mm x 190mm) usando FPDF.
     */
    public function comprobantePdf($id = null)
    {
        $idPago = (int) $id;
        $pagoModel = new PagoModel();
        $pago = $pagoModel->obtenerComprobantePorId($idPago);

        if (! $pago) {
            return $this->respondError('El comprobante de pago solicitado no existe.', [], 404);
        }

        $montoRecibido = (float) ($this->request->getGet('recibido') ?? $pago['monto']);
        if ($montoRecibido < (float) $pago['monto']) {
            $montoRecibido = (float) $pago['monto'];
        }
        $cambio = round($montoRecibido - (float) $pago['monto'], 2);

        $pdf = new \FPDF('P', 'mm', [80, 195]);
        $pdf->SetMargins(5, 6, 5);
        $pdf->SetAutoPageBreak(true, 6);
        $pdf->AddPage();

        // Encabezado del ticket
        $pdf->SetFont('Arial', 'B', 13);
        $pdf->Cell(70, 6, $this->latin1('MOKA CAFÉ'), 0, 1, 'C');
        $pdf->SetFont('Arial', '', 8);
        $pdf->Cell(70, 4, $this->latin1('Cafetería de Especialidad'), 0, 1, 'C');
        $pdf->Cell(70, 4, $this->latin1('Comprobante de Pago Oficial'), 0, 1, 'C');
        $pdf->Ln(2);
        $pdf->Cell(70, 0, '', 'T', 1);
        $pdf->Ln(2);

        // Metadatos del ticket
        $pdf->SetFont('Arial', '', 8);
        $pdf->Cell(35, 4.5, $this->latin1('Ticket No.: #' . $pago['id_pago']), 0, 0, 'L');
        $pdf->Cell(35, 4.5, $this->latin1('Pedido: #' . $pago['pedido_id']), 0, 1, 'R');
        $pdf->Cell(70, 4.5, $this->latin1('Fecha: ' . $pago['fecha_pago']), 0, 1, 'L');
        $pdf->Cell(70, 4.5, $this->latin1('Mesa: #' . $pago['numero_mesa']), 0, 1, 'L');
        $pdf->Cell(70, 4.5, $this->latin1('Cliente: ' . $pago['cliente_nombre']), 0, 1, 'L');
        $pdf->Cell(70, 4.5, $this->latin1('Atendió: ' . $pago['empleado_nombre']), 0, 1, 'L');
        $pdf->Ln(2);
        $pdf->Cell(70, 0, '', 'T', 1);
        $pdf->Ln(2);

        // Encabezado de productos
        $pdf->SetFont('Arial', 'B', 8);
        $pdf->Cell(9, 5, 'Cant', 0, 0, 'L');
        $pdf->Cell(35, 5, 'Producto', 0, 0, 'L');
        $pdf->Cell(12, 5, 'P.U.', 0, 0, 'R');
        $pdf->Cell(14, 5, 'Importe', 0, 1, 'R');
        $pdf->Cell(70, 0, '', 'T', 1);
        $pdf->Ln(1.5);

        // Detalle de productos
        $pdf->SetFont('Arial', '', 7.8);
        foreach ($pago['detalles'] as $det) {
            $pdf->Cell(9, 4.8, (string) $det['cantidad'], 0, 0, 'L');
            $pdf->Cell(35, 4.8, $this->latin1(mb_strimwidth($det['producto_nombre'], 0, 21, '..')), 0, 0, 'L');
            $pdf->Cell(12, 4.8, '$' . number_format((float) $det['precio_unitario'], 2), 0, 0, 'R');
            $pdf->Cell(14, 4.8, '$' . number_format((float) $det['subtotal'], 2), 0, 1, 'R');
        }

        $pdf->Ln(2);
        $pdf->Cell(70, 0, '', 'T', 1);
        $pdf->Ln(2);

        // Totales
        $pdf->SetFont('Arial', '', 8.5);
        $pdf->Cell(42, 4.8, 'Subtotal:', 0, 0, 'R');
        $pdf->Cell(28, 4.8, '$' . number_format((float) $pago['subtotal'], 2) . ' MXN', 0, 1, 'R');

        if ((float) $pago['descuento'] > 0) {
            $pdf->Cell(42, 4.8, 'Descuento:', 0, 0, 'R');
            $pdf->Cell(28, 4.8, '-$' . number_format((float) $pago['descuento'], 2) . ' MXN', 0, 1, 'R');
        }

        $pdf->SetFont('Arial', 'B', 10);
        $pdf->Cell(42, 6, 'TOTAL PAGADO:', 0, 0, 'R');
        $pdf->Cell(28, 6, '$' . number_format((float) $pago['monto'], 2) . ' MXN', 0, 1, 'R');

        $pdf->SetFont('Arial', '', 8);
        $pdf->Cell(42, 4.5, $this->latin1('Método de pago:'), 0, 0, 'R');
        $pdf->Cell(28, 4.5, $this->latin1(ucfirst($pago['metodo_pago'])), 0, 1, 'R');

        if ($pago['metodo_pago'] === 'efectivo') {
            $pdf->Cell(42, 4.5, 'Recibido:', 0, 0, 'R');
            $pdf->Cell(28, 4.5, '$' . number_format($montoRecibido, 2) . ' MXN', 0, 1, 'R');
            $pdf->Cell(42, 4.5, 'Cambio:', 0, 0, 'R');
            $pdf->Cell(28, 4.5, '$' . number_format($cambio, 2) . ' MXN', 0, 1, 'R');
        }

        $pdf->Ln(3);
        $pdf->Cell(70, 0, '', 'T', 1);
        $pdf->Ln(3);
        $pdf->SetFont('Arial', 'I', 8);
        $pdf->Cell(70, 4.5, $this->latin1('¡Gracias por su preferencia!'), 0, 1, 'C');
        $pdf->Cell(70, 4.5, $this->latin1('Vuelva pronto a Moka Café'), 0, 1, 'C');

        $contenido = $pdf->Output('S');

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="Ticket_Moka_Cafe_' . $idPago . '.pdf"')
            ->setBody($contenido);
    }

    private function latin1(string $texto): string
    {
        $conv = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $texto);
        return $conv !== false ? $conv : utf8_decode($texto);
    }
}
