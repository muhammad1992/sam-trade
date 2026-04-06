<?php

namespace Modules\Trade\Filament\Resources\DevicePackageResource\Pages;

use Filament\Resources\Pages\Page;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Blade;
use Modules\Trade\Filament\Resources\DevicePackageResource\DevicePackageResource;

class DevicePackageFormPage extends Page
{
    protected static string $resource = DevicePackageResource::class;

    protected string $view = 'trade::filament.pages.device-package-form';

    protected static ?string $title = 'Коробка';

    public ?int $packageId = null;

    public function mount(?int $record = null): void
    {
        $this->packageId = $record;

        FilamentView::registerRenderHook(
            name: PanelsRenderHook::HEAD_START,
            hook: fn () => Blade::render('@mingles'),
        );
    }

    public function getTitle(): string
    {
        return $this->packageId ? 'Редактировать коробку' : 'Новая коробка';
    }
}
