<?php

declare(strict_types=1);

namespace Core\Tests;

use Core\Tests\Attributes\Test;

abstract class AbstractTest
{
    final public function __construct() {}

    public function setup(): void {}

    public function teardown(): void {}

    public function preTest(Test $test): void {}

    public function postTest(Test $test): void {}

    /**
     * @throws \AssertionError
     */
    public static function assertEquals(mixed $value1, mixed $value2, string $message): void
    {
        if ($value1 !== $value2) {
            throw new \AssertionError($message);
        }
    }

    public static function assertArrayValuesEquals(array $value1, array $value2, string $message): void
    {
        sort($value1);
        sort($value2);

        static::assertEquals($value1, $value2, $message);
    }

    /**
     * @throws \AssertionError
     */
    public static function assertNotEquals(mixed $value1, mixed $value2, string $message): void
    {
        if ($value1 === $value2) {
            throw new \AssertionError($message);
        }
    }

    /**
     * @throws \AssertionError
     */
    public static function assertTrue(bool $result, string $message): void
    {
        if (!$result) {
            throw new \AssertionError($message);
        }
    }

    /**
     * @throws \AssertionError
     */
    public static function assertFalse(bool $result, string $message): void
    {
        if ($result) {
            throw new \AssertionError($message);
        }
    }
}
