<?php

use Symfony\Component\Process\Process;

it('installs locked frontend dependencies during deployment', function (string $target) {
    $process = new Process(['make', '--dry-run', $target], dirname(__DIR__, 2));
    $process->mustRun();

    expect($process->getOutput())->toContain('npm ci --include=dev', 'npm run build')
        ->not->toContain('npm install');
})->with(['deploy', 'deploy-dev']);
