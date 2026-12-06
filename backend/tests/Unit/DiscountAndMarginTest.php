<?php

namespace Tests\Unit;

use App\Services\AlertasService;
use App\Services\SeguridadService;
use App\Services\VentasService;
use PHPUnit\Framework\TestCase;

class DiscountAndMarginTest extends TestCase
{
    public function test_pc08_calculo_ganancia_y_margen_producto(): void
    {
        // PC-08: Línea neta S/80, costo histórico S/50, gasto operativo S/10 -> Ganancia S/20, margen 37.5%
        $ingresoNeto = 80.00;
        $costoHistorico = 50.00;
        $gastoOperativo = 10.00;

        $gananciaPeriodo = round($ingresoNeto - $costoHistorico - $gastoOperativo, 2);
        $margenProducto = round((($ingresoNeto - $costoHistorico) / $ingresoNeto) * 100, 2);

        $this->assertSame(20.00, $gananciaPeriodo);
        $this->assertSame(37.5, $margenProducto);
    }

    public function test_cu019_distribucion_determinista_descuento_porcentual(): void
    {
        $service = new VentasService(
            $this->createMock(AlertasService::class),
            $this->createMock(SeguridadService::class)
        );

        $res = $service->distribuirDescuento([
            ['variante_id' => 1, 'cantidad' => 1, 'precio_unitario' => 33.33],
            ['variante_id' => 2, 'cantidad' => 1, 'precio_unitario' => 33.33],
            ['variante_id' => 3, 'cantidad' => 1, 'precio_unitario' => 33.34],
        ], 'porcentaje', 10);

        $this->assertSame(100.00, $res['subtotal']);
        $this->assertSame(10.00, $res['descuento_total']);
        $this->assertSame(90.00, $res['total']);
        $sumaNetos = array_sum(array_column($res['lineas'], 'subtotal_neto'));
        $this->assertEquals(90.00, round($sumaNetos, 2));
    }
}
