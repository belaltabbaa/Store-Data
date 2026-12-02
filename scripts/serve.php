<?php

// This launcher only starts this app's PHP server. It never controls Apache or MySQL.
use App\Support\LocalServer;

$basePath = dirname(__DIR__);
chdir($basePath);
if (! is_file($basePath.'/vendor/autoload.php')) {
    fwrite(STDERR, "Dependencies are missing. Run composer install first.\n");
    exit(1);
}
require $basePath.'/vendor/autoload.php';

try {
    $options = LocalServer::options(array_slice($argv, 1));
    $port = LocalServer::availablePort($options['port']);
    $url = 'http://127.0.0.1:'.$port;
    if (PHP_VERSION_ID < 80200) {
        throw new RuntimeException('PHP 8.2 or newer is required.');
    }
    // Check the selected runtime, including the GD override, before changing anything.
    $platform = LocalServer::command(['-r', '$missing=array_filter(["pdo_sqlite","gd","mbstring","dom","zip"],fn($ext)=>!extension_loaded($ext)); if($missing){fwrite(STDERR,"Missing PHP extensions: ".implode(", ",$missing).PHP_EOL); exit(1);}'], $basePath);
    if ($platform !== 0) {
        throw new RuntimeException('Required PHP extensions are missing in the selected runtime.');
    }
    if ($options['check']) {
        echo json_encode(['php' => PHP_BINARY, 'version' => PHP_VERSION, 'preferred_port' => $options['port'], 'port' => $port, 'url' => $url, 'php_options' => LocalServer::phpOptions()], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL;
        exit(0);
    }
    $createdEnvironment = false;
    if (! is_file($basePath.'/.env')) {
        if (! copy($basePath.'/.env.example', $basePath.'/.env')) {
            throw new RuntimeException('Could not create the local environment file.');
        }
        $createdEnvironment = true;
    }
    if (! is_file($basePath.'/database/database.sqlite')) {
        touch($basePath.'/database/database.sqlite');
    }
    // Set this process's URL without rewriting configuration used by Apache/Laragon.
    putenv('APP_URL='.$url);
    $_ENV['APP_URL'] = $_SERVER['APP_URL'] = $url;
    if ($options['setup']) {
        $commands = $createdEnvironment ? [['key:generate']] : [];
        $commands = array_merge($commands, [['config:clear'], ['migrate', '--force'], ['db:seed', '--force']]);
        foreach ($commands as $command) {
            if (LocalServer::command(array_merge(['artisan'], $command), $basePath) !== 0) {
                throw new RuntimeException('Setup stopped. Review the error above; the server was not started.');
            }
        }
    }
    if ($port !== $options['port']) {
        echo 'Port '.$options['port'].' is in use. Using '.$port.' instead.'.PHP_EOL;
    }
    echo PHP_EOL.'PHP: '.PHP_BINARY.PHP_EOL;
    echo 'Open '.$url.PHP_EOL;
    echo 'XAMPP/Laragon Apache and MySQL services are unchanged.'.PHP_EOL;
    echo 'Keep this window open. Press Ctrl+C to stop this server.'.PHP_EOL.PHP_EOL;
    exit(LocalServer::command(['-S', '127.0.0.1:'.$port, '-t', $basePath.'/public', $basePath.'/server.php'], $basePath));
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage().PHP_EOL);
    exit(1);
}
