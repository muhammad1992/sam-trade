<div class="flex flex-col gap-4">
    <div class="flex justify-end gap-3">
        @foreach ($this->getCachedHeaderActions() as $action)
            <div wire:key="cashbox-category-action-{{ $action->getName() }}">
                {{ $action }}
            </div>
        @endforeach
    </div>

    {{ $this->table }}

    <x-filament-actions::modals />
</div>
