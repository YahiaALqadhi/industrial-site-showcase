<?php

require __DIR__.'/../vendor/autoload.php';

// Override inherited environment values before Laravel can load configuration.
$testEnvironment = [
    'APP_ENV' => 'testing',
    'APP_KEY' => 'base64:'.base64_encode(random_bytes(32)),
    'APP_URL' => 'http://localhost',
    'APP_DEBUG' => 'false',
    'APP_CONFIG_CACHE' => sys_get_temp_dir().'/industrial-tests-'.getmypid().'/config.php',
    'APP_ROUTES_CACHE' => sys_get_temp_dir().'/industrial-tests-'.getmypid().'/routes.php',
    'DB_CONNECTION' => 'sqlite',
    'DB_DATABASE' => ':memory:',
    'DATABASE_URL' => '',
    'DB_FOREIGN_KEYS' => 'true',
    'CACHE_DRIVER' => 'array',
    'SESSION_DRIVER' => 'array',
    'MAIL_MAILER' => 'array',
    'QUEUE_CONNECTION' => 'sync',
    'LOG_CHANNEL' => 'null',
    'BCRYPT_ROUNDS' => '4',
];

foreach ($testEnvironment as $name => $value) {
    putenv($name.'='.$value);
    $_ENV[$name] = $_SERVER[$name] = $value;
}
