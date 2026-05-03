<?php
use Illuminate\Support\Facades\Schedule;

// Kirim ringkasan harian setiap malam jam 21:00
Schedule::command('notify:daily-summary')->dailyAt('21:00');

// Cek stok menipis setiap 4 jam
Schedule::command('notify:stock-alert')->everySixHours();
