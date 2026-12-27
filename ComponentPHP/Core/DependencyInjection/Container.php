<?php

declare(strict_types=1);

namespace Core\DependencyInjection;

use Core\DependencyInjection\Exceptions\InfiniteRecursionException;
use Core\DependencyInjection\Services\ReflectionService;

// @mago-expect lint:cyclomatic-complexity,kan-defect
final class Container
{
    // TODO(Sam): Instead of clearing everything, could we save like a schema of how to build a container for fast build each request after the first without leaking state?
    private static ?Container $instance = null;

    /** @var array<class-string, object> */
    private array $classes = [];

    /** @var array<class-string, array{object: object, requires: list<class-string>}> */
    private array $classMap = [];

    private function __construct() {}

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public function clearCache(): self
    {
        // TODO(Sam): Clear state between requests (maybe implements DI cache interface to keep warm?)
        // I think this will use the classMap variable

        $this->classes = [];

        return $this;
    }

    /**
     * Strip parameters that don't exist in the method, attempt to type cast, and container fetch objects
     *
     * @param array<string, mixed> $parameters
     *
     * @return array<string, mixed>
     */
    public function buildMethodParameters(\ReflectionMethod $method, array $parameters): array
    {
        $methodParameters = [];
        foreach ($method->getParameters() as $methodParameter) {
            $methodParameterName = $methodParameter->name;
            $methodParameters[$methodParameterName] = $methodParameter;

            // If the parameter hasn't been supplied and its an object, try and create it with the container
            if (
                !array_key_exists($methodParameterName, $parameters)
                && !ReflectionService::isNativeType($methodParameter)
            ) {
                /** @var class-string $classString */
                $classString = array_first(ReflectionService::getTypes($methodParameter)); // TODO(Sam): This needs improved, if its a union what class do we take?
                $parameters[$methodParameterName] = $this->get($classString);
            }
        }

        // @mago-expect analysis:mixed-assignment
        foreach ($parameters as $name => $value) {
            // If we have provided something that doesn't exist, remove it
            if (!array_key_exists($name, $methodParameters)) {
                unset($parameters[$name]);

                continue;
            }

            $methodParameter = $methodParameters[$name];
            if (!ReflectionService::doesTypeMatch($methodParameter, $value)) {
                $parameters[$name] = ReflectionService::alignType($methodParameter, $value);
            }
        }

        return $parameters;
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $classname
     *
     * @return T
     */
    public function get(string $classname): object
    {
        $existingInstance = $this->getCachedInstance($classname);
        if ($existingInstance !== null) {
            return $existingInstance;
        }

        $object = $this->buildDI($classname);
        $this->classes[$classname] = $object;

        return $object;
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $classname
     * @param array<class-string, true> $walked
     *
     * @return T
     */
    private function buildDI(string $classname, array $walked = []): object
    {
        if (array_key_exists($classname, $walked)) {
            throw new InfiniteRecursionException($classname);
        }
        $walked[$classname] = true;

        $existingInstance = $this->getCachedInstance($classname);
        if ($existingInstance !== null) {
            return $existingInstance;
        }

        $reflectionClass = new \ReflectionClass($classname);
        $constructor = $reflectionClass->getConstructor();

        if ($constructor === null) {
            // If it has no constructor, theres no arguments to DI
            return $reflectionClass->newInstanceWithoutConstructor();
        }

        $staticConstructor = false;
        if ($constructor->isPrivate()) {
            if (!$reflectionClass->hasMethod('getInstance')) {
                throw new \Exception("Class has private constructor and no 'getInstance' method");
            }

            $staticConstructor = true;
            $constructor = $reflectionClass->getMethod('getInstance');
            if (!$constructor->isPublic() || !$constructor->isStatic()) {
                throw new \Exception("'getInstance' method should be public static");
            }
        }

        $vals = [];
        foreach ($constructor->getParameters() as $parameter) {
            $type = array_first(ReflectionService::getTypes($parameter)); // TODO(Sam): Only the first for now, needs improvement
            if (ReflectionService::isNativeType($parameter)) {
                if (!$parameter->isOptional()) {
                    throw new \Exception(
                        "Cannot build DI due to required arguments of type '{$type}' on '{$classname}'",
                    );
                }
                continue;
            }

            if (!array_key_exists($type, $this->classes)) {
                /** @var class-string $type */
                $this->classes[$type] = $this->buildDI($type, $walked);
            }

            $vals[$parameter->getName()] = $this->classes[$type];
        }

        if ($staticConstructor) {
            /** @var T */
            return $constructor->invoke(null, ...$vals);
        }

        return $reflectionClass->newInstance(...$vals);
    }

    /**
     * Its really just a helper for Mago, but I guess it doesn't hurt to check...
     *
     * @template T of object
     *
     * @param class-string<T> $classname
     *
     * @return ?T
     */
    private function getCachedInstance(string $classname): ?object
    {
        if (array_key_exists($classname, $this->classes)) {
            $instance = $this->classes[$classname];
            if (!$instance instanceof $classname) {
                $foundInstance = $instance::class;
                throw new \LogicException(
                    "Container must store correct class, '{$foundInstance}' found vs '{$classname}' provided",
                );
            }

            return $instance;
        }

        return null;
    }
}
