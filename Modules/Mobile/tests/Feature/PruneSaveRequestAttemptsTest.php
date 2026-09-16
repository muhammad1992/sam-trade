<?php

use Illuminate\Console\CacheCommandMutex;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Str;
use Modules\Mobile\Console\PruneSaveRequestAttempts;
use Modules\Mobile\Models\MobileSaveRequest;
use Modules\Mobile\Models\MobileSaveRequestAttempt;

require_once __DIR__.'/Helpers.php';

/**
 * @param  array<string, mixed>  $attributes
 */
function mobilePruneAttempt(int $sizeBytes, array $attributes = []): MobileSaveRequestAttempt
{
    $attributes = array_replace([
        'operation' => 'receipt',
        'request_key' => null,
        'created_by' => test()->actor->id,
        'raw_body_encoding' => 'utf-8',
        'content_type' => null,
        'response_body' => null,
        'exception_class' => null,
        'exception_message' => null,
        'completed_at' => now()->subDays(8)->addMinute(),
        'created_at' => now()->subDays(8),
        'updated_at' => now()->subDays(8),
    ], $attributes);
    $metadataBytes = array_sum(array_map(
        fn (string $column): int => strlen($attributes[$column] ?? ''),
        ['operation', 'request_key', 'raw_body_encoding', 'content_type', 'response_body', 'exception_class', 'exception_message'],
    ));
    $attributes['raw_body'] ??= str_repeat('x', $sizeBytes - $metadataBytes);

    return MobileSaveRequestAttempt::query()->forceCreate($attributes);
}

beforeEach(function () {
    $this->travelTo(now()->startOfSecond());
    $this->actor = mobileUser('director');
    config(['mobile.request_attempts.max_size_mb' => 1]);
});

it('succeeds when there are no attempts to prune', function () {
    $this->artisan('mobile:prune-save-request-attempts')->assertSuccessful();

    $this->assertDatabaseCount('mobile_save_request_attempts', 0);
});

it('keeps all attempts when stored text is at or below the limit', function (int $sizeBytes) {
    $attempt = mobilePruneAttempt($sizeBytes);

    $this->artisan('mobile:prune-save-request-attempts')->assertSuccessful();

    expect(MobileSaveRequestAttempt::query()->whereKey($attempt->id)->exists())->toBeTrue();
})->with(['below' => 1000, 'exactly one MiB' => 1048576]);

it('deletes only enough oldest attempts and resolves equal timestamps by id', function () {
    $newer = mobilePruneAttempt(500000, ['created_at' => now()->subDays(8)]);
    $oldest = mobilePruneAttempt(300000, ['created_at' => now()->subDays(9)]);
    $sameAge = mobilePruneAttempt(300000, ['created_at' => now()->subDays(9)]);

    $this->artisan('mobile:prune-save-request-attempts')->assertSuccessful();

    expect(MobileSaveRequestAttempt::query()->whereKey($oldest->id)->exists())->toBeFalse()
        ->and(MobileSaveRequestAttempt::query()->orderBy('id')->pluck('id')->all())
        ->toBe([$newer->id, $sameAge->id]);
});

it('continues across deletion batches until the remaining bytes fit the limit', function () {
    $row = [
        'operation' => 'receipt',
        'created_by' => $this->actor->id,
        'raw_body' => str_repeat('x', 2036),
        'raw_body_encoding' => 'utf-8',
        'created_at' => now()->subDays(8),
        'updated_at' => now()->subDays(8),
    ];
    MobileSaveRequestAttempt::query()->insert(array_fill(0, 1100, $row));
    $lastId = MobileSaveRequestAttempt::query()->max('id');

    $this->artisan('mobile:prune-save-request-attempts')->assertSuccessful();

    expect(MobileSaveRequestAttempt::query()->count())->toBe(512)
        ->and(MobileSaveRequestAttempt::query()->min('id'))->toBe($lastId - 511)
        ->and(MobileSaveRequestAttempt::query()->max('id'))->toBe($lastId);
});

it('counts UTF-8 bytes as well as response and exception text', function () {
    $attempt = mobilePruneAttempt(1100000, [
        'raw_body' => str_repeat('Ж', 300000),
        'response_body' => str_repeat('r', 300000),
        'exception_message' => str_repeat('e', 200000),
        'exception_class' => RuntimeException::class,
        'content_type' => 'application/json',
        'request_key' => (string) Str::uuid(),
    ]);

    $this->artisan('mobile:prune-save-request-attempts')->assertSuccessful();

    expect(MobileSaveRequestAttempt::query()->whereKey($attempt->id)->exists())->toBeFalse();
});

it('counts all text metadata at the size boundary', function () {
    $attempt = mobilePruneAttempt(1048577, [
        'request_key' => (string) Str::uuid(),
        'content_type' => 'application/json',
        'exception_class' => RuntimeException::class,
    ]);

    $this->artisan('mobile:prune-save-request-attempts')->assertSuccessful();

    expect(MobileSaveRequestAttempt::query()->whereKey($attempt->id)->exists())->toBeFalse();
});

it('keeps the latest week even over the limit and removes older unfinished attempts', function () {
    $old = mobilePruneAttempt(600000, [
        'created_at' => now()->subDays(7)->subSecond(),
        'completed_at' => null,
    ]);
    $boundary = mobilePruneAttempt(600000, ['created_at' => now()->subDays(7)]);
    $recent = mobilePruneAttempt(600000, ['created_at' => now()->subDays(7)->addSecond()]);

    $this->artisan('mobile:prune-save-request-attempts')->assertSuccessful();

    expect(MobileSaveRequestAttempt::query()->whereKey($old->id)->exists())->toBeFalse()
        ->and(MobileSaveRequestAttempt::query()->orderBy('id')->pluck('id')->all())
        ->toBe([$boundary->id, $recent->id]);

    $this->artisan('mobile:prune-save-request-attempts')->assertSuccessful();
    $this->assertDatabaseCount('mobile_save_request_attempts', 2);
});

it('preserves the retry ledger when an associated attempt is removed', function () {
    $requestKey = (string) Str::uuid();
    $ledger = MobileSaveRequest::query()->create([
        'operation' => 'receipt',
        'request_key' => $requestKey,
        'payload_hash' => hash('sha256', '{}'),
        'created_by' => $this->actor->id,
        'result' => ['receipt_id' => 123],
    ]);
    $original = $ledger->fresh()->getAttributes();
    mobilePruneAttempt(1048577, ['request_key' => $requestKey]);

    $this->artisan('mobile:prune-save-request-attempts')->assertSuccessful();

    $this->assertDatabaseCount('mobile_save_request_attempts', 0);
    expect($ledger->fresh()->getAttributes())->toBe($original);
});

it('does not delete anything while another invocation holds the command mutex', function () {
    $attempt = mobilePruneAttempt(1048577);
    $command = app(PruneSaveRequestAttempts::class);
    $mutex = app(CacheCommandMutex::class);
    expect($mutex->create($command))->toBeTrue();

    try {
        $this->artisan('mobile:prune-save-request-attempts')->assertSuccessful();
        expect(MobileSaveRequestAttempt::query()->whereKey($attempt->id)->exists())->toBeTrue();
    } finally {
        $mutex->forget($command);
    }

    $this->artisan('mobile:prune-save-request-attempts')->assertSuccessful();
    expect(MobileSaveRequestAttempt::query()->whereKey($attempt->id)->exists())->toBeFalse();
});

it('rejects invalid size limits without deleting anything', function (mixed $limit) {
    config(['mobile.request_attempts.max_size_mb' => $limit]);
    $attempt = mobilePruneAttempt(1048577);

    $this->artisan('mobile:prune-save-request-attempts')->assertFailed();

    expect(MobileSaveRequestAttempt::query()->whereKey($attempt->id)->exists())->toBeTrue();
})->with(['zero' => 0, 'negative' => -1, 'non-numeric' => 'invalid', 'fractional' => 1.5]);

it('runs daily at two in the morning in Uzbekistan with overlap protection', function () {
    $events = collect(app(Schedule::class)->events())
        ->filter(fn (Event $event): bool => str_contains($event->command ?? '', 'mobile:prune-save-request-attempts'));

    expect($events)->toHaveCount(1);
    /** @var Event $event */
    $event = $events->sole();
    expect($event->expression)->toBe('0 2 * * *')
        ->and($event->timezone)->toBe('Asia/Tashkent')
        ->and($event->withoutOverlapping)->toBeTrue();
});
