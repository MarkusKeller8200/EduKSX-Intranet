<?php

namespace App\Console\Commands;

use App\Models\Module;
use App\Modules\ModuleConnector;
use Illuminate\Console\Command;

class CheckModulesCommand extends Command
{
    protected $signature = 'intranet:module-pruefen';

    protected $description = 'Steckbriefe der verbundenen EduKSX-Module neu lesen (stündlich)';

    public function handle(ModuleConnector $connector): int
    {
        foreach (Module::query()->where('is_active', true)->get() as $module) {
            $error = $connector->probe($module);
            $module->save();
            $this->line("{$module->module_key}: ".($error ?? 'in Ordnung'));
        }

        return self::SUCCESS;
    }
}
