<?php

namespace Framework;

class ServiceContainer
{
    private array $instances = [];
    private array $bindings = [];

    /**
     * Зарегистрировать сервис как синглтон
     *
     * @param string $abstract
     * @param string|callable|object $concrete
     */
    public function singleton(string $abstract, $concrete): void
    {
        if (is_object($concrete) && !($concrete instanceof \Closure)) {
            $this->instances[$abstract] = $concrete;
            return;
        }

        $this->bindings[$abstract] = $concrete;
    }

    /**
     * Зарегистрировать сервис
     *
     * @param string $abstract
     * @param string|callable $concrete
     */
    public function bind(string $abstract, $concrete): void
    {
        $this->bindings[$abstract] = $concrete;
    }

    /**
     * Получить экземпляр сервиса
     *
     * @param string $abstract
     * @return object
     * @throws \Exception
     */
    public function get(string $abstract)
    {
        if (isset($this->instances[$abstract])) {
            return $this->instances[$abstract];
        }

        if (isset($this->bindings[$abstract])) {
            $concrete = $this->bindings[$abstract];

            if ($concrete instanceof \Closure) {
                $instance = $concrete($this);
            } elseif (is_string($concrete)) {
                $instance = $this->resolve($concrete);
            } else {
                $instance = $concrete;
            }

            if ($this->isSingleton($abstract)) {
                $this->instances[$abstract] = $instance;
            }

            return $instance;
        }

        if (class_exists($abstract)) {
            $instance = $this->resolve($abstract);
            $this->instances[$abstract] = $instance;
            return $instance;
        }

        throw new \Exception("Сервис '{$abstract}' не найден в контейнере");
    }

    /**
     * Проверить, зарегистрирован ли сервис
     *
     * @param string $abstract
     * @return bool
     */
    public function has(string $abstract): bool
    {
        return isset($this->instances[$abstract]) ||
               isset($this->bindings[$abstract]) ||
               class_exists($abstract);
    }

    /**
     * Автоматически разрешить зависимости класса и создать экземпляр
     *
     * @param string $class
     * @return object
     * @throws \Exception
     */
    private function resolve(string $class): object
    {
        $reflection = new \ReflectionClass($class);

        if (!$reflection->hasMethod('__construct')) {
            return new $class();
        }

        $constructor = $reflection->getConstructor();
        $parameters = $constructor->getParameters();

        $dependencies = [];
        foreach ($parameters as $parameter) {
            $type = $parameter->getType();

            if ($type && !$type->isBuiltin()) {
                $typeName = $type->getName();

                if ($this->has($typeName)) {
                    $dependencies[] = $this->get($typeName);
                }
                elseif (class_exists($typeName)) {
                    $dependencies[] = $this->resolve($typeName);
                }
                elseif ($parameter->isDefaultValueAvailable()) {
                    $dependencies[] = $parameter->getDefaultValue();
                } 
                else {
                    throw new \Exception("Не могу разрешить зависимость '{$typeName}' для класса '{$class}'");
                }
            }
            elseif ($parameter->isDefaultValueAvailable()) {
                $dependencies[] = $parameter->getDefaultValue();
            } 
            else {
                throw new \Exception("Не могу разрешить параметр '{$parameter->getName()}' для класса '{$class}'");
            }
        }

        return $reflection->newInstanceArgs($dependencies);
    }

    /**
     * Проверить, является ли сервис синглтоном
     */
    private function isSingleton(string $abstract): bool
    {
        if (isset($this->instances[$abstract])) {
            return true;
        }

        return isset($this->bindings[$abstract]);
    }
}
