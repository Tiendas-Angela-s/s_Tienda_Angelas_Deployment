<?php

namespace Tests\Feature;

use App\Models\Existencia;
use App\Models\MetodoPago;
use App\Models\Puesto;
use App\Models\User;
use App\Models\Variante;
use App\Services\CajaService;
use App\Services\InventarioService;
use App\Services\SeguridadService;
use App\Services\VentasService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CriticalFlowsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    // PC-02: Reintento de confirmación de venta con misma clave_operacion es idempotente
    public function test_pc02_idempotencia_confirmacion_venta_y_correlativo(): void
    {
        $admin = User::where('email', 'rosa.flores@tiendaangelas.pe')->firstOrFail();
        $puesto1 = Puesto::where('codigo', 'P-01')->firstOrFail();
        $efectivo = MetodoPago::where('nombre', 'Efectivo')->firstOrFail();
        $variante = Variante::firstOrFail();

        $sesion = app(SeguridadService::class)->iniciarOCambiarPuesto($admin, $puesto1->id)['sesion'];
        app(CajaService::class)->abrirCaja($admin, $puesto1->id, 50.00);

        $payload = [
            'clave_operacion' => 'OP-TEST-IDEMP-001',
            'metodo_pago_id' => $efectivo->id,
            'items' => [['variante_id' => $variante->id, 'cantidad' => 1, 'precio_unitario' => 80.00]],
        ];

        $ventas = app(VentasService::class);
        $v1 = $ventas->confirmarVenta($admin, $sesion, $payload);
        $v2 = $ventas->confirmarVenta($admin, $sesion, $payload);

        $this->assertSame($v1->id, $v2->id);
        $this->assertSame($v1->nota->correlativo, $v2->nota->correlativo);
    }

    // PC-04 & PC-05: Transferencia con reserva, recepción exacta e incidencia en revisión
    public function test_pc04_y_pc05_transferencias_reserva_y_discrepancia(): void
    {
        $admin = User::where('email', 'rosa.flores@tiendaangelas.pe')->firstOrFail();
        $p1 = Puesto::where('codigo', 'P-01')->firstOrFail();
        $p2 = Puesto::where('codigo', 'P-02')->firstOrFail();
        $var = Variante::firstOrFail();

        $exOrigen = Existencia::where('puesto_id', $p1->id)->where('variante_id', $var->id)->firstOrFail();
        $exOrigen->update(['saldo' => 5, 'reservado' => 0]);

        $inv = app(InventarioService::class);
        $tr = $inv->solicitarTransferencia($admin, $p1->id, $p2->id, $admin->id, [
            ['variante_id' => $var->id, 'cantidad' => 2]
        ]);

        $this->assertSame(3, $exOrigen->fresh()->disponible);

        // PC-05: Recibe 1 de 2 -> en_revision
        $trRev = $inv->confirmarRecepcion($admin, $tr, $p2->id, [$var->id => 1], 'Faltó 1 prenda');
        $this->assertSame('en_revision', $trRev->estado);
    }

    // PC-06: Arqueo de caja (Apertura 50 + Efectivo 30 + Digital 20 - Gasto Efectivo 10 => Esperado 70; Contado 68 => Faltante -2)
    public function test_pc06_arqueo_caja_y_medios_separados(): void
    {
        $admin = User::where('email', 'rosa.flores@tiendaangelas.pe')->firstOrFail();
        $p1 = Puesto::where('codigo', 'P-01')->firstOrFail();
        $efectivo = MetodoPago::where('nombre', 'Efectivo')->firstOrFail();
        $yape = MetodoPago::where('nombre', 'Yape')->firstOrFail();
        $var = Variante::firstOrFail();

        $sesion = app(SeguridadService::class)->iniciarOCambiarPuesto($admin, $p1->id)['sesion'];
        $cajaSvc = app(CajaService::class);
        $cajaSvc->abrirCaja($admin, $p1->id, 50.00);

        $ventas = app(VentasService::class);
        $ventas->confirmarVenta($admin, $sesion, [
            'clave_operacion' => 'PC06-V1', 'metodo_pago_id' => $efectivo->id,
            'items' => [['variante_id' => $var->id, 'cantidad' => 1, 'precio_unitario' => 30.00]]
        ]);
        $ventas->confirmarVenta($admin, $sesion, [
            'clave_operacion' => 'PC06-V2', 'metodo_pago_id' => $yape->id,
            'items' => [['variante_id' => $var->id, 'cantidad' => 1, 'precio_unitario' => 20.00]]
        ]);

        $cajaSvc->registrarMovimiento($admin, $p1->id, [
            'tipo' => 'gasto_negocio', 'metodo_pago_id' => $efectivo->id,
            'concepto' => 'Bolsas boutique', 'clasificacion' => 'Insumos', 'importe' => 10.00
        ]);

        $cierre = $cajaSvc->cerrarCaja($admin, $p1->id, 68.00, 'Faltante menor verificado');
        $this->assertEquals(70.00, (float) $cierre->efectivo_esperado);
        $this->assertEquals(-2.00, (float) $cierre->diferencia);
        $this->assertEquals(20.00, $cierre->resumen_medios_pago['Yape']);
    }
}
