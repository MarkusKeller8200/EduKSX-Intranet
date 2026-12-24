<?php

namespace App\Console\Commands;

use App\Support\DemoData;
use Illuminate\Console\Command;

class DemoCommand extends Command
{
    protected $signature = 'intranet:demo';

    protected $description = 'Beispielinhalte mit erfundenen Angaben anlegen (nur einmal und nie in Produktion)';

    public function handle(DemoData $demo): int
    {
        if (app()->isProduction()) {
            $this->error('In Produktion gibt es keine Beispieldaten.');

            return self::FAILURE;
        }
        $count = $demo->install();
        $this->info($count === 0 ? 'Es gibt schon Mitteilungen, nichts angelegt.' : "{$count} Beispieleinträge angelegt.");

        return self::SUCCESS;
    }
}
