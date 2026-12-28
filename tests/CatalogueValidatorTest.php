<?php

declare(strict_types=1);

namespace CyBehave\Sbct\Tests;

use CyBehave\Sbct\Sbct;
use CyBehave\Sbct\Tools\CatalogueValidator;
use CyBehave\Sbct\Tools\DistBuilder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Every rule is shown to pass on the real data and to fail on one deliberately broken copy.
 */
final class CatalogueValidatorTest extends TestCase
{
    /** @var array<string, mixed> */
    private array $catalogue;
    /** @var array<string, mixed> */
    private array $ontology;
    /** @var array<string, mixed> */
    private array $schema;

    protected function setUp(): void
    {
        $this->catalogue = json_decode((string) file_get_contents(Sbct::cataloguePath()), true, 512, JSON_THROW_ON_ERROR);
        $this->ontology = json_decode((string) file_get_contents(Sbct::ontologyPath()), true, 512, JSON_THROW_ON_ERROR);
        $this->schema = json_decode((string) file_get_contents(Sbct::schemaPath()), true, 512, JSON_THROW_ON_ERROR);
    }

    public function testTheSuppliedDataPassesEveryRule(): void
    {
        self::assertSame([], $this->validate());
    }

    public function testTheSuppliedDistIsUpToDate(): void
    {
        $root = dirname(__DIR__);
        $built = (new DistBuilder())->build($root . '/data');

        self::assertSame([], (new CatalogueValidator())->distErrors($built, $root . '/dist'));
    }

    /**
     * @return iterable<string, array{string, callable(array<string, mixed>&, array<string, mixed>&, array<string, mixed>&): void}>
     */
    public static function brokenRecords(): iterable
    {
        yield 'schema: a required field is missing' => ['[schema] SBCT:0101', function (array &$c): void {
            unset($c['techniques'][0]['definition']);
        }];
        yield 'schema: an unknown field is added' => ['[schema] SBCT:0101', function (array &$c): void {
            $c['techniques'][0]['behaviour'] = 'Report phishing';
        }];
        yield 'unique id' => ['[unique-id] SBCT:0101 is used more than once', function (array &$c): void {
            $c['techniques'][1]['id'] = 'SBCT:0101';
        }];
        yield 'unique label' => ['[unique-label]', function (array &$c): void {
            $c['techniques'][1]['label'] = $c['techniques'][0]['label'];
        }];
        yield 'group matches the id' => ['[group-of-id] SBCT:0101 is in SBCG:02', function (array &$c): void {
            $c['techniques'][0]['group'] = 'SBCG:02';
        }];
        yield 'a group omits one of its techniques' => ['[groups] SBCG:01 does not list SBCT:0101', function (array &$c): void {
            array_shift($c['groups'][0]['techniques']);
        }];
        yield 'a group lists a technique from elsewhere' => ['[groups] SBCG:01 lists SBCT:0201', function (array &$c): void {
            $c['groups'][0]['techniques'][] = 'SBCT:0201';
        }];
        yield 'meta.counts is wrong' => ['[counts] meta.counts.techniques says 130', function (array &$c): void {
            $c['meta']['counts']['techniques'] = 130;
        }];
        yield 'a value is missing from the ontology vocabulary' => ['[vocabulary] SBCT:0101 has moment_designer "ambient"', function (array &$c, array &$o): void {
            $o['vocabularies']['moment_designer'] = array_values(array_filter(
                $o['vocabularies']['moment_designer'],
                static fn (array $v): bool => $v['id'] !== 'ambient',
            ));
        }];
        yield 'the schema allows a value the ontology does not define' => ['[schema-vocabulary] The schema allows timing "during"', function (array &$c, array &$o, array &$s): void {
            $s['properties']['timing']['items']['enum'][] = 'during';
        }];
        yield 'champion_deliverable disagrees with typical_sources' => ['[champion] SBCT:0101', function (array &$c): void {
            $c['techniques'][0]['champion_deliverable'] = false;
        }];
        yield 'an evidence reference does not exist' => ['[references] SBCT:0101 cites "nobody2099"', function (array &$c): void {
            $c['techniques'][0]['evidence']['references'] = ['nobody2099'];
        }];
        yield 'a bcto id is malformed' => ['[mapping-bcto] SBCT:0101 has a bcto id "BCIO:7003"', function (array &$c): void {
            $c['techniques'][0]['mapping']['bcto'][0]['id'] = 'BCIO:7003';
        }];
        yield 'a bcto entry has no label' => ['[mapping-bcto] SBCT:0101 has a bcto entry with no label', function (array &$c): void {
            unset($c['techniques'][0]['mapping']['bcto'][0]['label']);
        }];
        yield 'a bcttv1 entry carries a label' => ['[mapping-bcttv1] SBCT:0101', function (array &$c): void {
            $c['techniques'][0]['mapping']['bcttv1'][0]['label'] = 'Goal setting (behavior)';
        }];
        yield 'match none with mappings' => ['[mapping-match] SBCT:0101 has match none', function (array &$c): void {
            $c['techniques'][0]['mapping']['match'] = 'none';
        }];
        yield 'a match with no mappings' => ['[mapping-match] SBCT:0101 has match "closeMatch" but no mappings', function (array &$c): void {
            $c['techniques'][0]['mapping']['bcto'] = [];
            $c['techniques'][0]['mapping']['bcttv1'] = [];
        }];
        yield 'an em dash in a definition' => ['[dashes] catalogue.techniques.0.definition contains an em dash', function (array &$c): void {
            $c['techniques'][0]['definition'] .= " \u{2014} always.";
        }];
        yield 'an en dash in the ontology' => ['[dashes] ontology.classes.0.definition contains an en dash', function (array &$c, array &$o): void {
            $o['classes'][0]['definition'] .= " 1\u{2013}2";
        }];
        yield 'the ontology version differs' => ['[meta] meta.version differs', function (array &$c, array &$o): void {
            $o['meta']['version'] = '9.9.9';
        }];
        yield 'the ontology licence differs' => ['[meta] meta.licence differs', function (array &$c, array &$o): void {
            $o['meta']['licence'] = 'CC0';
        }];
        yield 'the repository is missing' => ['[meta] The catalogue has no meta.repository', function (array &$c): void {
            $c['meta']['repository'] = '';
        }];
        yield 'the version is not semantic' => ['[meta] meta.version "1.0" is not a semantic version', function (array &$c, array &$o): void {
            $c['meta']['version'] = '1.0';
            $o['meta']['version'] = '1.0';
        }];
    }

    /**
     * @param callable(array<string, mixed>&, array<string, mixed>&, array<string, mixed>&): void $break
     */
    #[DataProvider('brokenRecords')]
    public function testABrokenRecordFailsItsRule(string $expected, callable $break): void
    {
        $break($this->catalogue, $this->ontology, $this->schema);

        $errors = $this->validate();

        self::assertNotSame([], $errors, 'The broken record passed.');
        self::assertTrue(
            (bool) array_filter($errors, static fn (string $e): bool => str_starts_with($e, $expected)),
            "No error starts with \"{$expected}\". Errors:\n" . implode("\n", $errors),
        );
    }

    public function testInvalidJsonIsReported(): void
    {
        $errors = (new CatalogueValidator())->validate('{', '{}', '{}');

        self::assertCount(1, $errors);
        self::assertStringStartsWith('[json]', $errors[0]);
    }

    public function testAMissingTopLevelSectionIsReported(): void
    {
        unset($this->catalogue['references']);

        self::assertContains('[shape] The catalogue has no references.', $this->validate());
    }

    public function testAStaleOrMissingDistFileIsReported(): void
    {
        $dir = sys_get_temp_dir() . '/sbct-dist-' . bin2hex(random_bytes(6));
        mkdir($dir);
        try {
            $built = (new DistBuilder())->build(dirname(__DIR__) . '/data');
            file_put_contents($dir . '/' . DistBuilder::CSV, $built[DistBuilder::CSV] . 'stale');

            $errors = (new CatalogueValidator())->distErrors($built, $dir);

            self::assertSame([
                '[dist] dist/sbct-techniques.csv is out of date with data/. Run composer build.',
                '[dist] dist/SHA256SUMS is missing. Run composer build.',
            ], $errors);
        } finally {
            array_map('unlink', glob($dir . '/*') ?: []);
            rmdir($dir);
        }
    }

    /** @return list<string> */
    private function validate(): array
    {
        return (new CatalogueValidator())->validate(
            self::encode($this->catalogue),
            self::encode($this->ontology),
            self::encode($this->schema),
        );
    }

    /** @param array<string, mixed> $data */
    private static function encode(array $data): string
    {
        return json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
