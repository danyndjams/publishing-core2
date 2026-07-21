<?php
namespace RaphaPublishing\Support;

class Autoloader
{
    private static $registered = false;

    public static function register(): void
    {
        if (self::$registered) {
            return;
        }

        spl_autoload_register([__CLASS__, 'load']);
        self::$registered = true;
    }

    public static function load(string $class): void
    {
        // D'abord, vérifier si c'est une classe PSR
        if (strpos($class, 'Psr\\') === 0) {
            self::loadPsrClass($class);
            return;
        }

        // Ensuite, notre namespace
        $prefix = 'RaphaPublishing\\';
        $len = strlen($prefix);

        if (strncmp($prefix, $class, $len) !== 0) {
            return;
        }

        $relativeClass = substr($class, $len);
        
        $basePath = defined('RAPHA_PUBLISHING_PATH') ? RAPHA_PUBLISHING_PATH : dirname(__DIR__, 2) . '/';
        $file = $basePath . 'src/' . str_replace('\\', '/', $relativeClass) . '.php';

        if (file_exists($file)) {
            require_once $file;
        }
    }

    private static function loadPsrClass(string $class): void
    {
        // Éviter les doubles déclarations
        if (interface_exists($class) || trait_exists($class) || class_exists($class)) {
            return;
        }

        // Map des interfaces PSR vers nos fichiers
        $map = [
            // PSR-11 Container
            'Psr\Container\ContainerInterface' => __DIR__ . '/PsrContainerInterface.php',
            'Psr\Container\ContainerExceptionInterface' => __DIR__ . '/PsrContainerInterface.php',
            'Psr\Container\NotFoundExceptionInterface' => __DIR__ . '/PsrContainerInterface.php',
            
            // PSR-3 Logger
            'Psr\Log\LoggerInterface' => __DIR__ . '/PsrLoggerInterface.php',
            'Psr\Log\LoggerAwareInterface' => __DIR__ . '/PsrLoggerInterface.php',
            'Psr\Log\LoggerTrait' => __DIR__ . '/PsrLoggerInterface.php',
            'Psr\Log\AbstractLogger' => __DIR__ . '/PsrLoggerInterface.php',
            'Psr\Log\NullLogger' => __DIR__ . '/PsrLoggerInterface.php',
            'Psr\Log\LoggerAwareTrait' => __DIR__ . '/PsrLoggerInterface.php',
        ];

        if (isset($map[$class]) && file_exists($map[$class])) {
            require_once $map[$class];
        }
    }
}

// Auto-registrer UNIQUEMENT si ce n'est pas déjà fait
Autoloader::register();