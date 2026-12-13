<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();


Artisan::command('wms:token {email} {name} {abilities*} {--days=30}', function () {
    $user = \App\Models\User::where('email', $this->argument('email'))->first();
    $days = filter_var($this->option('days'), FILTER_VALIDATE_INT);
    $abilities = array_values(array_unique($this->argument('abilities')));
    if (!$user || !$days || $days < 1 || $days > 90 || !$abilities) { $this->error('Usuario, duración (1–90 días) o permisos inválidos.'); return 1; }
    foreach ($abilities as $ability) {
        if ($ability === '*' || !\Spatie\Permission\Models\Permission::where('name',$ability)->exists() || !$user->can($ability)) { $this->error('Los permisos solicitados deben existir y pertenecer al usuario.'); return 1; }
    }
    $token = $user->createToken($this->argument('name'), $abilities, now()->addDays($days));
    $this->line('Copiá el token ahora; no se volverá a mostrar:');
    $this->line($token->plainTextToken);
})->purpose('Crear token API WMS con permisos y vencimiento');
