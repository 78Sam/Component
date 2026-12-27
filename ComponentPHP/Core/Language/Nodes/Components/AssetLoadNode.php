<?php

declare(strict_types=1);

namespace Core\Language\Nodes\Components;

use Core\Language\Nodes\AbstractBranchNode;

class AssetLoadNode extends AbstractBranchNode
{
    public function __construct(
        ComponentNode $parent,
        public readonly string $name,
    ) {
        parent::__construct($parent);
    }

    #[\Override]
    public function getParent(): ComponentNode
    {
        /** @var ComponentNode */
        return $this->parent;
    }
}
