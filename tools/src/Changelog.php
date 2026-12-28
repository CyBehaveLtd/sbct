<?php

declare(strict_types=1);

namespace CyBehave\Sbct\Tools;

/**
 * Reads one release's section out of CHANGELOG.md.
 *
 * Sections are headed "## [X.Y.Z] - YYYY-MM-DD".
 */
final class Changelog
{
    /**
     * @return array{date: string, body: string}|null null when the version has no dated section
     */
    public static function section(string $changelog, string $version): ?array
    {
        $changelog = str_replace("\r\n", "\n", $changelog);
        $heading = '/^## \[' . preg_quote($version, '/') . '\] - (\d{4}-\d{2}-\d{2})[ \t]*$/m';
        if (!preg_match($heading, $changelog, $m, PREG_OFFSET_CAPTURE)) {
            return null;
        }
        $start = $m[0][1] + strlen($m[0][0]);
        $rest = substr($changelog, $start);
        $end = preg_match('/^## /m', $rest, $next, PREG_OFFSET_CAPTURE) ? $next[0][1] : strlen($rest);

        return ['date' => $m[1][0], 'body' => trim(substr($rest, 0, $end)) . "\n"];
    }
}
