<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

require_once dirname(__DIR__) . '/src/Config/bootstrap.php';

use App\Config\Database;
use App\Config\Schema;

try {
    $pdo = Database::connection();
    $steps = Schema::migrate($pdo);

    foreach ($steps as $step) {
        echo $step . PHP_EOL;
    }
    echo 'Migration complete.' . PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, 'Migration failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
