<?php

namespace Modules\Trade\Jobs;

use App\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Trade\Import\DevicePackageImport;
use RuntimeException;
use Throwable;

class ImportDevicePackagesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 7200;

    public int $tries = 3;

    public bool $failOnTimeout = true;

    public function __construct(
        public readonly string $filePath,
        public readonly int $userId,
    ) {
        $this->onConnection('database-imports');
        $this->onQueue('imports');
    }

    /** @return list<int> */
    public function backoff(): array
    {
        return [60, 120, 240];
    }

    public function handle(DevicePackageImport $import): void
    {
        if (! Storage::disk('public')->exists($this->filePath)) {
            throw new RuntimeException('Файл импорта не найден. Загрузите файл повторно.');
        }

        $user = User::query()->findOrFail($this->userId);
        Auth::setUser($user);

        try {
            Excel::import($import, $this->filePath, 'public');
        } finally {
            Auth::forgetGuards();
        }

        $user->notifyNow(
            Notification::make()
                ->title('Импорт устройств завершён')
                ->body('Файл обработан. Обновите список устройств, чтобы увидеть результат.')
                ->success()
                ->toDatabase(),
        );

        if (! Storage::disk('public')->delete($this->filePath)) {
            Log::warning('Не удалось удалить обработанный файл импорта устройств.', [
                'file' => $this->filePath,
                'user_id' => $this->userId,
            ]);
        }
    }

    public function failed(Throwable $exception): void
    {
        Log::error('Ошибка импорта устройств.', [
            'file' => $this->filePath,
            'user_id' => $this->userId,
            'exception' => $exception,
        ]);

        $user = User::query()->find($this->userId);

        if ($user === null) {
            return;
        }

        $user->notifyNow(
            Notification::make()
                ->title('Ошибка импорта устройств')
                ->body('Импорт остановлен. Часть строк могла быть обработана. '.$exception->getMessage())
                ->danger()
                ->toDatabase(),
        );
    }
}
