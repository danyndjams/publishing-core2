<?php
// publishing-core/src/Events/Dispatcher.php

namespace RaphaPublishing\Events;

class Dispatcher
{
    /**
     * @var array<string, array<callable>> Liste des listeners
     */
    private array $listeners = [];

    /**
     * @var array<string, array<object>> Liste des listeners à exécuter une seule fois
     */
    private array $onceListeners = [];

    /**
     * Enregistre un listener pour un événement
     *
     * @param string $eventName Le nom de l'événement
     * @param callable|string $listener La fonction ou méthode à appeler
     * @param int $priority La priorité (plus élevé = exécuté en premier)
     */
    public function listen(string $eventName, $listener, int $priority = 10): void
    {
        if (!isset($this->listeners[$eventName])) {
            $this->listeners[$eventName] = [];
        }

        // Si le listener est une classe, on le stocke en tant que tableau
        if (is_string($listener) && class_exists($listener)) {
            $listener = new $listener();
        }

        $this->listeners[$eventName][$priority][] = $listener;
    }

    /**
     * Enregistre un listener exécuté une seule fois
     *
     * @param string $eventName
     * @param callable $listener
     * @param int $priority
     */
    public function once(string $eventName, callable $listener, int $priority = 10): void
    {
        if (!isset($this->onceListeners[$eventName])) {
            $this->onceListeners[$eventName] = [];
        }

        $this->onceListeners[$eventName][$priority][] = $listener;
    }

    /**
     * Déclenche un événement
     *
     * @param object|string $event L'événement (objet ou nom)
     * @param array $payload Les données de l'événement
     * @return object|array|null
     */
    public function dispatch(object|string $event, array $payload = []): mixed
    {
        $eventName = is_string($event) ? $event : get_class($event);

        // Les événements sont ordonnés par priorité
        $listeners = $this->getListenersFor($eventName);

        // Exécuter les listeners
        foreach ($listeners as $listener) {
            if (is_callable($listener)) {
                $result = call_user_func($listener, $event, $payload);
            } elseif (is_object($listener) && method_exists($listener, 'handle')) {
                $result = $listener->handle($event, $payload);
            } else {
                continue;
            }

            // Si un listener retourne false, on arrête la propagation
            if ($result === false) {
                break;
            }
        }

        // Si c'est un objet événement, on le retourne (pour l'utiliser avec le pattern Result)
        if (is_object($event)) {
            return $event;
        }

        return $payload;
    }

    /**
     * Récupère tous les listeners pour un événement, triés par priorité
     *
     * @param string $eventName
     * @return array<callable>
     */
    private function getListenersFor(string $eventName): array
    {
        $allListeners = [];

        // Listeners normaux
        if (isset($this->listeners[$eventName])) {
            krsort($this->listeners[$eventName]);
            foreach ($this->listeners[$eventName] as $priorityGroup) {
                $allListeners = array_merge($allListeners, $priorityGroup);
            }
        }

        // Listeners "once"
        if (isset($this->onceListeners[$eventName])) {
            krsort($this->onceListeners[$eventName]);
            foreach ($this->onceListeners[$eventName] as $priorityGroup) {
                $allListeners = array_merge($allListeners, $priorityGroup);
            }
            // Supprimer les listeners "once" après les avoir récupérés
            unset($this->onceListeners[$eventName]);
        }

        // Supprimer les listeners non callable
        return array_filter($allListeners, function ($listener) {
            if (is_object($listener) && method_exists($listener, 'handle')) {
                return true;
            }
            return is_callable($listener);
        });
    }

    /**
     * Supprime tous les listeners d'un événement
     *
     * @param string $eventName
     */
    public function clearListeners(string $eventName): void
    {
        unset($this->listeners[$eventName]);
        unset($this->onceListeners[$eventName]);
    }

    /**
     * Vérifie si des listeners existent pour un événement
     *
     * @param string $eventName
     * @return bool
     */
    public function hasListeners(string $eventName): bool
    {
        return isset($this->listeners[$eventName]) || isset($this->onceListeners[$eventName]);
    }
}