<?php

namespace Modules\Mobile\Console;

use Carbon\CarbonInterface;
use Illuminate\Console\Command;
use Illuminate\Contracts\Console\Isolatable;
use Modules\Mobile\Models\MobileSaveRequestAttempt;

class PruneSaveRequestAttempts extends Command implements Isolatable
{
    protected $signature = 'mobile:prune-save-request-attempts';

    protected $description = 'Prune old mobile request attempts over the size limit while retaining at least seven days';

    protected $isolated = true;

    private const int BYTES_PER_MB = 1048576;

    private const int BATCH_SIZE = 500;

    /** Logical stored text bytes; physical PostgreSQL allocation does not shrink on every DELETE. */
    private const string SIZE_SQL = 'octet_length(raw_body)::bigint'
        .' + COALESCE(octet_length(response_body), 0)'
        .' + COALESCE(octet_length(exception_class), 0)'
        .' + COALESCE(octet_length(exception_message), 0)'
        .' + COALESCE(octet_length(content_type), 0)'
        .' + COALESCE(octet_length(request_key::text), 0)'
        .' + octet_length(operation) + octet_length(raw_body_encoding)';

    public function handle(): int
    {
        $configuredLimit = config('mobile.request_attempts.max_size_mb');
        $limitMb = filter_var($configuredLimit, FILTER_VALIDATE_INT, ['options' => [
            'min_range' => 1,
            'max_range' => intdiv(PHP_INT_MAX, self::BYTES_PER_MB),
        ]]);
        if ((! is_int($configuredLimit) && ! is_string($configuredLimit)) || $limitMb === false) {
            $this->error('MOBILE_SAVE_REQUEST_ATTEMPTS_MAX_MB must be a positive integer.');

            return self::FAILURE;
        }

        $limitBytes = $limitMb * self::BYTES_PER_MB;
        $cutoff = now()->subDays(7);
        $snapshot = MobileSaveRequestAttempt::query()
            ->selectRaw('COALESCE(MAX(id), 0) AS max_id, COALESCE(SUM('.self::SIZE_SQL.'), 0) AS total_bytes')
            ->toBase()->first();
        $initialBytes = (int) $snapshot->total_bytes;
        $remainingBytes = $initialBytes;
        $deleted = 0;

        while ($remainingBytes > $limitBytes) {
            $batch = $this->deleteOldestBatch((int) $snapshot->max_id, $cutoff, $remainingBytes - $limitBytes);
            if ($batch['deleted'] === 0) {
                $this->warn('Journal remains above the limit; no more attempts older than seven days are eligible.');

                break;
            }

            $deleted += $batch['deleted'];
            $remainingBytes -= $batch['bytes'];
        }

        $this->info(sprintf(
            'Deleted %d attempts (%d bytes). Remaining snapshot: %d bytes; limit: %d bytes.',
            $deleted, $initialBytes - $remainingBytes, $remainingBytes, $limitBytes,
        ));

        return self::SUCCESS;
    }

    /**
     * @return array{deleted: int, bytes: int}
     */
    private function deleteOldestBatch(int $maxId, CarbonInterface $cutoff, int $excessBytes): array
    {
        return (new MobileSaveRequestAttempt)->getConnection()->transaction(function () use ($maxId, $cutoff, $excessBytes): array {
            $attempts = MobileSaveRequestAttempt::query()
                ->select('id')
                ->selectRaw(self::SIZE_SQL.' AS byte_size')
                ->where('id', '<=', $maxId)
                ->where('created_at', '<', $cutoff)
                ->orderBy('created_at')->orderBy('id')
                ->limit(self::BATCH_SIZE)
                ->lockForUpdate()
                ->get();
            $ids = [];
            $bytes = 0;

            foreach ($attempts as $attempt) {
                $ids[] = $attempt->id;
                $bytes += (int) $attempt->byte_size;
                if ($bytes >= $excessBytes) {
                    break;
                }
            }

            if ($ids === []) {
                return ['deleted' => 0, 'bytes' => 0];
            }

            return [
                'deleted' => MobileSaveRequestAttempt::query()->whereKey($ids)->delete(),
                'bytes' => $bytes,
            ];
        }, 3);
    }
}
