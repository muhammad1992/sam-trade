<?php

namespace Modules\Cash\Actions;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\Cash\Models\Expense;

class SyncExpenseAttachments
{
    use AsAction;

    /**
     * Removes the given attachments of the expense and stores the new files.
     * Only media belonging to this expense's attachments collection can be removed.
     *
     * @param  array<int, UploadedFile>  $newFiles
     * @param  array<int, int|string>  $removeMediaIds
     *
     * @throws ValidationException
     */
    public function handle(Expense $expense, array $newFiles = [], array $removeMediaIds = []): void
    {
        $currentAttachments = $expense->getMedia(Expense::ATTACHMENTS_COLLECTION);

        $attachmentsToRemove = $currentAttachments->whereIn('id', array_map('intval', $removeMediaIds));

        $resultingCount = $currentAttachments->count() - $attachmentsToRemove->count() + count($newFiles);

        if ($resultingCount > Expense::MAX_ATTACHMENTS) {
            throw ValidationException::withMessages([
                'attachments' => 'Максимум '.Expense::MAX_ATTACHMENTS.' файлов на один расход.',
            ]);
        }

        foreach ($attachmentsToRemove as $media) {
            $media->delete();
        }

        foreach ($newFiles as $file) {
            $expense->addMedia($file)->toMediaCollection(Expense::ATTACHMENTS_COLLECTION);
        }
    }
}
