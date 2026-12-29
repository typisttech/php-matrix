<?php

declare(strict_types=1);

namespace Tests\Unit\Matrices;

use Mockery;
use TypistTech\PhpMatrix\Exceptions\UnexpectedValueException;
use TypistTech\PhpMatrix\Matrices\Matrix;
use TypistTech\PhpMatrix\Releases\ReleasesInterface;

covers(Matrix::class);

describe(Matrix::class, function (): void {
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
                '*' => ['*', $releases, $releases],
                '2.1.2' => ['2.1.2', $releases, ['2.1.2']],
                '^2' => ['^2', $releases, ['2.0.1', '2.0.2', '2.1.0', '2.1.1', '2.1.2', '2.2.0', '2.2.1', '2.2.2']],
                '^2.1' => ['^2.1', $releases, ['2.1.0', '2.1.1', '2.1.2', '2.2.0', '2.2.1', '2.2.2']],
                '^2.1.2' => ['^2.1.2', $releases, ['2.1.2', '2.2.0', '2.2.1', '2.2.2']],
                '~2.1' => ['~2.1', $releases, ['2.1.0', '2.1.1', '2.1.2', '2.2.0', '2.2.1', '2.2.2']],
                '~2.1.1' => ['~2.1.1', $releases, ['2.1.1', '2.1.2']],
                '^2 || ^3' => [
                    '^2 || ^3',
                    $releases,
                    ['2.0.1', '2.0.2', '2.1.0', '2.1.1', '2.1.2', '2.2.0', '2.2.1', '2.2.2', '3.0.0'],
                ],
                '^9.8.7' => ['^9.8.7', $releases, []],
                '~9.8.7' => ['~9.8.7', $releases, []],
                '>=9.8.7' => ['>=9.8.7', $releases, []],
                '9.8.7' => ['9.8.7', $releases, []],
            ];
        });

        it('returns satisfying versions', function (string $constraint, array $allReleases, array $expected) {
            $releases = Mockery::mock(ReleasesInterface::class);

            $releases->expects()->all()->andReturn($allReleases);

            $matrix = new Matrix($releases);

            $actual = $matrix->satisfiedBy($constraint);

            expect($actual)->toBe($expected);
        })->with('satisfied_by');

        it('throws on invalid constraint', function () {
            $releases = Mockery::mock(ReleasesInterface::class);

            $releases->allows()->all()->andReturn(['1.0.0', '2.0.0']);

            $matrix = new Matrix($releases);

            expect(fn() => $matrix->satisfiedBy('invalid constraint'))->toThrow(UnexpectedValueException::class);
        });

        it('does not invoke ReleasesInterface::all() when invalid constraint', function () {
            $releases = Mockery::mock(ReleasesInterface::class);

            $releases->expects()->all()->withAnyArgs()->never();

            $matrix = new Matrix($releases);

            expect(fn() => $matrix->satisfiedBy('invalid constraint'))->toThrow(UnexpectedValueException::class);
        });
    });
});
