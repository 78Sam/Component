<?php

declare(strict_types=1);

namespace App\Templates\HTML;

use App\Components\HTML\app\AppSchematic;
use Core\Components\Models\Components\ComponentInterface;

class HomeTemplate extends AbstractBaseTemplate
{
    #[\Override]
    protected function setup(): void
    {
        parent::setup();

        $this->loadFile(AppSchematic::getPath());
    }

    public function loadApp(string $title, string|ComponentInterface $body): ComponentInterface
    {
        return $this
            ->get(AppSchematic::_APP, AppSchematic::getPath())
            ->fill('title', $title)
            ->fill('body', $body)
        ;
    }
}
