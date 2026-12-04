<?php

return [

    // URL de la SPA: enlaces de los correos (recuperación de contraseña).
    'frontend_url' => rtrim((string) env('FRONTEND_URL', 'http://localhost:5173'), '/'),

    // Superadmin inicial creado por el seeder (spec §4.9.1). Nunca por la API.
    'superadmin' => [
        'nombre' => env('SUPERADMIN_NOMBRE', 'Administración de la plataforma'),
        'email' => env('SUPERADMIN_EMAIL', 'superadmin@cafeterias.test'),
        'password' => env('SUPERADMIN_PASSWORD'),
    ],

    // Contraseña de los usuarios de demostración (EmpresasDemoSeeder). Solo local.
    'demo_password' => env('DEMO_PASSWORD', 'Cafeteria2026'),

    // Horario por defecto de una empresa nueva (spec §1.4); se edita por empresa.
    'horario_por_defecto' => [
        'apertura' => '08:00',
        'cierre' => '19:00',
    ],

    'zona_horaria_por_defecto' => 'America/Guayaquil',

];
