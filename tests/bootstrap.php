<?php

declare(strict_types=1);

use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__).'/vendor/autoload.php';

// PHPUnit doesn't go through the Symfony runtime, so honour its disable_dotenv option here:
// in a container every variable comes from compose.yaml, never from .env* files.
$runtimeOptions = json_decode((string) (getenv('APP_RUNTIME_OPTIONS') ?: '{}'), true, flags: \JSON_THROW_ON_ERROR);

if (!($runtimeOptions['disable_dotenv'] ?? false)) {
    new Dotenv()->bootEnv(dirname(__DIR__).'/.env');
}

if ($_SERVER['APP_DEBUG'] ?? false) {
    umask(0o000);
}
