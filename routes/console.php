<?php

use Illuminate\Support\Facades\Schedule;

// Cada hora y no una vez al día: si el correo falla, se reintenta. Lo ya avisado no se repite.
Schedule::command('pagos:recordar')->hourly()->between('8:00', '20:00')->withoutOverlapping();
