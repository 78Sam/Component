<?php

declare(strict_types=1);

namespace Core\Middleware\Attributes;

use Core\Routing\Models\Requests\AbstractRequest;
use Core\Routing\Models\Responses\Response;

interface MiddlewareAttributeInterface
{
    public function apply(AbstractRequest $request): ?Response;
}
