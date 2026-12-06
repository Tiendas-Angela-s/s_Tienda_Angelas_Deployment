<?php

use Illuminate\Support\Facades\Schedule;

// NFRQ-04: Respaldo automático cada 24 horas en destino separado
Schedule::command('angelas:backup-database')->dailyAt('02:00');

// CU-015 / FRQ-82: Evaluación diaria de estancamiento (> 7 días sin ventas)
Schedule::command('angelas:evaluar-estancamiento')->dailyAt('06:30');
