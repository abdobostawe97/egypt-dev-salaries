<?php

declare(strict_types=1);

use EgyptDevSalaries\Validator;

require __DIR__ . '/../bootstrap.php';

$path = $argv[1] ?? __DIR__ . '/../data/salaries.csv';
$result = Validator::parseCsv($path);

if ($result['errors'] !== []) {
    fwrite(STDERR, "Invalid data in {$path}:\n");

    foreach ($result['errors'] as $error) {
        fwrite(STDERR, "  - {$error}\n");
    }

    exit(1);
}

printf("%s: %d valid rows\n", $path, count($result['rows']));
