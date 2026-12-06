<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

class BackupDatabaseCommand extends Command
{
    protected $signature = 'angelas:backup-database';
    protected $description = 'NFRQ-04: Ejecuta respaldo automático diario en destino separado';

    public function handle(): int
    {
        $process = Process::fromShellCommandline('/bin/bash /var/www/html/../infra/respaldos/backup.sh');
        $process->run();
        if (!$process->isSuccessful()) {
            $this->error('Error al ejecutar respaldo: ' . $process->getErrorOutput());
            return self::FAILURE;
        }
        $this->info('Respaldo automático completado correctamente.');
        return self::SUCCESS;
    }
}
