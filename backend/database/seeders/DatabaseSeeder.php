<?php

namespace Database\Seeders;

use App\Models\Atributo;
use App\Models\AtributoValor;
use App\Models\CamaraCctv;
use App\Models\Categoria;
use App\Models\CostoVariante;
use App\Models\Existencia;
use App\Models\MetodoPago;
use App\Models\Permiso;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Puesto;
use App\Models\Role;
use App\Models\StockMinimo;
use App\Models\User;
use App\Models\Variante;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Roles y Permisos (Sección 4.4)
        $adminRole = Role::firstOrCreate(['codigo' => 'admin'], ['nombre' => 'Administradora', 'es_sistema' => true]);
        $sellerRole = Role::firstOrCreate(['codigo' => 'vendedora'], ['nombre' => 'Vendedora', 'es_sistema' => true]);

        $permisosData = [
            ['mercaderia.consultar', 'mercaderia', 'Consultar catálogo y precios', false],
            ['mercaderia.gestionar', 'mercaderia', 'Registrar, clonar, editar productos, proveedores y costos', true],
            ['inventario.consultar', 'inventario', 'Consultar stock por puesto', false],
            ['inventario.ajustar', 'inventario', 'Registrar ingresos y ajustes de stock', true],
            ['transferencias.operar', 'inventario', 'Solicitar y confirmar transferencias', false],
            ['transferencias.resolver', 'inventario', 'Resolver incidencias de transferencias', true],
            ['ventas.registrar', 'ventas', 'Registrar ventas y notas', false],
            ['ventas.consultar', 'ventas', 'Consultar historial de ventas autorizado', false],
            ['ventas.corregir', 'ventas', 'Corregir ventas confirmadas dentro del plazo', true],
            ['caja.operar', 'caja', 'Abrir, cerrar caja y registrar movimientos manuales', false],
            ['caja.gastos', 'caja', 'Registrar gastos del negocio', true],
            ['alertas.consultar', 'alertas', 'Visualizar alertas de stock y reposición', false],
            ['configuracion.gestionar', 'configuracion', 'Gestionar puestos, medios, mínimos y promociones', true],
            ['seguridad.gestionar', 'seguridad', 'Gestionar usuarios, roles y auditoría', true],
            ['reportes.basicos', 'reportes', 'Consultar reportes agregados autorizados', false],
            ['reportes.avanzados', 'reportes', 'Consultar ganancias, márgenes, desempeño y exportar', true],
            ['cctv.consultar', 'cctv', 'Consultar cámaras de seguridad', true],
        ];

        $sellerCodes = [
            'mercaderia.consultar', 'inventario.consultar', 'transferencias.operar',
            'ventas.registrar', 'ventas.consultar', 'caja.operar', 'alertas.consultar', 'reportes.basicos'
        ];

        foreach ($permisosData as [$codigo, $modulo, $desc, $critico]) {
            $p = Permiso::firstOrCreate(['codigo' => $codigo], [
                'modulo' => $modulo, 'descripcion' => $desc, 'critico_admin' => $critico
            ]);
            $adminRole->permisos()->syncWithoutDetaching([$p->id]);
            if (in_array($codigo, $sellerCodes, true)) {
                $sellerRole->permisos()->syncWithoutDetaching([$p->id]);
            }
        }

        // 2. Tres Puestos de Venta independientes
        $p1 = Puesto::firstOrCreate(['codigo' => 'P-01'], ['nombre' => 'Puesto 1', 'ubicacion' => 'Galería Central - Stand 12']);
        $p2 = Puesto::firstOrCreate(['codigo' => 'P-02'], ['nombre' => 'Puesto 2', 'ubicacion' => 'Galería Central - Stand 28']);
        $p3 = Puesto::firstOrCreate(['codigo' => 'P-03'], ['nombre' => 'Puesto 3', 'ubicacion' => 'Boulevard Moda - Stand 05']);

        // 3. Usuarios (Rosa Flores Sacari y 3 Vendedoras)
        $rosa = User::firstOrCreate(['email' => 'rosa.flores@tiendaangelas.pe'], [
            'nombre' => 'Rosa Flores Sacari',
            'password' => Hash::make('AdminAngelas2026!'),
            'role_id' => $adminRole->id,
        ]);
        $rosa->puestosAutorizados()->sync([$p1->id, $p2->id, $p3->id]);

        $vendedoras = [
            ['Valeria Quispe', 'vendedora1@tiendaangelas.pe', [$p1->id, $p2->id]],
            ['Carla Mendoza', 'vendedora2@tiendaangelas.pe', [$p2->id, $p3->id]],
            ['Diana Torres', 'vendedora3@tiendaangelas.pe', [$p3->id, $p1->id]],
        ];
        foreach ($vendedoras as [$nombre, $email, $puestosIds]) {
            $u = User::firstOrCreate(['email' => $email], [
                'nombre' => $nombre,
                'password' => Hash::make('VentaAngelas2026!'),
                'role_id' => $sellerRole->id,
            ]);
            $u->puestosAutorizados()->sync($puestosIds);
        }

        // 4. Métodos de pago (FRQ-38..41)
        MetodoPago::firstOrCreate(['nombre' => 'Efectivo'], ['es_efectivo' => true, 'activo' => true]);
        MetodoPago::firstOrCreate(['nombre' => 'Yape'], ['es_efectivo' => false, 'activo' => true]);
        MetodoPago::firstOrCreate(['nombre' => 'Plin'], ['es_efectivo' => false, 'activo' => true]);
        MetodoPago::firstOrCreate(['nombre' => 'Transferencia'], ['es_efectivo' => false, 'activo' => true]);

        // 5. Stock Mínimo General (FRQ-22)
        StockMinimo::firstOrCreate(['nivel' => 'general'], ['cantidad_minima' => 2]);

        // 6. Categorías, Atributos y Proveedores
        $catBlusas = Categoria::firstOrCreate(['nombre' => 'Blusas']);
        $catPantalones = Categoria::firstOrCreate(['nombre' => 'Pantalones']);
        $catVestidos = Categoria::firstOrCreate(['nombre' => 'Vestidos']);
        $catAbrigos = Categoria::firstOrCreate(['nombre' => 'Abrigos']);

        $attrTalla = Atributo::firstOrCreate(['nombre' => 'Talla']);
        foreach (['S', 'M', 'L', 'XL'] as $v) {
            AtributoValor::firstOrCreate(['atributo_id' => $attrTalla->id, 'valor' => $v]);
        }

        $prov1 = Proveedor::firstOrCreate(['nombre' => 'Textiles Lima Moda SAC'], [
            'ruc_o_doc' => '20601234561', 'contacto' => '952110220', 'condiciones_pago' => 'Contado / 15 días'
        ]);
        $prov2 = Proveedor::firstOrCreate(['nombre' => 'Confecciones Gamarra Elite'], [
            'ruc_o_doc' => '20609876543', 'contacto' => '952330440', 'condiciones_pago' => 'Contado'
        ]);

        // 7. Productos, Variantes, Costos y Existencias por Puesto
        $catalogo = [
            ['ANG-101', 'Blusa Satinada Cuello V Valeria', $catBlusas->id, 'Vino Borgoña', 'Satén Premium', 38.00, 65.00, 95.00, 79.90, $prov1->id, [6,1,2, 4,5,3, 2,0,4]],
            ['ANG-102', 'Pantalón Palazzo Tiro Alto Camila', $catPantalones->id, 'Negro Clásico', 'Crepé Sastrero', 52.00, 89.00, 130.00, 109.90, $prov2->id, [5,2,0, 3,1,1, 4,6,3]],
            ['ANG-103', 'Vestido Midi Floral Sofía', $catVestidos->id, 'Rosa Palo', 'Chifón Forrado', 58.00, 95.00, 145.00, 125.00, $prov1->id, [4,5,4, 3,4,2, 5,3,3]],
            ['ANG-104', 'Blazer Estructurado Antonella', $catAbrigos->id, 'Beige Arena', 'Lino Sastrero', 68.00, 115.00, 165.00, 139.90, $prov1->id, [3,4,1, 0,0,0, 2,3,2]],
        ];

        foreach ($catalogo as [$cod, $nom, $catId, $color, $mat, $costo, $pMin, $pMax, $pSug, $provId, $st]) {
            $prod = Producto::firstOrCreate(['codigo' => $cod], [
                'nombre' => $nom, 'categoria_id' => $catId, 'modelo' => 'Boutique 2026',
                'material' => $mat, 'temporada' => 'Todo el año',
                'precio_sugerido' => $pSug, 'precio_minimo' => $pMin, 'precio_maximo' => $pMax,
            ]);
            $prod->proveedores()->syncWithoutDetaching([$provId => ['precio_acordado' => $costo]]);

            $tallas = ['S', 'M', 'L'];
            foreach ($tallas as $idx => $talla) {
                $var = Variante::firstOrCreate(['sku' => "{$cod}-{$talla}"], [
                    'producto_id' => $prod->id, 'talla' => $talla, 'color' => $color
                ]);
                CostoVariante::firstOrCreate(
                    ['variante_id' => $var->id, 'vigente_desde' => '2026-01-01'],
                    ['costo_unitario' => $costo, 'registrado_por' => $rosa->id]
                );
                $puestosList = [$p1, $p2, $p3];
                foreach ($puestosList as $pIdx => $puesto) {
                    $saldo = $st[$pIdx * 3 + $idx];
                    Existencia::firstOrCreate(['variante_id' => $var->id, 'puesto_id' => $puesto->id], [
                        'saldo' => $saldo,
                        'reservado' => 0,
                        'primer_ingreso_en' => $cod === 'ANG-103' ? now()->subDays(12) : now()->subDays(3),
                    ]);
                }
            }
        }

        // 8. Cámaras CCTV (CU-037 / FRQ-83)
        CamaraCctv::firstOrCreate(['puesto_id' => $p1->id, 'nombre' => 'Cámara Caja Stand 12'], ['url_visor' => 'https://cctv-provider.local/view/puesto-1']);
        CamaraCctv::firstOrCreate(['puesto_id' => $p2->id, 'nombre' => 'Cámara Principal Stand 28'], ['url_visor' => 'https://cctv-provider.local/view/puesto-2']);
        CamaraCctv::firstOrCreate(['puesto_id' => $p3->id, 'nombre' => 'Cámara Boulevard Stand 05'], ['url_visor' => 'https://cctv-provider.local/view/puesto-3']);
    }
}
