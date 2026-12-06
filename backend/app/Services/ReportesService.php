<?php

namespace App\Services;

use App\Models\MovimientoCaja;
use App\Models\User;
use App\Models\Venta;
use App\Models\VentaDetalle;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ReportesService
{
    // CU-041 / FRQ-47, FRQ-48, FRQ-75 / PC-08
    public function gananciasYMargenes(string $desde, string $hasta): array
    {
        if ($desde > $hasta) {
            throw new RuntimeException('El rango de fechas está invertido.', 422);
        }

        $detalles = VentaDetalle::join('ventas', 'ventas.id', '=', 'venta_detalles.venta_id')
            ->join('variantes', 'variantes.id', '=', 'venta_detalles.variante_id')
            ->join('productos', 'productos.id', '=', 'variantes.producto_id')
            ->whereBetween('ventas.confirmada_en', [$desde . ' 00:00:00', $hasta . ' 23:59:59'])
            ->select(
                'productos.id as producto_id',
                'productos.nombre as producto',
                DB::raw('SUM(venta_detalles.cantidad) as unidades'),
                DB::raw('SUM(venta_detalles.subtotal_neto) as ingreso_neto'),
                DB::raw('SUM(CASE WHEN venta_detalles.costo_unitario_historico IS NOT NULL THEN venta_detalles.costo_unitario_historico * venta_detalles.cantidad ELSE 0 END) as costo_total'),
                DB::raw('SUM(CASE WHEN venta_detalles.costo_unitario_historico IS NULL THEN 1 ELSE 0 END) as lineas_sin_costo')
            )
            ->groupBy('productos.id', 'productos.nombre')
            ->get();

        $ingresoNetoTotal = round((float) $detalles->sum('ingreso_neto'), 2);
        $costoHistoricoTotal = round((float) $detalles->sum('costo_total'), 2);
        $calculoParcial = $detalles->sum('lineas_sin_costo') > 0;

        // Gastos operativos contabilizados una sola vez
        $gastosOperativos = round((float) MovimientoCaja::where('tipo', 'gasto_negocio')
            ->whereBetween('registrado_en', [$desde . ' 00:00:00', $hasta . ' 23:59:59'])
            ->sum('importe'), 2);

        $gananciaPeriodo = round($ingresoNetoTotal - $costoHistoricoTotal - $gastosOperativos, 2);

        $margenesPorProducto = $detalles->map(function ($row) {
            $ingreso = (float) $row->ingreso_neto;
            $costo = (float) $row->costo_total;
            $margenPct = ($ingreso > 0 && $row->lineas_sin_costo == 0)
                ? round((($ingreso - $costo) / $ingreso) * 100, 2)
                : null;
            return [
                'producto' => $row->producto,
                'unidades' => (int) $row->unidades,
                'ingreso_neto' => round($ingreso, 2),
                'costo_historico' => round($costo, 2),
                'margen_porcentual' => $margenPct,
                'costo_incompleto' => $row->lineas_sin_costo > 0,
            ];
        });

        return [
            'periodo' => ['desde' => $desde, 'hasta' => $hasta],
            'ingreso_neto_total' => $ingresoNetoTotal,
            'costo_historico_total' => $costoHistoricoTotal,
            'gastos_operativos' => $gastosOperativos,
            'ganancia_periodo' => $gananciaPeriodo,
            'calculo_parcial' => $calculoParcial,
            'por_producto' => $margenesPorProducto,
        ];
    }

    // CU-039 / FRQ-77: Más y menos vendidos respetando alcance por rol
    public function rankingProductos(User $user, int $puestoActivoId, string $desde, string $hasta, ?int $puestoFiltro = null): array
    {
        if ($desde > $hasta) {
            throw new RuntimeException('El rango de fechas está invertido.', 422);
        }

        $query = VentaDetalle::join('ventas', 'ventas.id', '=', 'venta_detalles.venta_id')
            ->join('variantes', 'variantes.id', '=', 'venta_detalles.variante_id')
            ->join('productos', 'productos.id', '=', 'variantes.producto_id')
            ->whereBetween('ventas.confirmada_en', [$desde . ' 00:00:00', $hasta . ' 23:59:59']);

        // Sección 4.4: Vendedora limitada a datos agregados de su puesto activo
        if (!$user->esAdmin()) {
            $query->where('ventas.puesto_id', $puestoActivoId);
        } elseif ($puestoFiltro) {
            $query->where('ventas.puesto_id', $puestoFiltro);
        }

        $rows = $query->select(
            'productos.id',
            'productos.nombre',
            DB::raw('SUM(venta_detalles.cantidad) as unidades_vendidas'),
            DB::raw('SUM(venta_detalles.subtotal_neto) as total_ventas')
        )
            ->groupBy('productos.id', 'productos.nombre')
            ->orderByDesc('unidades_vendidas')
            ->get();

        return [
            'mas_vendidos' => $rows->values(),
            'menos_vendidos' => $rows->sortBy('unidades_vendidas')->values(),
        ];
    }
}
