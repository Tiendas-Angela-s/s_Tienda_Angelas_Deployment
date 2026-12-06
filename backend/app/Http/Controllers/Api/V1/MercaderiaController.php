<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Services\MercaderiaService;
use Illuminate\Http\Request;

class MercaderiaController extends Controller
{
    public function __construct(private MercaderiaService $service) {}

    public function index(Request $request)
    {
        $q = Producto::with(['categoria', 'variantes.existencias.puesto', 'proveedores']);
        if ($s = $request->query('q')) {
            $q->where(fn ($sub) => $sub->where('nombre', 'ilike', "%{$s}%")->orWhere('codigo', 'ilike', "%{$s}%"));
        }
        if ($cat = $request->query('categoria_id')) $q->where('categoria_id', $cat);
        if ($talla = $request->query('talla')) $q->whereHas('variantes', fn ($v) => $v->where('talla', $talla));
        if ($color = $request->query('color')) $q->whereHas('variantes', fn ($v) => $v->where('color', 'ilike', "%{$color}%"));

        return response()->json($q->orderBy('nombre')->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'codigo' => 'required|string|max:40|unique:productos,codigo',
            'nombre' => 'required|string|max:160',
            'categoria_id' => 'required|integer|exists:categorias,id',
            'modelo' => 'nullable|string|max:100',
            'material' => 'nullable|string|max:100',
            'temporada' => 'nullable|string|max:80',
            'precio_sugerido' => 'required|numeric|gt:0',
            'precio_minimo' => 'nullable|numeric|gt:0',
            'precio_maximo' => 'nullable|numeric|gt:0',
            'variantes' => 'array',
        ]);
        return response()->json($this->service->registrarProducto($request->user(), $data), 201);
    }

    public function clonar(Request $request, Producto $producto)
    {
        $data = $request->validate([
            'codigo' => 'required|string|max:40|unique:productos,codigo',
            'nombre' => 'nullable|string|max:160',
        ]);
        return response()->json($this->service->clonarProducto($request->user(), $producto, $data['codigo'], $data['nombre'] ?? null), 201);
    }

    public function costoYRango(Request $request, Producto $producto)
    {
        $data = $request->validate([
            'precio_minimo' => 'nullable|numeric|gt:0',
            'precio_maximo' => 'nullable|numeric|gt:0',
            'variante_id' => 'nullable|integer|exists:variantes,id',
            'costo_unitario' => 'nullable|numeric|gt:0',
            'vigente_desde' => 'nullable|date',
        ]);
        return response()->json($this->service->actualizarCostoYRango($request->user(), $producto, $data));
    }

    public function proveedores() { return response()->json(Proveedor::orderBy('nombre')->get()); }
}
