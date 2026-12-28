<?php

declare(strict_types=1);

/*
 * composer build: regenerates dist/sbct-techniques.csv and dist/SHA256SUMS from data/.
 * Never edit the files in dist/ by hand.
 */

use CyBehave\Sbct\Tools\DistBuilder;

require __DIR__ . '/../vendor/autoload.php';

$root = dirname(__DIR__);
$dist = $root . '/dist';
if (!is_dir($dist) && !mkdir($dist, 0775, true)) {
    fwrite(STDERR, "Cannot create {$dist}\n");
    exit(1);
}

foreach ((new DistBuilder())->build($root . '/data') as $name => $bytes) {
    if (file_put_contents($dist . '/' . $name, $bytes) === false) {
        fwrite(STDERR, "Cannot write dist/{$name}\n");
        exit(1);
    }
    echo "Wrote dist/{$name}\n";
}
