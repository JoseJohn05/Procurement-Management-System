<?php
/**
 * Copy this file to config.local.php and adjust for your machine.
 * config.local.php is git-ignored and must never be committed.
 */
return [
    'app' => [
        'name'  => 'Built Environs - Procurement Management System',
        // Fallback for emails/CLI only; web links derive from the current request.
        'url'   => 'http://localhost/Procurement%20Management%20System/',
        'debug'=> true,
    ],
    'db' => [
        'host'    => '127.0.0.1',
        'port'    => 3306,
        'name'    => 'ruth_procurement',
        'user'    => 'root',
        'pass'    => '',
        'charset' => 'utf8mb4',
    ],
    'auth' => [
        'activation_hours' => 24, // one-time setup token lifetime
        'password_min' => 15,
        'password_max' => 128,
    ],
    // SMTP email delivery. Keep enabled=false until a mail server is configured.
    // For local development, Mailpit listens on 127.0.0.1:1025 with no login.
    'mail' => [
        'enabled'   => false,
        'host'      => '127.0.0.1',
        'port'      => 1025,
        'user'      => '',
        'pass'      => '',
        'encryption'=> 'none', // none or tls (STARTTLS)
        'from_email'=> 'noreply@built-environs.mw',
        'from_name' => 'Built Environs Procurement System',
        // Testing: when set, every message is delivered here instead of the real recipient.
        'test_recipient' => '',
    ],
    // Tier 2 is optional. Leave enabled=false until a key is configured.
    'llm' => [
        'enabled' => false,
        'provider'=> 'gemini',
        'model'   => 'gemini-3.5-flash-lite',
        'api_key' => '',
        'timeout' => 30,
    ],
    'ai' => [
        'features' => [
            'bid_compare' => true,
            'request_summary' => true,
            'policy' => true,
            'supplier_summary' => true,
        ],
        'rate_limit_per_hour' => 20,
        'prompt_max_chars' => 6000,
        'response_max_chars' => 6000,
    ],
    'upload' => [
        'max_bytes' => 5242880, // 5 MB
        'allowed'   => ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx'],
    ],
];
