<?php

namespace App\Console;

use Illuminate\Foundation\Console\ServeCommand;
use Symfony\Component\Process\Process;

class LocalServeCommand extends ServeCommand
{
    private ?Process $worker = null;

    public function handle()
    {
        // Laravel's signal handler exits directly on Ctrl+C.
        register_shutdown_function(fn () => $this->worker?->stop(15));

        return parent::handle();
    }

    protected function startProcess($hasEnvironment)
    {
        // Also runs when Laravel reloads .env or retries on another port.
        $this->worker?->stop(15);
        $server = parent::startProcess($hasEnvironment);

        if (config('queue.default') === 'database') {
            $command = [PHP_BINARY, 'artisan', 'queue:work', '--sleep=2', '--timeout=60'];
            if ($env = $this->option('env')) {
                $command[] = '--env='.$env;
            }

            // Match the server's environment so edited .env values are read afresh.
            $this->worker = new Process($command, base_path(), $server->getEnv());
            $this->worker->setTimeout(null)->disableOutput()->start();
            $this->components->info('Starting the email and WhatsApp queue worker.');
        }

        return $server;
    }
}
