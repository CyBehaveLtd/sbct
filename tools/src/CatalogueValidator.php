<?php

declare(strict_types=1);

namespace CyBehave\Sbct\Tools;

use Opis\JsonSchema\Errors\ErrorFormatter;
use Opis\JsonSchema\Validator as SchemaValidator;

/**
 * Checks the catalogue and the ontology against every rule the repository promises.
 *
 * Each problem is returned as one line that starts with the rule's name in square
 * brackets, so a failure says which rule broke and where.
 */
final class CatalogueValidator
{
    /** Which ontology vocabulary holds the allowed values of each technique field. */
    public const VOCABULARY_FOR = [
        'intervention_class' => 'intervention_class',
        'com_b' => 'com_b',
        'intervention_functions' => 'intervention_function',
        'moment_designer' => 'moment_designer',
        'timing' => 'timing',
        'typical_sources' => 'source',
        'shield_stage' => 'shield_stage',
        'mapping.match' => 'mapping_match',
        'evidence.status' => 'evidence_status',
        'status' => 'technique_status',
    ];

    /** Meta fields the catalogue and the ontology must agree on. */
    public const SHARED_META = ['version', 'date', 'licence', 'repository'];

    public const CHAMPION_SOURCE = 'Security Champion';

    private const DASHES = ["\u{2013}" => 'an en dash', "\u{2014}" => 'an em dash'];

    /**
     * @return list<string> one line per problem; empty when everything holds
     */
    public function validate(string $catalogueJson, string $ontologyJson, string $schemaJson): array
    {
        try {
            $catalogue = json_decode($catalogueJson, true, 512, JSON_THROW_ON_ERROR);
            $ontology = json_decode($ontologyJson, true, 512, JSON_THROW_ON_ERROR);
            $schemaArray = json_decode($schemaJson, true, 512, JSON_THROW_ON_ERROR);
            $schema = json_decode($schemaJson, false, 512, JSON_THROW_ON_ERROR);
            $techniqueObjects = json_decode($catalogueJson, false, 512, JSON_THROW_ON_ERROR)->techniques ?? null;
        } catch (\JsonException $e) {
            return ['[json] A data file is not valid JSON: ' . $e->getMessage()];
        }

        $shape = $this->shape($catalogue, $ontology);
        if ($shape !== []) {
            return $shape;
        }

        return [
            ...$this->schema($techniqueObjects, $schema),
            ...$this->uniqueness($catalogue['techniques']),
            ...$this->groups($catalogue),
            ...$this->counts($catalogue),
            ...$this->vocabularies($catalogue['techniques'], $ontology['vocabularies']),
            ...$this->schemaAgreesWithVocabularies($schemaArray, $ontology['vocabularies']),
            ...$this->champion($catalogue['techniques']),
            ...$this->references($catalogue),
            ...$this->mappings($catalogue['techniques']),
            ...$this->dashes(['catalogue' => $catalogue, 'ontology' => $ontology, 'schema' => $schemaArray]),
            ...$this->sharedMeta($catalogue['meta'], $ontology['meta']),
        ];
    }

    /**
     * Compares freshly built dist/ files with the ones on disk.
     *
     * @param array<string, string> $expected file name => bytes, as the builder produces them
     * @return list<string>
     */
    public function distErrors(array $expected, string $distDir): array
    {
        $errors = [];
        foreach ($expected as $name => $bytes) {
            $path = $distDir . '/' . $name;
            $actual = is_file($path) ? file_get_contents($path) : false;
            if ($actual === false) {
                $errors[] = "[dist] dist/{$name} is missing. Run composer build.";
            } elseif ($actual !== $bytes) {
                $errors[] = "[dist] dist/{$name} is out of date with data/. Run composer build.";
            }
        }

        return $errors;
    }

    /** @return list<string> */
    private function shape(mixed $catalogue, mixed $ontology): array
    {
        $errors = [];
        if (!is_array($catalogue)) {
            return ['[shape] The catalogue is not a JSON object.'];
        }
        if (!is_array($ontology)) {
            return ['[shape] The ontology is not a JSON object.'];
        }
        foreach (['meta', 'groups', 'techniques', 'references'] as $key) {
            if (!is_array($catalogue[$key] ?? null)) {
                $errors[] = "[shape] The catalogue has no {$key}.";
            }
        }
        foreach (['meta', 'vocabularies'] as $key) {
            if (!is_array($ontology[$key] ?? null)) {
                $errors[] = "[shape] The ontology has no {$key}.";
            }
        }
        foreach ($catalogue['techniques'] ?? [] as $i => $technique) {
            if (!is_array($technique)) {
                $errors[] = "[shape] Technique #{$i} is not an object.";
            }
        }

        return $errors;
    }

    /** @return list<string> */
    private function schema(mixed $techniques, object $schema): array
    {
        $validator = new SchemaValidator();
        $validator->setMaxErrors(20);
        $formatter = new ErrorFormatter();
        $errors = [];
        foreach (is_array($techniques) ? $techniques : [] as $i => $technique) {
            $result = $validator->validate($technique, $schema);
            if ($result->isValid()) {
                continue;
            }
            $where = $this->name(is_object($technique) ? (array) $technique : [], $i);
            foreach ($formatter->format($result->error(), true) as $path => $messages) {
                foreach ((array) $messages as $message) {
                    $errors[] = "[schema] {$where} at {$path}: {$message}";
                }
            }
        }

        return $errors;
    }

    /**
     * @param list<array<string, mixed>> $techniques
     * @return list<string>
     */
    private function uniqueness(array $techniques): array
    {
        $errors = [];
        $ids = [];
        $labels = [];
        foreach ($techniques as $i => $t) {
            $id = $t['id'] ?? null;
            $label = $t['label'] ?? null;
            if (is_string($id)) {
                if (isset($ids[$id])) {
                    $errors[] = "[unique-id] {$id} is used more than once.";
                }
                $ids[$id] = true;
            }
            if (is_string($label)) {
                $key = mb_strtolower(trim($label));
                if (isset($labels[$key])) {
                    $errors[] = "[unique-label] The label \"{$label}\" is used more than once.";
                }
                $labels[$key] = true;
            }
            if (is_string($id) && preg_match('/^SBCT:(\d{2})\d{2}$/', $id, $m)) {
                $expected = 'SBCG:' . $m[1];
                if (($t['group'] ?? null) !== $expected) {
                    $actual = is_string($t['group'] ?? null) ? $t['group'] : 'nothing';
                    $errors[] = "[group-of-id] {$id} is in {$actual}, but its id puts it in {$expected}.";
                }
            }
        }

        return $errors;
    }

    /**
     * @param array<string, mixed> $catalogue
     * @return list<string>
     */
    private function groups(array $catalogue): array
    {
        $errors = [];
        $members = [];
        foreach ($catalogue['techniques'] as $t) {
            if (is_string($t['group'] ?? null) && is_string($t['id'] ?? null)) {
                $members[$t['group']][] = $t['id'];
            }
        }

        $seen = [];
        foreach ($catalogue['groups'] as $i => $group) {
            $gid = is_array($group) && is_string($group['id'] ?? null) ? $group['id'] : null;
            if ($gid === null) {
                $errors[] = "[groups] Group #{$i} has no id.";
                continue;
            }
            if (isset($seen[$gid])) {
                $errors[] = "[groups] {$gid} is listed more than once.";
            }
            $seen[$gid] = true;
            if (!is_string($group['label'] ?? null) || $group['label'] === '') {
                $errors[] = "[groups] {$gid} has no label.";
            }
            $listed = is_array($group['techniques'] ?? null) ? $group['techniques'] : [];
            if (count($listed) !== count(array_unique($listed))) {
                $errors[] = "[groups] {$gid} lists a technique more than once.";
            }
            $actual = $members[$gid] ?? [];
            foreach (array_diff($actual, $listed) as $missing) {
                $errors[] = "[groups] {$gid} does not list {$missing}, which belongs to it.";
            }
            foreach (array_diff($listed, $actual) as $extra) {
                $errors[] = "[groups] {$gid} lists {$extra}, which does not belong to it.";
            }
        }
        foreach (array_keys($members) as $gid) {
            if (!isset($seen[$gid])) {
                $errors[] = "[groups] {$gid} is used by a technique but is not in groups.";
            }
        }

        return $errors;
    }

    /**
     * @param array<string, mixed> $catalogue
     * @return list<string>
     */
    private function counts(array $catalogue): array
    {
        $counts = $catalogue['meta']['counts'] ?? null;
        if (!is_array($counts) || $counts === []) {
            return ['[counts] meta.counts is missing.'];
        }
        $errors = [];
        foreach ($counts as $key => $declared) {
            if (!is_array($catalogue[$key] ?? null)) {
                $errors[] = "[counts] meta.counts.{$key} counts something the catalogue does not have.";
                continue;
            }
            $real = count($catalogue[$key]);
            if ($declared !== $real) {
                $errors[] = "[counts] meta.counts.{$key} says " . json_encode($declared) . ", but there are {$real}.";
            }
        }

        return $errors;
    }

    /**
     * @param list<array<string, mixed>> $techniques
     * @param array<string, mixed> $vocabularies
     * @return list<string>
     */
    private function vocabularies(array $techniques, array $vocabularies): array
    {
        $errors = [];
        foreach (self::VOCABULARY_FOR as $field => $vocabulary) {
            if (!is_array($vocabularies[$vocabulary] ?? null)) {
                $errors[] = "[vocabulary] The ontology has no vocabulary {$vocabulary}.";
                continue;
            }
            $allowed = array_flip(self::values($vocabularies[$vocabulary]));
            foreach ($techniques as $i => $t) {
                $value = self::get($t, $field);
                foreach (is_array($value) ? $value : [$value] as $v) {
                    if (!is_string($v) || !isset($allowed[$v])) {
                        $shown = is_string($v) ? "\"{$v}\"" : json_encode($v);
                        $errors[] = '[vocabulary] ' . $this->name($t, $i) . " has {$field} {$shown}, which is not in the ontology vocabulary {$vocabulary}.";
                    }
                }
            }
        }

        return $errors;
    }

    /**
     * Every enum the schema allows must exist in the ontology, which is where enums are defined.
     *
     * @param array<string, mixed> $schema
     * @param array<string, mixed> $vocabularies
     * @return list<string>
     */
    private function schemaAgreesWithVocabularies(array $schema, array $vocabularies): array
    {
        $errors = [];
        foreach (self::VOCABULARY_FOR as $field => $vocabulary) {
            $node = $schema;
            foreach (explode('.', $field) as $part) {
                $node = $node['properties'][$part] ?? null;
            }
            $enum = $node['enum'] ?? $node['items']['enum'] ?? null;
            if (!is_array($enum) || !is_array($vocabularies[$vocabulary] ?? null)) {
                continue;
            }
            foreach (array_diff($enum, self::values($vocabularies[$vocabulary])) as $value) {
                $errors[] = "[schema-vocabulary] The schema allows {$field} \"{$value}\", which is not in the ontology vocabulary {$vocabulary}.";
            }
        }

        return $errors;
    }

    /**
     * @param list<array<string, mixed>> $techniques
     * @return list<string>
     */
    private function champion(array $techniques): array
    {
        $errors = [];
        foreach ($techniques as $i => $t) {
            $sources = is_array($t['typical_sources'] ?? null) ? $t['typical_sources'] : [];
            $expected = in_array(self::CHAMPION_SOURCE, $sources, true);
            if (($t['champion_deliverable'] ?? null) !== $expected) {
                $errors[] = '[champion] ' . $this->name($t, $i) . ' has champion_deliverable '
                    . json_encode($t['champion_deliverable'] ?? null) . ', but Security Champion is '
                    . ($expected ? '' : 'not ') . 'among its typical_sources.';
            }
        }

        return $errors;
    }

    /**
     * @param array<string, mixed> $catalogue
     * @return list<string>
     */
    private function references(array $catalogue): array
    {
        $errors = [];
        $keys = $catalogue['references'];
        foreach ($catalogue['techniques'] as $i => $t) {
            $refs = self::get($t, 'evidence.references');
            foreach (is_array($refs) ? $refs : [] as $ref) {
                if (!is_string($ref) || !array_key_exists($ref, $keys)) {
                    $errors[] = '[references] ' . $this->name($t, $i) . ' cites "' . (is_string($ref) ? $ref : json_encode($ref)) . '", which is not in references.';
                }
            }
        }

        return $errors;
    }

    /**
     * @param list<array<string, mixed>> $techniques
     * @return list<string>
     */
    private function mappings(array $techniques): array
    {
        $errors = [];
        foreach ($techniques as $i => $t) {
            $name = $this->name($t, $i);
            $mapping = is_array($t['mapping'] ?? null) ? $t['mapping'] : [];
            $bcto = is_array($mapping['bcto'] ?? null) ? $mapping['bcto'] : [];
            $bcttv1 = is_array($mapping['bcttv1'] ?? null) ? $mapping['bcttv1'] : [];

            foreach ($bcto as $entry) {
                $id = is_array($entry) ? ($entry['id'] ?? null) : null;
                $label = is_array($entry) ? ($entry['label'] ?? null) : null;
                if (!is_string($id) || !preg_match('/^BCIO:\d{6}$/', $id)) {
                    $errors[] = "[mapping-bcto] {$name} has a bcto id " . json_encode($id) . ' that is not of the form BCIO:NNNNNN.';
                }
                if (!is_string($label) || trim($label) === '') {
                    $errors[] = "[mapping-bcto] {$name} has a bcto entry with no label.";
                }
            }
            foreach ($bcttv1 as $entry) {
                if (!is_array($entry) || array_keys($entry) !== ['code'] || !is_string($entry['code'])) {
                    $errors[] = "[mapping-bcttv1] {$name} has a bcttv1 entry with something other than a code. BCT Taxonomy v1 is cross-referenced by code number only.";
                }
            }

            $match = $mapping['match'] ?? null;
            $count = count($bcto) + count($bcttv1);
            if ($match === 'none' && $count > 0) {
                $errors[] = "[mapping-match] {$name} has match none but lists {$count} mapping(s).";
            } elseif ($match !== 'none' && $count === 0) {
                $errors[] = "[mapping-match] {$name} has match " . json_encode($match) . ' but no mappings.';
            }
        }

        return $errors;
    }

    /**
     * @param array<string, mixed> $documents
     * @return list<string>
     */
    private function dashes(array $documents): array
    {
        $errors = [];
        $walk = function (mixed $node, string $path) use (&$walk, &$errors): void {
            if (is_array($node)) {
                foreach ($node as $key => $child) {
                    $walk((string) $key, $path . '.' . $key . '(key)');
                    $walk($child, $path . '.' . $key);
                }
            } elseif (is_string($node)) {
                foreach (self::DASHES as $dash => $name) {
                    if (str_contains($node, $dash)) {
                        $errors[] = "[dashes] {$path} contains {$name}.";
                    }
                }
            }
        };
        foreach ($documents as $name => $document) {
            $walk($document, $name);
        }

        return $errors;
    }

    /**
     * @param array<string, mixed> $catalogueMeta
     * @param array<string, mixed> $ontologyMeta
     * @return list<string>
     */
    private function sharedMeta(array $catalogueMeta, array $ontologyMeta): array
    {
        $errors = [];
        foreach (self::SHARED_META as $key) {
            $a = $catalogueMeta[$key] ?? null;
            $b = $ontologyMeta[$key] ?? null;
            if (!is_string($a) || $a === '') {
                $errors[] = "[meta] The catalogue has no meta.{$key}.";
            } elseif ($a !== $b) {
                $errors[] = "[meta] meta.{$key} differs: the catalogue has " . json_encode($a) . ', the ontology has ' . json_encode($b) . '.';
            }
        }
        $version = $catalogueMeta['version'] ?? null;
        if (is_string($version) && !preg_match('/^\d+\.\d+\.\d+$/', $version)) {
            $errors[] = "[meta] meta.version \"{$version}\" is not a semantic version (X.Y.Z).";
        }
        $date = $catalogueMeta['date'] ?? null;
        if (is_string($date) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $errors[] = "[meta] meta.date \"{$date}\" is not a date (YYYY-MM-DD).";
        }

        return $errors;
    }

    /**
     * The allowed values of one vocabulary: each entry's id, else its label, else the string itself.
     *
     * @param array<mixed> $vocabulary
     * @return list<string>
     */
    public static function values(array $vocabulary): array
    {
        $values = [];
        foreach ($vocabulary as $entry) {
            $value = is_array($entry) ? ($entry['id'] ?? $entry['label'] ?? null) : $entry;
            if (is_string($value)) {
                $values[] = $value;
            }
        }

        return $values;
    }

    /** @param array<string, mixed> $record */
    private static function get(array $record, string $path): mixed
    {
        $node = $record;
        foreach (explode('.', $path) as $part) {
            if (!is_array($node) || !array_key_exists($part, $node)) {
                return null;
            }
            $node = $node[$part];
        }

        return $node;
    }

    /** @param array<string, mixed> $technique */
    private function name(array $technique, int|string $index): string
    {
        return is_string($technique['id'] ?? null) ? $technique['id'] : "Technique #{$index}";
    }
}
