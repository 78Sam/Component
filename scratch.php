<?php

$cwd = __DIR__;

echo $cwd . PHP_EOL;
$path = "{$cwd}/afolder";

if (is_dir($path)) {
    if (file_exists($path)) {
        echo "File yup\n";
    }
    echo "Yup\n";
}
