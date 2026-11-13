<?php

use Symfony\Component\Process\Process;

it('deploys without regenerating policy files', function (string $target, string $panel) {
    $process = new Process(['make', '--dry-run', $target], dirname(__DIR__, 2));
    $process->mustRun();

    $commands = explode("\n", $process->getOutput());
    $generators = array_values(array_filter($commands, fn (string $command): bool => str_contains($command, 'artisan shield:generate')));

    expect($generators)->toHaveCount(1)
        ->and($generators[0])->toContain('--all', '--panel='.$panel, '--option=permissions', '--no-interaction')
        ->not->toContain('--option=policies');
})->with([
    'production' => ['deploy', 'trade'],
    'development' => ['deploy-dev', 'repair'],
]);

it('installs locked frontend dependencies during deployment', function (string $target) {
    $process = new Process(['make', '--dry-run', $target], dirname(__DIR__, 2));
    $process->mustRun();

    expect($process->getOutput())->toContain('npm ci --include=dev', 'npm run build')
        ->not->toContain('npm install');
})->with(['deploy', 'deploy-dev']);
