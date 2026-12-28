<?php

declare(strict_types=1);

namespace CyBehave\Sbct\Tests;

use CyBehave\Sbct\Sbct;
use PHPUnit\Framework\TestCase;

final class SbctTest extends TestCase
{
    public function testEveryPathPointsAtAReadableFile(): void
    {
        foreach ([Sbct::cataloguePath(), Sbct::ontologyPath(), Sbct::schemaPath(), Sbct::behavioursPath(), Sbct::behaviourSchemaPath(), Sbct::csvPath()] as $path) {
            self::assertFileIsReadable($path);
        }
    }

    public function testTheVersionComesFromTheCatalogueMeta(): void
    {
        $meta = json_decode((string) file_get_contents(Sbct::cataloguePath()), true)['meta'];

        self::assertSame($meta['version'], Sbct::version());
        self::assertMatchesRegularExpression('/^\d+\.\d+\.\d+$/', Sbct::version());
    }

    public function testTheLoadersReturnTheDecodedFiles(): void
    {
        $catalogue = Sbct::catalogue();
        $ontology = Sbct::ontology();

        self::assertCount($catalogue['meta']['counts']['techniques'], $catalogue['techniques']);
        self::assertCount($catalogue['meta']['counts']['groups'], $catalogue['groups']);
        self::assertArrayHasKey('vocabularies', $ontology);
        self::assertSame($catalogue['meta']['version'], $ontology['meta']['version']);
    }
}
