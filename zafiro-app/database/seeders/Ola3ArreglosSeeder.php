<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class Ola3ArreglosSeeder extends Seeder
{
    
    public function run(): void
    {

        $this->call([
            ArregloSeeder::class,
            VarianteArregloSeeder::class,
            RecetaItemSeeder::class,
        ]); 
    }
}
