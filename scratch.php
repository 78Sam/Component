<?php

declare(strict_types=1);

function returnNada(): void
{

}

$x = fn() => returnNada();

$y = $x();
var_dump(gettype($y));
