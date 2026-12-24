<?php

namespace App\Console\Commands;

use App\Privacy\Retention;
use Illuminate\Console\Command;

class CleanUpCommand extends Command
{
    protected $signature = 'intranet:aufraeumen {--vorschau : Nur zählen, nichts löschen}';

    protected $description = 'Nach Ablauf der Aufbewahrung alte Mitteilungen dem Archiv anbieten, Termine, Beiträge, Umfragen und Reservationen löschen, Papierkorb leeren (täglich)';

    public function handle(Retention $retention): int
    {
        foreach ($retention->run((bool) $this->option('vorschau')) as $label => $count) {
            $this->line("{$label}: {$count}");
        }

        return self::SUCCESS;
    }
}
