<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;

Artisan::command('tucontrol:admin {email : Correo de un usuario registrado}', function (): int {
    $user = User::where('email', Str::lower(trim($this->argument('email'))))->first();
    if (! $user) {
        $this->error('No hay un usuario registrado con ese correo.');
        return 1;
    }
    $user->forceFill(['role' => 'admin'])->save();
    $this->info('Rol de administrador asignado.');
    return 0;
})->purpose('Asignar el rol administrador desde la consola del servidor');
