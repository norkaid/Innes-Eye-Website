<?php

namespace App\Core;

/**
 * Creates services once per request and fills constructor parameters by class type:
 *   app(AppointmentService::class)  // new AppointmentService(app(Settings::class), app(NotificationService::class), ...)
 */
class Container
{
    /** @var array<string,object> */
    private static array $instances = [];

    /** @template T @param class-string<T> $class @return T */
    public static function get(string $class): object
    {
        return self::$instances[$class] ??= self::build($class);
    }

    /** Replace a service (tests: fake Paystack, SMS ...). */
    public static function set(string $class, object $instance): void
    {
        self::$instances[$class] = $instance;
    }

    public static function forget(string $class): void
    {
        unset(self::$instances[$class]);
    }

    public static function flush(): void
    {
        self::$instances = [];
    }

    private static function build(string $class): object
    {
        $reflection = new \ReflectionClass($class);
        $constructor = $reflection->getConstructor();
        if (! $constructor) {
            return new $class();
        }
        $args = [];
        foreach ($constructor->getParameters() as $param) {
            $type = $param->getType();
            if ($type instanceof \ReflectionNamedType && ! $type->isBuiltin()) {
                $args[] = self::get($type->getName());
            } elseif ($param->isDefaultValueAvailable()) {
                $args[] = $param->getDefaultValue();
            } else {
                throw new \RuntimeException("Cannot build {$class}: parameter \${$param->getName()} has no class type.");
            }
        }

        return $reflection->newInstanceArgs($args);
    }
}
