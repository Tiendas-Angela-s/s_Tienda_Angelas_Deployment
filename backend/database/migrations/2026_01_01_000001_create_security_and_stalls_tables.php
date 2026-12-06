<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 40)->unique(); // admin | vendedora
            $table->string('nombre', 80)->unique();
            $table->boolean('es_sistema')->default(false);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('permisos', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 80)->unique();
            $table->string('modulo', 60);
            $table->string('descripcion', 200);
            $table->boolean('critico_admin')->default(false); // CU-031 A3
            $table->timestamps();
        });

        Schema::create('role_permiso', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->foreignId('permiso_id')->constrained('permisos')->cascadeOnDelete();
            $table->primary(['role_id', 'permiso_id']);
        });

        Schema::create('puestos', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 20)->unique(); // P-01, P-02, P-03
            $table->string('nombre', 100)->unique();
            $table->string('ubicacion', 160)->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 120);
            $table->string('email', 150)->unique();
            $table->string('password');
            $table->foreignId('role_id')->constrained('roles');
            $table->boolean('activo')->default(true);
            $table->timestamp('bloqueado_hasta')->nullable();
            $table->timestamps();
        });

        // Puestos autorizados por usuario
        Schema::create('user_puesto', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('puesto_id')->constrained('puestos')->cascadeOnDelete();
            $table->primary(['user_id', 'puesto_id']);
        });

        // FRQ-62 / CU-033: Una sola sesión operativa vigente por cuenta
        Schema::create('sesiones_operativas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('puesto_id')->constrained('puestos');
            $table->string('token_hash', 128)->unique();
            $table->enum('estado', ['activa', 'cerrada', 'revocada'])->default('activa');
            $table->timestamp('iniciada_en');
            $table->timestamp('finalizada_en')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'estado']);
        });

        // Índice único parcial PostgreSQL: garantiza 1 sola sesión operativa activa por cuenta
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("CREATE UNIQUE INDEX uq_sesion_activa_por_usuario ON sesiones_operativas (user_id) WHERE estado = 'activa'");
        }

        // FRQ-66 / CU-036: Intentos fallidos sin guardar contraseñas
        Schema::create('intentos_fallidos', function (Blueprint $table) {
            $table->id();
            $table->string('identificador', 150)->index();
            $table->string('ip_origen', 45)->nullable();
            $table->string('motivo', 80); // credenciales_invalidas | cuenta_inactiva | cuenta_bloqueada
            $table->timestamp('registrado_en');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('intentos_fallidos');
        Schema::dropIfExists('sesiones_operativas');
        Schema::dropIfExists('user_puesto');
        Schema::dropIfExists('users');
        Schema::dropIfExists('puestos');
        Schema::dropIfExists('role_permiso');
        Schema::dropIfExists('permisos');
        Schema::dropIfExists('roles');
    }
};
