<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('intranet:aufraeumen')->dailyAt('03:20')->name('intranet-retention')->withoutOverlapping()->onOneServer();
Schedule::command('intranet:module-pruefen')->hourly()->name('intranet-modules')->withoutOverlapping()->onOneServer();
Schedule::command('queue:prune-failed --hours=720')->dailyAt('04:10')->name('intranet-failed-jobs')->onOneServer();
