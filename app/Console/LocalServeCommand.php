<?php

namespace App\Console;

use Illuminate\Foundation\Console\ServeCommand;
use Symfony\Component\Process\Exception\ExceptionInterface;
use Symfony\Component\Process\Process;

class LocalServeCommand extends ServeCommand
{
    private ?Process $worker = null;
    private ?Process $scheduler = null;

    private bool $initialized = false;

    public function handle()
    {
        // Laravel may call handle() again when the first port is busy.
        if (! $this->initialized) {
            $this->initialized = true;
            // Laravel's signal handler exits directly on Ctrl+C.
            register_shutdown_function(function () {
                $this->scheduler?->stop(10);
                $this->worker?->stop(15);
            });
            $this->startMailpit();
        }

        return parent::handle();
    }

    private function startMailpit(): void
    {
        // The Windows helper manages only the project's default local WSL .env.
        if ($this->option('env') || ! getenv('WSL_DISTRO_NAME')
            || config('mediora.otp.mailer') !== 'smtp'
            || (int) config('mail.mailers.smtp.port') !== 1025
            || ! preg_match('/^172\.(1[6-9]|2\d|3[01])\.\d+\.\d+$/', config('mail.mailers.smtp.host'))) {
            return;
        }

        $mailpit = new Process([
            'powershell.exe', '-NoProfile', '-NonInteractive', '-ExecutionPolicy', 'Bypass',
            '-File', './scripts/start-mailpit.ps1',
        ], base_path());

        try {
            $mailpit->setTimeout(20)->run();
            if ($mailpit->isSuccessful()) {
                $this->components->info(trim($mailpit->getOutput()));
                return;
            }
        } catch (ExceptionInterface) {
            // Keep the development server available even when Windows interop fails.
        }

        $this->components->warn('Mailpit could not start. Check scripts/start-mailpit.ps1 in Windows PowerShell before testing OTP email.');
    }

    protected function startProcess($hasEnvironment)
    {
        // Also runs when Laravel reloads .env or retries on another port.
        $this->scheduler?->stop(10);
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

            $command = [PHP_BINARY, 'artisan', 'schedule:work'];
            if ($env = $this->option('env')) {
                $command[] = '--env='.$env;
            }
            $this->scheduler = new Process($command, base_path(), $server->getEnv());
            $this->scheduler->setTimeout(null)->disableOutput()->start();
            $this->components->info('Starting the consultation alert scheduler.');
        }

        return $server;
    }
}
