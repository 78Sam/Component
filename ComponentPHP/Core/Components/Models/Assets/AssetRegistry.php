<?php

declare(strict_types=1);

namespace Core\Components\Models\Assets;

use Core\Components\Models\Components\ComponentInterface;
use Core\Components\Models\Sockets\SocketMap;
use Core\Utility\Models\AbstractRegistry;

/**
 * @extends AbstractRegistry<list<ComponentInterface>>
 */
class AssetRegistry extends AbstractRegistry {}
