<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CorregirVentaRequest;
use App\Http\Requests\StoreVentaRequest;
use App\Http\Resources\VentaResource;
use App\Models\OperacionInusual;
use App\Models\Venta;
use App\Services\VentasService;
use Illuminate\Http\Request;

class VentasController extends Controller
{
    public function __construct(private VentasService $ventas) {}

    // POST /api/v1/ventas (Sección 8.3)
    public function store(StoreVentaRequest $request)
    {
        $sesion = $request->attributes->get('sesion_operativa');
        $venta = $this->ventas->confirmarVenta($request->user(), $sesion, $request->validated());
        return (new VentaResource($venta))->response()->setStatusCode(201);
    }

    // CU-021 / PA-21: Vendedora restringida en servidor a sus propias ventas
    public function index(Request $request)
    {
        $user = $request->user();
        $q = Venta::with(['detalles.variante.producto', 'nota', 'puesto', 'usuario', 'cliente'])->orderByDesc('confirmada_en');

        if (!$user->esAdmin()) {
            $q->where('usuario_id', $user->id);
        } elseif ($uid = $request->query('usuario_id')) {
            $q->where('usuario_id', $uid);
        }

        if ($p = $request->query('puesto_id')) $q->where('puesto_id', $p);
        if ($m = $request->query('metodo_pago_id')) $q->where('metodo_pago_id', $m);
        if ($d = $request->query('desde')) $q->whereDate('confirmada_en', '>=', $d);
        if ($h = $request->query('hasta')) $q->whereDate('confirmada_en', '<=', $h);

        return VentaResource::collection($q->limit(200)->get());
    }

    public function corregir(CorregirVentaRequest $request, Venta $venta)
    {
        $corregida = $this->ventas->corregirVenta($request->user(), $venta, $request->validated());
        return new VentaResource($corregida);
    }

    // GET /api/v1/ventas/{id}/nota (Sección 8.3)
    public function nota(Request $request, Venta $venta)
    {
        if (!$request->user()->esAdmin() && $venta->usuario_id !== $request->user()->id) {
            return response()->json(['message' => 'No autorizado para consultar esta nota de venta.'], 403);
        }
        return response()->json($venta->nota()->with('versiones')->firstOrFail());
    }

    public function operacionesInusuales()
    {
        return response()->json(OperacionInusual::with(['puesto', 'responsable'])->orderByDesc('registrada_en')->get());
    }
}
