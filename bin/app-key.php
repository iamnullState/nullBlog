<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

require_once dirname(__DIR__) . '/src/Config/bootstrap.php';

use App\Core\AppKey;

$write = in_array('--write', $argv, true) || in_array('-w', $argv, true);
$key = AppKey::generate();

if ($write) {
    AppKey::upsertEnvKey('APP_KEY', $key);
    echo "Updated APP_KEY in .env (0600)." . PHP_EOL;
    echo "APP_KEY={$key}" . PHP_EOL;
    exit(0);
}

echo "APP_KEY={$key}" . PHP_EOL;
echo PHP_EOL . "Add the line above to your .env file, or run: php bin/app-key.php --write" . PHP_EOL;
