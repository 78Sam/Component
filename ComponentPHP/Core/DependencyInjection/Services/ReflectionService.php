<?php

declare(strict_types=1);

namespace Core\DependencyInjection\Services;

use Core\DependencyInjection\Models\MethodAttribute;
use Core\DependencyInjection\Sentinels\UndefinedValue;

// TODO(Sam): We have no closure support
// @mago-expect lint:cyclomatic-complexity,kan-defect
class ReflectionService
{
    public const string NATIVE_TYPE_ARRAY = 'array';
    public const string NATIVE_TYPE_BOOL = 'bool';
    public const string NATIVE_TYPE_FLOAT = 'float';
    public const string NATIVE_TYPE_INT = 'int';
    public const string NATIVE_TYPE_MIXED = 'mixed';
    public const string NATIVE_TYPE_NULL = 'null';
    public const string NATIVE_TYPE_OBJECT = 'object';
    public const string NATIVE_TYPE_STRING = 'string';

    public const array NATIVE_TYPES = [
        self::NATIVE_TYPE_ARRAY,
        self::NATIVE_TYPE_BOOL,
        self::NATIVE_TYPE_FLOAT,
        self::NATIVE_TYPE_INT,
        self::NATIVE_TYPE_MIXED,
        self::NATIVE_TYPE_NULL,
        self::NATIVE_TYPE_OBJECT,
        self::NATIVE_TYPE_STRING,
    ];

    public const array GET_TYPE_TO_NATIVE_TYPE = [
        'array' => self::NATIVE_TYPE_ARRAY,
        'boolean' => self::NATIVE_TYPE_BOOL,
        'double' => self::NATIVE_TYPE_FLOAT,
        'float' => self::NATIVE_TYPE_FLOAT, // Don't think float is a returnable value of gettype but whatever
        'integer' => self::NATIVE_TYPE_INT,
        'NULL' => self::NATIVE_TYPE_NULL,
        'object' => self::NATIVE_TYPE_OBJECT,
        'string' => self::NATIVE_TYPE_STRING,
    ];

    /**
     * @return self::NATIVE_TYPE_*
     */
    public static function getType(mixed $value): string
    {
        $type = self::GET_TYPE_TO_NATIVE_TYPE[gettype($value)] ?? null;
        if ($type === null) {
            throw new \LogicException("Unknown type '{$type}'");
        }

        return $type;
    }

    /**
     * Note that if the parameter has `self::NATIVE_TYPE_MIXED` anywhere in it, this will return `[self::NATIVE_TYPE_MIXED]`
     *
     * @return non-empty-list<string>
     */
    public static function getTypes(\ReflectionParameter $parameter): array
    {
        $type = $parameter->getType();
        if ($type === null) {
            return [self::NATIVE_TYPE_MIXED];
        }

        // TODO(Sam): Support intersection types
        if ($type instanceof \ReflectionIntersectionType) {
            return [self::NATIVE_TYPE_MIXED];
        }

        if ($type instanceof \ReflectionUnionType) {
            $returnTypes = [];

            /** @var non-empty-list<\ReflectionIntersectionType>|non-empty-list<\ReflectionNamedType> */
            $unionTypes = $type->getTypes();
            foreach ($unionTypes as $innerType) {
                // TODO(Sam): Support intersection types
                if ($innerType instanceof \ReflectionIntersectionType) {
                    return [self::NATIVE_TYPE_MIXED];
                }

                $innerTypeName = $innerType->getName();
                if ($innerTypeName === self::NATIVE_TYPE_MIXED) {
                    return [self::NATIVE_TYPE_MIXED];
                }
                $returnTypes[] = $innerTypeName;
            }

            return $returnTypes;
        }

        return [$type->getName()];
    }

    public static function isNativeType(\ReflectionParameter $parameter): bool
    {
        foreach (self::getTypes($parameter) as $type) {
            if (!in_array($type, self::NATIVE_TYPES, true)) {
                return false;
            }
        }

        return true;
    }

    public static function doesTypeMatch(\ReflectionParameter $parameter, mixed $value): bool
    {
        $types = self::getTypes($parameter);
        if ($types === [self::NATIVE_TYPE_MIXED]) {
            return true;
        }

        foreach ($types as $type) {
            $isMatch = match ($type) {
                self::NATIVE_TYPE_ARRAY => is_array($value),
                self::NATIVE_TYPE_BOOL => is_bool($value),
                self::NATIVE_TYPE_FLOAT => is_float($value),
                self::NATIVE_TYPE_INT => is_int($value),
                self::NATIVE_TYPE_NULL => is_null($value),
                self::NATIVE_TYPE_OBJECT => is_object($value),
                self::NATIVE_TYPE_STRING => is_string($value),
                default => $type === $value::class,
            };
            if ($isMatch) {
                return true;
            }
        }

        return false;
    }

    public static function alignType(\ReflectionParameter $parameter, mixed $value): mixed
    {
        // If any type is mixed then don't bother trying to cast

        $types = self::getTypes($parameter);
        foreach ($types as $type) {
            if ($type === self::NATIVE_TYPE_MIXED) {
                return $value;
            }
        }

        // If there's more than one type throw an exception for now, maybe come back to this later

        if (count($types) > 1) {
            $typesString = implode(',', $types);

            throw new \LogicException("Cannot cast when there is more than one possible type: '{$typesString}'");
        }
        $type = array_first($types);

        // If its a class type and the initial value isn't an object, throw

        if (!self::isNativeType($parameter) && !is_object($value)) {
            throw new \LogicException("Unable to cast to type '{$type}' if not already an object");
        }

        // Cast

        // @mago-expect analysis:invalid-type-cast(2),mixed-operand
        return match ($type) {
            self::NATIVE_TYPE_ARRAY => (array) $value, // TODO(SAM): This might be a bit weird to actually allow. Could we determine what types should be allowed to cast to what
            self::NATIVE_TYPE_BOOL => (bool) $value,
            self::NATIVE_TYPE_FLOAT => (float) $value,
            self::NATIVE_TYPE_INT => (int) $value,
            self::NATIVE_TYPE_NULL => null,
            self::NATIVE_TYPE_OBJECT => (object) $value,
            self::NATIVE_TYPE_STRING => (string) $value,
            default => $value,
        };
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $attribute
     *
     * @return list<MethodAttribute<T>>
     */
    public static function getAttributesOnClassMethods(string $attribute, \ReflectionClass $class): array
    {
        $methodAttributes = [];
        foreach ($class->getMethods() as $method) {
            foreach ($method->getAttributes($attribute) as $methodAttribute) {
                $methodAttributes[] = new MethodAttribute($method, $methodAttribute);
            }
        }

        return $methodAttributes;
    }

    /**
     * @param class-string $class
     */
    public static function getPropertyAccess(
        string $propertyName,
        string $class,
    ): \ReflectionProperty|\ReflectionMethod|null {
        $reflectionClass = new \ReflectionClass($class);

        $methodName = 'get' . ucfirst($propertyName);
        if ($reflectionClass->hasMethod($methodName)) {
            $method = $reflectionClass->getMethod($methodName);
            if ($method->isPublic()) {
                return $method;
            }
        }

        if ($reflectionClass->hasProperty($propertyName)) {
            $property = $reflectionClass->getProperty($propertyName);
            if ($property->isPublic()) {
                return $property;
            }
        }

        return null;
    }

    /**
     * Get a class's value from either its get method or public property
     *
     * @return mixed|UndefinedValue Mixed for a value, UndefinedValue if the property has no access available
     */
    public static function retrieveValue(string $propertyName, object $class): mixed
    {
        $accessMethod = self::getPropertyAccess($propertyName, $class::class);
        if ($accessMethod === null) {
            return new UndefinedValue();
        }

        return $accessMethod instanceof \ReflectionMethod
            ? $accessMethod->invoke($class)
            : $accessMethod->getValue($class);
    }

    public static function castString(mixed $value): ?string
    {
        $type = self::getType($value);

        if ($type === self::NATIVE_TYPE_STRING) {
            /** @var string $value */
            return $value;
        }

        if ($type === self::NATIVE_TYPE_ARRAY) {
            return null;
        }

        if ($type === self::NATIVE_TYPE_BOOL) {
            /** @var bool $value */
            return $value ? 'true' : 'false';
        }

        if (in_array($type, [self::NATIVE_TYPE_FLOAT, self::NATIVE_TYPE_INT, self::NATIVE_TYPE_NULL], true)) {
            /** @var float|int|null $value */
            return (string) $value;
        }

        /** @var object $value */

        $reflectionClass = new \ReflectionClass($value::class);
        if ($reflectionClass->hasMethod('__toString')) {
            /** @mago-expect analysis:mixed-return-statement,ambiguous-object-method-access */
            return $value->__toString();
        }

        return null;
    }
}
