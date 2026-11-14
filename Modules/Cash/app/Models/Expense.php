<?php

namespace Modules\Cash\Models;

use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Cash\Database\Factories\ExpenseFactory;
use Modules\Cash\Observers\ExpenseObserver;
use Modules\Repair\Models\Cashbox;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

#[ObservedBy([ExpenseObserver::class])]
/**
 * @mixin IdeHelperExpense
 */
class Expense extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia, SoftDeletes;

    public const ATTACHMENTS_COLLECTION = 'attachments';

    public const MAX_ATTACHMENTS = 5;

    public const MAX_ATTACHMENT_SIZE_KB = 10240;

    /**
     * `application/vnd.ms-office` is how fileinfo reports some legacy .doc/.xls files (e.g. exported by 1C).
     *
     * @var array<int, string>
     */
    public const ATTACHMENT_MIME_TYPES = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/vnd.ms-office',
    ];

    protected static function newFactory(): ExpenseFactory
    {
        return ExpenseFactory::new();
    }

    protected $fillable = [
        'date',
        'category_id',
        'cashbox_id',
        'amount',
        'currency_id',
        'note',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'category_id');
    }

    public function cashbox(): BelongsTo
    {
        return $this->belongsTo(Cashbox::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::ATTACHMENTS_COLLECTION)
            ->useDisk(config('cash.expense_attachments_disk'))
            ->acceptsMimeTypes(self::ATTACHMENT_MIME_TYPES);
    }

    /**
     * Attachments with links that stay valid for 15 minutes (the disk is private).
     *
     * @return list<array{id: int, name: string, mime_type: ?string, size: int, url: string}>
     */
    public function attachmentLinks(): array
    {
        return $this->getMedia(self::ATTACHMENTS_COLLECTION)
            ->map(fn (Media $media): array => [
                'id' => $media->id,
                'name' => $media->file_name,
                'mime_type' => $media->mime_type,
                'size' => (int) $media->size,
                'url' => $media->getTemporaryUrl(now()->addMinutes(15)),
            ])
            ->values()
            ->all();
    }

    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
        ];
    }
}
