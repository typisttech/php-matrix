<?php

declare(strict_types=1);

namespace Tests\Unit\Matrices;

use Mockery;
use TypistTech\PhpMatrix\Matrices\MinorOnlyMatrix;
use TypistTech\PhpMatrix\Releases\ReleasesInterface;

covers(MinorOnlyMatrix::class);

describe(MinorOnlyMatrix::class, function (): void {
    describe('::satisfiedBy()', function (): void {
        dataset('satisfied_by', function (): array {
            $releases = [
                '1.0.0',
                '2.0.1',
                '2.0.2',
                '2.1.0',
                '2.1.1',
                '2.1.2',
                '2.2.0',
                '2.2.1',
                '2.2.2',
                '3.0.0',
            ];

            return [
                '*' => ['*', $releases, ['1.0', '2.0', '2.1', '2.2', '3.0']],
                '2.1.2' => ['2.1.2', $releases, ['2.1']],
                '^2' => ['^2', $releases, ['2.0', '2.1', '2.2']],
                '^2.1' => ['^2.1', $releases, ['2.1', '2.2']],
                '^2.1.2' => ['^2.1.2', $releases, ['2.1', '2.2']],
                '~2.1' => ['~2.1', $releases, ['2.1', '2.2']],
                '~2.1.1' => ['~2.1.1', $releases, ['2.1']],
                '^2 || ^3' => ['^2 || ^3', $releases, ['2.0', '2.1', '2.2', '3.0']],
                '^9.8.7' => ['^9.8.7', $releases, []],
                '~9.8.7' => ['~9.8.7', $releases, []],
                '>=9.8.7' => ['>=9.8.7', $releases, []],
                '9.8.7' => ['9.8.7', $releases, []],
            ];
        });

        it('returns satisfying versions', function (string $constraint, array $allReleases, array $expected): void {
            $releases = Mockery::mock(ReleasesInterface::class);
            $releases->expects()->all()->andReturn($allReleases);

            $matrix = new MinorOnlyMatrix($releases);

            $actual = $matrix->satisfiedBy($constraint);

            expect($actual)->toBe($expected);
        })->with('satisfied_by');
    });
});
