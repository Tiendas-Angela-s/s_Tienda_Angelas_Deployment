<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('categorias', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100)->unique();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('atributos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 80)->unique(); // talla, color, modelo, material, temporada
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('atributo_valores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('atributo_id')->constrained('atributos')->cascadeOnDelete();
            $table->string('valor', 80);
            $table->boolean('activo')->default(true);
            $table->unique(['atributo_id', 'valor']);
            $table->timestamps();
        });

        Schema::create('proveedores', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 140)->unique();
            $table->string('ruc_o_doc', 30)->nullable();
            $table->string('contacto', 140);
            $table->string('condiciones_pago', 140)->nullable();
            $table->text('notas_precios')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('productos', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 40)->unique();
            $table->string('nombre', 160);
            $table->text('descripcion')->nullable();
            $table->foreignId('categoria_id')->constrained('categorias');
            $table->string('modelo', 100)->nullable();
            $table->string('material', 100)->nullable();
            $table->string('temporada', 80)->nullable();
            $table->decimal('precio_sugerido', 10, 2);
            $table->decimal('precio_minimo', 10, 2)->nullable(); // FRQ-84
            $table->decimal('precio_maximo', 10, 2)->nullable(); // FRQ-84
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE productos ADD CONSTRAINT chk_productos_rango_precio CHECK (precio_minimo IS NULL OR precio_maximo IS NULL OR precio_minimo <= precio_maximo)");
        }

        // Vínculo único por par producto-proveedor (FRQ-12)
        Schema::create('producto_proveedor', function (Blueprint $table) {
            $table->foreignId('producto_id')->constrained('productos')->cascadeOnDelete();
            $table->foreignId('proveedor_id')->constrained('proveedores')->cascadeOnDelete();
            $table->decimal('precio_acordado', 10, 2)->nullable();
            $table->primary(['producto_id', 'proveedor_id']);
        });

        // Variantes: SKU único y combinación (producto_id, talla, color) única (Sección 8.2)
        Schema::create('variantes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('producto_id')->constrained('productos')->cascadeOnDelete();
            $table->string('sku', 60)->unique();
            $table->string('talla', 20); // S, M, L, XL...
            $table->string('color', 60);
            $table->boolean('activo')->default(true);
            $table->unique(['producto_id', 'talla', 'color'], 'uq_variante_producto_talla_color');
            $table->timestamps();
        });

        // Historial de costo unitario por variante con fecha de vigencia (FRQ-13)
        Schema::create('costos_variantes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('variante_id')->constrained('variantes')->cascadeOnDelete();
            $table->decimal('costo_unitario', 10, 2);
            $table->date('vigente_desde');
            $table->foreignId('registrado_por')->constrained('users');
            $table->timestamps();
            $table->index(['variante_id', 'vigente_desde']);
        });

        // Existencia por variante y puesto: disponible = saldo - reservado >= 0
        Schema::create('existencias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('variante_id')->constrained('variantes')->cascadeOnDelete();
            $table->foreignId('puesto_id')->constrained('puestos');
            $table->integer('saldo')->default(0);
            $table->integer('reservado')->default(0);
            $table->timestamp('primer_ingreso_en')->nullable();
            $table->timestamp('ultima_venta_en')->nullable();
            $table->unique(['variante_id', 'puesto_id'], 'uq_existencia_variante_puesto');
            $table->timestamps();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE existencias ADD CONSTRAINT chk_existencias_no_negativas CHECK (saldo >= 0 AND reservado >= 0 AND saldo >= reservado)");
        }

        // Movimientos de inventario (FRQ-14, FRQ-15, FRQ-20, FRQ-32)
        Schema::create('movimientos_inventario', function (Blueprint $table) {
            $table->id();
            $table->foreignId('variante_id')->constrained('variantes');
            $table->foreignId('puesto_id')->constrained('puestos');
            $table->enum('tipo', [
                'ingreso', 'egreso_venta', 'ajuste',
                'transferencia_salida', 'transferencia_entrada', 'correccion_venta'
            ]);
            $table->integer('cantidad'); // positivo o negativo según tipo
            $table->integer('saldo_posterior');
            $table->string('origen_logico', 60); // venta | transferencia | ingreso_manual | ajuste_manual | correccion
            $table->unsignedBigInteger('referencia_id')->nullable();
            $table->string('motivo', 240)->nullable();
            $table->foreignId('responsable_id')->constrained('users');
            $table->timestamp('registrado_en');
            $table->index(['puesto_id', 'registrado_en']);
        });

        // Transferencias entre puestos (FRQ-17, FRQ-18, FRQ-19, CU-011)
        Schema::create('transferencias', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 30)->unique();
            $table->foreignId('puesto_origen_id')->constrained('puestos');
            $table->foreignId('puesto_destino_id')->constrained('puestos');
            $table->foreignId('responsable_origen_id')->constrained('users');
            $table->foreignId('responsable_recepcion_id')->constrained('users');
            $table->enum('estado', ['pendiente', 'completada', 'en_revision', 'cancelada'])->default('pendiente');
            $table->string('motivo_incidencia', 250)->nullable();
            $table->foreignId('resuelto_por')->nullable()->constrained('users');
            $table->timestamp('confirmada_en')->nullable();
            $table->timestamps();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE transferencias ADD CONSTRAINT chk_transferencia_puestos_distintos CHECK (puesto_origen_id <> puesto_destino_id)");
        }

        Schema::create('transferencia_detalles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transferencia_id')->constrained('transferencias')->cascadeOnDelete();
            $table->foreignId('variante_id')->constrained('variantes');
            $table->integer('cantidad_solicitada');
            $table->integer('cantidad_recibida')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transferencia_detalles');
        Schema::dropIfExists('transferencias');
        Schema::dropIfExists('movimientos_inventario');
        Schema::dropIfExists('existencias');
        Schema::dropIfExists('costos_variantes');
        Schema::dropIfExists('variantes');
        Schema::dropIfExists('producto_proveedor');
        Schema::dropIfExists('productos');
        Schema::dropIfExists('proveedores');
        Schema::dropIfExists('atributo_valores');
        Schema::dropIfExists('atributos');
        Schema::dropIfExists('categorias');
    }
};
