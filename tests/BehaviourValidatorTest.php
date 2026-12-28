<?php

declare(strict_types=1);

namespace CyBehave\Sbct\Tests;

use CyBehave\Sbct\Sbct;
use CyBehave\Sbct\Tools\BehaviourValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Every behaviour rule is shown to pass on the real data and to fail on one deliberately broken copy.
 */
final class BehaviourValidatorTest extends TestCase
{
    /** @var array<string, mixed> */
    private array $behaviours;
    /** @var array<string, mixed> */
    private array $catalogue;
    /** @var array<string, mixed> */
    private array $ontology;
    /** @var array<string, mixed> */
    private array $schema;

    protected function setUp(): void
    {
        $this->behaviours = json_decode((string) file_get_contents(Sbct::behavioursPath()), true, 512, JSON_THROW_ON_ERROR);
        $this->catalogue = json_decode((string) file_get_contents(Sbct::cataloguePath()), true, 512, JSON_THROW_ON_ERROR);
        $this->ontology = json_decode((string) file_get_contents(Sbct::ontologyPath()), true, 512, JSON_THROW_ON_ERROR);
        $this->schema = json_decode((string) file_get_contents(Sbct::behaviourSchemaPath()), true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * Until the technique links are mapped, the only problems allowed are missing links.
     * Once every behaviour is mapped this becomes: no problems at all.
     */
    public function testTheSuppliedDataPassesEveryRuleExceptTheLinksStillToMap(): void
    {
        $unmapped = array_filter($this->behaviours['behaviours'], static fn (array $b): bool => $b['techniques'] === []);
        $errors = $this->validate();
        $others = array_filter($errors, static fn (string $e): bool => !str_contains($e, 'technique link(s). A published behaviour needs'));

        self::assertSame([], array_values($others));
        self::assertCount(count($unmapped), $errors);
    }

    public function testAFullyMappedBehaviourPasses(): void
    {
        $this->mapFirst();
        $first = $this->behaviours['behaviours'][0]['id'];

        self::assertSame([], array_values(array_filter($this->validate(), static fn (string $e): bool => str_contains($e, $first))));
    }

    /**
     * @return iterable<string, array{string, callable(array<string, mixed>&, array<string, mixed>&): void}>
     */
    public static function brokenRecords(): iterable
    {
        yield 'schema: a required field is missing' => ['[schema] SB:0101', function (array &$b): void {
            unset($b['behaviours'][0]['decision_moment']);
        }];
        yield 'schema: an unknown field is added' => ['[schema] SB:0101', function (array &$b): void {
            $b['behaviours'][0]['owner'] = 'IT';
        }];
        yield 'unique id' => ['[unique-id]', function (array &$b): void {
            $b['behaviours'][1]['id'] = $b['behaviours'][0]['id'];
        }];
        yield 'unique legacy id' => ['[unique-legacy_id]', function (array &$b): void {
            $b['behaviours'][1]['legacy_id'] = $b['behaviours'][0]['legacy_id'];
        }];
        yield 'domain matches the id' => ['[domain-of-id] SB:0101 is in "SBD:02"', function (array &$b): void {
            $b['behaviours'][0]['domain'] = 'SBD:02';
        }];
        yield 'a domain omits one of its behaviours' => ['[domains] SBD:01 does not list SB:0101', function (array &$b): void {
            array_shift($b['domains'][0]['behaviours']);
        }];
        yield 'counts' => ['[counts] meta.counts.behaviours', function (array &$b): void {
            $b['meta']['counts']['behaviours'] = 1;
        }];
        yield 'vocabulary' => ['[vocabulary] SB:0101 has actor "everybody"', function (array &$b): void {
            $b['behaviours'][0]['actor'] = 'everybody';
        }];
        yield 'one moment designer' => ['[moment-designer] SB:0101', function (array &$b): void {
            $b['behaviours'][0]['moment_designer'] = 'any';
        }];
        yield 'measure type' => ['[vocabulary] SB:0101 has a measure of type "poll"', function (array &$b): void {
            $b['behaviours'][0]['measures'][0]['type'] = 'poll';
        }];
        yield 'reference' => ['[references] SB:0101 cites "nobody2099"', function (array &$b): void {
            $b['behaviours'][0]['references'][] = 'nobody2099';
        }];
        yield 'too few links' => ['[links] SB:0101 has 2 technique link(s)', function (array &$b, array &$c): void {
            self::map($b, $c);
            array_pop($b['behaviours'][0]['techniques']);
        }];
        yield 'unknown technique' => ['[links] SB:0101 links "SBCT:9999"', function (array &$b, array &$c): void {
            self::map($b, $c);
            $b['behaviours'][0]['techniques'][2]['technique'] = 'SBCT:9999';
        }];
        yield 'ranks' => ['[links] SB:0101 has ranks', function (array &$b, array &$c): void {
            self::map($b, $c);
            $b['behaviours'][0]['techniques'][2]['rank'] = 1;
        }];
        yield 'primary driver shown' => ['[links] SB:0101 has no technique for its primary driver', function (array &$b, array &$c): void {
            self::map($b, $c);
            $b['behaviours'][0]['primary_driver'] = 'Social opportunity';
        }];
        yield 'driver is one of the technique components' => ['[links] SB:0101 says', function (array &$b, array &$c): void {
            self::map($b, $c);
            $b['behaviours'][0]['techniques'][0]['driver'] = 'Social opportunity';
        }];
        yield 'link evidence no stronger than the technique' => ['[links] SB:0101 claims field evidence', function (array &$b, array &$c): void {
            self::map($b, $c);
            $b['behaviours'][0]['techniques'][0]['link_evidence']['status'] = 'field';
        }];
        yield 'shared meta' => ['[meta] meta.version differs', function (array &$b): void {
            $b['meta']['version'] = '9.9.9';
        }];
        yield 'dashes' => ['[dashes]', function (array &$b): void {
            $b['behaviours'][0]['target'] = "Work account passwords \u{2014} all of them";
        }];
    }

    /** @param callable(array<string, mixed>&, array<string, mixed>&): void $break */
    #[DataProvider('brokenRecords')]
    public function testEachRuleCatchesItsBreak(string $expected, callable $break): void
    {
        $break($this->behaviours, $this->catalogue);
        $errors = $this->validate();

        self::assertNotEmpty(array_filter($errors, static fn (string $e): bool => str_contains($e, $expected)), "Expected a problem containing {$expected}. Got:\n" . implode("\n", $errors));
    }

    public function testANudgeCannotBePrimaryForAnAdversaryMoment(): void
    {
        $this->mapFirst();
        $b = &$this->behaviours['behaviours'][0];
        $b['moment_designer'] = 'adversary';
        $nudge = null;
        foreach ($this->catalogue['techniques'] as $t) {
            if ($t['intervention_class'] === 'nudge') {
                $nudge = $t;
                break;
            }
        }
        self::assertNotNull($nudge);
        $b['techniques'][1] = ['technique' => $nudge['id'], 'rank' => 2, 'driver' => $nudge['com_b'][0], 'fit' => 'primary', 'rationale' => 'A test link for this rule only.', 'link_evidence' => ['status' => 'not_assessed', 'references' => []]];
        unset($b);

        $errors = $this->validate();
        self::assertNotEmpty(array_filter($errors, static fn (string $e): bool => str_contains($e, 'A nudge can only support there')));
    }

    /** Give the first behaviour three valid links, the first on its primary driver. */
    private function mapFirst(): void
    {
        self::map($this->behaviours, $this->catalogue);
    }

    /**
     * @param array<string, mixed> $behaviours
     * @param array<string, mixed> $catalogue
     */
    private static function map(array &$behaviours, array $catalogue): void
    {
        $driver = $behaviours['behaviours'][0]['primary_driver'];
        $picked = [];
        foreach ($catalogue['techniques'] as $t) {
            $first = $picked === [];
            if ($t['intervention_class'] === 'nudge' || ($first && !in_array($driver, $t['com_b'], true))) {
                continue;
            }
            $picked[] = [$t, $first ? $driver : $t['com_b'][0]];
            if (count($picked) === 3) {
                break;
            }
        }
        $links = [];
        foreach ($picked as $i => [$t, $d]) {
            $links[] = ['technique' => $t['id'], 'rank' => $i + 1, 'driver' => $d, 'fit' => $i === 0 ? 'primary' : 'supporting', 'rationale' => 'A test link for the validator only.', 'link_evidence' => ['status' => 'not_assessed', 'references' => [], 'note' => null]];
        }
        $behaviours['behaviours'][0]['techniques'] = $links;
    }

    /** @return list<string> */
    private function validate(): array
    {
        return (new BehaviourValidator())->validate(
            (string) json_encode($this->behaviours),
            (string) json_encode($this->catalogue),
            (string) json_encode($this->ontology),
            (string) json_encode($this->schema),
        );
    }
}
