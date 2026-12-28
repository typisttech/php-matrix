<?php

declare(strict_types=1);

namespace Tests\Unit\Console;

use TypistTech\PhpMatrix\Console\Mode;
use TypistTech\PhpMatrix\Console\Source;
use TypistTech\PhpMatrix\Releases\OfflineReleases;
use TypistTech\PhpMatrix\Releases\PhpNetReleases;

covers(Source::class);

describe(Source::class, function (): void {
    describe('::releases()', function (): void {
        it('selects the releases provider for the source and mode', function (
            Source $source,
            Mode $mode,
            string $expected,
        ): void {
            $releases = $source->releases($mode);

            expect($releases::class)->toBe($expected);
        })->with([
            'auto, full' => [Source::Auto, Mode::Full, PhpNetReleases::class],
            'auto, minor-only' => [Source::Auto, Mode::MinorOnly, OfflineReleases::class],
            'php.net, full' => [Source::PhpNet, Mode::Full, PhpNetReleases::class],
            'php.net, minor-only' => [Source::PhpNet, Mode::MinorOnly, PhpNetReleases::class],
            'offline, full' => [Source::Offline, Mode::Full, OfflineReleases::class],
            'offline, minor-only' => [Source::Offline, Mode::MinorOnly, OfflineReleases::class],
        ]);
    });
});
