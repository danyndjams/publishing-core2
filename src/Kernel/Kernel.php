<?php
namespace RaphaPublishing\Kernel;

use RaphaPublishing\Container\Container;
use RaphaPublishing\Config\ConfigRepository;
use RaphaPublishing\Logging\Logger;
use RaphaPublishing\Events\Dispatcher;
use RaphaPublishing\Module\ModuleManager;

class Kernel
{
    private Container $container;
    private bool $booted = false;

    public function __construct(Container $container)
    {
        $this->container = $container;
    }

    public function boot(): void
    {
        if ($this->booted) {
            return;
        }

        $this->registerBaseServices();
        $this->loadConfiguration();
        $this->initializeLogging();
        $this->initializeEvents();
        $this->registerModuleProviders();

        $this->booted = true;
    }

    private function registerBaseServices(): void
    {
        // Enregistrer le conteneur
        $this->container->singleton(Container::class, $this->container);
        $this->container->singleton(Kernel::class, $this);

        // Configuration
        $this->container->singleton(ConfigRepository::class, function ($container) {
            return new ConfigRepository(RAPHA_PUBLISHING_PATH . 'config');
        });

        // Logger
        $this->container->singleton(Logger::class, function ($container) {
            $config = $container->get(ConfigRepository::class);
            return new Logger($config->get('logging.default_channel', 'file'));
        });

        // Event Dispatcher
        $this->container->singleton(Dispatcher::class, function ($container) {
            return new Dispatcher();
        });

        // Module Manager - CORRECTION : Enregistrer correctement
        $this->container->singleton(ModuleManager::class, function ($container) {
            return new ModuleManager($container);
        });
        
        // Pour la compatibilité avec l'ancien nom
        $this->container->singleton('module_manager', function ($container) {
            return $container->get(ModuleManager::class);
        });
    }

    private function loadConfiguration(): void
    {
        $config = $this->container->get(ConfigRepository::class);
        $config->load();
    }

    private function initializeLogging(): void
    {
        $logger = $this->container->get(Logger::class);
        $logger->info('RAPHA Publishing Core initialisé.');
    }

    private function initializeEvents(): void
    {
        // Récupérer le dispatcher pour l'initialiser
        $dispatcher = $this->container->get(Dispatcher::class);
    }

    private function registerModuleProviders(): void
    {
        $moduleManager = $this->container->get(ModuleManager::class);
        $moduleManager->registerProviders();
    }

    public function isBooted(): bool
    {
        return $this->booted;
    }

    public function getContainer(): Container
    {
        return $this->container;
    }
}