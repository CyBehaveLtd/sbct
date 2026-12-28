<?php

declare(strict_types=1);

namespace CyBehave\Sbct\Tools;

use Opis\JsonSchema\Errors\ErrorFormatter;
use Opis\JsonSchema\Validator as SchemaValidator;

/**
 * Checks the Secure Behaviours catalogue against the technique catalogue and the ontology.
 *
 * Problems are returned one per line, each starting with the rule's name in square
 * brackets, as CatalogueValidator does.
 */
final class BehaviourValidator
{
    /** Which ontology vocabulary holds the allowed values of each behaviour field. */
    public const VOCABULARY_FOR = [
        'actor' => 'actor',
        'moment_designer' => 'moment_designer',
        'frequency' => 'frequency',
        'primary_driver' => 'com_b',
        'contagion' => 'contagion',
        'status' => 'behaviour_status',
    ];

    /** A behaviour has exactly one designer of its moment, so "any" is not allowed here. */
    public const MOMENT_DESIGNERS = ['organisation', 'ambient', 'adversary'];

    /** A published behaviour needs at least this many technique links. */
    public const MIN_LINKS = 3;

    /** Consumers show this many links, so the primary driver must be matched within them. */
    public const SHOWN_LINKS = 3;

    /** How strong each evidence status is, for comparing a link with its technique. */
    public const EVIDENCE_STRENGTH = [
        'not_assessed' => 0,
        'proposed' => 0,
        'component' => 1,
        'online' => 2,
        'field_abstract' => 3,
        'field_negative' => 4,
        'field' => 4,
    ];

    /** Meta fields the behaviours file must share with the technique catalogue. */
    public const SHARED_META = ['version', 'date', 'licence', 'repository', 'cite_as', 'attribution_required'];

    private const DASHES = ["\u{2013}" => 'an en dash', "\u{2014}" => 'an em dash'];

    /**
     * @return list<string> one line per problem; empty when everything holds
     */
    public function validate(string $behavioursJson, string $catalogueJson, string $ontologyJson, string $schemaJson): array
    {
        try {
            $behaviours = json_decode($behavioursJson, true, 512, JSON_THROW_ON_ERROR);
            $catalogue = json_decode($catalogueJson, true, 512, JSON_THROW_ON_ERROR);
            $ontology = json_decode($ontologyJson, true, 512, JSON_THROW_ON_ERROR);
            $schemaArray = json_decode($schemaJson, true, 512, JSON_THROW_ON_ERROR);
            $schema = json_decode($schemaJson, false, 512, JSON_THROW_ON_ERROR);
            $objects = json_decode($behavioursJson, false, 512, JSON_THROW_ON_ERROR)->behaviours ?? null;
        } catch (\JsonException $e) {
            return ['[json] A data file is not valid JSON: ' . $e->getMessage()];
        }

        if (!is_array($behaviours) || !is_array($behaviours['behaviours'] ?? null) || !is_array($behaviours['domains'] ?? null) || !is_array($behaviours['meta'] ?? null)) {
            return ['[shape] The behaviours file needs meta, domains and behaviours.'];
        }
        foreach ($behaviours['behaviours'] as $i => $b) {
            if (!is_array($b)) {
                return ["[shape] Behaviour #{$i} is not an object."];
            }
        }

        $records = $behaviours['behaviours'];
        $techniques = [];
        foreach ($catalogue['techniques'] ?? [] as $t) {
            if (is_array($t) && is_string($t['id'] ?? null)) {
                $techniques[$t['id']] = $t;
            }
        }
        $references = is_array($catalogue['references'] ?? null) ? $catalogue['references'] : [];
        $vocabularies = is_array($ontology['vocabularies'] ?? null) ? $ontology['vocabularies'] : [];

        return [
            ...$this->schema($objects, $schema),
            ...$this->identity($records),
            ...$this->domains($behaviours),
            ...$this->counts($behaviours),
            ...$this->vocabularies($records, $vocabularies),
            ...$this->schemaAgreesWithVocabularies($schemaArray, $vocabularies),
            ...$this->references($records, $references),
            ...$this->links($records, $techniques, $references, $vocabularies),
            ...$this->dashes(['behaviours' => $behaviours, 'schema' => $schemaArray]),
            ...$this->sharedMeta($behaviours['meta'], is_array($catalogue['meta'] ?? null) ? $catalogue['meta'] : []),
        ];
    }

    /** @return list<string> */
    private function schema(mixed $records, object $schema): array
    {
        $validator = new SchemaValidator();
        $validator->setMaxErrors(20);
        $formatter = new ErrorFormatter();
        $errors = [];
        foreach (is_array($records) ? $records : [] as $i => $record) {
            $result = $validator->validate($record, $schema);
            if ($result->isValid()) {
                continue;
            }
            $where = $this->name(is_object($record) ? (array) $record : [], $i);
            foreach ($formatter->format($result->error(), true) as $path => $messages) {
                foreach ((array) $messages as $message) {
                    $errors[] = "[schema] {$where} at {$path}: {$message}";
                }
            }
        }

        return $errors;
    }

    /**
     * Ids, labels and legacy ids are unique, and the id carries its domain.
     *
     * @param list<array<string, mixed>> $records
     * @return list<string>
     */
    private function identity(array $records): array
    {
        $errors = [];
        $seen = ['id' => [], 'label' => [], 'legacy_id' => []];
        foreach ($records as $i => $b) {
            foreach (['id', 'label', 'legacy_id'] as $field) {
                $value = $b[$field] ?? null;
                if (!is_string($value)) {
                    continue;
                }
                $key = $field === 'label' ? mb_strtolower(trim($value)) : $value;
                if (isset($seen[$field][$key])) {
                    $errors[] = "[unique-{$field}] " . $this->name($b, $i) . " repeats the {$field} \"{$value}\".";
                }
                $seen[$field][$key] = true;
            }
            $id = $b['id'] ?? null;
            if (is_string($id) && preg_match('/^SB:(\d{2})\d{2}$/', $id, $m) && ($b['domain'] ?? null) !== 'SBD:' . $m[1]) {
                $errors[] = "[domain-of-id] {$id} is in " . json_encode($b['domain'] ?? null) . ", but its id puts it in SBD:{$m[1]}.";
            }
        }

        return $errors;
    }

    /**
     * @param array<string, mixed> $file
     * @return list<string>
     */
    private function domains(array $file): array
    {
        $errors = [];
        $members = [];
        foreach ($file['behaviours'] as $b) {
            if (is_string($b['domain'] ?? null) && is_string($b['id'] ?? null)) {
                $members[$b['domain']][] = $b['id'];
            }
        }
        $seen = [];
        foreach ($file['domains'] as $i => $d) {
            $id = is_array($d) && is_string($d['id'] ?? null) ? $d['id'] : null;
            if ($id === null || !preg_match('/^SBD:\d{2}$/', $id)) {
                $errors[] = "[domains] Domain #{$i} has no id of the form SBD:NN.";
                continue;
            }
            if (isset($seen[$id])) {
                $errors[] = "[domains] {$id} is listed more than once.";
            }
            $seen[$id] = true;
            foreach (['label', 'description'] as $field) {
                if (!is_string($d[$field] ?? null) || trim($d[$field]) === '') {
                    $errors[] = "[domains] {$id} has no {$field}.";
                }
            }
            $listed = is_array($d['behaviours'] ?? null) ? $d['behaviours'] : [];
            $actual = $members[$id] ?? [];
            foreach (array_diff($actual, $listed) as $missing) {
                $errors[] = "[domains] {$id} does not list {$missing}, which belongs to it.";
            }
            foreach (array_diff($listed, $actual) as $extra) {
                $errors[] = "[domains] {$id} lists {$extra}, which does not belong to it.";
            }
        }
        foreach (array_keys($members) as $id) {
            if (!isset($seen[$id])) {
                $errors[] = "[domains] {$id} is used by a behaviour but is not in domains.";
            }
        }

        return $errors;
    }

    /**
     * @param array<string, mixed> $file
     * @return list<string>
     */
    private function counts(array $file): array
    {
        $counts = $file['meta']['counts'] ?? null;
        if (!is_array($counts) || $counts === []) {
            return ['[counts] meta.counts is missing from the behaviours file.'];
        }
        $errors = [];
        foreach ($counts as $key => $declared) {
            $real = is_array($file[$key] ?? null) ? count($file[$key]) : null;
            if ($real === null) {
                $errors[] = "[counts] meta.counts.{$key} counts something the behaviours file does not have.";
            } elseif ($declared !== $real) {
                $errors[] = "[counts] meta.counts.{$key} says " . json_encode($declared) . ", but there are {$real}.";
            }
        }

        return $errors;
    }

    /**
     * @param list<array<string, mixed>> $records
     * @param array<string, mixed> $vocabularies
     * @return list<string>
     */
    private function vocabularies(array $records, array $vocabularies): array
    {
        $errors = [];
        foreach (self::VOCABULARY_FOR as $field => $vocabulary) {
            if (!is_array($vocabularies[$vocabulary] ?? null)) {
                $errors[] = "[vocabulary] The ontology has no vocabulary {$vocabulary}.";
                continue;
            }
            $allowed = array_flip(CatalogueValidator::values($vocabularies[$vocabulary]));
            foreach ($records as $i => $b) {
                $value = $b[$field] ?? null;
                if (!is_string($value) || !isset($allowed[$value])) {
                    $errors[] = '[vocabulary] ' . $this->name($b, $i) . " has {$field} " . json_encode($value) . ", which is not in the ontology vocabulary {$vocabulary}.";
                }
            }
        }
        foreach ($records as $i => $b) {
            if (is_string($b['moment_designer'] ?? null) && !in_array($b['moment_designer'], self::MOMENT_DESIGNERS, true)) {
                $errors[] = '[moment-designer] ' . $this->name($b, $i) . ' has moment_designer "' . $b['moment_designer'] . '". A behaviour has one designer: organisation, ambient or adversary.';
            }
        }
        $types = is_array($vocabularies['measure_type'] ?? null) ? array_flip(CatalogueValidator::values($vocabularies['measure_type'])) : [];
        foreach ($records as $i => $b) {
            foreach (is_array($b['measures'] ?? null) ? $b['measures'] : [] as $m) {
                $type = is_array($m) ? ($m['type'] ?? null) : null;
                if (!is_string($type) || !isset($types[$type])) {
                    $errors[] = '[vocabulary] ' . $this->name($b, $i) . ' has a measure of type ' . json_encode($type) . ', which is not in the ontology vocabulary measure_type.';
                }
            }
        }

        return $errors;
    }

    /**
     * Every enum the schema allows must exist in the ontology.
     *
     * @param array<string, mixed> $schema
     * @param array<string, mixed> $vocabularies
     * @return list<string>
     */
    private function schemaAgreesWithVocabularies(array $schema, array $vocabularies): array
    {
        $errors = [];
        $props = $schema['properties'] ?? [];
        $link = $props['techniques']['items']['properties'] ?? [];
        $checks = [];
        foreach (self::VOCABULARY_FOR as $field => $vocabulary) {
            $checks[$field] = [$props[$field]['enum'] ?? null, $vocabulary];
        }
        $checks['measures.type'] = [$props['measures']['items']['properties']['type']['enum'] ?? null, 'measure_type'];
        $checks['techniques.driver'] = [$link['driver']['enum'] ?? null, 'com_b'];
        $checks['techniques.fit'] = [$link['fit']['enum'] ?? null, 'fit'];
        $checks['techniques.link_evidence.status'] = [$link['link_evidence']['properties']['status']['enum'] ?? null, 'evidence_status'];
        foreach ($checks as $field => [$enum, $vocabulary]) {
            if (!is_array($enum) || !is_array($vocabularies[$vocabulary] ?? null)) {
                continue;
            }
            $values = CatalogueValidator::values($vocabularies[$vocabulary]);
            foreach (array_diff($enum, $values) as $value) {
                $errors[] = "[schema-vocabulary] The behaviour schema allows {$field} \"{$value}\", which is not in the ontology vocabulary {$vocabulary}.";
            }
        }

        return $errors;
    }

    /**
     * Every reference, on a behaviour or on a link, is a key in the one shared list.
     *
     * @param list<array<string, mixed>> $records
     * @param array<string, mixed> $references
     * @return list<string>
     */
    private function references(array $records, array $references): array
    {
        $errors = [];
        foreach ($records as $i => $b) {
            $cited = is_array($b['references'] ?? null) ? $b['references'] : [];
            foreach (is_array($b['techniques'] ?? null) ? $b['techniques'] : [] as $link) {
                $more = is_array($link) ? ($link['link_evidence']['references'] ?? []) : [];
                $cited = [...$cited, ...(is_array($more) ? $more : [])];
            }
            foreach ($cited as $ref) {
                if (!is_string($ref) || !array_key_exists($ref, $references)) {
                    $errors[] = '[references] ' . $this->name($b, $i) . ' cites ' . json_encode($ref) . ', which is not in the references of sbct-techniques.json.';
                }
            }
        }

        return $errors;
    }

    /**
     * The three mapping rules, plus: each link names a technique in this release, once, with ranks 1 to n.
     *
     * @param list<array<string, mixed>> $records
     * @param array<string, array<string, mixed>> $techniques
     * @param array<string, mixed> $references
     * @param array<string, mixed> $vocabularies
     * @return list<string>
     */
    private function links(array $records, array $techniques, array $references, array $vocabularies): array
    {
        $errors = [];
        foreach ($records as $i => $b) {
            $name = $this->name($b, $i);
            $links = is_array($b['techniques'] ?? null) ? array_values(array_filter($b['techniques'], 'is_array')) : [];
            $published = ($b['status'] ?? null) === 'published';

            if ($published && count($links) < self::MIN_LINKS) {
                $errors[] = "[links] {$name} has " . count($links) . ' technique link(s). A published behaviour needs at least ' . self::MIN_LINKS . '.';
            }
            if ($links === []) {
                continue;
            }

            $ids = array_map(static fn (array $l): mixed => $l['technique'] ?? null, $links);
            foreach (array_count_values(array_filter($ids, 'is_string')) as $id => $n) {
                if ($n > 1) {
                    $errors[] = "[links] {$name} links {$id} more than once.";
                }
            }
            $ranks = array_map(static fn (array $l): mixed => $l['rank'] ?? null, $links);
            $sorted = $ranks;
            sort($sorted);
            if ($sorted !== range(1, count($links))) {
                $errors[] = "[links] {$name} has ranks " . json_encode($ranks) . '. They must run 1 to ' . count($links) . ' with no gaps or repeats.';
            }

            $driverShown = false;
            foreach ($links as $link) {
                $tid = $link['technique'] ?? null;
                $technique = is_string($tid) ? ($techniques[$tid] ?? null) : null;
                if ($technique === null) {
                    $errors[] = "[links] {$name} links " . json_encode($tid) . ', which is not a technique in this release.';
                    continue;
                }
                if (($technique['status'] ?? null) === 'deprecated') {
                    $errors[] = "[links] {$name} links {$tid}, which is deprecated.";
                }
                $rank = $link['rank'] ?? PHP_INT_MAX;
                if (is_int($rank) && $rank <= self::SHOWN_LINKS && ($link['driver'] ?? null) === ($b['primary_driver'] ?? null)) {
                    $driverShown = true;
                }
                if (!in_array($link['driver'] ?? null, $technique['com_b'] ?? [], true)) {
                    $errors[] = "[links] {$name} says {$tid} addresses " . json_encode($link['driver'] ?? null) . ', which is not among that technique\'s COM-B components.';
                }
                if (($technique['intervention_class'] ?? null) === 'nudge' && ($b['moment_designer'] ?? null) === 'adversary' && ($link['fit'] ?? null) === 'primary') {
                    $errors[] = "[links] {$name} has the nudge {$tid} as primary for a moment an adversary designs. A nudge can only support there.";
                }
                $own = $technique['evidence']['status'] ?? 'not_assessed';
                $claimed = $link['link_evidence']['status'] ?? null;
                if (is_string($claimed) && (self::EVIDENCE_STRENGTH[$claimed] ?? 0) > (self::EVIDENCE_STRENGTH[$own] ?? 0)) {
                    $errors[] = "[links] {$name} claims {$claimed} evidence for {$tid}, which is stronger than that technique's own evidence ({$own}).";
                }
            }
            if (!$driverShown) {
                $errors[] = "[links] {$name} has no technique for its primary driver (" . json_encode($b['primary_driver'] ?? null) . ') in its top ' . self::SHOWN_LINKS . '.';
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
     * @param array<string, mixed> $meta
     * @param array<string, mixed> $catalogueMeta
     * @return list<string>
     */
    private function sharedMeta(array $meta, array $catalogueMeta): array
    {
        $errors = [];
        foreach (self::SHARED_META as $key) {
            $a = $meta[$key] ?? null;
            if (!is_string($a) || $a === '') {
                $errors[] = "[meta] The behaviours file has no meta.{$key}.";
            } elseif ($a !== ($catalogueMeta[$key] ?? null)) {
                $errors[] = "[meta] meta.{$key} differs: the behaviours file has " . json_encode($a) . ', the catalogue has ' . json_encode($catalogueMeta[$key] ?? null) . '.';
            }
        }

        return $errors;
    }

    /** @param array<string, mixed> $record */
    private function name(array $record, int|string $index): string
    {
        return is_string($record['id'] ?? null) ? $record['id'] : "Behaviour #{$index}";
    }
}
