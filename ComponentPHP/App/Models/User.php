<?php

declare(strict_types=1);

namespace App\Models;

use Core\Utility\Services\DateTimeService;

readonly class User
{
    public function __construct(
        public string $username,
        public \DateTimeImmutable $accountCreatedAt,
    ) {
    }

    public function getAccountCreatedAt(): string
    {
        return DateTimeService::toString($this->accountCreatedAt);
    }
}
