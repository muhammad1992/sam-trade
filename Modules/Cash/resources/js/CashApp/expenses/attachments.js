/**
 * Uploads the files to the Livewire `attachments` property of CashApp.
 * addExpense/updateExpense must be called after the promise resolves.
 */
export function uploadAttachments(wire, files, onProgress = () => {}) {
    return new Promise((resolve, reject) => {
        wire.uploadMultiple(
            'attachments',
            files,
            resolve,
            () => reject(new Error('Не удалось загрузить файлы')),
            (event) => onProgress(event.detail.progress),
        );
    });
}

/**
 * Returns the first server validation message related to attachments.
 */
export function attachmentErrorFrom(errors) {
    const field = Object.keys(errors ?? {}).find((key) => key.startsWith('attachments'));

    return field ? errors[field][0] : null;
}

export function formatFileSize(bytes) {
    if (bytes >= 1024 * 1024) {
        return `${(bytes / 1024 / 1024).toFixed(1)} МБ`;
    }

    return `${Math.max(1, Math.round(bytes / 1024))} КБ`;
}

export function attachmentIcon(mimeType) {
    if (mimeType?.startsWith('image/')) {
        return 'pi pi-image';
    }
    if (mimeType === 'application/pdf') {
        return 'pi pi-file-pdf';
    }
    if (mimeType?.includes('sheet') || mimeType === 'application/vnd.ms-excel') {
        return 'pi pi-file-excel';
    }
    if (mimeType?.includes('word')) {
        return 'pi pi-file-word';
    }

    return 'pi pi-file';
}

export const fileUploadMessages = {
    chooseLabel: 'Выбрать файлы',
    invalidFileSizeMessage: '{0}: размер файла должен быть не больше {1}',
    invalidFileTypeMessage: '{0}: недопустимый тип файла',
    invalidFileLimitMessage: 'Можно прикрепить не больше {0} файлов',
};
