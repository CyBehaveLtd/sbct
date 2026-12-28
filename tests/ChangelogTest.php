<?php

declare(strict_types=1);

namespace CyBehave\Sbct\Tests;

use CyBehave\Sbct\Sbct;
use CyBehave\Sbct\Tools\Changelog;
use PHPUnit\Framework\TestCase;

final class ChangelogTest extends TestCase
{
    private const SAMPLE = <<<'MD'
        # Changelog

        ## [1.1.0] - 2027-02-01

        ### Added
        - SBCT:1708 Example.

        ## [1.0.0] - 2026-12-28

        First release.
        MD;

    public function testItReturnsOnlyTheRequestedSection(): void
    {
        self::assertSame(
            ['date' => '2027-02-01', 'body' => "### Added\n- SBCT:1708 Example.\n"],
            Changelog::section(self::SAMPLE, '1.1.0'),
        );
        self::assertSame(['date' => '2026-12-28', 'body' => "First release.\n"], Changelog::section(self::SAMPLE, '1.0.0'));
    }

    public function testAnUndatedOrAbsentVersionHasNoSection(): void
    {
        self::assertNull(Changelog::section(self::SAMPLE, '2.0.0'));
        self::assertNull(Changelog::section("## [2.0.0]\n\nNo date.\n", '2.0.0'));
        self::assertNull(Changelog::section(self::SAMPLE, '1.0'));
    }

    public function testTheRealChangelogHasASectionForTheCatalogueVersion(): void
    {
        $section = Changelog::section((string) file_get_contents(dirname(__DIR__) . '/CHANGELOG.md'), Sbct::version());

        self::assertNotNull($section);
        self::assertSame(Sbct::catalogue()['meta']['date'], $section['date']);
    }
}
