<?php

namespace App\Console\Commands;

use App\Mail\DatabaseBackupMail;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Process\Process;

class BackupDatabase extends Command
{
    protected $signature = 'db:backup';

    protected $description = 'Extrae la base de datos PostgreSQL y la envía por correo electrónico';

    public function handle(): int
    {
        $this->info('Iniciando extracción de Base de Datos...');

        $database = (string) config('database.connections.pgsql.database');
        $username = (string) config('database.connections.pgsql.username');
        $password = (string) config('database.connections.pgsql.password');
        $host     = (string) config('database.connections.pgsql.host');
        $port     = (string) (config('database.connections.pgsql.port') ?: '5432');

        $emailDestination = env('BACKUP_EMAIL_TO') ?: config('mail.from.address');

        if (!$emailDestination) {
            $this->error('Falta definir BACKUP_EMAIL_TO o MAIL_FROM_ADDRESS.');
            return self::FAILURE;
        }

        if ($database === '' || $username === '' || $host === '') {
            $this->error('Falta configuración de conexión PostgreSQL.');
            return self::FAILURE;
        }

        $date = now()->format('Y-m-d');
        $filename = "olimpicsc_backup_{$date}.sql";
        $filepath = storage_path('app/' . $filename);

        $pgDumpPath = env('PG_DUMP_PATH') ?: 'pg_dump';

        // Ejecutar pg_dump sin interpolación de shell y pasando PGPASSWORD solo al proceso hijo
        $process = new Process(
            [$pgDumpPath, '-U', $username, '-h', $host, '-p', $port, '--clean', '--if-exists', '-f', $filepath, $database],
            null,
            ['PGPASSWORD' => $password],
            null,
            300
        );

        $this->info("Ejecutando: {$pgDumpPath}...");
        $process->run();

        if ($process->isSuccessful() && file_exists($filepath)) {
            $this->info("Backup finalizado con éxito. Enviando correo a {$emailDestination}...");

            try {
                Mail::to($emailDestination)->send(new DatabaseBackupMail($filename, $filepath));
                $this->info('Correo enviado exitosamente.');
                Log::info("Backup DB completado y enviado por correo a {$emailDestination}");
            } catch (\Exception $e) {
                $this->error('Error al enviar el correo.');
                Log::error('Falló el envío del Backup DB por correo: ' . $e->getMessage());
            } finally {
                if (file_exists($filepath)) {
                    @unlink($filepath);
                }
            }

            return self::SUCCESS;
        }

        if (file_exists($filepath)) {
            @unlink($filepath);
        }

        $this->error('Falló el comando pg_dump. Código de error: ' . $process->getExitCode());
        Log::error('Falló la creación del Backup DB con pg_dump: ' . $process->getErrorOutput());
        return self::FAILURE;
    }
}
