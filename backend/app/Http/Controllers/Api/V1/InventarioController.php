<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Alerta;
use App\Models\Existencia;
use App\Models\MovimientoInventario;
use App\Models\Transferencia;
use App\Services\AlertasService;
use App\Services\InventarioService;
use Illuminate\Http\Request;

class InventarioController extends Controller
{
    public function __construct(
        private InventarioService $inventario,
        private AlertasService $alertas
    ) {}

    public function stock(Request $request)
    {
        $q = Existencia::with(['variante.producto', 'puesto']);
        if ($puestoId = $request->query('puesto_id')) $q->where('puesto_id', $puestoId);
        return response()->json($q->get());
    }

    public function ingreso(Request $request)
    {
        $data = $request->validate([
            'puesto_id' => 'required|integer|exists:puestos,id',
            'variante_id' => 'required|integer|exists:variantes,id',
            'cantidad' => 'required|integer|min:1',
            'motivo' => 'nullable|string|max:240',
        ]);
        return response()->json($this->inventario->registrarIngreso($request->user(), $data['puesto_id'], $data['variante_id'], $data['cantidad'], $data['motivo'] ?? null), 201);
    }

    public function ajuste(Request $request)
    {
        $data = $request->validate([
            'puesto_id' => 'required|integer|exists:puestos,id',
            'variante_id' => 'required|integer|exists:variantes,id',
            'nuevo_saldo' => 'required|integer|min:0',
            'motivo' => 'required|string|min:3|max:240',
        ]);
        return response()->json($this->inventario->registrarAjuste($request->user(), $data['puesto_id'], $data['variante_id'], $data['nuevo_saldo'], $data['motivo']));
    }

    public function movimientos(Request $request)
    {
        $q = MovimientoInventario::with(['variante.producto', 'puesto', 'responsable'])->orderByDesc('registrado_en');
        if ($p = $request->query('puesto_id')) $q->where('puesto_id', $p);
        if ($t = $request->query('tipo')) $q->where('tipo', $t);
        return response()->json($q->limit(200)->get());
    }

    public function listarTransferencias()
    {
        return response()->json(Transferencia::with(['detalles.variante.producto', 'puestoOrigen', 'puestoDestino', 'responsableOrigen', 'responsableRecepcion'])->orderByDesc('id')->get());
    }

    public function solicitarTransferencia(Request $request)
    {
        $sesion = $request->attributes->get('sesion_operativa');
        $data = $request->validate([
            'puesto_origen_id' => 'nullable|integer|exists:puestos,id',
            'puesto_destino_id' => 'required|integer|exists:puestos,id',
            'responsable_recepcion_id' => 'required|integer|exists:users,id',
            'items' => 'required|array|min:1',
            'items.*.variante_id' => 'required|integer|exists:variantes,id',
            'items.*.cantidad' => 'required|integer|min:1',
        ]);
        $origenId = $request->user()->esAdmin() ? ($data['puesto_origen_id'] ?? $sesion->puesto_id) : $sesion->puesto_id;
        return response()->json($this->inventario->solicitarTransferencia($request->user(), $origenId, $data['puesto_destino_id'], $data['responsable_recepcion_id'], $data['items']), 201);
    }

    // POST /api/v1/transferencias/{id}/recepcion (Sección 8.3)
    public function recibirTransferencia(Request $request, Transferencia $transferencia)
    {
        $sesion = $request->attributes->get('sesion_operativa');
        $data = $request->validate([
            'conteos' => 'required|array',
            'motivo_diferencia' => 'nullable|string|max:250',
        ]);
        return response()->json($this->inventario->confirmarRecepcion($request->user(), $transferencia, $sesion->puesto_id, $data['conteos'], $data['motivo_diferencia'] ?? null));
    }

    public function resolverTransferencia(Request $request, Transferencia $transferencia)
    {
        $data = $request->validate([
            'accion' => 'required|in:confirmar,cancelar',
            'motivo' => 'required|string|min:5|max:250',
        ]);
        return response()->json($this->inventario->resolverIncidencia($request->user(), $transferencia, $data['accion'], $data['motivo']));
    }

    public function alertas(Request $request)
    {
        $sesion = $request->attributes->get('sesion_operativa');
        $q = Alerta::with(['producto', 'variante', 'puesto'])
            ->where('estado', 'activa')
            ->orderByDesc('prioridad_talla_clave')
            ->orderByDesc('detectada_en');

        if (!$request->user()->esAdmin()) {
            $q->where('puesto_id', $sesion->puesto_id);
        }

        $lista = $q->get()->map(fn ($a) => array_merge($a->toArray(), [
            'reposicion' => $this->alertas->sugerirReposicion($a),
        ]));
        return response()->json($lista);
    }
}
