<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Caja;
use App\Services\CajaService;
use Illuminate\Http\Request;

class CajaController extends Controller
{
    public function __construct(private CajaService $caja) {}

    public function actual(Request $request)
    {
        $sesion = $request->attributes->get('sesion_operativa');
        $caja = Caja::where('puesto_id', $sesion->puesto_id)->where('estado', 'abierta')->with('movimientos.metodoPago')->first();
        return response()->json(['caja' => $caja]);
    }

    public function abrir(Request $request)
    {
        $sesion = $request->attributes->get('sesion_operativa');
        $data = $request->validate(['efectivo_inicial' => 'required|numeric|min:0']);
        return response()->json($this->caja->abrirCaja($request->user(), $sesion->puesto_id, (float) $data['efectivo_inicial']), 201);
    }

    public function registrarMovimiento(Request $request)
    {
        $sesion = $request->attributes->get('sesion_operativa');
        $data = $request->validate([
            'tipo' => 'required|in:ingreso_manual,egreso_manual,gasto_negocio',
            'metodo_pago_id' => 'required|integer|exists:metodos_pago,id',
            'concepto' => 'required|string|max:200',
            'clasificacion' => 'nullable|string|max:80',
            'importe' => 'required|numeric|gt:0',
        ]);
        return response()->json($this->caja->registrarMovimiento($request->user(), $sesion->puesto_id, $data), 201);
    }

    public function cerrar(Request $request)
    {
        $sesion = $request->attributes->get('sesion_operativa');
        $data = $request->validate([
            'efectivo_contado' => 'required|numeric|min:0',
            'observacion' => 'nullable|string|max:255',
        ]);
        return response()->json($this->caja->cerrarCaja($request->user(), $sesion->puesto_id, (float) $data['efectivo_contado'], $data['observacion'] ?? null));
    }
}
