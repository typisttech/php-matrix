<?php

declare(strict_types=1);

namespace Tests\Unit\Console;

use Symfony\Component\Console\Tester\CommandTester;
use TypistTech\PhpMatrix\Console\ConstraintCommand;

covers(ConstraintCommand::class);

it('preserves formatter tags in the JSON constraint', function (bool $decorated): void {
    $constraint = '^8 || dev-<info>';
    $tester = new CommandTester(new ConstraintCommand());

    $tester->execute(['constraint' => $constraint, '--source' => 'offline'], ['decorated' => $decorated]);
    $tester->assertCommandIsSuccessful();

    $result = json_decode($tester->getDisplay(), true, flags: JSON_THROW_ON_ERROR);

    expect($result)->toMatchArray(['constraint' => $constraint]);
})->with([
    'without ANSI' => false,
    'with ANSI' => true,
]);
