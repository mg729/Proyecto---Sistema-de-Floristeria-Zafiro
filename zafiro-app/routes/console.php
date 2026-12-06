<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// I4 - cancela los pedidos que pasaron su plazo de pago (en producción corre con el cron de schedule:run)
Schedule::command('pedidos:cancelar-vencidos')->hourly();
