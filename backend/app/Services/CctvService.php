<?php

namespace App\Services;

use App\Models\CamaraCctv;
use App\Models\User;
use Illuminate\Support\Facades\Http;

class CctvService
{
    public function __construct(private SeguridadService $seguridad) {}

    // CU-037 / FRQ-83 / NFRQ-07: Independencia ante indisponibilidad del proveedor externo
    public function listarCamarasConEstado(User $admin): array
    {
        $camaras = CamaraCctv::with('puesto')->where('activa', true)->get();
        $timeout = (int) env('CCTV_PROVIDER_TIMEOUT_SECONDS', 4);
        $proveedorDisponible = true;
        $aviso = null;

        try {
            $resp = Http::timeout($timeout)->get(env('CCTV_PROVIDER_BASE_URL', 'https://cctv-provider.local/api') . '/health');
            if (!$resp->successful()) {
                $proveedorDisponible = false;
                $aviso = 'El servicio externo de cámaras no respondió correctamente. Las ventas e inventario siguen operando con normalidad.';
            }
        } catch (\Throwable $e) {
            $proveedorDisponible = false;
            $aviso = 'Servicio del proveedor CCTV temporalmente no disponible. Puede reintentar sin afectar ventas ni inventario.';
        }

        $this->seguridad->registrarAuditoria('cctv', 'consultar_camaras', $admin->id, null, null, null, [
            'proveedor_disponible' => $proveedorDisponible,
        ]);

        return [
            'proveedor_disponible' => $proveedorDisponible,
            'aviso' => $aviso,
            'camaras' => $camaras,
        ];
    }
}
