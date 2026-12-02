<?php

namespace App\Support;

use InvalidArgumentException;
use RuntimeException;

class LocalServer
{
    public static function options(array $arguments): array
    {
        $options = ['port' => 8081, 'check' => false, 'setup' => true];
        for ($index = 0; $index < count($arguments); $index++) {
            $argument = $arguments[$index];
            if ($argument === '--check') {
                $options['check'] = true;
            } elseif ($argument === '--no-setup') {
                $options['setup'] = false;
            } elseif ($argument === '--port' || str_starts_with($argument, '--port=')) {
                $value = $argument === '--port' ? ($arguments[++$index] ?? '') : substr($argument, 7);
                if (! ctype_digit((string) $value) || (int) $value < 1024 || (int) $value > 65535) {
                    throw new InvalidArgumentException('Port must be a number between 1024 and 65535.');
                }
                $options['port'] = (int) $value;
            } else {
                throw new InvalidArgumentException('Unknown option: '.$argument);
            }
        }

        return $options;
    }

    public static function availablePort(int $preferred, int $attempts = 20): int
    {
        // Refused connections and busy binds are expected during discovery.
        set_error_handler(static fn () => true, E_WARNING);
        try {
            for ($port = $preferred; $port <= min(65535, $preferred + $attempts - 1); $port++) {
                // Windows can allow a reused bind even while another listener is active.
                $listener = stream_socket_client('tcp://127.0.0.1:'.$port, $connectionCode, $connectionError, 0.15);
                if ($listener !== false) {
                    fclose($listener);

                    continue;
                }
                $socket = stream_socket_server('tcp://127.0.0.1:'.$port, $errorCode, $error);
                if ($socket !== false) {
                    fclose($socket);

                    return $port;
                }
            }
        } finally {
            restore_error_handler();
        }

        throw new RuntimeException('No available local port. Run start_server.bat --port=8090 to try another range.');
    }

    public static function phpOptions(): array
    {
        return extension_loaded('gd') ? [] : ['-d', 'extension=gd'];
    }

    public static function command(array $arguments, string $workingDirectory): int
    {
        $process = proc_open(
            array_merge([PHP_BINARY], self::phpOptions(), $arguments),
            [0 => STDIN, 1 => STDOUT, 2 => STDERR],
            $pipes,
            $workingDirectory,
            null,
            ['bypass_shell' => true],
        );
        if (! is_resource($process)) {
            throw new RuntimeException('Unable to start PHP. Check your PHP installation.');
        }

        return proc_close($process);
    }
}
