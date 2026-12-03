<?php

namespace Database\Seeders;

use App\Models\SEO\SeoSetting;
use Illuminate\Database\Seeder;

/**
 * SEO global por defecto. Se edita en SEO y marketing → SEO.
 */
class SeoSeeder extends Seeder
{
    public function run(): void
    {
        if (SeoSetting::query()->exists()) {
            return;
        }

        SeoSetting::create([
            'site_name' => 'ExitStudio',
            'title_separator' => '·',
            'default_title' => 'Estudio de artes plásticas en Linares',
            'default_description' => 'Estudio de artes plásticas: óleo, acuarela, acrílico y técnica mixta para adultos e infancias.',
            'robots' => 'index, follow',
        ]);
    }
}
