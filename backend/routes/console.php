<?php

use Illuminate\Support\Facades\Schedule;

// Servicio `scheduler` de Docker (`schedule:work`). Spec §1.4.
Schedule::command('pedidos:cancelar-vencidos')->everyMinute()->withoutOverlapping();
Schedule::command('reservas:cerrar-vencidas')->everyMinute()->withoutOverlapping();
Schedule::command('sanctum:prune-expired --hours=24')->daily();
