<?php

declare(strict_types=1);

/*
 * composer check: validates data/ and dist/ against every rule in the README.
 * Exits 0 when everything holds, 1 with one line per problem when it does not.
 */

use CyBehave\Sbct\Sbct;
use CyBehave\Sbct\Tools\BehaviourValidator;
use CyBehave\Sbct\Tools\CatalogueValidator;
use CyBehave\Sbct\Tools\Changelog;
use CyBehave\Sbct\Tools\DistBuilder;

require __DIR__ . '/../vendor/autoload.php';

$root = dirname(__DIR__);
$read = static function (string $path): string {
    $bytes = @file_get_contents($path);
    if ($bytes === false) {
        fwrite(STDERR, "SBCT check failed: cannot read {$path}\n");
        exit(1);
    }

    return $bytes;
};

$catalogueJson = $read(Sbct::cataloguePath());
$validator = new CatalogueValidator();
$ontologyJson = $read(Sbct::ontologyPath());
$errors = $validator->validate($catalogueJson, $ontologyJson, $read(Sbct::schemaPath()));
$behavioursJson = $read(Sbct::behavioursPath());
$errors = [...$errors, ...(new BehaviourValidator())->validate($behavioursJson, $catalogueJson, $ontologyJson, $read(Sbct::behaviourSchemaPath()))];

if ($errors === []) {
    try {
        $errors = $validator->distErrors((new DistBuilder())->build($root . '/data'), $root . '/dist');
    } catch (\Throwable $e) {
        $errors[] = '[dist] Cannot build dist/: ' . $e->getMessage();
    }

    $meta = json_decode($catalogueJson, true)['meta'];
    $version = $meta['version'];
    if (Changelog::section($read($root . '/CHANGELOG.md'), $version) === null) {
        $errors[] = "[changelog] CHANGELOG.md has no dated section \"## [{$version}] - YYYY-MM-DD\" for meta.version.";
    }
    $citation = $read($root . '/CITATION.cff');
    if (!preg_match('/^version: "?' . preg_quote($version, '/') . '"?\s*$/m', $citation)) {
        $errors[] = "[citation] CITATION.cff does not carry version {$version} from meta.version.";
    }
}

if ($errors !== []) {
    fwrite(STDERR, 'SBCT check failed with ' . count($errors) . ' problem' . (count($errors) === 1 ? '' : 's') . ":\n");
    foreach ($errors as $error) {
        fwrite(STDERR, "  {$error}\n");
    }
    exit(1);
}

$catalogue = json_decode($catalogueJson, true);
$behaviours = json_decode($behavioursJson, true);
printf(
    "SBCT check passed: version %s, %d techniques in %d groups, %d behaviours in %d domains, %d references. dist/ is up to date.\n",
    $catalogue['meta']['version'],
    count($catalogue['techniques']),
    count($catalogue['groups']),
    count($behaviours['behaviours']),
    count($behaviours['domains']),
    count($catalogue['references']),
);
