<?php
// publishing-core/src/Config/ConfigRepository.php

namespace RaphaPublishing\Config;

class ConfigRepository
{
    /**
     * @var string Chemin du dossier config
     */
    private string $configPath;

    /**
     * @var array Configuration chargée
     */
    private array $items = [];

    /**
     * @var bool
     */
    private bool $loaded = false;

    public function __construct(string $configPath)
    {
        $this->configPath = $configPath;
    }

    /**
     * Charge tous les fichiers de configuration
     */
    public function load(): void
    {
        if ($this->loaded) {
            return;
        }

        // Charger tous les fichiers .php du dossier config
        $files = glob($this->configPath . '/*.php');

        foreach ($files as $file) {
            $name = basename($file, '.php');
            $this->items[$name] = require $file;
        }

        // Charger les fichiers d'environnement spécifique
        $env = $this->getEnvironment();
        $envFiles = glob($this->configPath . '/' . $env . '/*.php');

        foreach ($envFiles as $file) {
            $name = basename($file, '.php');
            if (isset($this->items[$name])) {
                $this->items[$name] = array_merge($this->items[$name], require $file);
            } else {
                $this->items[$name] = require $file;
            }
        }

        $this->loaded = true;
    }

    /**
     * Récupère une valeur de configuration
     *
     * @param string $key Clé en notation pointée (ex: "database.host")
     * @param mixed $default Valeur par défaut
     * @return mixed
     */
    public function get(string $key, $default = null)
    {
        // Séparer la clé en segments
        $segments = explode('.', $key);
        $value = $this->items;

        foreach ($segments as $segment) {
            if (!isset($value[$segment])) {
                return $default;
            }
            $value = $value[$segment];
        }

        return $value;
    }

    /**
     * Définit une valeur de configuration
     *
     * @param string $key
     * @param mixed $value
     * @return void
     */
    public function set(string $key, $value): void
    {
        $segments = explode('.', $key);
        $config = &$this->items;

        foreach ($segments as $segment) {
            if (!isset($config[$segment]) || !is_array($config[$segment])) {
                $config[$segment] = [];
            }
            $config = &$config[$segment];
        }

        $config = $value;
    }

    /**
     * Récupère l'environnement courant (dev, staging, prod)
     *
     * @return string
     */
    private function getEnvironment(): string
    {
        return defined('WP_ENVIRONMENT_TYPE') ? WP_ENVIRONMENT_TYPE : 'production';
    }

    /**
     * Vérifie si une clé de configuration existe
     *
     * @param string $key
     * @return bool
     */
    public function has(string $key): bool
    {
        return $this->get($key) !== null;
    }

    /**
     * Récupère toutes les configurations d'un fichier
     *
     * @param string $name Nom du fichier sans extension
     * @return array
     */
    public function getFile(string $name): array
    {
        return $this->items[$name] ?? [];
    }
}