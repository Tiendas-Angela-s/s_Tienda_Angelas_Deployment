<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CajaController;
use App\Http\Controllers\Api\V1\InventarioController;
use App\Http\Controllers\Api\V1\MercaderiaController;
use App\Http\Controllers\Api\V1\ReportesConfigSeguridadCctvController as AdminCtrl;
use App\Http\Controllers\Api\V1\VentasController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/health', fn () => response()->json(['status' => 'ok', 'app' => "Tienda Angela's API v1"]));

    // Autenticación (CU-032)
    Route::post('/auth/login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/sesion/puesto', [AuthController::class, 'seleccionarOCambiarPuesto']);

        // Rutas que exigen sesión operativa activa en un puesto (CU-033)
        Route::middleware('sesion.operativa')->group(function () {
            // Mercadería (CU-001..CU-007)
            Route::get('/productos', [MercaderiaController::class, 'index'])->middleware('permiso:mercaderia.consultar');
            Route::post('/productos', [MercaderiaController::class, 'store'])->middleware('permiso:mercaderia.gestionar');
            Route::post('/productos/{producto}/clonar', [MercaderiaController::class, 'clonar'])->middleware('permiso:mercaderia.gestionar');
            Route::put('/productos/{producto}/costo-rango', [MercaderiaController::class, 'costoYRango'])->middleware('permiso:mercaderia.gestionar');
            Route::get('/proveedores', [MercaderiaController::class, 'proveedores'])->middleware('permiso:mercaderia.gestionar');

            // Inventario, Transferencias y Alertas (CU-008..CU-016)
            Route::get('/inventario/stock', [InventarioController::class, 'stock'])->middleware('permiso:inventario.consultar');
            Route::post('/inventario/ingresos', [InventarioController::class, 'ingreso'])->middleware('permiso:inventario.ajustar');
            Route::post('/inventario/ajustes', [InventarioController::class, 'ajuste'])->middleware('permiso:inventario.ajustar');
            Route::get('/inventario/movimientos', [InventarioController::class, 'movimientos'])->middleware('permiso:inventario.ajustar');
            Route::get('/transferencias', [InventarioController::class, 'listarTransferencias'])->middleware('permiso:transferencias.operar');
            Route::post('/transferencias', [InventarioController::class, 'solicitarTransferencia'])->middleware('permiso:transferencias.operar');
            Route::post('/transferencias/{transferencia}/recepcion', [InventarioController::class, 'recibirTransferencia'])->middleware('permiso:transferencias.operar');
            Route::post('/transferencias/{transferencia}/resolver', [InventarioController::class, 'resolverTransferencia'])->middleware('permiso:transferencias.resolver');
            Route::get('/alertas', [InventarioController::class, 'alertas'])->middleware('permiso:alertas.consultar');

            // Ventas y Notas (CU-017..CU-022, CU-025, CU-026)
            Route::post('/ventas', [VentasController::class, 'store'])->middleware('permiso:ventas.registrar');
            Route::get('/ventas', [VentasController::class, 'index'])->middleware('permiso:ventas.consultar');
            Route::put('/ventas/{venta}/corregir', [VentasController::class, 'corregir'])->middleware('permiso:ventas.corregir');
            Route::get('/ventas/{venta}/nota', [VentasController::class, 'nota'])->middleware('permiso:ventas.consultar');
            Route::get('/ventas/operaciones-inusuales', [VentasController::class, 'operacionesInusuales'])->middleware('permiso:seguridad.gestionar');

            // Caja y Gastos (CU-023, CU-024)
            Route::get('/caja/actual', [CajaController::class, 'actual'])->middleware('permiso:caja.operar');
            Route::post('/caja/abrir', [CajaController::class, 'abrir'])->middleware('permiso:caja.operar');
            Route::post('/caja/movimientos', [CajaController::class, 'registrarMovimiento'])->middleware('permiso:caja.operar');
            Route::post('/caja/cerrar', [CajaController::class, 'cerrar'])->middleware('permiso:caja.operar');

            // Reportes (CU-038..CU-044)
            Route::get('/reportes/productos-ranking', [AdminCtrl::class, 'rankingProductos'])->middleware('permiso:reportes.basicos');
            Route::get('/reportes/ganancias', [AdminCtrl::class, 'ganancias'])->middleware('permiso:reportes.avanzados');

            // Configuración (CU-027..CU-029, CU-045)
            Route::get('/configuracion/puestos', [AdminCtrl::class, 'puestos']);
            Route::patch('/configuracion/puestos/{puesto}/desactivar', [AdminCtrl::class, 'desactivarPuesto'])->middleware('permiso:configuracion.gestionar');
            Route::get('/configuracion/metodos-pago', [AdminCtrl::class, 'metodosPago']);
            Route::patch('/configuracion/metodos-pago/{metodoPago}/desactivar', [AdminCtrl::class, 'desactivarMetodoPago'])->middleware('permiso:configuracion.gestionar');
            Route::get('/configuracion/stock-minimos', [AdminCtrl::class, 'stockMinimos'])->middleware('permiso:configuracion.gestionar');
            Route::post('/configuracion/stock-minimos', [AdminCtrl::class, 'guardarStockMinimo'])->middleware('permiso:configuracion.gestionar');
            Route::get('/configuracion/promociones', [AdminCtrl::class, 'promociones']);
            Route::post('/configuracion/promociones', [AdminCtrl::class, 'crearPromocion'])->middleware('permiso:configuracion.gestionar');

            // Seguridad y Auditoría (CU-030..CU-036)
            Route::get('/seguridad/usuarios', [AdminCtrl::class, 'usuarios'])->middleware('permiso:seguridad.gestionar');
            Route::patch('/seguridad/usuarios/{user}/desactivar', [AdminCtrl::class, 'desactivarUsuario'])->middleware('permiso:seguridad.gestionar');
            Route::get('/seguridad/roles', [AdminCtrl::class, 'roles'])->middleware('permiso:seguridad.gestionar');
            Route::get('/seguridad/auditoria', [AdminCtrl::class, 'auditoria'])->middleware('permiso:seguridad.gestionar');
            Route::get('/seguridad/intentos-fallidos', [AdminCtrl::class, 'intentosFallidos'])->middleware('permiso:seguridad.gestionar');

            // CCTV (CU-037 / NFRQ-07)
            Route::get('/cctv/camaras', [AdminCtrl::class, 'camaras'])->middleware('permiso:cctv.consultar');
        });
    });
});
