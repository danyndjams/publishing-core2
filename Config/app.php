<?php
// config/app.php

return [
    'name' => 'RAPHA Publishing Suite',
    'version' => '1.0.0-alpha',
    
    'modules' => [
        'core' => [
            'active' => true,
        ],
        'books' => [
            'active' => true,
            'provider' => \RaphaPublishing\BooksServiceProvider::class,
        ],
        'authors' => [
            'active' => true,
            'provider' => \RaphaPublishing\AuthorsServiceProvider::class,
        ],
        'workflow' => [
            'active' => true,
            'provider' => \RaphaPublishing\WorkflowServiceProvider::class,
        ],
        'commerce' => [
            'active' => true,
            'provider' => \RaphaPublishing\CommerceServiceProvider::class,
        ],
        'finance' => [
            'active' => true,
            'provider' => \RaphaPublishing\FinanceServiceProvider::class,
        ],
        'notifications' => [
            'active' => true,
            'provider' => \RaphaPublishing\NotificationsServiceProvider::class,
        ],
        'analytics' => [
            'active' => true,
            'provider' => \RaphaPublishing\AnalyticsServiceProvider::class,
        ],
        'frontend' => [
            'active' => true,
            'provider' => \RaphaPublishing\FrontendServiceProvider::class,
        ],
        'users' => [
            'active' => true,
            'provider' => \RaphaPublishing\UsersServiceProvider::class,
        ],
    ],
    
    'locale' => 'fr_FR',
    'timezone' => 'Europe/Paris',
    'debug' => defined('WP_DEBUG') && WP_DEBUG,
];