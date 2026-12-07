<?php

declare(strict_types=1);

namespace Tests\Core\Components;

use Core\Tests\AbstractTest;
use Core\Tests\Attributes\Test;

class ComponentTests extends AbstractTest
{
    #[Test('A test test')]
    public function yay(): void
    {
        static::assertEquals('sam', 'sam', 'Uh oh');
    }
}
