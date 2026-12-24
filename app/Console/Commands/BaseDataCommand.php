<?php

namespace App\Console\Commands;

use App\Support\BaseData;
use Illuminate\Console\Command;

class BaseDataCommand extends Command
{
    protected $signature = 'intranet:grundbestand';

    protected $description = 'Gruppen, Kategorien, Standort, Notfallnummern und Startseiten des Handbuchs anlegen, soweit sie fehlen';

    public function handle(BaseData $data): int
    {
        foreach ($data->install() as $label => $count) {
            $this->line("{$label}: {$count} neu");
        }

        return self::SUCCESS;
    }
}
