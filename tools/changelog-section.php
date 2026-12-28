<?php

declare(strict_types=1);

/*
 * Prints the CHANGELOG.md section for one version, for use as release notes.
 * Usage: php tools/changelog-section.php 1.0.0
 */

use CyBehave\Sbct\Tools\Changelog;

require __DIR__ . '/../vendor/autoload.php';

$version = $argv[1] ?? '';
if (!preg_match('/^\d+\.\d+\.\d+$/', $version)) {
    fwrite(STDERR, "Usage: php tools/changelog-section.php X.Y.Z\n");
    exit(2);
}

$section = Changelog::section((string) file_get_contents(dirname(__DIR__) . '/CHANGELOG.md'), $version);
if ($section === null) {
    fwrite(STDERR, "CHANGELOG.md has no dated section for {$version}.\n");
    exit(1);
}

echo $section['body'];
