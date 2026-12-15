<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;

class PreparePortableModeCommand extends Command
{
    protected $signature = 'finance:prepare-portable';

    protected $description = 'Crea el archivo SQLite local (database/database.sqlite) listo para ejecutar sin MySQL/XAMPP.';

    public function handle(): int
    {
        $sqlitePath = database_path('database.sqlite');

        if (! file_exists($sqlitePath)) {
            touch($sqlitePath);
            $this->info("Archivo SQLite creado en: {$sqlitePath}");
        } else {
            $this->line("El archivo SQLite ya existe en: {$sqlitePath}");
        }

        $this->line('Para usar modo portable sin MySQL, configura DB_CONNECTION=sqlite en tu .env y ejecuta: php artisan migrate --seed');

        return self::SUCCESS;
    }
}
