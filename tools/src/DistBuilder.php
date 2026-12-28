<?php

declare(strict_types=1);

namespace CyBehave\Sbct\Tools;

/**
 * Builds the generated files in dist/ from the data files.
 *
 * The CSV is UTF-8 with a byte order mark, CRLF line endings and minimal quoting,
 * so that spreadsheet programs open it correctly. Lists are joined with "; ".
 */
final class DistBuilder
{
    public const CSV = 'sbct-techniques.csv';
    public const SUMS = 'SHA256SUMS';

    /** The JSON files whose checksums are published, in order. */
    public const DATA_FILES = ['sbct-techniques.json', 'sbco-ontology.json', 'sbct-technique.schema.json', 'secure-behaviours.json', 'secure-behaviour.schema.json'];

    public const COLUMNS = [
        'id', 'group', 'label', 'definition', 'security_example', 'intervention_class', 'com_b',
        'intervention_functions', 'moment_designer', 'timing', 'typical_sources', 'champion_deliverable',
        'shield_stage', 'match', 'bcto_ids', 'bcto_labels', 'bcttv1_codes', 'cautions', 'evidence_status',
        'evidence_references', 'status',
    ];

    private const BOM = "\u{FEFF}";
    private const EOL = "\r\n";
    private const LIST_SEPARATOR = '; ';

    /**
     * @return array<string, string> file name in dist/ => bytes
     */
    public function build(string $dataDir): array
    {
        $files = [];
        foreach (self::DATA_FILES as $name) {
            $bytes = @file_get_contents($dataDir . '/' . $name);
            if ($bytes === false) {
                throw new \RuntimeException("Cannot read data/{$name}.");
            }
            $files[$name] = $bytes;
        }

        $catalogue = json_decode($files['sbct-techniques.json'], true, 512, JSON_THROW_ON_ERROR);
        $csv = $this->csv($catalogue);

        $sums = '';
        foreach ([...$files, self::CSV => $csv] as $name => $bytes) {
            $sums .= hash('sha256', $bytes) . '  ' . $name . "\n";
        }

        return [self::CSV => $csv, self::SUMS => $sums];
    }

    /** @param array<string, mixed> $catalogue */
    public function csv(array $catalogue): string
    {
        $groupLabels = [];
        foreach ($catalogue['groups'] as $group) {
            $groupLabels[$group['id']] = $group['label'];
        }

        $out = self::BOM . $this->row(self::COLUMNS);
        foreach ($catalogue['techniques'] as $t) {
            $bcto = $t['mapping']['bcto'];
            $out .= $this->row([
                $t['id'],
                $groupLabels[$t['group']] ?? throw new \UnexpectedValueException("{$t['id']} is in an unknown group {$t['group']}."),
                $t['label'],
                $t['definition'],
                $t['security_example'],
                $t['intervention_class'],
                $this->join($t['com_b']),
                $this->join($t['intervention_functions']),
                $t['moment_designer'],
                $this->join($t['timing']),
                $this->join($t['typical_sources']),
                $t['champion_deliverable'] ? 'True' : 'False',
                $t['shield_stage'],
                $t['mapping']['match'],
                $this->join(array_column($bcto, 'id')),
                $this->join(array_column($bcto, 'label')),
                $this->join(array_column($t['mapping']['bcttv1'], 'code')),
                $t['cautions'] ?? '',
                $t['evidence']['status'],
                $this->join($t['evidence']['references']),
                $t['status'],
            ]);
        }

        return $out;
    }

    /** @param list<string> $values */
    private function join(array $values): string
    {
        return implode(self::LIST_SEPARATOR, $values);
    }

    /** @param list<string> $fields */
    private function row(array $fields): string
    {
        return implode(',', array_map($this->field(...), $fields)) . self::EOL;
    }

    private function field(string $value): string
    {
        if (strpbrk($value, ",\"\r\n") === false) {
            return $value;
        }

        return '"' . str_replace('"', '""', $value) . '"';
    }
}
