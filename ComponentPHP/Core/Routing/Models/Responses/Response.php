<?php

declare(strict_types=1);

namespace Core\Routing\Models\Responses;

use Core\Components\Models\Components\ComponentInterface;
use Core\Routing\Enums\ResponseCode;

// TODO(Sam): These responses should have an interface or abstract class
readonly class Response
{
    /**
     * @param array<string, string> $headers
     */
    public function __construct(
        public string|ComponentInterface $content,
        public ResponseCode $responseCode = ResponseCode::Ok,
        public string $contentType = 'text/html',
        public string $charset = 'utf-8',
        public array $headers = [],
    ) {}
}
