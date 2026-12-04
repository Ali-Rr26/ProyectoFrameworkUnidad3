<?php

use Illuminate\Support\Facades\Route;

// El backend es solo API: la interfaz vive en el proyecto frontend.
Route::get('/', fn () => response()->json([
    'name' => config('app.name'),
    'api' => url('/api'),
]));
