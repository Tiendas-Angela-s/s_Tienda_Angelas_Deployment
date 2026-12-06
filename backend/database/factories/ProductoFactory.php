<?php

namespace Database\Factories;

use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductoFactory extends Factory
{
    protected $model = Producto::class;

    public function definition(): array
    {
        return [
            'codigo' => 'ANG-' . $this->faker->unique()->numberBetween(200, 999),
            'nombre' => $this->faker->words(3, true),
            'categoria_id' => Categoria::first()?->id ?? 1,
            'modelo' => 'Clásico',
            'material' => 'Algodón Pima',
            'temporada' => 'Todo el año',
            'precio_sugerido' => 89.90,
            'precio_minimo' => 70.00,
            'precio_maximo' => 110.00,
            'activo' => true,
        ];
    }
}
