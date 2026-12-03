<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * php artisan db:seed
     * (o php artisan migrate:fresh --seed para empezar de cero)
     *
     * Carga el administrador y todo el contenido de la web. Cada seeder es
     * idempotente: si ya hay datos de su tipo, no los toca.
     */
    public function run(): void
    {
        $this->call([
            AdminUserSeeder::class,
            HeaderSeeder::class,
            FooterSeeder::class,
            NavSeeder::class,
            SeccionSeeder::class,
            TallerSeeder::class,
            GaleriaSeeder::class,
            SeoSeeder::class,
        ]);

        // Usuario de pruebas (sin acceso al panel) solo en local.
        if (app()->isLocal()) {
            User::firstOrCreate(
                ['email' => 'a@a.com'],
                User::factory()->make(['name' => 'Ezra test', 'email' => 'a@a.com'])->getAttributes(),
            );
        }
    }
}
