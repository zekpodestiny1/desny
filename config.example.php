<?php
// Copy this file to config.php and enter your hosting database details.
return [
    'db' => [
        'host' => 'localhost',
        'name' => 'YOUR_DATABASE_NAME',
        'user' => 'YOUR_DATABASE_USER',
        'pass' => 'YOUR_DATABASE_PASSWORD',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'name' => 'DESNY',
        'base_url' => 'https://your-domain.com',
        'timezone' => 'Africa/Lagos',
        'session_name' => 'DESNYSESSID',
    ],
    'ai' => [
        'provider' => 'openrouter',
        'api_key' => 'PUT_OPENROUTER_API_KEY_HERE',
        'model' => 'openai/gpt-4o-mini',
    ],
];
