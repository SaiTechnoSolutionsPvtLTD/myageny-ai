<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Minishlink\WebPush\VAPID;

class GenerateVapidKeysCommand extends Command
{
    protected $signature = 'push:vapid-keys {--write : Write the generated keys to the .env file}';

    protected $description = 'Generate VAPID public and private keys for Web Push notifications';

    public function handle(): int
    {
        if (PHP_OS_FAMILY === 'Windows' && ! getenv('OPENSSL_CONF')) {
            $phpDir = dirname(PHP_BINARY);
            foreach ([
                $phpDir . DIRECTORY_SEPARATOR . 'extras' . DIRECTORY_SEPARATOR . 'ssl' . DIRECTORY_SEPARATOR . 'openssl.cnf',
                $phpDir . DIRECTORY_SEPARATOR . 'extras' . DIRECTORY_SEPARATOR . 'openssl' . DIRECTORY_SEPARATOR . 'openssl.cnf',
            ] as $candidate) {
                if (file_exists($candidate)) {
                    putenv('OPENSSL_CONF=' . $candidate);
                    break;
                }
            }
        }

        $keys = VAPID::createVapidKeys();

        if ($this->option('write')) {
            $envPath = base_path('.env');
            if (! file_exists($envPath)) {
                $this->error('.env file not found.');
                return self::FAILURE;
            }

            $content = file_get_contents($envPath);
            $content = $this->setEnvValue($content, 'VAPID_PUBLIC_KEY', $keys['publicKey']);
            $content = $this->setEnvValue($content, 'VAPID_PRIVATE_KEY', $keys['privateKey']);
            file_put_contents($envPath, $content);

            $this->info('VAPID keys written to .env successfully.');
        }

        $this->line('VAPID_PUBLIC_KEY=' . $keys['publicKey']);
        $this->line('VAPID_PRIVATE_KEY=' . $keys['privateKey']);

        return self::SUCCESS;
    }

    private function setEnvValue(string $content, string $key, string $value): string
    {
        $pattern = '/^' . preg_quote($key, '/') . '=.*$/m';
        $line = $key . '=' . $value;

        if (preg_match($pattern, $content)) {
            return (string) preg_replace($pattern, $line, $content);
        }

        return rtrim($content) . PHP_EOL . $line . PHP_EOL;
    }
}
