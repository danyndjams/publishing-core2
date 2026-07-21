<?php
namespace RaphaPublishing\Container;

use RuntimeException;

class Container
{
    private array $bindings = [];
    private array $instances = [];

    public function bind(string $abstract, $concrete = null, bool $singleton = false): void
    {
        if (is_null($concrete)) {
            $concrete = $abstract;
        }
        $this->bindings[$abstract] = [
            'concrete' => $concrete,
            'singleton' => $singleton,
        ];
    }

    public function singleton(string $abstract, $concrete = null): void
    {
        $this->bind($abstract, $concrete, true);
    }

    public function get(string $id): mixed
    {
        // Vérifier si c'est une instance déjà résolue
        if (isset($this->instances[$id])) {
            return $this->instances[$id];
        }

        // Vérifier si le binding existe
        if (isset($this->bindings[$id])) {
            $binding = $this->bindings[$id];
            $concrete = $binding['concrete'];

            if (is_string($concrete) && class_exists($concrete)) {
                $instance = $this->resolve($concrete);
            } elseif ($concrete instanceof \Closure) {
                $instance = $concrete($this);
            } else {
                $instance = $concrete;
            }

            if ($binding['singleton']) {
                $this->instances[$id] = $instance;
            }

            return $instance;
        }

        // Si l'id est une classe qui existe, on la résout
        if (class_exists($id)) {
            return $this->resolve($id);
        }

        // Si l'id est un alias, essayer de le résoudre
        if (isset($this->bindings[$id . ''])) {
            return $this->get($this->bindings[$id . '']);
        }

        throw new RuntimeException("La classe ou le service '{$id}' n'existe pas.");
    }

    public function has(string $id): bool
    {
        return isset($this->bindings[$id]) || class_exists($id);
    }

    private function resolve(string $class): mixed
    {
        if (!class_exists($class)) {
            throw new RuntimeException("La classe '$class' n'existe pas.");
        }

        $reflection = new \ReflectionClass($class);
        $constructor = $reflection->getConstructor();

        if (is_null($constructor)) {
            return new $class();
        }

        $parameters = $constructor->getParameters();
        $dependencies = [];

        foreach ($parameters as $parameter) {
            $type = $parameter->getType();

            if (is_null($type)) {
                if ($parameter->isDefaultValueAvailable()) {
                    $dependencies[] = $parameter->getDefaultValue();
                    continue;
                }
                throw new RuntimeException("Impossible de résoudre le paramètre '{$parameter->getName()}'");
            }

            $typeName = $type->getName();

            if ($type->isBuiltin()) {
                if ($parameter->isDefaultValueAvailable()) {
                    $dependencies[] = $parameter->getDefaultValue();
                    continue;
                }
                throw new RuntimeException("Impossible de résoudre le paramètre '{$parameter->getName()}' de type '$typeName'");
            }

            try {
                $dependencies[] = $this->get($typeName);
            } catch (RuntimeException $e) {
                if ($parameter->isDefaultValueAvailable()) {
                    $dependencies[] = $parameter->getDefaultValue();
                } else {
                    throw $e;
                }
            }
        }

        return $reflection->newInstanceArgs($dependencies);
    }
}