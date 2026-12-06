<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('metodos_pago', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 60)->unique(); // Efectivo, Yape, Plin, Transferencia
            $table->boolean('es_efectivo')->default(false);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        // FRQ-51 / Sección 11.3: Cliente opcional con datos mínimos
        Schema::create('clientes', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 120);
            $table->string('contacto', 60)->nullable(); // teléfono o dato único de contacto
            $table->string('finalidad', 160)->nullable();
            $table->timestamps();
            $table->index('contacto');
        });

        // FRQ-42 / CU-023: Solo una caja abierta por puesto
        Schema::create('cajas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('puesto_id')->constrained('puestos');
            $table->foreignId('usuario_apertura_id')->constrained('users');
            $table->foreignId('usuario_cierre_id')->nullable()->constrained('users');
            $table->enum('estado', ['abierta', 'cerrada'])->default('abierta');
            $table->decimal('efectivo_inicial', 10, 2);
            $table->decimal('efectivo_esperado', 10, 2)->nullable();
            $table->decimal('efectivo_contado', 10, 2)->nullable();
            $table->decimal('diferencia', 10, 2)->nullable();
            $table->string('observacion_cierre', 255)->nullable();
            $table->json('resumen_medios_pago')->nullable();
            $table->timestamp('abierta_en');
            $table->timestamp('cerrada_en')->nullable();
            $table->timestamps();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("CREATE UNIQUE INDEX uq_caja_abierta_por_puesto ON cajas (puesto_id) WHERE estado = 'abierta'");
        }

        // FRQ-43, FRQ-44 / CU-024: Movimientos manuales y gastos de negocio
        Schema::create('movimientos_caja', function (Blueprint $table) {
            $table->id();
            $table->foreignId('caja_id')->constrained('cajas');
            $table->foreignId('puesto_id')->constrained('puestos');
            $table->foreignId('metodo_pago_id')->constrained('metodos_pago');
            $table->enum('tipo', ['ingreso_manual', 'egreso_manual', 'gasto_negocio']);
            $table->string('clasificacion', 80)->nullable(); // solo gastos del negocio
            $table->string('concepto', 200);
            $table->decimal('importe', 10, 2);
            $table->foreignId('usuario_id')->constrained('users');
            $table->timestamp('registrado_en');
            $table->timestamps();
        });

        // FRQ-85 / CU-045: Promociones por producto o variante
        Schema::create('promociones', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 120);
            $table->enum('alcance', ['producto', 'variante']);
            $table->foreignId('producto_id')->nullable()->constrained('productos');
            $table->foreignId('variante_id')->nullable()->constrained('variantes');
            $table->enum('tipo', ['porcentaje', 'monto_fijo']);
            $table->decimal('valor', 10, 2);
            $table->date('fecha_inicio');
            $table->date('fecha_fin');
            $table->boolean('activa')->default(true);
            $table->timestamps();
        });

        // Ventas con clave de operación idempotente (PC-02 / Sección 8.3)
        Schema::create('ventas', function (Blueprint $table) {
            $table->id();
            $table->string('clave_operacion', 80)->unique();
            $table->foreignId('puesto_id')->constrained('puestos');
            $table->foreignId('sesion_operativa_id')->constrained('sesiones_operativas');
            $table->foreignId('caja_id')->constrained('cajas');
            $table->foreignId('usuario_id')->constrained('users');
            $table->foreignId('metodo_pago_id')->constrained('metodos_pago');
            $table->string('metodo_pago_nombre', 60); // conserva histórico si se desactiva
            $table->foreignId('cliente_id')->nullable()->constrained('clientes');
            $table->foreignId('promocion_id')->nullable()->constrained('promociones');
            $table->enum('tipo_beneficio', ['ninguno', 'porcentaje', 'monto_fijo', 'promocion'])->default('ninguno');
            $table->decimal('valor_beneficio', 10, 2)->default(0);
            $table->decimal('subtotal', 10, 2);
            $table->decimal('descuento_total', 10, 2)->default(0);
            $table->decimal('total', 10, 2);
            $table->boolean('tiene_precio_inusual')->default(false);
            $table->timestamp('confirmada_en');
            $table->timestamps();
        });

        Schema::create('venta_detalles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venta_id')->constrained('ventas')->cascadeOnDelete();
            $table->foreignId('variante_id')->constrained('variantes');
            $table->integer('cantidad');
            $table->decimal('precio_sugerido', 10, 2);
            $table->decimal('precio_unitario', 10, 2);
            $table->decimal('descuento_linea', 10, 2)->default(0);
            $table->decimal('subtotal_neto', 10, 2);
            $table->decimal('costo_unitario_historico', 10, 2)->nullable(); // FRQ-13
            $table->boolean('precio_fuera_rango')->default(false);
            $table->timestamps();
        });

        // FRQ-35..37 / CU-022: Correcciones auditadas
        Schema::create('venta_correcciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venta_id')->constrained('ventas');
            $table->foreignId('responsable_id')->constrained('users');
            $table->string('motivo', 250);
            $table->json('valores_anteriores');
            $table->json('valores_nuevos');
            $table->unsignedInteger('version_nota');
            $table->timestamp('corregida_en');
            $table->timestamps();
        });

        // FRQ-49..50 / CU-025: Nota de venta con correlativo único y versiones
        Schema::create('notas_venta', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venta_id')->unique()->constrained('ventas');
            $table->string('correlativo', 30)->unique(); // NV-000001
            $table->unsignedInteger('version_actual')->default(1);
            $table->json('contenido_snapshot');
            $table->timestamps();
        });

        Schema::create('nota_venta_versiones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nota_venta_id')->constrained('notas_venta')->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->json('contenido_snapshot');
            $table->timestamp('generada_en');
            $table->unique(['nota_venta_id', 'version']);
        });

        // FRQ-22 / CU-027: Precedencia variante > producto > categoria > general
        Schema::create('stock_minimos', function (Blueprint $table) {
            $table->id();
            $table->enum('nivel', ['variante', 'producto', 'categoria', 'general']);
            $table->foreignId('variante_id')->nullable()->constrained('variantes');
            $table->foreignId('producto_id')->nullable()->constrained('productos');
            $table->foreignId('categoria_id')->nullable()->constrained('categorias');
            $table->unsignedInteger('cantidad_minima');
            $table->timestamps();
        });

        // FRQ-23, FRQ-24, FRQ-81, FRQ-82 / CU-014, CU-015
        Schema::create('alertas', function (Blueprint $table) {
            $table->id();
            $table->enum('tipo', ['agotamiento', 'stock_bajo', 'estancamiento']);
            $table->foreignId('puesto_id')->nullable()->constrained('puestos');
            $table->foreignId('producto_id')->constrained('productos');
            $table->foreignId('variante_id')->nullable()->constrained('variantes');
            $table->boolean('prioridad_talla_clave')->default(false); // Tallas M y L
            $table->enum('estado', ['activa', 'cerrada'])->default('activa');
            $table->string('mensaje', 240);
            $table->timestamp('detectada_en');
            $table->timestamp('cerrada_en')->nullable();
            $table->timestamps();
        });

        // FRQ-68, FRQ-69 / CU-020: Operaciones inusuales
        Schema::create('operaciones_inusuales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venta_id')->constrained('ventas');
            $table->foreignId('puesto_id')->constrained('puestos');
            $table->foreignId('responsable_id')->constrained('users');
            $table->decimal('importe', 10, 2);
            $table->string('motivo', 240);
            $table->timestamp('registrada_en');
            $table->timestamps();
        });

        // FRQ-63..65 / NFRQ-06 / CU-035: Auditoría obligatoria
        Schema::create('auditoria_eventos', function (Blueprint $table) {
            $table->id();
            $table->string('tipo', 60); // venta, correccion, transferencia, caja, inventario, seguridad
            $table->string('operacion', 80);
            $table->foreignId('usuario_id')->nullable()->constrained('users');
            $table->foreignId('puesto_id')->nullable()->constrained('puestos');
            $table->string('referencia_tipo', 60)->nullable();
            $table->unsignedBigInteger('referencia_id')->nullable();
            $table->json('detalle')->nullable();
            $table->timestamp('ocurrido_en');
            $table->index(['tipo', 'ocurrido_en']);
            $table->index(['usuario_id', 'puesto_id']);
        });

        // FRQ-83 / CU-037 / NFRQ-07: Cámaras CCTV por puesto
        Schema::create('camaras_cctv', function (Blueprint $table) {
            $table->id();
            $table->foreignId('puesto_id')->constrained('puestos');
            $table->string('nombre', 100);
            $table->string('url_visor', 255);
            $table->enum('mecanismo', ['enlace_externo', 'visor_autorizado'])->default('enlace_externo');
            $table->boolean('activa')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('camaras_cctv');
        Schema::dropIfExists('auditoria_eventos');
        Schema::dropIfExists('operaciones_inusuales');
        Schema::dropIfExists('alertas');
        Schema::dropIfExists('stock_minimos');
        Schema::dropIfExists('nota_venta_versiones');
        Schema::dropIfExists('notas_venta');
        Schema::dropIfExists('venta_correcciones');
        Schema::dropIfExists('venta_detalles');
        Schema::dropIfExists('ventas');
        Schema::dropIfExists('promociones');
        Schema::dropIfExists('movimientos_caja');
        Schema::dropIfExists('cajas');
        Schema::dropIfExists('clientes');
        Schema::dropIfExists('metodos_pago');
    }
};
