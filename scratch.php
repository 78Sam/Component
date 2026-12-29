<?php

declare(strict_types=1);

$x = "!@(component|test)\n";
$varname = 'component_name';

$patt2 = sprintf('/^!@\(component\|(?<%s>[a-zA-Z]{1}\w+)\)$/', $varname);
var_dump($patt2);

if (preg_match($patt2, $x) === 1) {
    echo "Yeah!\n";
}
