<?php

namespace Modules\Trade\Jobs;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Modules\Trade\Import\DevicePackageImport;
use Modules\Trade\Models\DevicePackageImportBatch;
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
        $this->onConnection('redis-imports');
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
            $result = $import->import(Storage::disk('public')->path($this->filePath), $this->importKey());
        } finally {
            Auth::forgetGuards();
        }

        $hasWarnings = $result['failed'] > 0 || $result['moved'] > 0;

        $user->notifyNow(Notification::make()
            ->title($hasWarnings ? 'Импорт завершён с предупреждениями' : 'Импорт устройств завершён')
            ->body($this->resultBody($result))
            ->status($hasWarnings ? 'warning' : 'success')
            ->actions([$this->reportAction()])
            ->toDatabase());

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

        $notification = Notification::make()
            ->title('Ошибка импорта устройств')
            ->body(e('Импорт остановлен. Ранее завершённые блоки сохранены. '.$exception->getMessage()))
            ->danger();

        if (DevicePackageImportBatch::query()->where('import_key', $this->importKey())->whereNotNull('result')->exists()) {
            $notification->actions([$this->reportAction()]);
        }

        $user->notifyNow($notification->toDatabase());
    }

    public function importKey(): string
    {
        return hash('sha256', $this->userId.':'.$this->filePath);
    }

    /** @param array{processed: int, moved: int, attached: int, failed: int, skipped: int, messages: list<string>} $result */
    private function resultBody(array $result): string
    {
        $lines = [
            'Сохранено строк: '.number_format($result['processed'], 0, '.', ' '),
            'Заменено коробок: '.number_format($result['moved'], 0, '.', ' '),
            'Привязано к коробке: '.number_format($result['attached'], 0, '.', ' '),
            'Ошибок: '.number_format($result['failed'], 0, '.', ' '),
            'Пропущено пустых строк и заголовков: '.number_format($result['skipped'], 0, '.', ' '),
        ];
        $body = '<strong>Итоги импорта</strong><br>'.implode('<br>', $lines);

        if ($result['messages'] !== []) {
            $messages = array_map(fn (string $message): string => e($message), $result['messages']);
            $body .= '<br><br><strong>Предупреждения (первые '.count($messages).')</strong><br>'
                .implode('<br><br>', $messages);
        }

        return $body.'<br><br>Полные сведения — в отчёте CSV.';
    }

    private function reportAction(): Action
    {
        return Action::make('report')
            ->label('Скачать отчёт CSV')
            ->url(route('device-imports.report', ['importKey' => $this->importKey()]))
            ->markAsRead();
    }
}
