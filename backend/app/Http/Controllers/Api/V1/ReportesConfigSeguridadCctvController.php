<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AuditoriaEvento;
use App\Models\IntentoFallido;
use App\Models\MetodoPago;
use App\Models\Promocion;
use App\Models\Puesto;
use App\Models\Role;
use App\Models\StockMinimo;
use App\Models\User;
use App\Services\CctvService;
use App\Services\ConfiguracionService;
use App\Services\ReportesService;
use App\Services\SeguridadService;
use Illuminate\Http\Request;

class ReportesConfigSeguridadCctvController extends Controller
{
    public function __construct(
        private ReportesService $reportes,
        private ConfiguracionService $config,
        private SeguridadService $seguridad,
        private CctvService $cctv
    ) {}

    // Reportes
    public function ganancias(Request $request)
    {
        $desde = $request->query('desde', now()->startOfMonth()->toDateString());
        $hasta = $request->query('hasta', now()->toDateString());
        return response()->json($this->reportes->gananciasYMargenes($desde, $hasta));
    }

    public function rankingProductos(Request $request)
    {
        $sesion = $request->attributes->get('sesion_operativa');
        $desde = $request->query('desde', now()->startOfMonth()->toDateString());
        $hasta = $request->query('hasta', now()->toDateString());
        return response()->json($this->reportes->rankingProductos($request->user(), $sesion->puesto_id, $desde, $hasta, $request->query('puesto_id')));
    }

    // Configuración
    public function puestos() { return response()->json(Puesto::orderBy('codigo')->get()); }
    public function desactivarPuesto(Request $request, Puesto $puesto) { return response()->json($this->config->desactivarPuesto($request->user(), $puesto)); }
    public function metodosPago() { return response()->json(MetodoPago::orderBy('id')->get()); }
    public function desactivarMetodoPago(Request $request, MetodoPago $metodoPago) { return response()->json($this->config->desactivarMetodoPago($request->user(), $metodoPago)); }
    public function stockMinimos() { return response()->json(StockMinimo::all()); }
    public function guardarStockMinimo(Request $request) { return response()->json($this->config->guardarStockMinimo($request->user(), $request->all()), 201); }
    public function promociones() { return response()->json(Promocion::orderByDesc('id')->get()); }
    public function crearPromocion(Request $request) { return response()->json($this->config->crearPromocion($request->user(), $request->all()), 201); }

    // Seguridad
    public function usuarios() { return response()->json(User::with(['role', 'puestosAutorizados'])->get()); }
    public function desactivarUsuario(Request $request, User $user) { return response()->json($this->seguridad->desactivarUsuario($request->user(), $user)); }
    public function roles() { return response()->json(Role::with('permisos')->get()); }
    public function auditoria() { return response()->json(AuditoriaEvento::orderByDesc('ocurrido_en')->limit(200)->get()); }
    public function intentosFallidos() { return response()->json(IntentoFallido::orderByDesc('registrado_en')->limit(100)->get()); }

    // CCTV (CU-037 / NFRQ-07)
    public function camaras(Request $request) { return response()->json($this->cctv->listarCamarasConEstado($request->user())); }
}
