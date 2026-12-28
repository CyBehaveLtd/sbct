<?php

declare(strict_types=1);

namespace CyBehave\Sbct;

/**
 * Where the SBCT files are, which version they are, and a loader for them.
 *
 * Consumers use this class so that no path is ever hard-coded outside the package.
 */
final class Sbct
{
    /** @var array<string, array<string, mixed>> */
    private static array $loaded = [];

    /** The catalogue: meta, groups, techniques and references. */
    public static function cataloguePath(): string
    {
        return self::root() . '/data/sbct-techniques.json';
    }

    /** The ontology: classes, relations and controlled vocabularies. */
    public static function ontologyPath(): string
    {
        return self::root() . '/data/sbco-ontology.json';
    }

    /** JSON Schema (draft 2020-12) for one technique record. */
    public static function schemaPath(): string
    {
        return self::root() . '/data/sbct-technique.schema.json';
    }

    /** The Secure Behaviours catalogue: meta, domains and behaviours, with their technique links. */
    public static function behavioursPath(): string
    {
        return self::root() . '/data/secure-behaviours.json';
    }

    /** JSON Schema (draft 2020-12) for one secure behaviour record. */
    public static function behaviourSchemaPath(): string
    {
        return self::root() . '/data/secure-behaviour.schema.json';
    }

    /** A flat copy of the catalogue, generated from it, for people. */
    public static function csvPath(): string
    {
        return self::root() . '/dist/sbct-techniques.csv';
    }

    /** The catalogue version, as recorded in its meta (for example "1.0.0"). */
    public static function version(): string
    {
        $version = self::catalogue()['meta']['version'] ?? null;
        if (!is_string($version) || $version === '') {
            throw new \UnexpectedValueException('The SBCT catalogue has no meta.version.');
        }

        return $version;
    }

    /**
     * The decoded catalogue.
     *
     * @return array<string, mixed>
     */
    public static function catalogue(): array
    {
        return self::load(self::cataloguePath());
    }

    /**
     * The decoded Secure Behaviours catalogue.
     *
     * @return array<string, mixed>
     */
    public static function behaviours(): array
    {
        return self::load(self::behavioursPath());
    }

    /**
     * The decoded ontology.
     *
     * @return array<string, mixed>
     */
    public static function ontology(): array
    {
        return self::load(self::ontologyPath());
    }

    /** @return array<string, mixed> */
    private static function load(string $path): array
    {
        if (!isset(self::$loaded[$path])) {
            $json = @file_get_contents($path);
            if ($json === false) {
                throw new \RuntimeException("Cannot read SBCT file: {$path}");
            }
            $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
            if (!is_array($decoded)) {
                throw new \UnexpectedValueException("SBCT file is not a JSON object: {$path}");
            }
            self::$loaded[$path] = $decoded;
        }

        return self::$loaded[$path];
    }

    private static function root(): string
    {
        return dirname(__DIR__);
    }
}
