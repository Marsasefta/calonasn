<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use App\Services\ConversionFunnel;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('conversion:report', function () {
    ['rows' => $rows] = ConversionFunnel::report();
    $this->table(['Tahap dalam 7 hari', 'Pengguna', '% pendaftar'], $rows);
})->purpose('Laporkan konversi tujuh hari untuk pendaftar yang telah diamati minimal tujuh hari');
