<?php
namespace RaphaPublishing\Module;

use RaphaPublishing\Container\Container;

class ModuleManager
{
    private Container $container;
    private array $modules = [];
    private array $activeModules = [];

    public function __construct(Container $container)
    {
        $this->container = $container;
        $this->loadModulesFromConfig();
    }

    private function loadModulesFromConfig(): void
    {
        try {
            $config = $this->container->get(\RaphaPublishing\Config\ConfigRepository::class);
            $modules = $config->get('modules', []);
            
            foreach ($modules as $name => $configModule) {
                $this->register($name, $configModule);
            }
        } catch (\Exception $e) {
            // Les modules seront chargés plus tard
        }
    }

    public function register(string $name, array $config): void
    {
        $this->modules[$name] = array_merge([
            'name' => $name,
            'active' => true,
            'path' => null,
            'provider' => null,
            'version' => '1.0.0',
        ], $config);

        if ($this->modules[$name]['active']) {
            $this->activeModules[$name] = $this->modules[$name];
        }
    }

    public function registerProviders(): void
    {
        foreach ($this->activeModules as $module) {
            if (isset($module['provider']) && class_exists($module['provider'])) {
                try {
                    $provider = new $module['provider']($this->container);
                    if (method_exists($provider, 'register')) {
                        $provider->register();
                    }
                } catch (\Exception $e) {
                    // Log l'erreur mais continue
                    error_log('Erreur lors de l\'enregistrement du provider ' . $module['name'] . ': ' . $e->getMessage());
                }
            }
        }

        // Boot des providers après l'enregistrement
        foreach ($this->activeModules as $module) {
            if (isset($module['provider']) && class_exists($module['provider'])) {
                try {
                    $provider = new $module['provider']($this->container);
                    if (method_exists($provider, 'boot')) {
                        $provider->boot();
                    }
                } catch (\Exception $e) {
                    error_log('Erreur lors du boot du provider ' . $module['name'] . ': ' . $e->getMessage());
                }
            }
        }
    }

    public function bootModules(): void
    {
        foreach ($this->activeModules as $module) {
            if (isset($module['bootstrap']) && class_exists($module['bootstrap'])) {
                try {
                    $bootstrap = new $module['bootstrap']($this->container);
                    if (method_exists($bootstrap, 'boot')) {
                        $bootstrap->boot();
                    }
                } catch (\Exception $e) {
                    error_log('Erreur lors du boot du module ' . $module['name'] . ': ' . $e->getMessage());
                }
            }
        }
    }

    public function activate(string $name): void
    {
        if (isset($this->modules[$name])) {
            $this->modules[$name]['active'] = true;
            $this->activeModules[$name] = $this->modules[$name];
        }
    }

    public function deactivate(string $name): void
    {
        if (isset($this->modules[$name])) {
            $this->modules[$name]['active'] = false;
            unset($this->activeModules[$name]);
        }
    }

    public function getActiveModules(): array
    {
        return $this->activeModules;
    }

    public function isActive(string $name): bool
    {
        return isset($this->activeModules[$name]);
    }

    public function getModule(string $name): ?array
    {
        return $this->modules[$name] ?? null;
    }
}