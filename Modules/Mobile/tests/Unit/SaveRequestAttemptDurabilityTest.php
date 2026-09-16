<?php

use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Str;
use Modules\Mobile\Models\MobileSaveRequest;
use Modules\Mobile\Models\MobileSaveRequestAttempt;
use Symfony\Component\Process\Process;
use Tests\TestCase;

uses(TestCase::class, DatabaseTruncation::class);

require_once __DIR__.'/../Feature/Helpers.php';

afterEach(function (): void {
    $this->truncateTablesForAllConnections();
});

it('retains the raw request when the worker exits with an open save transaction', function (): void {
    $actor = mobileUser('director');
    $requestKey = (string) Str::uuid();
    $rawBody = " {\n  \"request_key\": \"{$requestKey}\", \"client_debug\": \"  Қабул  \"\n}\n";
    $code = <<<'PHP'
require $argv[1];
$app = require $argv[2];
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$actor = App\Models\User::findOrFail((int) $argv[3]);
$requestKey = $argv[4];
$request = Illuminate\Http\Request::create('/api/mobile/v1/receipt', 'POST', [], [], [], [
    'CONTENT_TYPE' => 'application/json',
    'HTTP_ACCEPT' => 'application/json',
], $argv[5]);
$request->setUserResolver(fn () => $actor);
app(Modules\Mobile\Http\Middleware\CaptureSaveRequest::class)->handle($request, function () use ($actor, $requestKey): Symfony\Component\HttpFoundation\Response {
    (new Modules\Mobile\Models\MobileSaveRequest)->getConnection()->beginTransaction();
    Modules\Mobile\Models\MobileSaveRequest::query()->create([
        'operation' => 'receipt',
        'request_key' => $requestKey,
        'payload' => [],
        'payload_hash' => hash('sha256', '[]'),
        'created_by' => $actor->id,
        'result' => [],
    ]);
    exit(73);
}, 'receipt');
PHP;
    $database = config('database.connections.pgsql');
    $process = new Process([
        PHP_BINARY,
        '-r',
        $code,
        base_path('vendor/autoload.php'),
        base_path('bootstrap/app.php'),
        (string) $actor->id,
        $requestKey,
        $rawBody,
    ], base_path(), [
        'APP_ENV' => 'testing',
        'DB_CONNECTION' => 'pgsql',
        'DB_HOST' => $database['host'],
        'DB_PORT' => (string) $database['port'],
        'DB_DATABASE' => $database['database'],
        'DB_USERNAME' => $database['username'],
        'DB_PASSWORD' => $database['password'] ?? '',
        'CACHE_STORE' => 'array',
        'SESSION_DRIVER' => 'array',
        'QUEUE_CONNECTION' => 'sync',
    ]);
    $process->setTimeout(15);

    try {
        $process->run();

        expect($process->getExitCode())->toBe(73, $process->getErrorOutput())
            ->and(MobileSaveRequest::query()->count())->toBe(0)
            ->and(MobileSaveRequestAttempt::query()->count())->toBe(1);

        $attempt = MobileSaveRequestAttempt::query()->sole();

        expect($attempt->raw_body)->toBe($rawBody)
            ->and($attempt->raw_body_encoding)->toBe('utf-8')
            ->and($attempt->operation)->toBe('receipt')
            ->and($attempt->created_by)->toBe($actor->id)
            ->and($attempt->request_key)->toBe($requestKey)
            ->and($attempt->response_status)->toBeNull()
            ->and($attempt->completed_at)->toBeNull();
    } finally {
        $process->stop(1);
    }
});
