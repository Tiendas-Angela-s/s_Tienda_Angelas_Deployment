<?php

namespace App\Services;

use App\Models\Alerta;
use App\Models\Existencia;
use App\Models\StockMinimo;
use App\Models\Variante;
use Illuminate\Support\Carbon;

class AlertasService
{
    // FRQ-22 / CU-027: Precedencia Variante > Producto > Categoría > General
    public function obtenerStockMinimoAplicable(Variante $variante): ?int
    {
        $variante->loadMissing('producto');

        $porVariante = StockMinimo::where('nivel', 'variante')->where('variante_id', $variante->id)->value('cantidad_minima');
        if ($porVariante !== null) return (int) $porVariante;

        $porProducto = StockMinimo::where('nivel', 'producto')->where('producto_id', $variante->producto_id)->value('cantidad_minima');
        if ($porProducto !== null) return (int) $porProducto;

        $porCategoria = StockMinimo::where('nivel', 'categoria')->where('categoria_id', $variante->producto->categoria_id)->value('cantidad_minima');
        if ($porCategoria !== null) return (int) $porCategoria;

        $general = StockMinimo::where('nivel', 'general')->value('cantidad_minima');
        return $general !== null ? (int) $general : null;
    }

    // CU-014 / FRQ-23 / FRQ-24 / FRQ-81: Una sola alerta activa de disponibilidad por variante y puesto
    public function evaluarDisponibilidad(Existencia $existencia): void
    {
        $variante = $existencia->variante()->with('producto')->first();
        $disponible = $existencia->saldo - $existencia->reservado;
        $minimo = $this->obtenerStockMinimoAplicable($variante);
        $esTallaClave = in_array(strtoupper($variante->talla), ['M', 'L'], true);

        $tipo = null;
        $mensaje = null;

        if ($disponible <= 0) {
            // FRQ-24: Agotamiento prevalece sobre stock bajo
            $tipo = 'agotamiento';
            $mensaje = "Agotado en puesto: {$variante->producto->nombre} ({$variante->talla} / {$variante->color}).";
        } elseif ($minimo !== null && $disponible <= $minimo) {
            $tipo = 'stock_bajo';
            $mensaje = "Stock bajo ({$disponible} disp., mínimo {$minimo}): {$variante->producto->nombre} ({$variante->talla} / {$variante->color}).";
        }

        $alertaExistente = Alerta::where('puesto_id', $existencia->puesto_id)
            ->where('variante_id', $existencia->variante_id)
            ->whereIn('tipo', ['agotamiento', 'stock_bajo'])
            ->where('estado', 'activa')
            ->first();

        if ($tipo === null) {
            if ($alertaExistente) {
                $alertaExistente->update(['estado' => 'cerrada', 'cerrada_en' => now()]);
            }
            return;
        }

        if ($alertaExistente) {
            $alertaExistente->update([
                'tipo' => $tipo,
                'prioridad_talla_clave' => $esTallaClave,
                'mensaje' => $mensaje,
            ]);
        } else {
            Alerta::create([
                'tipo' => $tipo,
                'puesto_id' => $existencia->puesto_id,
                'producto_id' => $variante->producto_id,
                'variante_id' => $variante->id,
                'prioridad_talla_clave' => $esTallaClave,
                'estado' => 'activa',
                'mensaje' => $mensaje,
                'detectada_en' => now(),
            ]);
        }
    }

    // CU-015 / FRQ-82: Estancamiento tras 7 días sin ventas con stock disponible (sin alterar precios)
    public function evaluarEstancamientoDiario(): int
    {
        $diasLimite = (int) env('ALERTA_ESTANCAMIENTO_DIAS', 7);
        $corte = now()->subDays($diasLimite);
        $generadas = 0;

        $productos = Existencia::select('variantes.producto_id')
            ->join('variantes', 'variantes.id', '=', 'existencias.variante_id')
            ->groupBy('variantes.producto_id')
            ->havingRaw('SUM(existencias.saldo - existencias.reservado) > 0')
            ->pluck('producto_id');

        foreach ($productos as $productoId) {
            $ultimaActividad = Existencia::join('variantes', 'variantes.id', '=', 'existencias.variante_id')
                ->where('variantes.producto_id', $productoId)
                ->selectRaw('MAX(COALESCE(existencias.ultima_venta_en, existencias.primer_ingreso_en)) as fecha_ref')
                ->value('fecha_ref');

            $alertaActiva = Alerta::where('producto_id', $productoId)
                ->where('tipo', 'estancamiento')
                ->where('estado', 'activa')
                ->first();

            if ($ultimaActividad && Carbon::parse($ultimaActividad)->lte($corte)) {
                if (!$alertaActiva) {
                    Alerta::create([
                        'tipo' => 'estancamiento',
                        'puesto_id' => null,
                        'producto_id' => $productoId,
                        'variante_id' => null,
                        'prioridad_talla_clave' => false,
                        'estado' => 'activa',
                        'mensaje' => "Producto con stock y más de {$diasLimite} días sin ventas. Sugerencia: evaluar promoción.",
                        'detectada_en' => now(),
                    ]);
                    $generadas++;
                }
            } elseif ($alertaActiva) {
                $alertaActiva->update(['estado' => 'cerrada', 'cerrada_en' => now()]);
            }
        }

        return $generadas;
    }

    // CU-016: Sugerencia de reposición entre puestos
    public function sugerirReposicion(Alerta $alerta): array
    {
        if (!$alerta->variante_id) {
            return ['origenes_disponibles' => [], 'sugerencia' => 'Evaluar promoción en configuración (CU-045).'];
        }

        $otrosPuestos = Existencia::where('variante_id', $alerta->variante_id)
            ->where('puesto_id', '!=', $alerta->puesto_id)
            ->whereRaw('(saldo - reservado) > 0')
            ->with('puesto')
            ->get()
            ->map(fn ($e) => [
                'puesto_origen_id' => $e->puesto_id,
                'puesto_origen_nombre' => $e->puesto->nombre,
                'disponible' => $e->saldo - $e->reservado,
                'cantidad_sugerida' => min(3, max(1, (int) floor(($e->saldo - $e->reservado) / 2))),
            ]);

        return [
            'origenes_disponibles' => $otrosPuestos,
            'sugerencia' => $otrosPuestos->isEmpty()
                ? 'Ningún puesto tiene stock disponible. Sugerencia: registrar ingreso de mercadería (CU-008).'
                : 'Transferir desde el puesto con mayor disponibilidad.',
        ];
    }
}
