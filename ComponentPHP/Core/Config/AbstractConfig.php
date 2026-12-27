<?php

declare(strict_types=1);

namespace Core\Config;

use Core\Kernel;
use Core\Routing\Models\Requests\AbstractRequest;

abstract class AbstractConfig implements ConfigInterface
{
    #[\Override]
    public function onKernelBoot(Kernel $kernel): void {}

    #[\Override]
    public function preRequest(Kernel $kernel, AbstractRequest $request): void {}

    #[\Override]
    public function preKernelShutdown(Kernel $kernel): void {}
}
