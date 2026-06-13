<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/schema_migrations.php';
require_once __DIR__ . '/db_health.php';

db_health_repair($mysqli);

header('Content-Type: text/plain; charset=utf-8');
echo "Schema migration completed.\n";