<?php

use App\Http\Middleware\MustBeAdminMiddleware;
use Illuminate\Support\Str;

return [

    

    'domain' => env('HORIZON_DOMAIN'),

    

    'path' => env('HORIZON_PATH', 'horizon'),

    

    'use' => 'default',

    

    'prefix' => env(
        'HORIZON_PREFIX',
        Str::slug(env('APP_NAME', 'laravel'), '_').'_horizon:'
    ),

    

    'middleware' => [
        'web',
        MustBeAdminMiddleware::class,
    ],

    

    'waits' => [
        'redis:default' => 60,
        'ssh:ssh' => 60,
        'ssh:ssh-commands' => 15,
        'ssh:ssh-checks' => 120,
        'ssh:site-sizes' => 120,
    ],

    

    'trim' => [
        'recent' => 60,
        'pending' => 60,
        'completed' => 60,
        'recent_failed' => 10080,
        'failed' => 10080,
        'monitored' => 10080,
    ],

    

    'silenced' => [
        
    ],

    

    'metrics' => [
        'trim_snapshots' => [
            'job' => 24,
            'queue' => 24,
        ],
    ],

    

    'fast_termination' => false,

    

    'memory_limit' => env('HORIZON_MEMORY_LIMIT', 64),

    

    'defaults' => [
        'default' => [
            'connection' => 'redis',
            'queue' => ['default'],
            'balance' => 'auto',
            'autoScalingStrategy' => 'time',
            'maxProcesses' => env('HORIZON_DEFAULT_MAX_PROCESSES', 1),
            'maxTime' => env('HORIZON_DEFAULT_MAX_TIME', 0),
            'maxJobs' => env('HORIZON_DEFAULT_MAX_JOBS', 0),
            'memory' => env('HORIZON_DEFAULT_MEMORY', 128),
            'tries' => env('HORIZON_DEFAULT_TRIES', 1),
            'timeout' => env('HORIZON_DEFAULT_TIMEOUT', 90),
            'nice' => env('HORIZON_DEFAULT_NICE', 0),
        ],

        'ssh' => [
            'connection' => 'ssh',
            'queue' => ['ssh'],
            'balance' => 'simple',
            'autoScalingStrategy' => 'time',
            'maxProcesses' => env('HORIZON_SSH_MAX_PROCESSES', 2),
            'maxTime' => env('HORIZON_SSH_MAX_TIME', 0),
            'maxJobs' => env('HORIZON_SSH_MAX_JOBS', 0),
            'memory' => env('HORIZON_SSH_MEMORY', 128),
            'tries' => env('HORIZON_SSH_TRIES', 1),
            'timeout' => env('HORIZON_SSH_TIMEOUT', 1200),
            'nice' => env('HORIZON_SSH_NICE', 0),
        ],

        'ssh-commands' => [
            'connection' => 'ssh',
            'queue' => ['ssh-commands'],
            'balance' => 'simple',
            'maxProcesses' => env('HORIZON_SSH_COMMANDS_MAX_PROCESSES', 2),
            'memory' => 128,
            'tries' => 1,
            'timeout' => env('HORIZON_SSH_TIMEOUT', 1200),
            'sleep' => 1,
            'nice' => 0,
        ],

        'site-sizes' => [
            'connection' => 'ssh',
            'queue' => ['site-sizes'],
            'balance' => 'simple',
            'maxProcesses' => env('HORIZON_SITE_SIZES_MAX_PROCESSES', 2),
            'memory' => 128,
            'tries' => 1,
            'timeout' => 120,
            'nice' => 10,
            'maxJobs' => 100,
        ],

        'ssh-checks' => [
            'connection' => 'ssh',
            'queue' => ['ssh-checks'],
            'balance' => 'simple',
            'maxProcesses' => env('HORIZON_SSH_CHECKS_MAX_PROCESSES', 1),
            'memory' => 128,
            'tries' => 1,
            'timeout' => env('HORIZON_SSH_TIMEOUT', 1200),
            'nice' => 5,
            'maxJobs' => 100,
        ],

        'ssh-certbot' => [
            'connection' => 'redis',
            'queue' => ['ssh-certbot'],
            'balance' => 'auto',
            'autoScalingStrategy' => 'time',
            'maxProcesses' => env('HORIZON_SSH_CERTBOT_MAX_PROCESSES', 1),
            'maxTime' => env('HORIZON_SSH_CERTBOT_MAX_TIME', 0),
            'maxJobs' => env('HORIZON_SSH_CERTBOT_MAX_JOBS', 0),
            'memory' => env('HORIZON_SSH_CERTBOT_MEMORY', 128),
            'tries' => env('HORIZON_SSH_CERTBOT_TRIES', 1),
            'timeout' => env('HORIZON_SSH_CERTBOT_TIMEOUT', 600),
            'nice' => env('HORIZON_SSH_CERTBOT_NICE', 0),
        ],

        'storage-migration' => [
            'connection' => 'storage-migration',
            'queue' => ['storage-migration'],
            'balance' => 'auto',
            'autoScalingStrategy' => 'time',
            'maxProcesses' => env('HORIZON_STORAGE_MIGRATION_MAX_PROCESSES', 1),
            'maxTime' => env('HORIZON_STORAGE_MIGRATION_MAX_TIME', 0),
            'maxJobs' => env('HORIZON_STORAGE_MIGRATION_MAX_JOBS', 0),
            'memory' => env('HORIZON_STORAGE_MIGRATION_MEMORY', 128),
            'tries' => env('HORIZON_STORAGE_MIGRATION_TRIES', 1),
            'timeout' => env('HORIZON_STORAGE_MIGRATION_TIMEOUT', 1800),
            'nice' => env('HORIZON_STORAGE_MIGRATION_NICE', 0),
        ],

        'storage-migration-scan' => [
            'connection' => 'storage-migration-scan',
            'queue' => ['storage-migration-scan'],
            'balance' => 'auto',
            'autoScalingStrategy' => 'time',
            'maxProcesses' => env('HORIZON_STORAGE_MIGRATION_SCAN_MAX_PROCESSES', 1),
            'maxTime' => env('HORIZON_STORAGE_MIGRATION_SCAN_MAX_TIME', 0),
            'maxJobs' => env('HORIZON_STORAGE_MIGRATION_SCAN_MAX_JOBS', 0),
            'memory' => env('HORIZON_STORAGE_MIGRATION_SCAN_MEMORY', 128),
            'tries' => env('HORIZON_STORAGE_MIGRATION_SCAN_TRIES', 1),
            'timeout' => env('HORIZON_STORAGE_MIGRATION_SCAN_TIMEOUT', 21600),
            'nice' => env('HORIZON_STORAGE_MIGRATION_SCAN_NICE', 0),
        ],
    ],

    'environments' => [
        '*' => [
            'default' => [
                'maxProcesses' => env('HORIZON_DEFAULT_MAX_PROCESSES', 1),
            ],
            'ssh' => [
                'maxProcesses' => env('HORIZON_SSH_MAX_PROCESSES', 2),
            ],
            'ssh-certbot' => [
                'maxProcesses' => env('HORIZON_SSH_CERTBOT_MAX_PROCESSES', 1),
            ],
            'storage-migration' => [
                'maxProcesses' => env('HORIZON_STORAGE_MIGRATION_MAX_PROCESSES', 1),
            ],
            'storage-migration-scan' => [
                'maxProcesses' => env('HORIZON_STORAGE_MIGRATION_SCAN_MAX_PROCESSES', 1),
            ],
        ],
    ],
];
