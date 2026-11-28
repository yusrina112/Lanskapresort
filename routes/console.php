<?php

use Illuminate\Support\Facades\Schedule;

// Lepas unit yang holdnya habis & tandai tagihan terlambat
Schedule::command('lanskap:daily-maintenance')->dailyAt('08:00');
