<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(CatalogoSeeder::class);

        // Usuarios de ejemplo: en desarrollo, o en un despliegue de demostración con DEMO_USUARIOS=true.
        // Nunca en el servidor real de la institución.
        if (app()->environment('local', 'testing') || config('app.demo_usuarios')) {
            $this->call(DemoSeeder::class);
        }
    }
}
